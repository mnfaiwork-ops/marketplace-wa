@extends('admin.layout')
@section('body')
<header><b>Katalog WA {{ brand_name() }}</b><span><a href="{{ route('home') }}" target="_blank" rel="noopener">Lihat web</a><form method="post" action="{{ route('logout') }}">@csrf<button>Keluar</button></form></span></header>
<main>
  @if(session('ok'))<p class="ok" role="status">{{ session('ok') }}</p>@endif
  @if($errors->any())<p class="error" role="alert">{{ $errors->first() }}</p>@endif

  <div class="figures">
    <div><b>{{ $stats['visits'] }}</b><span>kunjungan, {{ $stats['days'] }} hari</span></div>
    <div><b>{{ $stats['wa_clicks'] }}</b><span>klik WhatsApp, {{ $stats['days'] }} hari</span></div>
  </div>

  <section>
    <h2>Fitur di halaman customer</h2>
    <p>Berlaku untuk brand ini saja.</p>
    <div class="features">
      <form method="post" action="{{ route('admin.home_bundles') }}" class="feature">@csrf
        <div><b>Paket bulan ini di Home</b><span>Daftar paket di bawah banner promo. Paket tetap bisa dibuka lewat Semua paket, halaman promo, dan link langsung.</span></div>
        <div><span class="state {{ $showBundles ? 'on' : '' }}">{{ $showBundles ? 'Tampil' : 'Disembunyikan' }}</span><button aria-pressed="{{ $showBundles ? 'true' : 'false' }}">{{ $showBundles ? 'Sembunyikan' : 'Tampilkan' }}</button></div>
      </form>
      <form method="post" action="{{ route('admin.skin_check') }}" class="feature">@csrf
        <div><b>Cek kulit</b><span>Kartu di Home dan halaman kuis 3 pertanyaan. Saat disembunyikan, link langsung ke halaman ini juga ditutup.</span></div>
        <div><span class="state {{ $showSkinCheck ? 'on' : '' }}">{{ $showSkinCheck ? 'Tampil' : 'Disembunyikan' }}</span><button aria-pressed="{{ $showSkinCheck ? 'true' : 'false' }}">{{ $showSkinCheck ? 'Sembunyikan' : 'Tampilkan' }}</button></div>
      </form>
    </div>
    <h3>Cek kulit, 7 hari terakhir</h3>
    <p>Tanpa nama dan tanpa nomor HP.</p>
    <div class="figures">
      <div><b>{{ $skin['views'] }}</b><span>buka halaman cek</span></div>
      <div><b>{{ $skin['done'] }}</b><span>selesai menjawab</span></div>
      <div><b>{{ $skin['wa'] }}</b><span>klik WhatsApp dari hasil</span></div>
      <div><b class="word">{{ $skin['top'] ?? '-' }}</b><span>keluhan terbanyak</span></div>
    </div>
  </section>

  <section>
    <h2>Paket di Home</h2>
    <p>Urutan: paket yang dipin, lalu skor unit, GMV, dan repeat rate 30 hari, lalu nomor urut.</p>
    <div class="scroll"><table>
      <thead><tr><th>#</th><th>Paket</th><th>Unit</th><th>GMV</th><th>Repeat</th><th>Klik WA</th><th>Harga promo, harga coret, promo sampai, nomor urut</th><th>Status</th></tr></thead>
      <tbody>
      @foreach($bundles as $b)
        <tr>
          <td>{{ $loop->iteration }}</td>
          <td><b>{{ $b->name }}</b> {{ $b->code }}</td>
          <td>{{ $b->units_30d ?? '-' }}</td>
          <td>{{ $b->gmv_30d !== null ? rupiah($b->gmv_30d) : '-' }}</td>
          <td>{{ $b->repeat_rate !== null ? $b->repeat_rate.'%' : '-' }}</td>
          <td>{{ $stats['wa_by_bundle'][$b->slug] ?? 0 }}</td>
          <td><form method="post" action="{{ route('admin.bundle', $b) }}" class="inline">@csrf
            <input type="number" name="price" value="{{ $b->price }}" aria-label="Harga promo {{ $b->name }}">
            <input type="number" name="was_price" value="{{ $b->was_price }}" aria-label="Harga coret {{ $b->name }}">
            <input type="date" name="price_ends_on" value="{{ $b->price_ends_on?->toDateString() }}" aria-label="Promo sampai {{ $b->name }}">
            <input type="number" name="position" value="{{ $b->position }}" aria-label="Nomor urut {{ $b->name }}" class="narrow">
            <button>Simpan</button></form></td>
          <td><div class="flags">
            @foreach(['pinned' => ['Dipin', 'Pin'], 'published' => ['Tampil', 'Sembunyi'], 'available' => ['Tersedia', 'Habis'], 'draft' => ['Draft', 'Final']] as $field => [$on, $off])
              <form method="post" action="{{ route('admin.toggle', [$b, $field]) }}">@csrf<button aria-pressed="{{ $b->$field ? 'true' : 'false' }}">{{ $b->$field ? $on : $off }}</button></form>
            @endforeach
          </div></td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
  </section>

  <section>
    <h2>Promo</h2>
    @foreach($promos as $p)
      <form method="post" action="{{ route('admin.promo', $p) }}" class="promo">@csrf
        <label>Judul<input name="title" value="{{ $p->title }}" required></label>
        <label>Label waktu<input name="when_label" value="{{ $p->when_label }}" required></label>
        <label>Mulai<input type="date" name="starts_on" value="{{ $p->starts_on?->toDateString() }}"></label>
        <label>Selesai<input type="date" name="ends_on" value="{{ $p->ends_on?->toDateString() }}"></label>
        <label class="full">Isi<input name="body" value="{{ $p->body }}" required></label>
        <label class="check"><input type="checkbox" name="active" value="1" @checked($p->active)> Aktif</label>
        <button>Simpan</button>
      </form>
    @endforeach
  </section>

  <section>
    <h2>Sampai mana orang scroll cerita</h2>
    @if($stats['story'])
      <div class="scroll"><table><thead><tr><th>Paket</th><th>Chapter</th><th>Dilihat</th></tr></thead><tbody>
        @foreach($stats['story'] as $r)<tr><td>{{ $r['bundle'] }}</td><td>{{ $r['chapter'] }}</td><td>{{ $r['views'] }}</td></tr>@endforeach
      </tbody></table></div>
    @else
      <p>Belum ada data. Angka muncul setelah ada yang membuka halaman cerita.</p>
    @endif
  </section>

  <section>
    <h2>Link per CS</h2>
    <p>Kirim link ini saat follow up, supaya chat masuk ke CS yang sama dan kliknya tercatat.</p>
    <div class="scroll"><table><thead><tr><th>CS</th><th>Link</th><th>Kunjungan</th><th>Klik WA</th><th>Status</th></tr></thead><tbody>
      @foreach($agents as $a)
        <tr><td>{{ $a->name }} ({{ $a->wa_number }})</td><td><code>{{ url('/?cs='.$a->code) }}</code></td><td>{{ $stats['by_link'][$a->code]['visits'] ?? 0 }}</td><td>{{ $stats['by_link'][$a->code]['clicks'] ?? 0 }}</td>
          <td><form method="post" action="{{ route('admin.agent.toggle', $a) }}">@csrf<button aria-pressed="{{ $a->active ? 'true' : 'false' }}">{{ $a->active ? 'Aktif' : 'Nonaktif' }}</button></form></td></tr>
      @endforeach
      <tr><td>Profil WA bisnis</td><td><code>{{ url('/?src=profil') }}</code></td><td>{{ $stats['by_link']['profil']['visits'] ?? 0 }}</td><td>{{ $stats['by_link']['profil']['clicks'] ?? 0 }}</td><td></td></tr>
    </tbody></table></div>
    <form method="post" action="{{ route('admin.agent') }}" class="promo">@csrf
      <label>Kode link<input name="code" placeholder="cs1" required></label>
      <label>Nama CS<input name="name" required></label>
      <label>Nomor WA<input name="wa_number" placeholder="628..." inputmode="numeric" required></label>
      <button>Tambah atau ubah CS</button>
    </form>
  </section>
</main>
@endsection
