@props(['paginator', 'label' => 'item'])

@if ($paginator->hasPages())
    <nav {{ $attributes->class(['ui-pagination']) }} aria-label="Navigasi halaman">
        <span>Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $label }}</span>
        {{ $paginator->links() }}
    </nav>
@endif
