@props([
    'size' => 'md',
])

<img
    src="{{ asset('logo-sepakat.svg') }}"
    alt="SEPAKAT"
    aria-hidden="true"
    {{ $attributes->class(['app-logo', 'app-logo--'.$size]) }}
>
