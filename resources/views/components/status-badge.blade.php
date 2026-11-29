@props(['status'])

@php
    $color = \App\Support\StatusPresenter::color($status);
    $label = \App\Support\StatusPresenter::label($status);
@endphp

<span {{ $attributes->class(['ui-status-badge', 'ui-status-badge--'.$color]) }}>{{ $label }}</span>
