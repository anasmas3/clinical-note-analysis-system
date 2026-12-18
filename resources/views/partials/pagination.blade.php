{{-- Previous / next pages for Laravel's paginator, in the prototype's style. Usage: {{ $items->links('partials.pagination') }} --}}
@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pages">
        @if ($paginator->onFirstPage())
            <span class="pagination-btn" aria-disabled="true" style="opacity: .5;">‹ Previous</span>
        @else
            <a class="pagination-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Previous</a>
        @endif

        <span class="pagination-info">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="pagination-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Next ›</a>
        @else
            <span class="pagination-btn" aria-disabled="true" style="opacity: .5;">Next ›</span>
        @endif
    </nav>
@endif
