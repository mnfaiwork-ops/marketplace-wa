@extends('admin.shell')
@section('lead', 'Urutan di web: paket yang dipin dulu, lalu skor unit, GMV, dan repeat rate 30 hari, lalu nomor urut. Paket yang disembunyikan ada di paling bawah.')
@section('page')
<section class="card flush">
  <table class="tbl bundles">
    <thead>
      <tr>
        <th class="num">#</th><th>Paket</th><th>Harga promo</th><th>Harga coret</th><th>Promo sampai</th><th>No. urut</th><th>Status</th><th><span class="sr">Simpan</span></th>
      </tr>
    </thead>
    <tbody>
    @foreach($bundles as $b)
      @php $f = 'b'.$b->id; @endphp
      <tr class="{{ $b->published ? '' : 'is-off' }}">
        <td class="num rank">{{ $b->published ? $loop->iteration : '-' }}</td>
        <td class="name">
          <b>{{ $b->name }}</b>
          <span class="sub">Klik WA 7 hari: <b class="inline">{{ $stats['wa_by_bundle'][$b->slug] ?? 0 }}</b></span>
          <span class="sub">{{ $b->code ? $b->code.' · ' : '' }}Unit 30 hr {{ $b->units_30d ?? '-' }} · GMV {{ $b->gmv_30d !== null ? rupiah($b->gmv_30d) : '-' }} · Repeat {{ $b->repeat_rate !== null ? $b->repeat_rate.'%' : '-' }}</span>
          @unless($b->published)<span class="chip off">Tidak tampil di web</span>@endunless
        </td>
        <td data-label="Harga promo"><input form="{{ $f }}" type="number" name="price" value="{{ $b->price }}" inputmode="numeric" aria-label="Harga promo {{ $b->name }}"></td>
        <td data-label="Harga coret"><input form="{{ $f }}" type="number" name="was_price" value="{{ $b->was_price }}" inputmode="numeric" aria-label="Harga coret {{ $b->name }}"></td>
        <td data-label="Promo sampai"><input form="{{ $f }}" type="date" name="price_ends_on" value="{{ $b->price_ends_on?->toDateString() }}" aria-label="Promo {{ $b->name }} sampai"></td>
        <td data-label="No. urut"><input form="{{ $f }}" class="short" type="number" name="position" value="{{ $b->position }}" aria-label="Nomor urut {{ $b->name }}"></td>
        <td class="flags">
          @foreach(['published' => 'Tampil', 'available' => 'Stok ada', 'pinned' => 'Pin', 'draft' => 'Draft'] as $field => $label)
            <form method="post" action="{{ route('admin.toggle', [$b, $field]) }}">@csrf
              <button class="tag" aria-pressed="{{ $b->$field ? 'true' : 'false' }}" title="Klik untuk {{ $b->$field ? 'matikan' : 'nyalakan' }}">{{ $label }}</button>
            </form>
          @endforeach
        </td>
        <td class="save"><form id="{{ $f }}" method="post" action="{{ route('admin.bundle', $b) }}">@csrf<button class="btn">Simpan</button></form></td>
      </tr>
    @endforeach
    </tbody>
  </table>
</section>
<p class="note">Status yang berwarna sedang aktif. Klik sekali untuk mengubahnya, langsung tersimpan. Harga dan nomor urut baru tersimpan setelah tombol Simpan di barisnya ditekan.</p>
@endsection
