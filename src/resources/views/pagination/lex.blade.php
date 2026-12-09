@if ($paginator->hasPages())
<nav class="pager" role="navigation">
  @if ($paginator->onFirstPage())<span class="muted">{{ __('Précédent') }}</span>@else<a href="{{ $paginator->previousPageUrl() }}">{{ __('Précédent') }}</a>@endif
  @foreach ($elements as $el)
    @if (is_string($el))<span>{{ $el }}</span>@endif
    @if (is_array($el))@foreach ($el as $page => $url)
      @if ($page == $paginator->currentPage())<span class="cur">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
    @endforeach @endif
  @endforeach
  @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}"><b>{{ __('Suivant') }}</b></a>@else<span class="muted">{{ __('Suivant') }}</span>@endif
</nav>
@endif
