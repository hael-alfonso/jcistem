<?php

namespace App\Http\Controllers;

use App\Models\{Partner, PartnerActivity, Project};
use App\Services\{ChapterService};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PartnerController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:150', 'status' => 'nullable|in:Prospective,Active,Past', 'from' => 'nullable|date_format:Y-m', 'to' => 'nullable|date_format:Y-m'.($request->filled('from') ? '|after_or_equal:from' : '')]);
        $partners = Partner::query()->withCount('letters')
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%')->orWhere('contact_name', 'like', '%'.$request->string('q').'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', \App\Support\MonthFilter::start($request->query('from'))))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', \App\Support\MonthFilter::end($request->query('to'))))
            ->orderBy('name')->paginate(20)->withQueryString();
        return view('chapter.partners', compact('partners'));
    }

    public function show(Request $request, Partner $partner)
    {
        $user = $request->user();
        $letters = $partner->letters()->with('project')
            ->when(!in_array($user->role, ['admin', 'bod'], true), fn ($query) => $query->where(fn ($visible) => $visible
                ->whereIn('status', ['Approved for Sending', 'Sent', 'Archived'])
                ->orWhereHas('project', fn ($project) => $project->where('chair_id', $user->id))))
            ->latest()->latest('id')->paginate(10, ['*'], 'letters_page')->withQueryString()->fragment('partner-letters');
        $agreements = $partner->agreements()->with('project')
            ->when($user->role !== 'admin', fn ($query) => $query->where(fn ($visible) => $visible
                ->whereIn('status', ['Approved', 'Executed'])
                ->orWhere('created_by', $user->id)
                ->orWhereHas('project', fn ($project) => $project->where('chair_id', $user->id))))
            ->latest()->latest('id')->paginate(10, ['*'], 'agreements_page')->withQueryString()->fragment('partner-agreements');
        $activities = $partner->activities()->with('project')
            ->orderByDesc('occurred_on')->orderByDesc('id')
            ->paginate(10, ['*'], 'activities_page')->withQueryString()->fragment('partner-activities');
        $canPrepareAgreement = $user->role === 'admin' || Project::where('chair_id', $user->id)->whereIn('status', ['Approved', 'Plan Locked', 'Ongoing'])->exists();
        $projects = Project::whereIn('status', Project::APPROVED)->orderBy('title')->get(['id', 'title']);
        return view('chapter.partner', compact('partner', 'projects', 'canPrepareAgreement', 'letters', 'agreements', 'activities'));
    }

    public function save(Request $request, ?Partner $partner = null)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200', Rule::unique('partners')->ignore($partner?->id)],
            'contact_name' => 'nullable|string|max:200',
            'contact_title' => 'nullable|string|max:200',
            'email' => 'nullable|email|max:200',
            'phone' => 'nullable|string|max:60',
            'address' => 'nullable|string|max:2000',
            'status' => ['required', Rule::in(['Prospective', 'Active', 'Past'])],
            'notes' => 'nullable|string|max:5000',
        ]);
        $partner ??= new Partner;
        $before = $partner->toArray();
        $partner->fill($data)->save();
        ChapterService::audit('partner_saved', $partner, $before);
        return redirect()->route('partners.show', $partner)->with('success', 'Partner record saved.');
    }

    public function activity(Request $request, Partner $partner)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate([
            'occurred_on' => 'required|date',
            'type' => ['required', Rule::in(['Meeting', 'Call', 'Email', 'Delivery', 'Agreement', 'Follow-up', 'Other'])],
            'title' => 'required|string|max:200',
            'notes' => 'nullable|string|max:5000',
            'project_id' => 'nullable|integer|exists:projects,id',
        ]);
        $activity = PartnerActivity::create($data + ['partner_id' => $partner->id, 'created_by' => $request->user()->id]);
        ChapterService::audit('partner_activity_added', $activity);
        return back()->with('success', 'Partner activity added.');
    }
}
