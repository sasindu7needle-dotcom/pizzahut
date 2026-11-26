{{-- Compact dark pagination: <x-…>{{ $items->links('admin.partials.pagination') }} --}}
@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 pt-4 text-sm text-zinc-400" aria-label="Pagination">
        <span>Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ number_format($paginator->total()) }}</span>
        <span class="flex gap-2">
            @if ($paginator->onFirstPage())
                <span class="admin-btn-ghost admin-btn-sm opacity-40" aria-disabled="true">← Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="admin-btn-ghost admin-btn-sm">← Previous</a>
            @endif
            <span class="self-center px-1">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="admin-btn-ghost admin-btn-sm">Next →</a>
            @else
                <span class="admin-btn-ghost admin-btn-sm opacity-40" aria-disabled="true">Next →</span>
            @endif
        </span>
    </nav>
@endif
