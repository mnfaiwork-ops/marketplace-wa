@extends('layout')
@section('title', 'Pilih jenis kulit')
@section('back', 'Jenis kulit')
@section('up', route('home'))
@php
$types = [
  'kering' => ['Kering', 'kulit-kering.webp', 'Sering terasa ketarik setelah cuci muka, kadang mengelupas.', 'gold-sampai-malam', 'Oleskan krim selagi wajah masih sedikit lembap.'],
  'berminyak' => ['Berminyak', 'kulit-berminyak.webp', 'Wajah sudah mengilap sebelum siang.', 'spot-and-sun', 'Pakai tipis, tunggu meresap sebelum lapisan berikutnya.'],
  'kombinasi' => ['Kombinasi', 'kulit-kombinasi.webp', 'Dahi dan hidung berminyak, pipi cenderung kering.', 'gold-siang-cerah', 'Di pipi boleh sedikit lebih banyak daripada di dahi.'],
  'sensitif' => ['Sensitif', 'model-story-6.webp', 'Gampang merah atau perih kalau ganti produk.', null, 'Coba sedikit di belakang telinga selama 24 jam sebelum dipakai ke wajah.'],
];
@endphp
@section('content')
<section class="block">
  <h1>Kulitmu yang mana?</h1>
  <p>Pilih yang paling mirip. Kalau masih ragu, tanya CS.</p>
  <div class="row" data-tabs="kulit" style="justify-content:flex-start">
    @foreach($types as $key => $t)<button type="button" class="btn" data-tab="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $t[0] }}</button>@endforeach
  </div>
  @foreach($types as $key => [$label, $img, $sign, $slug, $tip])
    <div data-panel="kulit:{{ $key }}" @unless($loop->first) hidden @endunless style="display:flex;flex-direction:column;gap:10px">
      <img src="{{ brand_img($img) }}" alt="Model Amura memegang produk" loading="lazy" style="max-height:360px;width:100%;object-fit:contain;background:#fff;border-radius:var(--r-card)">
      <p class="small muted">Foto model hanya ilustrasi, bukan hasil pemakaian.</p>
      <h2>Kulit {{ strtolower($label) }}</h2>
      <p>{{ $sign }}</p>
      @if($slug && ($bundle = $bundles->get($slug)))
        @include('partials.bundle-card')
      @else
        <div class="card"><b>Konsultasi dulu</b><span>CS bantu cek kandungan yang cocok sebelum kamu beli.</span><a class="btn" href="{{ route('wa') }}" rel="nofollow">Konsultasi di WhatsApp</a></div>
      @endif
      <p class="small">{{ $tip }}</p>
    </div>
  @endforeach
</section>
@endsection
