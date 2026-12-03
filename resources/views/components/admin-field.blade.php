@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null])
<div {{ $attributes->only('class') }}>
    <label class="label" for="{{ $name }}">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" {{ $attributes->except('class') }} @class(['input', 'border-danger' => $errors->has($name)])>
    @error($name)<p class="field-error">{{ $message }}</p>@elseif ($hint)<p class="mt-1.5 text-xs text-ink-3">{{ $hint }}</p>@enderror
</div>
