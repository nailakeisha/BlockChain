@props(['id', 'title', 'description' => null])

<dialog id="{{ $id }}" class="ui-modal" aria-labelledby="{{ $id }}-title">
    <div class="ui-modal-header">
        <div>
            <h2 id="{{ $id }}-title">{{ $title }}</h2>
            @if ($description)<p>{{ $description }}</p>@endif
        </div>
        <button class="ui-modal-close" type="button" data-modal-close aria-label="{{ __('pages.modal.close') }}">×</button>
    </div>
    <div class="ui-modal-content">{{ $slot }}</div>
</dialog>
