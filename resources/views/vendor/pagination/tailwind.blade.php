@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 w-full py-1">
        
        {{-- Results Counter (Left on Desktop, Top on Mobile) --}}
        <div class="text-xs text-slate-500">
            @if ($paginator->firstItem())
                Showing <span class="font-bold text-slate-800">{{ $paginator->firstItem() }}</span>
                to <span class="font-bold text-slate-800">{{ $paginator->lastItem() }}</span>
                of <span class="font-bold text-slate-800">{{ $paginator->total() }}</span> results
            @else
                Showing <span class="font-bold text-slate-800">{{ $paginator->total() }}</span> results
            @endif
        </div>

        {{-- Mobile Controls (sm:hidden) --}}
        <div class="flex items-center justify-between sm:hidden gap-2 w-full">
            <div>
                {{-- On first page, hide Previous completely --}}
                @if (!$paginator->onFirstPage())
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                       class="inline-flex items-center px-3 py-1.5 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:text-blue-600 transition shadow-xs">
                        &larr; Previous
                    </a>
                @endif
            </div>

            <span class="text-xs font-semibold text-slate-600">
                Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
            </span>

            <div>
                {{-- On last page, hide Next completely --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                       class="inline-flex items-center px-3 py-1.5 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:text-blue-600 transition shadow-xs">
                        Next &rarr;
                    </a>
                @endif
            </div>
        </div>

        {{-- Desktop Controls (hidden sm:flex) --}}
        <div class="hidden sm:flex items-center space-x-1.5">

            {{-- Previous Page Button: Hidden completely on page 1 --}}
            @if (!$paginator->onFirstPage())
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="inline-flex items-center px-3 py-1.5 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:text-blue-600 hover:border-blue-300 transition shadow-xs mr-1"
                   aria-label="Previous Page">
                    <svg class="w-3.5 h-3.5 mr-1 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Previous
                </a>
            @endif

            {{-- Numbered Page Links --}}
            @foreach ($elements as $element)
                {{-- Separator ("...") --}}
                @if (is_string($element))
                    <span class="inline-flex items-center justify-center min-w-[32px] h-8 px-2 text-xs font-bold text-slate-400 bg-white border border-slate-200 rounded-xl cursor-default">
                        {{ $element }}
                    </span>
                @endif

                {{-- Array of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page"
                                  class="inline-flex items-center justify-center min-w-[32px] h-8 px-2.5 text-xs font-extrabold text-white bg-blue-600 border border-blue-600 rounded-xl shadow-xs">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}"
                               class="inline-flex items-center justify-center min-w-[32px] h-8 px-2.5 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:text-blue-600 hover:border-blue-300 transition shadow-xs"
                               aria-label="Go to page {{ $page }}">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Button: Hidden completely on the last page --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="inline-flex items-center px-3 py-1.5 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 hover:text-blue-600 hover:border-blue-300 transition shadow-xs ml-1"
                   aria-label="Next Page">
                    Next
                    <svg class="w-3.5 h-3.5 ml-1 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @endif

        </div>

    </nav>
@else
    {{-- When only 1 page exists --}}
    <div class="text-xs text-slate-500 py-1">
        Showing <span class="font-bold text-slate-800">{{ $paginator->total() }}</span> results (all on current page)
    </div>
@endif
