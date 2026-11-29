@props(['items' => []])

<nav {{ $attributes->class(['ui-breadcrumb']) }} aria-label="Navigasi lokasi">
    <ol>
        @foreach ($items as $item)
            <li>
                @if (! $loop->last && ! empty($item['url']))
                    <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                @else
                    <span @if ($loop->last) aria-current="page" @endif>{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
