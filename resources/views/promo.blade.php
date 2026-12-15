@extends('layout')
@section('title', $promo->title)
@section('bare', '1')
@section('content')
@php
  $left = $promo->started() ? $promo->daysLeft() : null;
  $saved = $bundles->map(fn ($b) => $b->strikePrice() ? $b->strikePrice() - $b->currentPrice() : 0)->max() ?: $promo->savedAmount();
  $count = $bundles->count();
@endphp
<div class="gd gd-promo" data-time="siang">
  <div class="gd-bg" aria-hidden="true">
    <div class="sky siang"><i class="glow"></i><i class="sun"></i><i class="cloud c1"></i><i class="cloud c2"></i><i class="cloud c3"></i></div>
  </div>

  <header class="gd-top">
    <a class="gd-back" href="{{ route('home') }}" aria-label="Kembali ke beranda"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg></a>
    <h1>{{ $promo->title }}</h1>
    <span class="gd-brand">{{ brand_name() }}</span>
  </header>

  <div class="gd-panel" data-time="siang" data-steps="{{ 1 + $count }}" data-unit="Bagian" data-last="Lihat visual">
    <div class="gd-scroll" tabindex="0" aria-label="{{ $promo->title }}">
      <section class="scene" aria-label="Ringkasan promo">
        <div class="num">{{ $left !== null ? $left : ($promo->started() ? '' : $promo->starts_on->format('j')) }}</div>
        <p class="eyebrow">{{ $left !== null ? 'Hari tersisa · sampai '.$promo->ends_on->translatedFormat('j M') : $promo->countdown() }}</p>
        <h2>{{ $saved ? 'Hemat sampai '.rupiah($saved).'.' : $promo->title }}</h2>
        <div class="body">
          <p>{{ $promo->body }}</p>
          @if($promo->key_visual)<div class="shot"><img src="{{ brand_img($promo->key_visual) }}" alt="{{ $promo->title }}"></div>@endif
        </div>
      </section>

      @foreach($bundles as $bundle)
        @php
          $first = $products[collect($bundle->product_slugs ?? [])->first()] ?? null;
          $save = $bundle->strikePrice() ? $bundle->strikePrice() - $bundle->currentPrice() : 0;
        @endphp
        <section class="scene" aria-label="Paket {{ $loop->iteration }} dari {{ $count }}">
          <div class="num">{{ sprintf('%02d', $loop->iteration) }}</div>
          <p class="eyebrow">Paket {{ $loop->iteration }} dari {{ $count }}</p>
          <h2>{{ $bundle->name }}</h2>
          <div class="body">
            <p>
              {{ $bundle->contents }}
              <span class="deal">@if($bundle->strikePrice())<s>{{ rupiah($bundle->strikePrice()) }}</s>@endif<b>{{ rupiah($bundle->currentPrice()) }}</b>@if($save > 0)<em>Hemat {{ rupiah($save) }}</em>@endif</span>
              @if($bundle->available)<a class="gd-mini" href="{{ route('order', $bundle->slug) }}" rel="nofollow">Pesan via WA</a>@else<span class="small">Sedang tidak tersedia</span>@endif
              <a class="gd-link" href="{{ route('bundle', $bundle->slug) }}">Lihat isi paket</a>
            </p>
            @if($first?->image)<div class="shot"><img src="{{ brand_img($first->image) }}" alt="{{ $first->name }}" @if(! $loop->first) loading="lazy" @endif></div>@endif
          </div>
        </section>
      @endforeach

      <section class="scene know" aria-label="Visual promo">
        @if($count === 0)
          <p class="eyebrow">{{ $promo->started() ? 'Paket belum dipasang' : 'Segera hadir' }}</p>
          <h2>{{ $promo->started() ? 'Tanya CS untuk pilihan paketnya.' : 'Mulai '.$promo->starts_on->translatedFormat('j F').'.' }}</h2>
        @else
          <p class="eyebrow">Visual promo</p>
          <h2>Pilih satu, sebut namanya ke CS.</h2>
        @endif
        @if($promo->poster)<img class="gd-poster" src="{{ brand_img($promo->poster) }}" alt="{{ $promo->poster_alt }}" loading="lazy">@endif
        <a class="gd-wa" href="{{ route('wa', ['promo' => $promo->slug]) }}" rel="nofollow">Chat WhatsApp</a>
      </section>
    </div>
    <div class="gd-dots" aria-hidden="true">@for($i = 0; $i < $count + 2; $i++)<i></i>@endfor</div>
    <div class="gd-foot"><span data-status>Bagian 1 dari {{ $count + 1 }}</span><button type="button" data-next>Lanjut</button></div>
  </div>
</div>
<script src="{{ asset('js/guide.js') }}?v={{ filemtime(public_path('js/guide.js')) }}" defer></script>
@endsection
