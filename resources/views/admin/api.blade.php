@extends('admin.shell')
@section('lead', 'Token untuk aplikasi lain (REST API, hanya baca) dan untuk Claude lewat MCP. Tidak ada data customer yang bisa diambil dari sini.')
@section('page')
@php
  $mcpUrl = url('/mcp');
  $apiUrl = url('/api/v1');
  $server = 'katalog-'.config('brand.key');
  $issued = session('issued');
  $statusLabel = ['active' => 'Aktif', 'revoked' => 'Dicabut', 'expired' => 'Kedaluwarsa'];
  $cmd = fn ($t) => 'claude mcp add --transport http '.$server.' '.$mcpUrl.' --header "Authorization: Bearer '.$t.'"';
  $curl = fn ($t) => 'curl -H "Authorization: Bearer '.$t.'" '.$apiUrl.'/analitik?hari=7';
@endphp

@if($issued)
  <section class="card issued" aria-labelledby="issued-h">
    <header class="card-head"><h2 id="issued-h">Token {{ \App\Models\ApiToken::KINDS[$issued['kind']] }} baru</h2></header>
    <p class="note">Hanya tampil sekali. Simpan di tempat aman. Kalau hilang, cabut lalu buat token baru.</p>
    <span class="copy"><input value="{{ $issued['plain'] }}" readonly aria-label="Token baru"><button type="button" class="btn" data-copy="{{ $issued['plain'] }}">Salin token</button></span>
    @php $ready = $issued['kind'] === 'mcp' ? $cmd($issued['plain']) : $curl($issued['plain']); @endphp
    <p class="note">{{ $issued['kind'] === 'mcp' ? 'Perintah pasang di Claude Code, token sudah terisi:' : 'Contoh panggilan, token sudah terisi:' }}</p>
    <span class="copy"><input value="{{ $ready }}" readonly aria-label="Perintah siap pakai"><button type="button" class="btn ghost" data-copy="{{ $ready }}">Salin</button></span>
  </section>
@endif

