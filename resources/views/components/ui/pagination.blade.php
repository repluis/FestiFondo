@props([
    'paginator',
])

@if ($paginator->hasPages())
<nav aria-label="Paginación" {{ $attributes->merge(['class' => 'ff-pagination']) }}>

    <span class="ff-pagination-summary">
        Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
    </span>

    <div class="ff-pagination-links">

        @if ($paginator->onFirstPage())
            <span class="ff-pagination-item ff-pagination-item--disabled" aria-disabled="true">&lsaquo;</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="ff-pagination-item" aria-label="Anterior">
                &lsaquo;
            </a>
        @endif

        @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
            @if ($page == $paginator->currentPage())
                <span class="ff-pagination-item ff-pagination-item--active" aria-current="page">
                    {{ $page }}
                </span>
            @else
                <a href="{{ $url }}" class="ff-pagination-item">
                    {{ $page }}
                </a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="ff-pagination-item" aria-label="Siguiente">
                &rsaquo;
            </a>
        @else
            <span class="ff-pagination-item ff-pagination-item--disabled" aria-disabled="true">&rsaquo;</span>
        @endif

    </div>

</nav>
@endif
