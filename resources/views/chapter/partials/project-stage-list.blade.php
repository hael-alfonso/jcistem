<ol class="project-stage-list" aria-label="Project process">
    @foreach($tracker['steps'] as $stage)
        @php $stageLabel = match($stage['state']) { 'done' => 'Done', 'current' => 'Current', 'finished' => 'Finished', 'stopped' => 'Stopped', 'next' => 'Next', default => 'Later' }; @endphp
        <li class="is-{{ $stage['state'] }}">
            <div class="project-stage-content" @if($stage['state'] === 'current') aria-current="step" @endif>
                <span class="project-stage-number" aria-hidden="true">{{ $loop->iteration }}</span>
                <span class="project-stage-copy"><strong>{{ $stage['title'] }}</strong><small>{{ $stage['detail'] }}</small></span>
                <span class="project-stage-state">{{ $stageLabel }}</span>
            </div>
        </li>
    @endforeach
</ol>
