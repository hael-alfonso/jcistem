@php
    $previewTracker = \App\Support\ProjectFlow::tracker($project, (int) $project->completed_tasks_count, (int) $project->tasks_count);
    $previewProgress = \App\Support\ProjectProgress::summarize($project, (int) $project->completed_tasks_count, (int) $project->tasks_count);
    $previewNext = \App\Support\ProjectFlow::next($project);
    $previewFunded = in_array($project->status, \App\Models\Project::APPROVED, true);
    $previewCanReadPlan = \App\Services\ChapterService::canViewProjectFiles($project, auth()->user());
    $previewObjective = $previewCanReadPlan && $project->proposal_submission_method !== 'upload'
        ? ($project->proposal['objectives'] ?? null)
        : null;
    $previewObjective ??= $previewCanReadPlan && $project->concept_submission_method !== 'upload'
        ? ($project->concept['objective'] ?? null)
        : null;
    $previewBeneficiaries = $previewCanReadPlan && $project->proposal_submission_method !== 'upload'
        ? ($project->proposal['beneficiaries'] ?? null)
        : null;
    $previewBeneficiaries ??= $previewCanReadPlan && $project->concept_submission_method !== 'upload'
        ? ($project->concept['beneficiaries'] ?? null)
        : null;
    $previewClosed = in_array($project->status, ['Completed', 'Archived', 'Cancelled', 'Declined', 'Not Approved'], true);
@endphp
<dialog class="project-preview-dialog project-detail-dialog" id="project-preview-{{ $project->id }}" aria-labelledby="project-preview-title-{{ $project->id }}">
    <div class="project-preview-content">
        <header>
            <span class="eyebrow">{{ $project->reference ?? 'Project #'.$project->id }} · PROJECT DETAILS</span>
            <button type="button" class="project-preview-close" data-preview-close aria-label="Close project details"><x-icon name="close" /></button>
        </header>
        <div class="project-detail-heading">
            <div><h2 id="project-preview-title-{{ $project->id }}">{{ $project->title }}</h2><p>{{ $project->area ?: 'Area of opportunity not set' }}</p></div>
            <span class="badge project-status status-{{ $project->status_tone }}">{{ \App\Support\ProjectFlow::statusLabel($project) }}</span>
        </div>

        <div class="project-detail-overview">
            <section class="project-detail-summary" aria-label="Project summary">
                <h3>At a glance</h3>
                <dl class="project-preview-facts">
                    <div><dt>Project Chair</dt><dd>{{ $project->chair?->name ?? 'Not assigned' }}</dd></div>
                    <div><dt>Proposed by</dt><dd>{{ $project->owner?->name ?? 'Unknown' }}</dd></div>
                    <div><dt>Schedule</dt><dd>{{ $project->starts_on?->format('M d, Y') ?? 'Not set' }} – {{ $project->ends_on?->format('M d, Y') ?? 'Not set' }}</dd></div>
                    <div><dt>Venue</dt><dd>{{ $project->venue ?: 'Not set' }}</dd></div>
                    <div><dt>{{ $previewFunded ? 'Allocated budget' : 'Proposed budget' }}</dt><dd>PHP {{ number_format($previewFunded ? ($project->allocated_amount ?? 0) : $project->proposed_budget, 2) }}</dd></div>
                    <div><dt>Last updated</dt><dd>{{ $project->updated_at?->format('M d, Y') ?? 'Not set' }}</dd></div>
                </dl>
            </section>
            <section class="project-detail-plan" aria-label="Project plan">
                <h3>Project plan</h3>
                @if($previewObjective)<div><strong>Objective</strong><p class="preserve-lines">{{ $previewObjective }}</p></div>@endif
                @if($previewBeneficiaries)<div><strong>Who it serves</strong><p class="preserve-lines">{{ $previewBeneficiaries }}</p></div>@endif
                @if(!$previewObjective && !$previewBeneficiaries)<p class="project-detail-empty">{{ $previewCanReadPlan ? 'The plan is available in the project workspace or its uploaded proposal.' : 'The submitted plan is available to the project team and reviewers.' }}</p>@endif
            </section>
        </div>

        <section class="project-detail-progress" aria-label="Project progress">
            <div class="project-detail-section-heading"><h3>Progress</h3><strong>{{ $previewProgress['percent'] }}%</strong></div>
            <div class="project-work-progress-track"><progress max="100" value="{{ $previewProgress['percent'] }}" aria-label="{{ $project->title }}: {{ $previewProgress['percent'] }} percent overall project progress"></progress>@if($previewProgress['elapsed'] !== null && $previewProgress['elapsed'] > 0)<span class="project-work-progress-marker" style="left: {{ min(100, max(0, $previewProgress['elapsed'])) }}%" aria-hidden="true"></span>@endif</div>
            <p>{{ $project->completed_tasks_count }} of {{ $project->tasks_count }} tasks complete · {{ $previewProgress['pace'] }}</p>
        </section>

        <section class="project-tracker project-detail-tracker" aria-labelledby="project-preview-tracker-title-{{ $project->id }}">
            <div class="project-journey-heading"><div><h3 id="project-preview-tracker-title-{{ $project->id }}">Project tracker</h3><small>From idea to completion</small></div><small>{{ $previewTracker['position'] }}</small></div>
            @include('chapter.partials.project-stage-list', ['tracker' => $previewTracker])
        </section>
        @unless($previewClosed)
            <section class="project-detail-next" aria-label="Next project step"><span>Next step</span><strong>{{ $previewNext['title'] }}</strong><p>{{ $previewNext['detail'] }}</p></section>
        @endunless
        <div class="project-preview-actions"><button class="btn secondary" type="button" data-preview-close>Close</button><a class="btn primary" href="{{ route('projects.show', $project) }}">{{ $previewClosed ? 'Open project record' : 'Open project workspace' }} <x-icon name="arrow" /></a></div>
    </div>
</dialog>
