@props(['name', 'label', 'type' => 'text', 'value' => '', 'required' => false, 'hint' => null, 'wide' => false])
@php
    $id = $attributes->get('id', 'auth-'.$name);
    $describedBy = trim(implode(' ', array_filter([$attributes->get('aria-describedby'), $hint ? $id.'-hint' : null, $errors->has($name) ? $id.'-error' : null])));
    $controlAttributes = $attributes->except(['id', 'aria-describedby'])->merge($type === 'email'
        ? ['inputmode' => 'email', 'autocapitalize' => 'none', 'spellcheck' => 'false', 'autocomplete' => 'email'] : []);
    if ($describedBy !== '') $controlAttributes = $controlAttributes->merge(['aria-describedby' => $describedBy]);
    if ($errors->has($name)) $controlAttributes = $controlAttributes->except('aria-invalid')->merge(['aria-invalid' => 'true']);
@endphp
<div class="auth-field{{ $wide ? ' auth-field-wide' : '' }}">
    <label for="{{ $id }}">{{ $label }}@if($required)<span class="auth-required" aria-hidden="true"> *</span>@endif</label>
    <div class="auth-input-wrap">
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if(!in_array($type, ['password', 'file'], true)) value="{{ old($name, $value) }}" @endif @required($required) {{ $controlAttributes }}>
        @if($type === 'password')
            <button type="button" class="password-toggle" data-password-toggle aria-controls="{{ $id }}" aria-label="Show {{ strtolower($label) }}" title="Show {{ strtolower($label) }}" aria-pressed="false" data-field-label="{{ strtolower($label) }}" hidden><x-icon name="eye" class="toggle-show" /><x-icon name="eyeOff" class="toggle-hide" /></button>
        @endif
    </div>
    @if($hint)<p class="field-hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
    @error($name)<p class="field-error" id="{{ $id }}-error">{{ $message }}</p>@enderror
</div>
