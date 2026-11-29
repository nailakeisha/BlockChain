@props(['title' => null, 'description' => null])

<section {{ $attributes->class(['ui-card']) }}>
    @if ($title || $description)
        <header class="ui-card-header">
            @if ($title)<h2>{{ $title }}</h2>@endif
            @if ($description)<p>{{ $description }}</p>@endif
        </header>
    @endif
    <div class="ui-card-content">{{ $slot }}</div>
</section>
