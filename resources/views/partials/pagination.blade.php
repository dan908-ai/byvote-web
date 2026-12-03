@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 text-sm" aria-label="Halaman">
        <p class="text-ink-3">Hal. {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</p>
        <div class="flex gap-2">
            @if ($paginator->onFirstPage())
                <span class="btn btn-outline btn-sm opacity-40" aria-disabled="true"><x-icon name="chevron-left" size="14" />Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-outline btn-sm" rel="prev"><x-icon name="chevron-left" size="14" />Sebelumnya</a>
            @endif
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-outline btn-sm" rel="next">Berikutnya</a>
            @else
                <span class="btn btn-outline btn-sm opacity-40" aria-disabled="true">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif
