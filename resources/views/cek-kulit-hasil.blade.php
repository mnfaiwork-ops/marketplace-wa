@extends('layout')
@section('title', 'Hasil cek kulit')
@section('back', 'Hasil cek kulit')
@section('up', route('skin_check'))
@section('content')
<section class="block">
  <div class="result-head">
    <span class="small muted">Dari jawabanmu</span>
    <h1>{{ $headline }}</h1>
  </div>
  <div>
    <h2 class="h3">Yang kamu ceritakan</h2>
    <ul class="answers">
      @foreach(['concern' => 'Keluhan utama', 'skin' => 'Menjelang siang', 'time' => 'Sempat pakai skincare'] as $key => $title)<li><span>{{ $title }}</span>{{ $labels[$key] }}</li>@endforeach
    </ul>
  </div>

  @if($bundle)
    <article class="card pick">
      <span class="tag">Paket yang pas</span>
      <h3><a href="{{ route('bundle', $bundle->slug) }}">{{ $bundle->name }}</a></h3>
      <p class="muted">{{ $bundle->contents }}</p>
      @include('partials.price')
      <a class="btn solid wide" href="{{ route('wa', ['paket' => $bundle->slug, 'catatan' => $note, 'cek' => $check->id]) }}" rel="nofollow">Tanya paket ini di WhatsApp</a>
      <p class="small muted">Pesan ke CS sudah berisi jawabanmu. Kalau mau, kirim foto wajah langsung di chat supaya CS bisa ikut lihat.</p>
    </article>
  @else
    <article class="card pick">
      <span class="tag">Konsultasi dulu</span>
      <h3>CS bantu pilihkan</h3>
      <p class="muted">Untuk keluhan ini, CS cek dulu kandungan yang cocok sebelum kamu beli.</p>
      <a class="btn solid wide" href="{{ route('wa', ['catatan' => $note, 'cek' => $check->id]) }}" rel="nofollow">Konsultasi di WhatsApp</a>
      <p class="small muted">Pesan ke CS sudah berisi jawabanmu. Kalau mau, kirim foto wajah langsung di chat supaya CS bisa ikut lihat.</p>
    </article>
  @endif
  <a class="btn wide" href="{{ route('bundles') }}">Lihat paket lain</a>

  <div class="not-diagnosis">
    <b>Ini bukan diagnosis</b>
    <p>Kalau kulit gatal, perih, bernanah, atau ada luka yang tidak sembuh, periksakan ke dokter kulit dulu.</p>
  </div>
  <a class="text-link" href="{{ route('skin_check') }}">Ulangi cek kulit</a>
  <p class="draft" style="margin:0">Draft: pasangan jawaban dan paket menunggu cek Prodev.</p>
</section>
@endsection
