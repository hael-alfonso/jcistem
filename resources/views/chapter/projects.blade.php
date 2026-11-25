@extends('layouts.chapter')
@section('title', $projectFolder['title'])
@section('content')
@php
    $statusFilters = [
        'review' => 'In Review',
        'approved' => 'Approved',
        'ongoing' => 'Ongoing',
        'launching' => 'Launching (happening now)',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];
    $selectedFilter = request('filter', '');
    $specialFilter = $projectFolder['key'] === 'active' && $selectedFilter !== '' && !array_key_exists($selectedFilter, $statusFilters);
    $hasDateFilters = request()->filled('from') || request()->filled('to');
    $isArchive = in_array($projectFolder['key'], ['archived', 'cancelled'], true);
    $archiveQuery = request()->except(['archive', 'page']);
    $completedArchiveQuery = array_merge($archiveQuery, ['archive' => 'completed']);
    $cancelledArchiveQuery = array_merge($archiveQuery, ['archive' => 'cancelled']);
    $notificationTargets = \App\Support\NotificationIndicators::for(auth()->user());
@endphp
<div class="page-heading collection-heading">
    <div><div class="eyebrow">{{ $projectFolder['eyebrow'] }}</div><h1>{{ $projectFolder['title'] }}</h1><p>{{ $projectFolder['description'] }}</p></div>
    <div class="heading-actions">@if(auth()->user()->role === 'admin')<a class="btn secondary" href="{{ route($projectFolder['route'], array_merge($projectFolder['routeParams'], request()->query(), ['print' => 1])) }}"><x-icon name="print"/> Print project report</a>@endif<a class="btn primary" href="{{ route('projects.create') }}"><x-icon name="plus"/> Create Project</a></div>
</div>
<nav class="project-folder-nav" aria-label="Project folders">
    <a href="{{ route('projects') }}" @if(request()->routeIs('projects')) aria-current="page" @endif><x-icon name="briefcase" /><span><strong>All Projects</strong><small>Submitted and closed records</small></span><b>{{ $projectFolderCounts['active'] }}</b></a>
    <a href="{{ route('projects.completed') }}" @if(request()->routeIs('projects.completed')) aria-current="page" @endif><x-icon name="check" /><span><strong>Completed</strong><small>Awaiting 7-day archive</small></span><b>{{ $projectFolderCounts['completed'] }}</b></a>
    <a href="{{ route('projects.archived') }}" @if($isArchive) aria-current="page" @endif><x-icon name="archive" /><span><strong>Archive</strong><small>Completed and cancelled records</small></span><b>{{ $projectFolderCounts['archived'] + $projectFolderCounts['cancelled'] }}</b></a>
    @if(auth()->user()->role === 'admin')<a href="{{ route('projects.removed') }}" @if(request()->routeIs('projects.removed')) aria-current="page" @endif><x-icon name="trash" /><span><strong>Deleted Projects</strong><small>Restorable records</small></span><b>{{ $projectFolderCounts['removed'] }}</b></a>@endif
