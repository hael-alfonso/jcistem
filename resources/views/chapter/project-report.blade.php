@extends('layouts.chapter')
@section('title', $projectFolder['title'].' report')
@section('content')
<div class="page-heading no-print">
    <div><a class="back-link" href="{{ route($projectFolder['route'], array_merge($projectFolder['routeParams'], request()->except('print'))) }}"><x-icon name="arrowLeft" /> Back to completed projects</a><div class="eyebrow">ADMINISTRATIVE REPORT</div><h1>{{ $projectFolder['title'] }}</h1><p>{{ $projects->count() }} completed {{ \Illuminate\Support\Str::plural('project', $projects->count()) }} · Generated {{ $generatedAt->format('F j, Y g:i A') }}</p></div>
    <div class="project-report-print-action"><button class="btn primary" type="button" data-print @disabled($projects->isEmpty())><x-icon name="print" /> Print / save PDF</button><small>For a clean PDF, turn off browser headers and footers in print settings.</small></div>
</div>
<article class="panel printable-document project-document report-document project-register-report">
    <header class="project-letterhead"><img src="{{ asset('assets/images/brand/logo.png') }}" alt="JCI Carmona logo" width="96" height="56"><div><strong>JCI Carmona</strong><span>JCI Philippines · Carmona City, Cavite</span></div></header>
    <p class="document-overline">JCI CARMONA · COMPLETED PROJECT REGISTER</p>
    <h1 class="report-title">{{ $projectFolder['title'] }}</h1>
    <p class="budget-summary-meta">{{ $projects->count() }} completed {{ \Illuminate\Support\Str::plural('project', $projects->count()) }} · Prepared {{ $generatedAt->format('F j, Y') }}</p>
    <div class="table-wrap report-table-wrap"><table class="budget-summary-table report-register-table project-register-table"><colgroup><col class="col-project"><col class="col-chair"><col class="col-dates"><col class="col-completed"><col class="col-money"><col class="col-money"></colgroup><thead><tr><th>Project</th><th>Project chair</th><th>Project dates</th><th>Completion date</th><th>Project allocation</th><th>Project expenses</th></tr></thead><tbody>
        @forelse($projects as $project)
            <tr>
                <td data-label="Project"><strong>{{ $project->title }}</strong><small>{{ $project->reference ?? 'Project #'.$project->id }} · {{ $project->area ?: 'Area not recorded' }}</small></td>
                <td data-label="Project chair">{{ $project->chair?->name ?? 'Not recorded' }}</td>
                <td data-label="Project dates"><span class="report-date-range">{{ $project->starts_on?->format('M j, Y') ?? 'Not recorded' }}@if($project->ends_on) – {{ $project->ends_on->format('M j, Y') }}@endif</span></td>
                <td data-label="Completion date">{{ $project->completed_at?->format('M j, Y') ?? 'Date not recorded' }}</td>
                <td data-label="Project allocation" class="report-money">PHP {{ number_format((float) ($project->allocated_amount ?? 0), 2) }}</td>
                <td data-label="Project expenses" class="report-money">PHP {{ number_format((float) ($project->spent_amount ?? 0), 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="6">No completed projects match the selected filters.</td></tr>
        @endforelse
    </tbody></table></div>
    <p class="document-note">Includes completed JCI Carmona projects. Amounts reflect approved project allocations and recorded posted expenses as of {{ $generatedAt->format('F j, Y') }}.</p>
    <footer class="project-completion-footer"><span>JCI Carmona · Completed project register</span><span>Prepared {{ $generatedAt->format('F j, Y') }}</span></footer>
</article>
@endsection
