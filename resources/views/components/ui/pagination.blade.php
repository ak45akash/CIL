@props(['paginator'])
@if ($paginator->hasPages())
    <nav aria-label="Pagination" {{ $attributes->class('flex items-center justify-between gap-4 border-t border-line pt-6 text-sm') }}>
        @if ($paginator->onFirstPage())
            <span class="text-muted/60" aria-disabled="true">← Newer</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="link">← Newer</a>
        @endif
        <span class="text-muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="link">Older →</a>
        @else
            <span class="text-muted/60" aria-disabled="true">Older →</span>
        @endif
    </nav>
@endif
