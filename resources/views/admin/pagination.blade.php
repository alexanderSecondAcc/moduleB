{{-- Простая пагинация: номера страниц --}}
@if ($paginator->lastPage() > 1)
<div class="pagination">
    @for ($page = 1; $page <= $paginator->lastPage(); $page++)
        @if ($page === $paginator->currentPage())
            <span class="active">{{ $page }}</span>
        @else
            <a href="{{ $paginator->url($page) }}">{{ $page }}</a>
        @endif
    @endfor
</div>
@endif
