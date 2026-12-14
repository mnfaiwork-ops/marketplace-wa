@extends('layout')
@section('title', 'Promo')
@section('back', 'Promo')
@section('content')
<section class="block">
  <p class="small muted">Berlaku untuk pesanan lewat WhatsApp CS {{ brand_name() }}.</p>
  @forelse($promos as $p)
    <article class="card">
      <span class="tag">{{ ! $p->started() ? 'Mulai '.$p->starts_on->translatedFormat('j M') : ($p->ends_on ? 'Sedang berjalan' : 'Selalu ada') }}</span>
      <h3>{{ $p->title }}</h3>
      <p>{{ $p->body }}</p>
      <span class="small muted">{{ $p->when_label }}@if($p->started() && $p->ends_on) · sisa {{ (int) today()->diffInDays($p->ends_on) }} hari @endif</span>
      @if($p->poster)<img src="{{ brand_img($p->poster) }}" alt="{{ $p->poster_alt }}" loading="lazy" style="border-radius:12px">@endif
      @if($p->started())<a class="btn" href="{{ route('wa', ['promo' => $p->slug]) }}" rel="nofollow">Tanya promo ini</a>@else<span class="small"><b>Belum dimulai</b></span>@endif
    </article>
  @empty
    <p>Belum ada promo yang berjalan. Paket biasa tetap bisa dipesan, atau tanya CS.</p>
    <a class="btn" href="{{ route('bundles') }}">Lihat paket yang ada</a>
  @endforelse
</section>
@endsection
