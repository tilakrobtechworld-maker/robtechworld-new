@if ($paginator->hasPages())
  <nav class="pagination" aria-label="Pagination">
    @if ($paginator->onFirstPage())
      <span>&laquo; Previous</span>
    @else
      <a href="{{ $paginator->previousPageUrl() }}" rel="prev">&laquo; Previous</a>
    @endif

    @foreach (range(1, $paginator->lastPage()) as $page)
      @if ($page === $paginator->currentPage())
        <span class="current">{{ $page }}</span>
      @else
        <a href="{{ $paginator->url($page) }}">{{ $page }}</a>
      @endif
    @endforeach

    @if ($paginator->hasMorePages())
      <a href="{{ $paginator->nextPageUrl() }}" rel="next">Next &raquo;</a>
    @else
      <span>Next &raquo;</span>
    @endif
  </nav>
@endif