<div class="grid-side api-grid">
  <div class="stack">
    <section class="card flush">
      <table class="tbl links tokens">
        <thead><tr><th>Token</th><th>Akses</th><th>Terakhir dipakai</th><th>Berlaku sampai</th><th>Status</th></tr></thead>
        <tbody>
        @foreach($tokens as $t)
          @php $st = $t->status(); @endphp
          <tr class="{{ $st === 'active' ? '' : 'is-off' }}">
            <td class="name"><b>{{ $t->name }}</b><span class="sub">{{ \App\Models\ApiToken::KINDS[$t->kind] }}, akhiran {{ $t->hint }}</span></td>
            <td data-label="Akses">{{ collect($t->scopes)->map(fn ($s) => \App\Models\ApiToken::SCOPES[$s] ?? $s)->join(', ') }}</td>
            <td data-label="Terakhir dipakai">{{ $t->last_used_at?->translatedFormat('j M Y H:i') ?? 'Belum pernah' }}</td>
            <td data-label="Berlaku sampai">{{ $t->expires_at?->translatedFormat('j M Y') ?? 'Tanpa batas' }}</td>
            <td data-label="Status">
              @if($st === 'active')
                <form method="post" action="{{ route('admin.token.revoke', $t) }}" onsubmit="return confirm('Cabut token {{ e($t->name) }}? Aplikasi yang memakainya langsung ditolak.')">@csrf
                  <button class="btn ghost danger">Cabut</button>
                </form>
              @else
                <span class="state">{{ $statusLabel[$st] }}</span>
              @endif
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
      @if($tokens->isEmpty())<p class="empty">Belum ada token. Buat lewat form Buat token, lalu pasang di aplikasi atau di Claude.</p>@endif
    </section>

    <section class="card">
      <header class="card-head"><h2>Pasang MCP di Claude</h2></header>
      <p class="note">Untuk Claude Code dan aplikasi lain yang bisa mengirim header Authorization. Ganti TOKEN_MCP dengan token jenis MCP.</p>
      <dl class="how">
        <dt>URL server</dt>
        <dd><span class="copy"><input value="{{ $mcpUrl }}" readonly aria-label="URL MCP"><button type="button" class="btn ghost" data-copy="{{ $mcpUrl }}">Salin</button></span></dd>
        <dt>Claude Code</dt>
        <dd><pre>{{ $cmd('TOKEN_MCP') }}</pre></dd>
        <dt>Config JSON</dt>
        <dd><pre>{{ json_encode(['mcpServers' => [$server => ['type' => 'http', 'url' => $mcpUrl, 'headers' => ['Authorization' => 'Bearer TOKEN_MCP']]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></dd>
        <dt>Tool</dt>
        <dd>Baca analitik: get-click-stats, get-analytics. Baca paket dan promo: list-catalog. Ubah katalog: set-featured, set-metrics, update-promo, publish-bundle-story, add-recent-orders. Claude hanya melihat tool yang aksesnya dicentang.</dd>
        <dt>Token server</dt>
        <dd>Token MCP_TOKEN di file .env tetap berlaku dengan akses penuh, dipakai sinkron data dari FairTrack. Gantinya hanya lewat server.</dd>
      </dl>
    </section>

    <section class="card">
      <header class="card-head"><h2>REST API</h2></header>
      <p class="note">Kirim token jenis REST API di header Authorization. Batas 120 panggilan per menit per token.</p>
      <table class="tbl links endpoints">
        <thead><tr><th>Endpoint</th><th>Isi</th><th>Akses</th></tr></thead>
        <tbody>
          <tr><td class="name"><code>GET /api/v1/ringkasan?hari=7</code></td><td data-label="Isi">Kunjungan, klik WA per paket, per link CS</td><td data-label="Akses">Baca analitik</td></tr>
          <tr><td class="name"><code>GET /api/v1/analitik?hari=30</code></td><td data-label="Isi">Funnel, halaman keluar, sumber, device, scroll</td><td data-label="Akses">Baca analitik</td></tr>
          <tr><td class="name"><code>GET /api/v1/paket</code></td><td data-label="Isi">Paket yang tampil, harga, link</td><td data-label="Akses">Baca paket dan promo</td></tr>
          <tr><td class="name"><code>GET /api/v1/promo</code></td><td data-label="Isi">Promo dan periodenya</td><td data-label="Akses">Baca paket dan promo</td></tr>
        </tbody>
      </table>
      <pre>{{ $curl('TOKEN_API') }}</pre>
    </section>
  </div>

  <form method="post" action="{{ route('admin.token') }}" class="card add-cs">@csrf
    <header class="card-head"><h2>Buat token</h2></header>
    <label>Nama<input name="name" value="{{ old('name') }}" placeholder="Contoh: Claude Fai" maxlength="60" required></label>
    <fieldset class="choice">
      <legend>Jenis</legend>
      @foreach(\App\Models\ApiToken::KINDS as $k => $label)
        <label class="check"><input type="radio" name="kind" value="{{ $k }}" @checked(old('kind', 'mcp') === $k)> {{ $label }}</label>
      @endforeach
    </fieldset>
    <fieldset class="choice">
      <legend>Akses</legend>
      @foreach(\App\Models\ApiToken::SCOPES as $s => $label)
        <label class="check"><input type="checkbox" name="scopes[]" value="{{ $s }}" @checked(in_array($s, old('scopes', ['analytics:read', 'catalog:read']), true))> {{ $label }}</label>
      @endforeach
    </fieldset>
    <label>Masa berlaku
      <select name="days">
        @foreach([30 => '30 hari', 90 => '90 hari', 365 => '1 tahun', 0 => 'Tanpa batas'] as $d => $label)
          <option value="{{ $d }}" @selected((int) old('days', 90) === $d)>{{ $label }}</option>
        @endforeach
      </select>
    </label>
    <p class="note">Ubah katalog hanya untuk MCP. Centang kalau Claude perlu mengubah pin, promo, atau angka penjualan.</p>
    <button class="btn">Buat token</button>
    <p class="note">Token disimpan sebagai hash. Admin juga tidak bisa melihatnya lagi setelah halaman ini ditutup.</p>
  </form>
</div>
@endsection
