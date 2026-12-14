@extends('admin.shell')
@section('lead', '7 hari terakhir. Semua angka dari kunjungan dan klik di web ini, bukan order di FT.')
@section('page')
@php
  $rate = $stats['visits'] ? round($stats['wa_clicks'] / $stats['visits'] * 100) : null;
  $names = $bundles->pluck('name', 'slug');
  $byBundle = collect($stats['wa_by_bundle']);
  $maxBundle = max(1, $byBundle->max() ?? 0);
  $story = collect($stats['story'])->groupBy('bundle');
  $agentNames = $agents->pluck('name', 'code')->put('profil', 'Profil WA bisnis')->put('-', 'Tanpa link CS');
@endphp

<div class="kpis">
  <div class="card kpi"><span class="kpi-label">Kunjungan</span><b>{{ number_format($stats['visits'], 0, ',', '.') }}</b></div>
  <div class="card kpi"><span class="kpi-label">Klik WhatsApp</span><b>{{ number_format($stats['wa_clicks'], 0, ',', '.') }}</b></div>
  <div class="card kpi"><span class="kpi-label">Pengunjung yang klik WA</span><b>{{ $rate === null ? '-' : $rate.'%' }}</b><span class="kpi-sub">Klik WA dibagi kunjungan</span></div>
  <div class="card kpi"><span class="kpi-label">Selesai cek kulit</span><b>{{ $skin['done'] }}</b><span class="kpi-sub">{{ $showSkinCheck ? 'Fitur tampil' : 'Fitur sedang mati' }}</span></div>
</div>

<div class="grid-2">
  <section class="card">
    <header class="card-head"><h2>Klik WA per paket</h2><a href="{{ route('admin.page', 'paket') }}">Kelola paket</a></header>
    @if($byBundle->isEmpty())
      <p class="empty">Belum ada klik WA dari halaman paket. Angka muncul setelah customer menekan tombol chat di halaman paket.</p>
    @else
      <table class="tbl">
        <thead><tr><th>Paket</th><th class="num">Klik</th></tr></thead>
        <tbody>
        @foreach($byBundle as $slug => $n)
          <tr><td><span class="cell-bar"><span>{{ $names[$slug] ?? $slug }}</span><i style="width:{{ round($n / $maxBundle * 100) }}%"></i></span></td><td class="num">{{ $n }}</td></tr>
        @endforeach
        </tbody>
      </table>
    @endif
  </section>

  <section class="card">
    <header class="card-head"><h2>Link per CS</h2><a href="{{ route('admin.page', 'cs') }}">Kelola link</a></header>
    @if(empty($stats['by_link']))
      <p class="empty">Belum ada kunjungan. Bagikan link CS saat follow up supaya angkanya tercatat per CS.</p>
    @else
      <table class="tbl">
        <thead><tr><th>Sumber</th><th class="num">Kunjungan</th><th class="num">Klik WA</th></tr></thead>
        <tbody>
        @foreach(collect($stats['by_link'])->sortByDesc('clicks') as $code => $n)
          <tr><td>{{ $agentNames[$code] ?? $code }}</td><td class="num">{{ $n['visits'] }}</td><td class="num">{{ $n['clicks'] }}</td></tr>
        @endforeach
        </tbody>
      </table>
    @endif
  </section>

  <section class="card">
    <header class="card-head"><h2>Cek kulit, 7 hari terakhir</h2><a href="{{ route('admin.page', 'tampilan') }}">Atur tampilan</a></header>
    <ol class="funnel">
      @foreach([['Buka kuis', $skin['views']], ['Selesai menjawab', $skin['done']], ['Klik WhatsApp dari hasil', $skin['wa']]] as [$label, $n])
        <li><span>{{ $label }}</span><span class="meter"><i style="width:{{ $skin['views'] ? round($n / max(1, $skin['views']) * 100) : 0 }}%"></i></span><b>{{ $n }}</b></li>
      @endforeach
    </ol>
    <p class="note">Keluhan terbanyak: <b>{{ $skin['top'] ?? 'belum ada' }}</b>. Yang dicatat hanya jawaban kuis, tanpa nama dan nomor HP.</p>
  </section>

  <section class="card">
    <header class="card-head"><h2>Sampai mana orang scroll cerita</h2></header>
    @forelse($story as $slug => $rows)
      @php $max = max(1, $rows->max('views')); @endphp
      <div class="story">
        <b>{{ $names[$slug] ?? $slug }}</b>
        <ol class="funnel">
          @foreach($rows as $r)
            <li><span>Bagian {{ $r['chapter'] }}</span><span class="meter"><i style="width:{{ round($r['views'] / $max * 100) }}%"></i></span><b>{{ $r['views'] }}</b></li>
          @endforeach
        </ol>
      </div>
    @empty
      <p class="empty">Belum ada data. Angka muncul setelah ada yang membuka halaman cerita paket.</p>
    @endforelse
  </section>
</div>
@endsection
