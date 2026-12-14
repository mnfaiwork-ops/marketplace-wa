@extends('layout')
@section('title', 'Promo')
@section('back', 'Promo')
@section('up', route('home'))
@section('content')
<section class="block">
  <p class="small muted">Berlaku untuk pesanan lewat WhatsApp CS {{ brand_name() }}.</p>
  @forelse($promos as $p)
    @php($running = $p->started() && $p->ends_on)
    @php($n = $counts[$p->slug] ?? 0)
    <article class="card promo-card {{ $loop->first && $running ? 'dark' : '' }}">
      <span class="tag">{{ ! $p->started() ? 'Mulai '.$p->starts_on->translatedFormat('j M') : ($p->ends_on ? 'Sedang berjalan' : 'Selalu ada') }}</span>
      <h2>{{ $p->title }}</h2>
      <p class="muted">{{ $p->body }}</p>
      <div class="row" style="margin-top:6px">
        <span class="small muted"><b>{{ $p->when_label }}@if($running) · sisa {{ (int) today()->diffInDays($p->ends_on) }} hari @endif</b></span>
        @if($p->started())
          <a class="btn {{ $loop->first && $running ? '' : 'solid' }}" href="{{ route('promo', $p->slug) }}">{{ $n > 1 ? "Lihat $n paketnya" : 'Lihat promo' }}</a>
        @else
          <a class="btn" href="{{ route('promo', $p->slug) }}">Lihat detail</a>
        @endif
      </div>
    </article>
  @empty
    <p>Belum ada promo yang berjalan. Paket biasa tetap bisa dipesan, atau tanya CS.</p>
    <a class="btn" href="{{ route('bundles') }}">Lihat paket yang ada</a>
  @endforelse
  <p class="small muted">Promo yang sudah lewat hilang sendiri dari halaman ini.</p>
</section>
@endsection
@section('sticky')
<span><small>Mau pakai promo?</small><b>Sebut nama paketnya</b></span><a class="btn solid" href="{{ route('wa') }}" rel="nofollow">Chat WhatsApp</a>
@endsection
