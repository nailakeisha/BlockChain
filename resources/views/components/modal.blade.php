@props(['id', 'title', 'description' => null])

<dialog id="{{ $id }}" class="ui-modal" aria-labelledby="{{ $id }}-title">
    <div class="ui-modal-header">
        <div>
            <h2 id="{{ $id }}-title">{{ $title }}</h2>
            @if ($description)<p>{{ $description }}</p>@endif
        </div>
        <x-button class="ui-modal-close" variant="ghost" size="sm" type="button" data-modal-close aria-label="{{ __('pages.modal.close') }}">×</x-button>
    </div>
    <div class="ui-modal-content">{{ $slot }}</div>
</dialog>
