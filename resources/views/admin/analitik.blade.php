@extends('admin.shell')
@section('lead', 'Device dan kunjungan anonim, sampai mana orang masuk, di mana berhenti, dan klik WhatsApp sebagai goal.')
@section('page')
@php
  $a = $analytics;
  $pct = fn ($n, $of) => $of ? round($n / $of * 100) : 0;
  $num = fn ($n) => number_format($n, 0, ',', '.');
  $dur = fn ($s) => $s === null ? '-' : ($s < 60 ? $s.' dtk' : intdiv($s, 60).' mnt '.($s % 60).' dtk');
  $pageName = fn ($p) => \App\Services\Stats::PAGES[$p] ?? ($p ?: 'Langsung ke WA');
  $linkName = $agents->pluck('name', 'code')->put('profil', 'Profil WA bisnis')->put('-', 'Tanpa link CS');
  $deviceName = ['mobile' => 'HP', 'tablet' => 'Tablet', 'desktop' => 'Komputer'];
  $bundleName = $bundles->pluck('name', 'slug');
  $nonConverted = $a['visits'] - $a['converted'];
@endphp

<nav class="period" aria-label="Periode">
  @foreach([7 => '7 hari', 30 => '30 hari'] as $d => $label)
    <a href="{{ route('admin.page', ['analitik', 'hari' => $d]) }}" @if($a['days'] === $d) aria-current="true" @endif>{{ $label }}</a>
  @endforeach
</nav>

@if($a['visits'] === 0)
  <section class="card"><p class="empty">Belum ada kunjungan dalam {{ $a['days'] }} hari ini. Pencatatan per device dimulai sejak fitur ini aktif, jadi angka muncul setelah ada yang membuka web.</p></section>
@else
<div class="kpis">
  <div class="card kpi"><span class="kpi-label">Device unik</span><b>{{ $num($a['devices']) }}</b><span class="kpi-sub">{{ $num($a['returning']) }} di antaranya pernah datang sebelumnya</span></div>
  <div class="card kpi"><span class="kpi-label">Kunjungan</span><b>{{ $num($a['visits']) }}</b><span class="kpi-sub">Satu kunjungan selesai setelah 30 menit tanpa aktivitas</span></div>
  <div class="card kpi"><span class="kpi-label">Kunjungan yang klik WA</span><b>{{ $pct($a['converted'], $a['visits']) }}%</b><span class="kpi-sub">{{ $num($a['converted']) }} dari {{ $num($a['visits']) }} kunjungan</span></div>
  <div class="card kpi"><span class="kpi-label">Keluar di halaman pertama</span><b>{{ $pct($a['bounced'], $a['visits']) }}%</b><span class="kpi-sub">{{ $num($a['bounced']) }} kunjungan tanpa klik WA</span></div>
</div>