</nav>
@if(in_array($projectFolder['key'], ['completed', 'archived'], true))
<div class="notice project-library-note"><x-icon name="archive" /><span><strong>Chapter project records.</strong> Members can open completed plans for reference and use <em>Reuse as new concept</em> to start a fresh draft.</span></div>
@endif
@if($projectFolder['key'] === 'active' && request('filter') === 'review')
<div class="notice">{{ match(auth()->user()->role) {
    'admin' => 'Drafts are visible here for context. Review submitted concepts, record Board decisions with signed evidence, and follow completion reports.',
    'treasurer' => 'Drafts are visible here for context. Review submitted budgets independently, then verify liquidations.',
    default => 'Drafts are visible here for context. Read submitted full proposals before the Board meeting; Admin records the official decision.'
} }}</div>
@endif
<div class="project-collection-controls">
    @if($isArchive)
    <nav class="project-folder-nav project-archive-tabs" aria-label="Archive sections">
        <a href="{{ route('projects.archived', $completedArchiveQuery) }}" @if($projectFolder['key'] === 'archived') aria-current="page" @endif><x-icon name="check" /><span><strong>Completed</strong><small>Finished project records</small></span><b>{{ $projectFolderCounts['archived'] }}</b></a>
        <a href="{{ route('projects.archived', $cancelledArchiveQuery) }}" @if($projectFolder['key'] === 'cancelled') aria-current="page" @endif><x-icon name="folder" /><span><strong>Cancelled &amp; Closed</strong><small>Cancelled, declined, and not approved</small></span><b>{{ $projectFolderCounts['cancelled'] }}</b></a>
    </nav>
    @endif
    <nav class="project-sort-tabs" aria-label="Sort projects">
        @foreach(['newest' => 'Newest first', 'oldest' => 'Oldest first', 'title' => 'Title A-Z'] as $sortValue => $sortLabel)
            @php $sortQuery = request()->except(['sort', 'page']); if ($sortValue !== 'newest') $sortQuery['sort'] = $sortValue; @endphp
            <a href="{{ route($projectFolder['route'], array_merge($projectFolder['routeParams'], $sortQuery)) }}" @if(request('sort', 'newest') === $sortValue) aria-current="page" @endif>{{ $sortLabel }}</a>
        @endforeach
    </nav>
