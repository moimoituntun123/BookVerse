@if ($page->hasPages())
    <nav class="inline-actions staff-pagination" aria-label="{{ $paginationLabel }}">
        @if ($page->previousPageUrl())
            <a class="btn sm" href="{{ $page->previousPageUrl() }}" rel="prev">Trang trước</a>
        @endif
        @if ($page->nextPageUrl())
            <a class="btn sm" href="{{ $page->nextPageUrl() }}" rel="next">Trang sau</a>
        @endif
    </nav>
@endif
