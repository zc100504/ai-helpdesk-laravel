{{-- Prev / page x of y / next for staff lists. Usage: @include('partials.staff-pager', ['paginator' => $tickets]) --}}
@if ($paginator->hasPages())
    @php $pagerBtn = 'inline-flex h-9 items-center gap-1 rounded-full border border-line bg-surface px-4 text-[13px] font-semibold text-ink transition-colors hover:border-gray-300 dark:hover:border-white/25 hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2A6B4B]'; @endphp
    <nav aria-label="Halaman" class="mt-5 flex items-center justify-between gap-3">
        @if ($paginator->onFirstPage())
            <span class="{{ $pagerBtn }} pointer-events-none opacity-40">@include('partials.icon', ['name' => 'chevron-left', 'size' => 15]) Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $pagerBtn }}">@include('partials.icon', ['name' => 'chevron-left', 'size' => 15]) Sebelumnya</a>
        @endif
        <span class="text-[13px] text-muted">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $pagerBtn }}">Berikutnya @include('partials.icon', ['name' => 'chevron-right', 'size' => 15])</a>
        @else
            <span class="{{ $pagerBtn }} pointer-events-none opacity-40">Berikutnya @include('partials.icon', ['name' => 'chevron-right', 'size' => 15])</span>
        @endif
    </nav>
@endif
