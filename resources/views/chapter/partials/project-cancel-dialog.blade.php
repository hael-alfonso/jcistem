<dialog class="task-modal project-decision-dialog no-print" id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-title">
    <div class="task-modal-header">
        <div>
            <span class="eyebrow">PROJECT DECISION</span>
            <h2 id="{{ $dialogId }}-title">Cancel this project?</h2>
            <p>{{ $project->title }}</p>
        </div>
        <button class="task-modal-close" type="button" data-project-dialog-close aria-label="Close cancellation form"><x-icon name="close" /></button>
    </div>
    <form method="POST" action="{{ route('projects.transition', $project) }}">
        @csrf
        <input type="hidden" name="action" value="cancel">
        <input type="hidden" name="_project_dialog" value="{{ $dialogId }}">
        @if($returnToList ?? false)<input type="hidden" name="_cancel_list" value="1">@endif
        <div class="task-modal-body">
            @if(old('_project_dialog') === $dialogId && $errors->any())<div class="alert error" role="alert">{{ $errors->first() }}</div>@endif
            <p>Cancellation closes new project work. Earlier decisions, tasks, claims, and posted ledger records remain available. Pending claims still need a Treasurer decision.</p>
            <label class="field">
                <span>Reason for cancellation <em aria-hidden="true">*</em></span>
                <textarea name="comments" rows="4" minlength="15" maxlength="5000" required placeholder="Explain why this project cannot continue">{{ old('_project_dialog') === $dialogId ? old('comments') : '' }}</textarea>
            </label>
            <small class="hint">Give a specific reason (at least 15 characters). The owner can see it and request a review.</small>
        </div>
        <div class="task-modal-actions">
            <button class="btn secondary" type="button" data-project-dialog-close>Keep project</button>
            <button class="btn danger" type="submit">Confirm cancellation</button>
        </div>
    </form>
</dialog>
