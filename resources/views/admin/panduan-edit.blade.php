@extends('admin.shell')
@section('lead', 'Panduan '.$bundle->name.'. Urutan langkah di tiap waktu mengikuti urutan baris. Baris tanpa judul tidak disimpan.')
@php
  $byTime = collect(\App\Models\Bundle::TIMES)->mapWithKeys(fn ($t) => [$t => $bundle->guideSteps->where('time_of_day', $t)->values()]);
@endphp
@section('page')
<p><a class="ghost-btn" href="{{ route('admin.page', 'panduan') }}">&lsaquo; Semua panduan</a>
  @if($bundle->hasLiveGuide())<a class="ghost-btn" href="{{ route('guide', $bundle->slug) }}" target="_blank" rel="noopener">Pratinjau</a>@endif</p>

<form method="post" action="{{ route('admin.guide.save', $bundle) }}" class="stack" id="guide-form">@csrf
  <div class="guide-counts" aria-live="polite">
    @foreach(\App\Models\Bundle::TIMES as $time)<span class="tag" data-count="{{ $time }}">{{ ucfirst($time) }} · {{ $byTime[$time]->count() }}</span>@endforeach
  </div>
  @foreach(\App\Models\Bundle::TIMES as $time)
    <section class="card" data-section="{{ $time }}">
      <div class="card-head"><h2>{{ ucfirst($time) }}</h2><button type="button" class="btn ghost" data-add="{{ $time }}">Tambah langkah</button></div>
      <div class="guide-rows" data-rows="{{ $time }}">
        @foreach($byTime[$time] as $step)
          @include('admin.partials.guide-row', ['i' => $step->id, 'time' => $time, 'step' => $step])
        @endforeach
      </div>
      <p class="empty" data-empty="{{ $time }}" @if($byTime[$time]->isNotEmpty()) hidden @endif>Belum ada langkah di waktu ini.</p>
    </section>
  @endforeach

  <section class="card">
    <div class="card-head"><h2>Tips dan catatan</h2><button type="button" class="btn ghost" data-add-tip>Tambah tips</button></div>
    <div data-tips>
      @foreach($bundle->guideTips as $tip)
        <div class="guide-tip">
          <label>Judul<input name="tips[{{ $tip->id }}][title]" value="{{ $tip->title }}" maxlength="120"></label>
          <label>Isi<textarea name="tips[{{ $tip->id }}][body]" rows="2" maxlength="500">{{ $tip->body }}</textarea></label>
          <button type="button" class="btn ghost danger" data-del>Hapus</button>
        </div>
      @endforeach
    </div>
  </section>

  <section class="card">
    <div class="card-head"><h2>Tampil di web</h2></div>
    <input type="hidden" name="guide_live" value="0">
    <label class="check"><input type="checkbox" name="guide_live" value="1" @checked($bundle->guide_live)> Tampilkan panduan di /cara-pakai/{{ $bundle->slug }}</label>
    <input type="hidden" name="guide_on_home" value="0">
    <label class="check"><input type="checkbox" name="guide_on_home" value="1" @checked($bundle->guide_on_home)> Tampilkan di bagian Bundle Knowledge di Home (juga perlu saklar Tampilan web menyala)</label>
  </section>

  <aside class="card mcp-note"><h2>Bisa lewat MCP</h2><p class="note">Semua isian di halaman ini punya tool MCP: get_guide, save_guide, reorder_guide_steps, save_bundle_tips. Perubahan lewat MCP langsung tampil di sini.</p></aside>

  <div class="card-foot"><span class="note">Foto yang tampil mengikuti produk yang dipilih di tiap langkah.</span><button class="btn">Simpan panduan</button></div>
</form>

<template id="row-tpl">@include('admin.partials.guide-row', ['i' => '__i__', 'time' => 'pagi', 'step' => null])</template>
<template id="tip-tpl"><div class="guide-tip">
  <label>Judul<input name="tips[__i__][title]" maxlength="120"></label>
  <label>Isi<textarea name="tips[__i__][body]" rows="2" maxlength="500"></textarea></label>
  <button type="button" class="btn ghost danger" data-del>Hapus</button>
</div></template>
<script src="{{ asset('js/admin-guide.js') }}?v={{ filemtime(public_path('js/admin-guide.js')) }}" defer></script>
@endsection
