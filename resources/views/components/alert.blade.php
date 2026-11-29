
@props(['type' => 'info', 'title' => null])

@php
    $types = ['success', 'warning', 'danger', 'info'];
    $alertType = in_array($type, $types, true) ? $type : 'info';
@endphp

<div {{ $attributes->except('role')->class(['ui-alert', 'ui-alert--'.$alertType]) }} role="{{ $attributes->get('role', $alertType === 'danger' ? 'alert' : 'status') }}">
    @if ($title)<strong class="ui-alert-title">{{ $title }}</strong>@endif
    <div class="ui-alert-content">{{ $slot }}</div>
</div>
