@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman" class="flex items-center justify-between gap-4">
        {{-- Mobile previous / next --}}
        <div class="flex flex-1 items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true"
                    class="inline-flex min-h-[40px] items-center rounded-lg border border-line bg-white/70 px-3.5 py-2 text-small font-medium text-muted cursor-not-allowed">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                    class="inline-flex min-h-[40px] items-center rounded-lg border border-line bg-white px-3.5 py-2 text-small font-medium text-ink shadow-sm transition hover:border-primary/40 hover:text-primary">
                    Sebelumnya
                </a>
            @endif

            <span class="text-small text-muted">
                Hal. {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                    class="inline-flex min-h-[40px] items-center rounded-lg border border-line bg-white px-3.5 py-2 text-small font-medium text-ink shadow-sm transition hover:border-primary/40 hover:text-primary">
                    Berikutnya
                </a>
            @else
                <span aria-disabled="true"
                    class="inline-flex min-h-[40px] items-center rounded-lg border border-line bg-white/70 px-3.5 py-2 text-small font-medium text-muted cursor-not-allowed">
                    Berikutnya
                </span>
            @endif
        </div>

        {{-- Desktop summary + page links --}}
        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between sm:gap-4">
            <p class="text-small text-muted">
                Menampilkan
                @if ($paginator->firstItem())
                    <span class="font-semibold text-ink">{{ $paginator->firstItem() }}</span>
                    sampai
                    <span class="font-semibold text-ink">{{ $paginator->lastItem() }}</span>
                @else
                    <span class="font-semibold text-ink">{{ $paginator->count() }}</span>
                @endif
                dari
                <span class="font-semibold text-ink">{{ $paginator->total() }}</span>
                data
            </p>

            <div class="inline-flex items-center -space-x-px rounded-lg shadow-sm">
                {{-- Previous Page Link --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="Halaman sebelumnya"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-l-lg border border-line bg-white/70 text-muted/60 cursor-not-allowed">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-l-lg border border-line bg-white text-ink transition hover:bg-primary/5 hover:text-primary">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @endif

                {{-- Pagination Elements --}}
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-disabled="true"
                            class="inline-flex h-9 min-w-[2.25rem] items-center justify-center border border-line bg-white px-2.5 text-small text-muted cursor-default">
                            {{ $element }}
                        </span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page"
                                    class="relative z-10 inline-flex h-9 min-w-[2.25rem] items-center justify-center border border-primary bg-primary px-3 text-small font-semibold text-white cursor-default">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" aria-label="Ke halaman {{ $page }}"
                                    class="inline-flex h-9 min-w-[2.25rem] items-center justify-center border border-line bg-white px-3 text-small font-medium text-ink transition hover:bg-primary/5 hover:text-primary">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-r-lg border border-line bg-white text-ink transition hover:bg-primary/5 hover:text-primary">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @else
                    <span aria-disabled="true" aria-label="Halaman berikutnya"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-r-lg border border-line bg-white/70 text-muted/60 cursor-not-allowed">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
