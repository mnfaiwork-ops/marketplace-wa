@extends('layout')
@section('title', 'Semua paket')
@section('back', 'Semua paket')
@section('up', route('home'))
@section('content')
<nav class="chips" aria-label="Kebutuhan">
  <a class="btn" href="{{ route('bundles') }}" aria-current="{{ $need ? 'false' : 'true' }}">Semua</a>
  @foreach($needs as $key => $label)<a class="btn" href="{{ route('bundles', ['butuh' => $key]) }}" aria-current="{{ $need === $key ? 'true' : 'false' }}">{{ $label }}</a>@endforeach
</nav>
<section class="block">
  <p class="small muted">{{ $bundles->count() }} paket</p>
  <div class="list">
    @forelse($bundles as $bundle)
      @include('partials.bundle-card')
    @empty
      <p>Belum ada paket untuk kebutuhan ini. Tanya CS, nanti dibantu pilihkan.</p>
    @endforelse
  </div>
</section>
@endsection
