@extends('admin.shell')
@section('lead', 'Kirim link ini saat follow up. Chat masuk ke CS pemilik link, dan kunjungan serta kliknya tercatat per CS.')
@section('page')
@php $rows = $agents->map(fn ($a) => ['agent' => $a, 'name' => $a->name, 'sub' => $a->wa_number, 'link' => url('/?cs='.$a->code), 'n' => $stats['by_link'][$a->code] ?? ['visits' => 0, 'clicks' => 0]])
  ->push(['agent' => null, 'name' => 'Profil WA bisnis', 'sub' => 'Untuk link di profil', 'link' => url('/?src=profil'), 'n' => $stats['by_link']['profil'] ?? ['visits' => 0, 'clicks' => 0]]); @endphp
<div class="grid-side">
  <section class="card flush">
    <table class="tbl links">
      <thead><tr><th>CS</th><th>Link</th><th class="num">Kunjungan 7 hr</th><th class="num">Klik WA 7 hr</th><th>Status</th></tr></thead>
      <tbody>
      @foreach($rows as $r)
        <tr class="{{ $r['agent'] && ! $r['agent']->active ? 'is-off' : '' }}">
          <td class="name"><b>{{ $r['name'] }}</b><span class="sub">{{ $r['sub'] }}</span></td>
          <td data-label="Link"><span class="copy"><input value="{{ $r['link'] }}" readonly aria-label="Link {{ $r['name'] }}"><button type="button" class="btn ghost" data-copy="{{ $r['link'] }}">Salin</button></span></td>
          <td class="num" data-label="Kunjungan 7 hari">{{ $r['n']['visits'] }}</td>
          <td class="num" data-label="Klik WA 7 hari">{{ $r['n']['clicks'] }}</td>
          <td>
            @if($r['agent'])
              <form method="post" action="{{ route('admin.agent.toggle', $r['agent']) }}">@csrf
                <button class="tag" aria-pressed="{{ $r['agent']->active ? 'true' : 'false' }}" aria-label="CS {{ $r['name'] }} aktif">Aktif</button>
              </form>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
    @if($agents->isEmpty())<p class="empty">Belum ada CS. Isi form Tambah atau ubah CS, lalu link-nya muncul di sini.</p>@endif
  </section>

  <form method="post" action="{{ route('admin.agent') }}" class="card add-cs">@csrf
    <header class="card-head"><h2>Tambah atau ubah CS</h2></header>
    <p class="note">Kode yang sudah ada akan diperbarui.</p>
    <label>Kode link<input name="code" placeholder="cs1" required></label>
    <label>Nama CS<input name="name" required></label>
    <label>Nomor WA<input name="wa_number" placeholder="628..." inputmode="numeric" required></label>
    <button class="btn">Simpan CS</button>
  </form>
</div>
@endsection
