@extends('layout')
@section('title', 'Cara pakai')
@section('back', 'Cara pakai')
@section('up', route('home'))
@section('content')
<section class="block">
  <form method="get"><label>Paket yang kamu pakai
    <select name="paket" data-autosubmit>@foreach($bundles as $b)<option value="{{ $b->slug }}" @selected($b->slug === $bundle->slug)>{{ $b->name }}</option>@endforeach</select>
  </label><noscript><button class="btn">Tampilkan</button></noscript></form>
  <div class="row" role="tablist" aria-label="Waktu" data-tabs="waktu" style="justify-content:flex-start">
    <button type="button" class="btn" role="tab" data-tab="pagi" aria-selected="true">Pagi</button>
    <button type="button" class="btn" role="tab" data-tab="malam" aria-selected="false">Malam</button>
  </div>
  @foreach(['pagi', 'malam'] as $time)
    <ol class="steps" data-panel="waktu:{{ $time }}" @if($time === 'malam') hidden @endif>
      @foreach($bundle->routine[$time] ?? [] as [$name, $how])<li><span class="n">{{ $loop->iteration }}</span><div><b>{{ $name }}</b><br><span class="muted">{{ $how }}</span></div></li>@endforeach
    </ol>
  @endforeach
  @if($bundle->slug === 'spot-and-sun')
    <div class="card"><b>Hasil Dark Spot</b><span>Menurut uji tim produk, flek mulai terlihat memudar setelah 14 hari pemakaian rutin pagi dan malam.</span></div>
    <div class="card"><b>Lagi hamil atau menyusui?</b><span>New Gold Serum aman dipakai. Untuk produk lain, tanya CS dulu.</span></div>
  @endif
</section>
@endsection
