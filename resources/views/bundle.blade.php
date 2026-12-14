@extends('layout')
@section('title', $bundle->name)
@section('back', 'Paket')
@section('up', route('bundles'))
@section('viewed', $bundle->slug)
@section('content')
@if(config('brand.key') === 'reglow')
  <nav class="chips" aria-label="Pilih paket">
    @foreach(collect([$bundle])->concat($others)->sortBy('position') as $o)<a class="btn" href="{{ route('bundle', $o->slug) }}" aria-current="{{ $o->slug === $bundle->slug ? 'true' : 'false' }}">{{ $o->name }}</a>@endforeach
  </nav>
  <section class="block"><img src="{{ brand_img('model-paket.jpg') }}" alt="Model Reglow berkerudung kuning" style="max-height:320px;width:100%;object-fit:cover;object-position:top;border-radius:var(--r-card)"></section>
@endif
<section class="block">
  <h1>{{ $bundle->name }}</h1>
  @include('partials.price')
  @if($bundle->strikePrice())<p class="small">Hemat {{ rupiah($bundle->strikePrice() - $bundle->currentPrice()) }}@if($bundle->price_ends_on) · sampai {{ $bundle->price_ends_on->translatedFormat('j M') }}@endif</p>@endif
  @if($bundle->items)
    <h3>Isi paket dan kapan dipakai</h3>
    <ol class="steps">
      @foreach($bundle->items as $x)
        <li><span class="n">{{ $loop->iteration }}</span><span style="flex:1"><b>{{ $x['name'] }}</b><br><span class="muted small">{{ $x['when'] }}</span></span><span class="small" style="text-align:right">@if($bundle->promoRunning())<s>{{ rupiah($x['was']) }}</s><br><b>{{ rupiah($x['now']) }}</b>@else<b>{{ rupiah($x['was']) }}</b>@endif</span></li>
      @endforeach
    </ol>
  @else
    <p>{{ $bundle->contents }}</p>
  @endif
  @if($bundle->routine)<a href="{{ route('routine', ['paket' => $bundle->slug]) }}">Lihat urutan pakai pagi dan malam</a>@endif
  @if($bundle->draft)<p class="draft" style="margin:0">Draft: nama dan isi paket masih menunggu QC.</p>@endif
  @unless($bundle->available)<p><b>{{ $bundle->name }} sedang tidak tersedia.</b> Tanya CS kapan ada lagi.</p>@endunless
</section>
@endsection
@section('sticky')
  <span><small>{{ $bundle->name }}</small><b>{{ rupiah($bundle->currentPrice()) }}</b></span>
  @if($bundle->available)<a class="btn solid" href="{{ route('order', $bundle->slug) }}">Pesan lewat WhatsApp</a>@else<a class="btn solid" href="{{ route('wa') }}" rel="nofollow">Tanya CS</a>@endif
@endsection
