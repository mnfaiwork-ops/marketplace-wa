@extends('admin.shell')
@section('lead', 'Fitur yang bisa dinyalakan atau dimatikan di web '.brand_name().'. Perubahan langsung berlaku.')
@section('page')
<div class="stack narrow">
@foreach([
  ['admin.home_bundles', $showBundles, 'Paket bulan ini di Home', 'Daftar paket di bawah banner. Paket tetap bisa dibuka lewat Semua paket, halaman promo, dan link langsung.'],
  ['admin.skin_check', $showSkinCheck, 'Cek kulit', 'Kartu di Home dan kuis 3 pertanyaan. Saat mati, link langsung ke kuis juga ditutup.'],
  ['admin.home_guide', $showGuide, 'Bundle Knowledge di Home', 'Kartu panduan pakai per bundle di Home. Hanya bundle dengan panduan yang sedang tampil.'],
  ...(config('brand.chat_url') ? [['admin.chat_cat', $showCat, 'Tombol kucing Chat Prioritas', 'Tombol kucing di kiri bawah yang membuka chat dengan CS. Saat mati, tombol hilang dari semua halaman toko. Halaman chat sendiri tetap bisa dibuka lewat link langsung.']] : []),
] as [$route, $on, $title, $desc])
  <form method="post" action="{{ route($route) }}" class="card setting">@csrf
    <div><h2>{{ $title }}</h2><p>{{ $desc }}</p></div>
    <button class="switch" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" aria-label="{{ $title }}"><span class="track" aria-hidden="true"></span>{{ $on ? 'Tampil' : 'Mati' }}</button>
  </form>
@endforeach
</div>
@endsection
