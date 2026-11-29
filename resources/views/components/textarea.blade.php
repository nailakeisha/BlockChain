@props(['name', 'label', 'value' => null, 'help' => null])

@php($fieldId = $attributes->get('id', str_replace(['.', '[', ']'], '_', $name)))

<div class="ui-field">
    <label for="{{ $fieldId }}">{{ $label }}</label>
    <textarea id="{{ $fieldId }}" name="{{ $name }}" aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" {{ $attributes->except('id')->class(['ui-control']) }}>{{ old($name, $value) }}</textarea>
    @if ($help)<small class="ui-field-help">{{ $help }}</small>@endif
    @error($name)<small class="ui-field-error">{{ $message }}</small>@enderror
</div>
