@extends('admin.shell')
@section('lead', 'Urutan pakai per bundle: langkah pagi, siang, dan malam, lengkap dengan foto produk dan tips. Panduan yang dimatikan tidak tampil di web, walau isinya tetap tersimpan.')
@section('page')
<section class="card flush">
  <table class="tbl">
    <thead><tr><th>Bundle</th><th>Langkah</th><th>Tips</th><th>Status</th><th><span class="sr">Aksi</span></th></tr></thead>
    <tbody>
    @foreach($bundles as $b)
      @php $steps = $b->guideSteps()->get(); @endphp
      <tr class="{{ $b->published ? '' : 'is-off' }}">
        <td class="name"><b>{{ $b->name }}</b>@unless($b->published)<span class="chip off">Bundle tidak tampil</span>@endunless</td>
        <td>@if($steps->isEmpty())<span class="chip off">Belum ada</span>@else{{ $steps->count() }} <span class="sub">{{ $steps->pluck('time_of_day')->unique()->map(fn ($t) => ucfirst($t))->implode(', ') }}</span>@endif</td>
        <td>{{ $b->guideTips()->count() }}</td>
        <td>
          @if($steps->isNotEmpty())
            <form method="post" action="{{ route('admin.guide.toggle', $b) }}">@csrf
              <button class="tag" aria-pressed="{{ $b->guide_live ? 'true' : 'false' }}" title="Klik untuk {{ $b->guide_live ? 'matikan' : 'nyalakan' }}">Tampil</button>
            </form>
          @endif
        </td>
        <td><a class="btn ghost" href="{{ route('admin.guide', $b) }}">{{ $steps->isEmpty() ? 'Buat panduan' : 'Ubah' }}</a></td>
      </tr>
    @endforeach
    </tbody>
  </table>
</section>
<p class="note">Kartu panduan di Home dinyalakan lewat menu Tampilan web.</p>
@endsection
