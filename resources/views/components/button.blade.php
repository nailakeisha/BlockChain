@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'loading' => false,
])

@php
    $variants = [
        'primary' => 'ui-button--primary',
        'secondary' => 'ui-button--secondary',
        'danger' => 'ui-button--danger',
        'success' => 'ui-button--success',
        'ghost' => 'ui-button--ghost',
    ];
    $sizes = ['sm', 'md', 'lg'];
    $variantClass = $variants[$variant] ?? $variants['primary'];
    $sizeClass = in_array($size, $sizes, true) ? $size : 'md';
    $classes = 'ui-button ui-button--'.$sizeClass.' '.$variantClass;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($loading)<span class="ui-button-spinner" aria-hidden="true"></span>@endif
        <span class="ui-button-label">{{ $slot }}</span>
    </a>
@else
    <button
        type="{{ $type }}"
        @if ($loading) aria-busy="true" disabled @endif
        @if ($type === 'submit') data-loading-button @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        <span class="ui-button-spinner" aria-hidden="true"></span>
        <span class="ui-button-label">{{ $slot }}</span>
    </button>
@endif
