@extends('layout')
@section('content')
@if($promos->isNotEmpty())
<section class="carousel" aria-roledescription="carousel" aria-label="Promo pilihan">
  <div class="slides">
    @foreach($promos as $p)
    <div class="slide">
      @if($p->key_visual)<button type="button" data-zoom="{{ brand_img($p->poster) }}" data-alt="{{ $p->poster_alt }}" aria-label="Lihat visual {{ $p->title }}"><img src="{{ brand_img($p->key_visual) }}" alt=""></button>@endif
      <div>
        <span class="tag">{{ $p->countdown() }}</span>
        <h3>{{ $p->title }}</h3>
        @if($p->savedAmount())<span class="save">Hemat {{ rupiah($p->savedAmount()) }}</span>@endif
        <span class="small muted" style="margin-top:auto">{{ $p->price_prefix }} @if($p->was_price)<s>{{ rupiah($p->was_price) }}</s>@endif</span>
        @if($p->price)<b>{{ rupiah($p->price) }}</b>@endif
        <a class="btn solid" href="{{ route('promo', $p->slug) }}">Lihat promo</a>
      </div>
    </div>
    @endforeach
  </div>
  <div class="arrows">
    <button type="button" class="btn" data-prev aria-label="Promo sebelumnya">&lsaquo;</button>
    <span class="small" data-count aria-live="polite">1 dari {{ $promos->count() }}</span>
    <button type="button" class="btn" data-next aria-label="Promo berikutnya">&rsaquo;</button>
  </div>
</section>
<dialog id="zoom" aria-label="Visual promo"><form method="dialog" style="text-align:right;margin-bottom:8px"><button class="btn">Tutup</button></form><img src="data:," alt=""></dialog>
@endif

@foreach($bundles as $b)
  <section class="block" data-resume="{{ $b->slug }}" hidden>
    <div class="card"><span class="small muted">Terakhir kamu lihat</span><h3>{{ $b->name }}</h3>@include('partials.price', ['bundle' => $b])<a class="btn" href="{{ route('bundle', $b->slug) }}">Lanjutkan dari situ</a></div>
  </section>
@endforeach

<div class="two">
  @if(config('brand.key') === 'amura' && config('brand.skin_quiz'))<a class="btn" href="{{ route('skin') }}">Pilih sesuai jenis kulit</a>@endif
  @if($hasRoutine)<a class="btn" href="{{ route('routine') }}">Cara pakai</a>@endif
  <a class="btn" href="{{ route('bundles') }}">Semua paket</a>
  <a class="btn" href="{{ route('promos') }}">Promo</a>
</div>
@if($showSkinCheck)
<section class="block">
  <a class="card skin-entry" href="{{ route('skin_check') }}">
    <h3>Cek kulit lewat 3 pertanyaan</h3>
    <p class="muted">Pilih jawaban yang paling mirip kondisimu. Hasilnya paket yang pas, lalu CS lanjut bantu di WhatsApp.</p>
    <span class="btn solid">Mulai cek kulit</span>
  </a>
</section>
@endif
@if($showBundles && $bundles->contains('draft', true))<p class="draft">Draft: paket dan nama masih menunggu QC.</p>@endif

@if($showBundles)
<section class="block" id="paket">
  <div>
    <h2>{{ $hasMetrics ? 'Paling sering dipesan ulang' : 'Paket bulan ini' }}</h2>
    @if($hasMetrics)<p class="small muted">Urutan dari data repeat order 30 hari terakhir.</p>@endif
  </div>
  <div class="list">
    @foreach($bundles as $bundle)
      @if($loop->first && $bundle->story)
        <a class="card lead" href="{{ route('bundle', $bundle->slug) }}">
          @if(! empty($bundle->story[0]['image']))<img class="lead-img" src="{{ brand_img($bundle->story[0]['image']) }}" alt="{{ $bundle->story[0]['alt'] ?? $bundle->name }}">@else<div class="slot wide">Foto paket {{ $bundle->name }}</div>@endif
          <div class="row"><h3>{{ $bundle->name }}</h3>@include('partials.price')</div>
          <p class="muted">{{ $bundle->contents }}</p>
          <b class="small" style="text-decoration:underline">Lihat cerita dan cara pakainya</b>
        </a>
      @else
        @include('partials.bundle-card')
      @endif
    @endforeach
  </div>
</section>
@endif

@if($showGuide && $guided->isNotEmpty())
<section class="block" id="bundle-knowledge">
  <div>
    <h2>Bundle Knowledge</h2>
    <p class="small muted">Urutan pakai tiap bundle, dari pagi sampai malam.</p>
  </div>
  <div class="list">
    @foreach($guided as $g)
      @php($photos = $g->guideSteps->pluck('product_slug')->filter()->unique()->map(fn ($s) => $guideProducts[$s] ?? null)->filter(fn ($p) => $p?->image)->take(3))
      <a class="card guide-card" href="{{ route('guide', $g->slug) }}">
        @if($photos->isNotEmpty())<span class="guide-photos">@foreach($photos as $p)<img src="{{ brand_img($p->image) }}" alt="{{ $p->name }}" width="56" height="56" loading="lazy">@endforeach</span>@endif
        <h3>{{ $g->name }}</h3>
        <span class="small muted">{{ $g->guideSteps->count() }} langkah · {{ $g->guideSteps->pluck('time_of_day')->unique()->map(fn ($t) => ucfirst($t))->implode(', ') }}</span>
        <b class="small" style="text-decoration:underline">Lihat cara pakainya</b>
      </a>
    @endforeach
  </div>
</section>
@endif

<section class="block" id="produk">
  <h2>Produk satuan</h2>
  <div class="grid">
    @foreach($products as $product)
      <a class="card" href="{{ route('product', $product->slug) }}" style="text-decoration:none">
        @if($product->image)<img src="{{ brand_img($product->image) }}" alt="{{ $product->name }}">@else<div class="slot">Foto {{ $product->short }}</div>@endif
        <b>{{ $product->name }}</b><b>{{ rupiah($product->price) }}</b>
      </a>
    @endforeach
  </div>
</section>
@endsection
