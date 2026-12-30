@props(['name','label','type'=>'text','value'=>'','options'=>[],'required'=>false,'multiple'=>false,'hint'=>null])
@php
$key = str_replace(['[',']'], ['.',''], $name);
$key = rtrim($key,'.');
$current = old($key,$value);
$id = $attributes->get('id', 'field-'.preg_replace('/[^a-zA-Z0-9_-]/','-',$name).'-'.uniqid());
$error = $errors->first($key) ?: ($multiple ? $errors->first($key.'.*') : null);
$describedBy = trim(implode(' ', array_filter([$attributes->get('aria-describedby'), $hint ? $id.'-hint' : null, $error ? $id.'-error' : null])));
$controlAttributes = $attributes->except(['id', 'aria-describedby'])->merge($type === 'email'
    ? ['inputmode' => 'email', 'autocapitalize' => 'none', 'spellcheck' => 'false', 'autocomplete' => 'email'] : []);
if ($describedBy !== '') $controlAttributes = $controlAttributes->merge(['aria-describedby' => $describedBy]);
if ($error) $controlAttributes = $controlAttributes->except('aria-invalid')->merge(['aria-invalid' => 'true']);
@endphp
<label class="field" for="{{ $id }}"><span class="field-label">{{ $label }} @if($required)<em aria-hidden="true">*</em>@endif</span>
@if($type==='textarea')
<textarea id="{{ $id }}" name="{{ $name }}" rows="4" @required($required) {{ $controlAttributes }}>{{ $current }}</textarea>
@elseif($type==='select')
<select id="{{ $id }}" name="{{ $name }}{{ $multiple ? '[]' : '' }}" @required($required) @if($multiple) multiple @endif {{ $controlAttributes }}>
@if(!$multiple)<option value="">Select {{ strtolower($label) }}</option>@endif
@foreach($options as $optionValue => $optionLabel)<option value="{{ $optionValue }}" @selected($multiple ? in_array($optionValue,(array)$current) : (string)$current===(string)$optionValue)>{{ $optionLabel }}</option>@endforeach
</select>
@else
<input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if(!in_array($type,['password','file'])) value="{{ $current }}" @endif @required($required) {{ $controlAttributes }}>
@endif
@if($hint)<small class="field-hint" id="{{ $id }}-hint">{{ $hint }}</small>@endif
@if($error)<small class="field-error" id="{{ $id }}-error">{{ $error }}</small>@endif
</label>

