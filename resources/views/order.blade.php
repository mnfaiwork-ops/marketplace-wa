@extends('layout')
@section('title', 'Pesan '.$bundle->name)
@section('back', 'Pesan')
@section('up', route('bundle', $bundle->slug))
@section('content')
<section class="block">
  <h1>Pesan lewat WhatsApp</h1>
  <p>Kamu akan chat dengan <b>CS {{ brand_name() }}@if($agent) (Kak {{ $agent->name }})@endif</b>. Pesan di bawah sudah terisi, tinggal kirim.</p>
  <p class="bubble">{{ $message }}</p>
  <form method="get" action="{{ route('wa') }}" style="display:flex;flex-direction:column;gap:12px">
    <input type="hidden" name="paket" value="{{ $bundle->slug }}">
    <label>Tambah catatan (opsional)<input type="text" name="catatan" maxlength="200" placeholder="Contoh: kirim ke Bandung"></label>
    <button class="btn solid wide">Buka WhatsApp</button>
  </form>
</section>
@endsection
@section('sticky')
  <span><small>{{ $bundle->name }}</small><b>{{ rupiah($bundle->currentPrice()) }}</b></span><a class="btn" href="{{ route('bundle', $bundle->slug) }}">Kembali</a>
@endsection
