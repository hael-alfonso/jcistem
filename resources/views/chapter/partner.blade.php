@extends('layouts.chapter')
@section('title', $partner->name)
@section('content')
<div class="page-heading"><div><a class="back-link" href="{{ route('partners.index') }}"><x-icon name="arrowLeft" /> Partner Directory</a><div class="eyebrow">{{ $partner->status }} PARTNER</div><h1>{{ $partner->name }}</h1><p>{{ $partner->contact_name ?: 'Contact person not yet recorded' }}@if($partner->contact_title) · {{ $partner->contact_title }}@endif</p></div></div>
<div class="stats-grid"><div class="stat-card"><span>Email</span><strong>{{ $partner->email ?: 'Not recorded' }}</strong></div><div class="stat-card"><span>Phone</span><strong>{{ $partner->phone ?: 'Not recorded' }}</strong></div><div class="stat-card"><span>Address</span><strong>{{ $partner->address ?: 'Not recorded' }}</strong></div></div>
@if(auth()->user()->role === 'admin')
<details class="panel form-panel record-detail"><summary>Edit partner contact</summary><form class="form-grid" method="POST" action="{{ route('partners.update', $partner) }}">@csrf @method('PUT')
    <x-field name="name" label="Organization name" :value="$partner->name" required/><x-field name="contact_name" label="Contact person" :value="$partner->contact_name"/><x-field name="contact_title" label="Position" :value="$partner->contact_title"/><x-field name="email" label="Email" type="email" :value="$partner->email"/><x-field name="phone" label="Phone" :value="$partner->phone"/><x-field name="status" label="Relationship" type="select" :options="['Prospective'=>'Prospective','Active'=>'Active','Past'=>'Past']" :value="$partner->status"/><div class="full"><x-field name="address" label="Address" type="textarea" :value="$partner->address"/></div><div class="full"><x-field name="notes" label="Notes" type="textarea" :value="$partner->notes"/></div><div class="full"><button class="btn primary">Save changes</button></div>
</form></details>
@endif
<section class="panel form-panel" id="partner-letters"><div class="panel-heading"><div><h2>External LOI history</h2><p>Submitted letters remain linked to this partner and their projects.</p></div></div>
@forelse($letters as $letter)
<a class="list-row" href="{{ route('records.show', ['letters', $letter->id]) }}"><span><strong>{{ $letter->title }}</strong><small>{{ $letter->project?->title }} · {{ $letter->created_at?->format('M d, Y') }}</small>@if($letter->data['delivered_on'] ?? null)<small>Hard copy delivered {{ $letter->data['delivered_on'] }}@if($letter->data['delivery_notes'] ?? null) · {{ $letter->data['delivery_notes'] }}@endif</small>@endif</span><span class="badge">{{ $letter->status }}</span></a>
@empty<p class="panel-empty">No external LOIs linked yet.</p>@endforelse
@include('chapter.partials.pagination', ['items' => $letters, 'paginationLabel' => 'External LOI history pages'])</section>
<section class="panel form-panel" id="partner-agreements"><div class="panel-heading"><div><h2>Partnership agreements</h2><p>Terms, approval, and signed documents for this partner.</p></div>@if($canPrepareAgreement)<a class="btn secondary" href="{{ route('agreements.create', $partner) }}">Prepare agreement</a>@endif</div>
@forelse($agreements as $agreement)<a class="list-row" href="{{ route('agreements.show', $agreement) }}"><span><strong>{{ $agreement->title }}</strong><small>{{ $agreement->project?->title }}</small></span><span class="badge">{{ $agreement->status }}</span></a>@empty<p class="panel-empty">No agreement recorded yet.</p>@endforelse
@include('chapter.partials.pagination', ['items' => $agreements, 'paginationLabel' => 'Partnership agreement pages'])</section>
<section class="panel form-panel" id="partner-activities"><div class="panel-heading"><div><h2>Contact history</h2><p>Meetings, calls, delivery, agreements, and follow-up.</p></div></div>
@if(auth()->user()->role === 'admin')<details class="record-detail"><summary>Add an interaction</summary><form class="form-grid" method="POST" action="{{ route('partners.activities.store', $partner) }}">@csrf
<x-field name="occurred_on" label="Date" type="date" :value="now()->format('Y-m-d')" required/><x-field name="type" label="Type" type="select" :options="array_combine(['Meeting','Call','Email','Delivery','Agreement','Follow-up','Other'], ['Meeting','Call','Email','Delivery','Agreement','Follow-up','Other'])" required/><x-field name="title" label="What happened" required/><x-field name="project_id" label="Related project" type="select" :options="[''=>'None'] + $projects->pluck('title','id')->all()"/><div class="full"><x-field name="notes" label="Notes / next action" type="textarea"/></div><div class="full"><button class="btn primary">Add to history</button></div>
</form></details>@endif
@forelse($activities as $activity)<div class="list-row"><span><strong>{{ $activity->title }}</strong><small>{{ $activity->type }} · {{ $activity->occurred_on->format('M d, Y') }}@if($activity->project) · {{ $activity->project->title }}@endif</small><small>{{ $activity->notes }}</small></span></div>@empty<p class="panel-empty">No interactions recorded yet.</p>@endforelse
@include('chapter.partials.pagination', ['items' => $activities, 'paginationLabel' => 'Contact history pages'])
</section>
@endsection
