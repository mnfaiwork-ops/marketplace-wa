@extends('layout')
@section('title', 'Cara pakai '.$bundle->name)
@section('bare', '1')
@section('content')
@php
  $tipCount = $bundle->guideTips->count();
@endphp
<div class="gd" data-time="{{ $current }}">
  <div class="gd-bg" aria-hidden="true">
    <div class="sky pagi"><i class="sun"></i><i class="haze"></i><i class="cloud c1"></i><i class="cloud c2"></i><i class="cloud c3"></i></div>
    <div class="sky siang"><i class="glow"></i><i class="sun"></i><i class="cloud c1"></i><i class="cloud c2"></i><i class="cloud c3"></i></div>
    <div class="sky malam"><i class="stars"></i><i class="moon"></i><i class="cloud c2"></i></div>
  </div>

  <header class="gd-top">
    <a class="gd-back" href="{{ route('bundle', $bundle->slug) }}" aria-label="Kembali ke paket"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg></a>
    <h1>{{ $bundle->name }}</h1>
    <span class="gd-brand">{{ brand_name() }}</span>
  </header>

  @if($times->count() > 1)
    <div class="gd-tabs" role="tablist" aria-label="Waktu pakai" data-tabs="waktu">
      @foreach($times as $time)<button type="button" role="tab" data-tab="{{ $time }}" aria-selected="{{ $time === $current ? 'true' : 'false' }}">{{ ucfirst($time) }}</button>@endforeach
    </div>
  @endif

  @foreach($times as $time)
    @php
      $list = $steps[$time];
    @endphp
    <div class="gd-panel" data-panel="waktu:{{ $time }}" data-time="{{ $time }}" data-steps="{{ $list->count() }}" @if($time !== $current) hidden @endif>
      <div class="gd-scroll" tabindex="0" aria-label="Langkah {{ $time }}">
        @foreach($list as $step)
          @php
            $product = $products[$step->product_slug] ?? null;
            $img = $product?->image ?? $step->image;
          @endphp
          <section class="scene" aria-label="Langkah {{ $loop->iteration }} dari {{ $list->count() }}">
            <div class="num">{{ sprintf('%02d', $loop->iteration) }}</div>
            <p class="eyebrow">{{ ucfirst($time) }} · Langkah {{ $loop->iteration }}</p>
            <h2>{{ $step->title }}</h2>
            <div class="body">
              <p>{{ $step->how }}</p>
              @if($img)<div class="shot"><img src="{{ brand_img($img) }}" alt="{{ $product?->name ?? $step->title }}" @if(! $loop->first) loading="lazy" @endif></div>@endif
            </div>
          </section>
        @endforeach
        @if($tipCount)
          <section class="scene know" aria-label="Bundle Knowledge">
            <p class="eyebrow">Bundle Knowledge</p>
            <h2>Biar hasilnya maksimal.</h2>
            <div class="qa">
              @foreach($bundle->guideTips as $tip)<div class="qa-card"><b>{{ $tip->title }}</b><p>{{ $tip->body }}</p></div>@endforeach
            </div>
            <a class="gd-wa" href="{{ route('wa') }}" rel="nofollow">Tanya CS lewat WhatsApp</a>
          </section>
        @endif
      </div>
      <div class="gd-dots" aria-hidden="true">@for($i = 0; $i < $list->count() + ($tipCount ? 1 : 0); $i++)<i></i>@endfor</div>
      <div class="gd-foot"><span data-status>Langkah 1 dari {{ $list->count() }}</span><button type="button" data-next>Lanjut</button></div>
    </div>
  @endforeach
</div>
<script src="{{ asset('js/guide.js') }}?v={{ filemtime(public_path('js/guide.js')) }}" defer></script>
@endsection
