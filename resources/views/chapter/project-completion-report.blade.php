@extends('layouts.chapter')
@section('title', 'JCI project completion summary · '.$project->title)
@section('content')
@php
    $reportData = $completion?->data ?? [];
    $allocated = (float) ($project->allocated_total ?? 0);
    $spent = (float) ($project->spent_total ?? 0);
    $generatedAt = now();
    $reportSections = collect(\App\Support\ChapterForms::REPORT_SECTIONS)
        ->map(fn ($keys) => collect($keys)->filter(fn ($key) => is_scalar($reportData[$key] ?? null) && filled($reportData[$key]))->all())
        ->filter(fn ($keys) => count($keys))->all();
    $reportFieldLengths = collect($reportSections)->flatten()->map(fn ($key) => mb_strlen((string) $reportData[$key]));
    $briefNarrative = $reportFieldLengths->isNotEmpty()
        && $reportFieldLengths->sum() <= 700
        && $reportFieldLengths->max() <= 150;
@endphp
<div class="page-heading no-print">
    <div><a class="back-link" href="{{ route('projects.show', $project) }}"><x-icon name="arrowLeft" /> Back to project</a><div class="eyebrow">JCI CARMONA</div><h1>Project completion summary</h1><p>{{ $project->title }}</p></div>
    <div class="project-report-print-action"><button class="btn primary" type="button" data-print><x-icon name="print" /> Print / save PDF</button><small>For a clean PDF, turn off browser headers and footers in print settings.</small></div>
</div>
<article class="panel printable-document project-document report-document project-completion-report {{ $briefNarrative ? 'is-brief' : '' }}">
    <header class="project-completion-letterhead">
        <div class="project-completion-brand"><img src="{{ asset('assets/images/brand/logo.png') }}" alt="JCI Carmona logo" width="72" height="72"><div><strong>JCI Carmona</strong><span>JCI Philippines · Carmona City, Cavite</span></div></div>
        <div class="project-completion-document-id"><span>Project reference</span><strong>{{ $project->reference ?? 'Project #'.$project->id }}</strong></div>
    </header>

    <div class="project-completion-heading">
        <p class="document-overline">JCI CARMONA · PROJECT COMPLETION SUMMARY</p>
        <h1 class="report-title">{{ $project->title }}</h1>
        <p>{{ $project->area ?: 'JCI Carmona project' }} <span aria-hidden="true">·</span> {{ $project->completed_at ? 'Completed '.$project->completed_at->format('F j, Y') : 'Completion date not recorded' }}</p>
    </div>

    <section class="project-completion-section" aria-labelledby="completion-details-title">
        <h2 id="completion-details-title"><span>01</span> Project profile</h2>
        <dl class="project-completion-facts">
            <div><dt>Project chair</dt><dd>{{ $project->chair?->name ?? 'Not recorded' }}</dd></div>
            <div><dt>JCI area</dt><dd>{{ $project->area ?: 'Not recorded' }}</dd></div>
            <div><dt>Venue</dt><dd>{{ $project->venue ?: 'Not recorded' }}</dd></div>
            <div><dt>Project dates</dt><dd>{{ $project->starts_on?->format('F j, Y') ?? 'Not recorded' }}@if($project->ends_on) to {{ $project->ends_on->format('F j, Y') }}@endif</dd></div>
        </dl>
    </section>

    <section class="project-completion-section" aria-labelledby="completion-results-title">
        <h2 id="completion-results-title"><span>02</span> Project implementation and impact</h2>
        @if($reportSections)
            <div class="project-completion-narrative">
                @foreach($reportSections as $heading => $keys)
                    <div class="project-completion-narrative-group"><h3>{{ $heading }}</h3>
                    @foreach($keys as $key)<div><h4>{{ \App\Support\ChapterForms::REPORT[$key] }}</h4><p class="preserve-lines">{{ $reportData[$key] }}</p></div>@endforeach
                    </div>
                @endforeach
            </div>
        @elseif($completion && ($reportData['submission_method'] ?? null) === 'upload')
            <div class="project-completion-empty"><strong>Reviewed report filed separately</strong><p>The complete project narrative is contained in the original Project Completion Report submitted to JCI Carmona.</p></div>
        @else
            <div class="project-completion-empty"><strong>Project results</strong><p>A reviewed Project Completion Report is not on file. Results and community impact cannot be stated in this summary.</p></div>
        @endif
        @if($completion)<p class="project-completion-source">Project Completion Report reviewed by JCI Carmona{{ $completion->reviewed_at ? ' on '.$completion->reviewed_at->format('F j, Y') : '' }}.</p>@endif
    </section>

    <section class="project-completion-section" aria-labelledby="completion-finance-title">
        <h2 id="completion-finance-title"><span>03</span> Project financial summary</h2>
        <table class="project-completion-finances"><tbody>
            <tr><th scope="row">Approved project allocation</th><td>PHP {{ number_format($allocated, 2) }}</td></tr>
            <tr><th scope="row">Recorded project expenses</th><td>PHP {{ number_format($spent, 2) }}</td></tr>
            <tr class="project-completion-balance"><th scope="row">Allocation balance</th><td>PHP {{ number_format($allocated - $spent, 2) }}</td></tr>
        </tbody></table>
        <p class="document-note">Amounts are based on JCI Carmona's recorded project allocation and posted expenses as of {{ $generatedAt->format('F j, Y') }}.</p>
    </section>

    <footer class="project-completion-footer"><span>JCI Carmona · Project completion summary</span><span>Prepared {{ $generatedAt->format('F j, Y') }}</span></footer>
</article>
@endsection
