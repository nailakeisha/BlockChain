@props(['title', 'description' => null])

<div {{ $attributes->class(['ui-empty-state']) }}>
    <h2>{{ $title }}</h2>
    @if ($description)<p>{{ $description }}</p>@endif
    @isset($action)<div class="ui-empty-state-action">{{ $action }}</div>@endisset
</div>