</div>
<form class="list-filters collection-toolbar" method="GET" action="{{ route($projectFolder['route']) }}">
    @if($isArchive)<input type="hidden" name="archive" value="{{ $projectFolder['routeParams']['archive'] }}">@endif
    <input type="hidden" name="sort" value="{{ request('sort', 'newest') }}">
    <label class="project-search-field">Find project<input name="q" value="{{ request('q') }}" placeholder="Title, reference, or Chair"></label>
    @if($projectFolder['key'] === 'active')
    <label class="project-status-select">Project status
        <select name="filter">
            <option value="">All statuses</option>
            @if($specialFilter)<option value="{{ $selectedFilter }}" selected>{{ $projectFolder['title'] }}</option>@endif
            @foreach($statusFilters as $value => $label)
                <option value="{{ $value }}" @selected($selectedFilter === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    @endif
    <label>Created from month<input type="month" name="from" value="{{ request('from') }}"></label>
    <label>Created to month<input type="month" name="to" value="{{ request('to') }}"></label>
    <div class="filter-actions"><button class="btn secondary" type="submit"><x-icon name="filter" /> Apply</button>
    @if(request()->filled('q') || request()->filled('filter') || request()->filled('from') || request()->filled('to') || request('sort', 'newest') !== 'newest')<a class="text-link" href="{{ route($projectFolder['route'], $projectFolder['routeParams']) }}"><x-icon name="close" /> Clear filters</a>@endif</div>
</form>
<div class="collection-results"><span>{{ number_format($projects->total()) }} {{ \Illuminate\Support\Str::plural('project', $projects->total()) }}</span><span>{{ match(request('sort', 'newest')) { 'oldest' => 'Oldest first', 'title' => 'Title A–Z', default => 'Newest first' } }}</span></div>
@if($projects->count())
<p class="project-table-hint">Scroll sideways to see all project details.</p>
<div class="project-table-wrap" role="region" aria-label="{{ $projectFolder['title'] }} table" tabindex="0">
<table class="project-table">
    <caption class="sr-only">{{ $projectFolder['title'] }} with project status, people, progress, budget, and actions</caption>
    <colgroup><col class="project-table-col-name"><col class="project-table-col-status"><col class="project-table-col-people"><col class="project-table-col-progress"><col class="project-table-col-budget"><col class="project-table-col-actions"></colgroup>
    <thead><tr><th scope="col">Project</th><th scope="col">Status</th><th scope="col">People</th><th scope="col">Progress</th><th scope="col">{{ $projectFolder['key'] === 'removed' ? 'Removed on' : 'Budget' }}</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    @foreach($projects as $project)
        @php
            $tone = $project->status_tone;
            $isFundedStage = in_array($project->status, \App\Models\Project::APPROVED, true);
            $workProgress = \App\Support\ProjectProgress::summarize($project, (int) $project->completed_tasks_count, (int) $project->tasks_count);
            $chair = $project->chair;
            $chairHasPhoto = $chair && ! $chair->trashed() && $chair->status === 'active' && ! empty($chair->profile['photo_path']);
        @endphp
        <tr class="status-{{ $tone }}">
            <th scope="row" class="project-table-name">
                @if(isset($notificationTargets['project_notices'][$project->id]))@include('chapter.partials.unread-indicator', ['notificationId' => $notificationTargets['project_notices'][$project->id], 'label' => 'Unread project update'])@endif
                <span class="project-reference">{{ $project->reference ?? 'Project #'.$project->id }}</span>
                <strong>@if($project->trashed()){{ $project->title }}@else<a href="{{ route('projects.show', $project) }}" data-project-preview="project-preview-{{ $project->id }}" aria-haspopup="dialog" aria-controls="project-preview-{{ $project->id }}">{{ $project->title }}</a>@endif</strong>
                <span class="project-table-subline">{{ $project->area }}</span>
                <span class="project-table-subline">@if($project->starts_on || $project->ends_on){{ $project->starts_on?->format('M d, Y') ?? 'Start not set' }} – {{ $project->ends_on?->format('M d, Y') ?? 'End not set' }}@else Schedule not set @endif</span>
            </th>
            <td><span class="badge project-status status-{{ $tone }}">{{ \App\Support\ProjectFlow::statusLabel($project) }}</span></td>
            <td><div class="project-table-people">
                    <span class="project-chair-avatar" aria-hidden="true">
                        @if($chair)
                            <span class="project-chair-initial">{{ strtoupper(mb_substr($chair->name, 0, 1)) }}</span>
                            @if($chairHasPhoto)<img src="{{ route('members.photo', $chair) }}?v={{ $chair->updated_at?->timestamp }}" width="34" height="34" alt="" loading="lazy" decoding="async">@endif
                        @else
                            <x-icon name="user" />
                        @endif
                    </span>
                    <span><strong>{{ $chair?->name ?? 'Not assigned' }}</strong><small>Chair · Created by {{ $project->owner?->name ?? 'Unknown' }}</small></span>
                </div></td>
            <td><div class="project-table-progress"><div><strong>{{ $workProgress['percent'] }}%</strong><span class="project-pace {{ in_array($workProgress['pace'], ['Behind pace', 'Past target date'], true) ? 'is-behind' : '' }}">{{ $workProgress['pace'] }}</span></div><progress value="{{ $workProgress['percent'] }}" max="100" aria-label="{{ $project->title }}: {{ $workProgress['percent'] }} percent overall project progress"></progress><small>{{ $project->completed_tasks_count }} of {{ $project->tasks_count }} tasks complete</small></div></td>
            @if($project->trashed())
                <td class="project-table-budget"><time datetime="{{ $project->deleted_at?->format('Y-m-d') }}">{{ $project->deleted_at?->format('M d, Y') }}</time></td>
                <td><div class="project-table-actions"><form method="POST" action="{{ route('projects.restore', $project->id) }}">@csrf<button class="project-table-action" type="submit" data-confirm="Restore this project to its original chapter collection?" aria-label="Restore project: {{ $project->title }}" title="Restore project"><x-icon name="refresh" /></button></form></div></td>
            @else
                <td class="project-table-budget"><strong>PHP {{ number_format($isFundedStage ? ($project->allocated_amount ?? 0) : $project->proposed_budget, 2) }}</strong><small>{{ $isFundedStage ? 'Allocated' : 'Proposed' }}</small></td>
                <td><div class="project-table-actions"><a class="project-table-action" href="{{ route('projects.show', $project) }}" data-project-preview="project-preview-{{ $project->id }}" aria-haspopup="dialog" aria-controls="project-preview-{{ $project->id }}" aria-label="View project details: {{ $project->title }}" title="View details"><x-icon name="eye" /></a><a class="project-table-action" href="{{ route('projects.show', $project) }}" aria-label="{{ request('filter') === 'review' ? 'Open project for review' : 'Manage project' }}: {{ $project->title }}" title="{{ request('filter') === 'review' ? 'Open for review' : 'Manage project' }}"><x-icon name="arrow" /></a>
                    @if(auth()->user()->role === 'admin' && $projectFolder['key'] === 'completed')
                        <form method="POST" action="{{ route('projects.archive', $project) }}">@csrf<button class="project-table-action" type="submit" data-confirm="Archive this completed project now? Its status will remain Completed." aria-label="Archive project: {{ $project->title }}" title="Archive now"><x-icon name="archive" /></button></form>
                    @endif
                    @if(auth()->user()->role === 'admin' && in_array($projectFolder['key'], ['archived', 'cancelled'], true))
                        <a class="project-table-action is-danger" href="{{ route('projects.show', $project) }}#project-remove-title" data-project-remove data-remove-url="{{ route('projects.delete', $project) }}" data-remove-title="{{ $project->title }}" aria-label="Remove project: {{ $project->title }}" aria-haspopup="dialog" aria-controls="project-remove-dialog" title="Remove project"><x-icon name="trash" /></a>
                    @endif
                </div></td>
            @endif
        </tr>
    @endforeach
    </tbody>
</table>
</div>
@else
        <div class="panel empty-state">
            <x-icon name="briefcase"/>
            @if(request('filter') === 'chairing' && !request()->filled('q'))
                <h2>No chair assignments yet</h2><p>The proposer becomes chair after Admin records the official BOD approval.</p>
            @elseif(request()->filled('q') || request()->filled('filter') || $hasDateFilters)
                <h2>No matching projects</h2><p>Try another title or filter.</p>
                <a class="btn secondary" href="{{ route($projectFolder['route'], $projectFolder['routeParams']) }}"><x-icon name="close" /> Clear filters</a>
            @elseif($projectFolder['key'] !== 'active')
                <h2>No {{ strtolower($projectFolder['title']) }}</h2>
                <p>This folder is ready when a project reaches this stage.</p>
            @else
                <h2>No projects here yet</h2>
                <p>Submitted projects will appear here for chapter monitoring. Your drafts remain in My Projects.</p>
                <a class="btn primary" href="{{ route('projects.create') }}"><x-icon name="plus" /> Create Project</a>
            @endif
        </div>
@endif
@foreach($projects as $project)
    @unless($project->trashed())
        @include('chapter.partials.project-list-detail', ['project' => $project])
    @endunless
@endforeach
@if(auth()->user()->role === 'admin' && in_array($projectFolder['key'], ['archived', 'cancelled'], true))
<dialog class="project-remove-dialog" id="project-remove-dialog" aria-labelledby="project-remove-dialog-title" aria-describedby="project-remove-dialog-description">
    <div class="project-remove-dialog-content">
        <header><span class="project-remove-dialog-icon"><x-icon name="trash" /></span><button type="button" class="project-preview-close" data-remove-close aria-label="Close removal dialog"><x-icon name="close" /></button></header>
        <h2 id="project-remove-dialog-title">Remove project</h2>
        <p id="project-remove-dialog-description"><strong data-remove-name></strong> will move to Deleted Projects. Its audit and finance records stay intact, and Admin can restore it.</p>
        <form method="POST" action="" data-remove-form>
            @csrf @method('DELETE')
            <div class="project-remove-dialog-actions"><button class="btn secondary" type="button" data-remove-close>Keep project</button><button class="btn danger" type="submit">Move to Deleted Projects</button></div>
        </form>
    </div>
</dialog>
@endif
@include('chapter.partials.pagination', ['items' => $projects])
@endsection
