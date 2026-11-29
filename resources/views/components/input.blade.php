@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null])

@php($fieldId = $attributes->get('id', str_replace(['.', '[', ']'], '_', $name)))

<div class="ui-field">
    <label for="{{ $fieldId }}">{{ $label }}</label>
    <input id="{{ $fieldId }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" {{ $attributes->except('id')->class(['ui-control']) }}>
    @if ($help)<small class="ui-field-help">{{ $help }}</small>@endif
    @error($name)<small class="ui-field-error">{{ $message }}</small>@enderror
</div>
