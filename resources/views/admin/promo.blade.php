@extends('admin.shell')
@section('lead', 'Banner di Home dan halaman Promo. Promo di luar tanggal mulai dan selesai tidak tampil, walaupun masih aktif.')
@section('page')
@php
  $today = now()->startOfDay();
  $state = function ($p) use ($today) {
      if (! $p->active) return ['Nonaktif', 'off'];
      if ($p->starts_on && $p->starts_on->gt($today)) return ['Mulai '.$p->starts_on->format('j/n'), 'soon'];
      if ($p->ends_on && $p->ends_on->lt($today)) return ['Sudah lewat', 'off'];
      return ['Tampil sekarang', 'on'];
  };
@endphp
<div class="stack">
@forelse($promos as $p)
  @php [$text, $cls] = $state($p); @endphp
  <form method="post" action="{{ route('admin.promo', $p) }}" class="card promo">@csrf
    <header class="card-head"><h2>{{ $p->title }}</h2><span class="chip {{ $cls }}">{{ $text }}</span></header>
    <div class="fields">
      <label class="span-2">Judul<input name="title" value="{{ $p->title }}" required></label>
      <label class="span-2">Label waktu<input name="when_label" value="{{ $p->when_label }}" required></label>
      <label>Mulai<input type="date" name="starts_on" value="{{ $p->starts_on?->toDateString() }}"></label>
      <label>Selesai<input type="date" name="ends_on" value="{{ $p->ends_on?->toDateString() }}"></label>
      <label class="span-4">Isi<textarea name="body" rows="2" required>{{ $p->body }}</textarea></label>
    </div>
    <footer class="card-foot">
      <label class="check"><input type="checkbox" name="active" value="1" @checked($p->active)> Aktif</label>
      <button class="btn">Simpan promo</button>
    </footer>
  </form>
@empty
  <p class="card empty">Belum ada promo. Promo ditambahkan lewat seeder data campaign.</p>
@endforelse
</div>
@endsection