<div class="grid-2">
  <section class="card">
    <header class="card-head"><h2>Sampai mana orang masuk</h2></header>
    <ol class="funnel steps">
      @foreach($a['funnel'] as $i => $step)
        @php $prev = $i ? $a['funnel'][$i - 1]['n'] : null; @endphp
        <li>
          <span>{{ $step['label'] }}@if($prev !== null)<span class="sub">{{ $prev - $step['n'] > 0 ? 'Berhenti '.$num($prev - $step['n']).' ('.$pct($prev - $step['n'], $prev).'%)' : 'Tidak ada yang berhenti' }}</span>@endif</span>
          <span class="meter"><i style="width:{{ $pct($step['n'], $a['funnel'][0]['n']) }}%"></i></span>
          <b>{{ $num($step['n']) }}</b>
        </li>
      @endforeach
    </ol>
    <p class="note">Kunjungan dihitung di langkah terjauh yang dicapai. Link CS langsung ke paket melewati langkah "Lihat pilihan", jadi angka langkah 2 bisa lebih kecil dari langkah 3.</p>
  </section>

  <section class="card">
    <header class="card-head"><h2>Halaman terakhir sebelum keluar</h2></header>
    @if(empty($a['exits']))
      <p class="empty">Semua kunjungan berakhir dengan klik WA.</p>
    @else
      @php $maxExit = max($a['exits']); @endphp
      <table class="tbl">
        <thead><tr><th>Halaman</th><th class="num">Kunjungan</th><th class="num">Porsi</th></tr></thead>
        <tbody>
        @foreach($a['exits'] as $from => $n)
          <tr><td><span class="cell-bar"><span>{{ $pageName($from) }}</span><i style="width:{{ $pct($n, $maxExit) }}%"></i></span></td><td class="num">{{ $num($n) }}</td><td class="num">{{ $pct($n, $nonConverted) }}%</td></tr>
        @endforeach
        </tbody>
      </table>
      <p class="note">Hanya kunjungan yang tidak klik WA ({{ $num($nonConverted) }}).</p>
    @endif
  </section>

  <section class="card">
    <header class="card-head"><h2>Klik WhatsApp</h2></header>
    <dl class="facts">
      <div><dt>Total klik</dt><dd>{{ $num($a['goal']['clicks']) }}</dd></div>
      <div><dt>Waktu sampai klik (median)</dt><dd>{{ $dur($a['goal']['median_s']) }}</dd></div>
      <div><dt>Klik pertama di kunjungan</dt><dd>{{ $num($a['goal']['first']) }}</dd></div>
    </dl>
    @if($a['goal']['clicks'])
      <table class="tbl">
        <thead><tr><th>Diklik dari halaman</th><th class="num">Klik</th></tr></thead>
        <tbody>
        @foreach($a['goal']['from'] as $from => $n)
          <tr><td>{{ $pageName($from === '-' ? null : $from) }}</td><td class="num">{{ $num($n) }}</td></tr>
        @endforeach
        </tbody>
      </table>
      <table class="tbl">
        <thead><tr><th>Paket yang dibuka sebelum klik</th><th class="num">Klik</th></tr></thead>
        <tbody>
        @foreach($a['goal']['by_bundles'] as $k => $n)
          <tr><td>{{ $k == 0 ? 'Belum buka detail paket' : ($k == 1 ? '1 paket' : '2 paket atau lebih') }}</td><td class="num">{{ $num($n) }}</td></tr>
        @endforeach
        </tbody>
      </table>
      @if($a['goal']['by_bundle'])
        <table class="tbl">
          <thead><tr><th>Paket yang ditanyakan</th><th class="num">Klik</th></tr></thead>
          <tbody>
          @foreach($a['goal']['by_bundle'] as $slug => $n)
            <tr><td>{{ $bundleName[$slug] ?? $slug }}</td><td class="num">{{ $num($n) }}</td></tr>
          @endforeach
          </tbody>
        </table>
      @endif
    @endif
  </section>

  <section class="card">
    <header class="card-head"><h2>Per sumber dan device</h2><a href="{{ route('admin.page', 'cs') }}">Link per CS</a></header>
    @foreach([['Sumber', $a['by_link'], fn ($k) => $linkName[$k] ?? $k], ['Device', $a['by_device'], fn ($k) => $deviceName[$k] ?? $k]] as [$title, $rows, $label])
      <div class="tbl-wrap">
        <table class="tbl">
          <thead><tr><th>{{ $title }}</th><th class="num">Kunjungan</th><th class="num">Buka paket</th><th class="num">Klik WA</th></tr></thead>
          <tbody>
          @foreach($rows as $r)
            <tr><td>{{ $label($r['key']) }}</td><td class="num">{{ $num($r['visits']) }}</td><td class="num">{{ $pct($r['detail'], $r['visits']) }}%</td><td class="num">{{ $num($r['wa']) }} <span class="sub inline">{{ $pct($r['wa'], $r['visits']) }}%</span></td></tr>
          @endforeach
          </tbody>
        </table>
      </div>
    @endforeach
  </section>
</div>

<section class="card">
  <header class="card-head"><h2>Scroll dan waktu aktif per halaman</h2></header>
  <div class="tbl-wrap">
    <table class="tbl">
      <thead><tr><th>Halaman</th><th class="num">Dilihat</th><th class="num">Scroll 50%</th><th class="num">Sampai bawah</th><th class="num">Aktif (median)</th></tr></thead>
      <tbody>
      @foreach($a['pages'] as $p)
        <tr><td>{{ $pageName($p['page']) }}</td><td class="num">{{ $num($p['views']) }}</td><td class="num">{{ $p['measured'] ? $pct($p['half'], $p['measured']).'%' : '-' }}</td><td class="num">{{ $p['measured'] ? $pct($p['full'], $p['measured']).'%' : '-' }}</td><td class="num">{{ $dur($p['median_s']) }}</td></tr>
      @endforeach
      </tbody>
    </table>
  </div>
  <p class="note">Waktu aktif hanya dihitung saat halaman terlihat di layar. Device dikenali lewat cookie acak di browser, tanpa IP, nama, atau nomor HP. Kalau customer hapus cookie atau ganti browser, dia terhitung device baru.</p>
</section>
@endif
@endsection
