<article class="card">
  @if($bundle->currentTag())<span class="tag">{{ $bundle->currentTag() }}</span>@endif
  <h3><a href="{{ route('bundle', $bundle->slug) }}">{{ $bundle->name }}</a></h3>
  <p class="muted">{{ $bundle->contents }}</p>
  <div class="row">
    @include('partials.price')
    @if($bundle->available)
      <a class="btn" href="{{ route('order', $bundle->slug) }}">Pesan via WA</a>
    @else
      <span class="small muted">Sedang tidak tersedia</span>
    @endif
  </div>
</article>
