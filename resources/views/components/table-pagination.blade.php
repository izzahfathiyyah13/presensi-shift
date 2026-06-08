@props([
    'paginator',
    'showInfo' => true,
])

<div class="app-table-footer" data-table-footer-lock>
    <p class="text-sm text-slate-600">
        @if($showInfo)
            @if($paginator->total() > 0)
                Menampilkan <b>{{ $paginator->firstItem() }}-{{ $paginator->lastItem() }}</b> dari <b>{{ $paginator->total() }}</b> data
            @else
                Menampilkan <b>0</b> data
            @endif
        @endif
    </p>

    <div class="app-pagination">
        @if($paginator->onFirstPage())
            <span class="app-pagination-btn is-disabled">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="app-pagination-btn">Sebelumnya</a>
        @endif

        <span class="app-pagination-current">{{ $paginator->currentPage() }}</span>

        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="app-pagination-btn">Selanjutnya</a>
        @else
            <span class="app-pagination-btn is-disabled">Selanjutnya</span>
        @endif
    </div>
</div>
