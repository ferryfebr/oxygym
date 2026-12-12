@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Navigasi halaman">
        <span class="pagination__info">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
        </span>

        @if ($paginator->onFirstPage())
            <span class="btn btn--ghost" aria-disabled="true">Sebelumnya</span>
        @else
            <a class="btn btn--ghost" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
        @endif

        @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
            <a class="btn {{ $page === $paginator->currentPage() ? 'btn--secondary' : 'btn--ghost' }}"
                href="{{ $url }}">{{ $page }}</a>
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="btn btn--ghost" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
        @else
            <span class="btn btn--ghost" aria-disabled="true">Berikutnya</span>
        @endif
    </nav>
@endif
