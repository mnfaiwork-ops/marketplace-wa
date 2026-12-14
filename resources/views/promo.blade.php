@extends('layout')
@section('title', $promo->title)
@section('back', $promo->title)
@section('up', route('promos'))
@section('content')
@php($running = $promo->started() && $promo->ends_on)
<section class="block">
  <article class="card promo-card {{ $promo->started() ? 'dark' : '' }}">
    <span class="tag">{{ ! $promo->started() ? 'Mulai '.$promo->starts_on->translatedFormat('j M') : ($promo->ends_on ? 'Sedang berjalan' : 'Selalu ada') }}</span>
    <h1>{{ $promo->title }}</h1>
    <p class="muted">{{ $promo->body }}</p>
    <span class="small muted"><b>{{ $promo->when_label }}@if($running) · sisa {{ (int) today()->diffInDays($promo->ends_on) }} hari @endif</b></span>
  </article>
</section>
<section class="block">
  @if($bundles->isNotEmpty())
    <h2>{{ $bundles->count() }} paket di promo ini</h2>
    <div class="list">
      @foreach($bundles as $bundle)@include('partials.bundle-card')@endforeach
    </div>
  @elseif(! $promo->started())
    <p class="empty">Paketnya muncul di sini mulai {{ $promo->starts_on->translatedFormat('j F') }}. Mau dikabari duluan? Chat CS saja.</p>
  @else
    <p class="empty">Paket untuk promo ini belum dipasang di halaman. CS bisa bantu pilihkan isinya.</p>
  @endif
</section>
@if($promo->poster)
<section class="block">
  <h3>Visual promonya</h3>
    <button type="button" class="poster" data-zoom="{{ brand_img($promo->poster) }}" data-alt="{{ $promo->poster_alt }}" aria-label="Perbesar visual {{ $promo->title }}"><img src="{{ brand_img($promo->poster) }}" alt="{{ $promo->poster_alt }}"></button>
</section>
@endif
<dialog id="zoom" aria-label="Visual promo"><form method="dialog" style="text-align:right;margin-bottom:8px"><button class="btn">Tutup</button></form><img src="data:," alt=""></dialog>
@endsection
@section('sticky')
<span><small>Mau pakai promo?</small><b>Sebut nama paketnya</b></span><a class="btn solid" href="{{ route('wa', ['promo' => $promo->slug]) }}" rel="nofollow">Chat WhatsApp</a>
@endsection
