@extends('layout')
@section('title', $product->name)
@section('back', 'Produk')
@section('up', route('home'))
@section('content')
<section class="block">
  @if($product->image)<img src="{{ brand_img($product->image) }}" alt="{{ $product->name }}">@else<div class="slot">Foto {{ $product->short }}</div>@endif
  <h1>{{ $product->name }}</h1>
  <p class="price"><b>{{ rupiah($product->price) }}</b><span class="small muted">harga satuan</span></p>
  @if($product->summary)<p>{{ $product->summary }}</p>@endif
  @if($product->bpom)<p class="small muted">{{ $product->bpom }}</p>@endif
</section>
@if($product->ingredients)
<section class="block"><h2>Kandungan</h2><div class="facts">@foreach($product->ingredients as [$name, $note])<div><b>{{ $name }}</b>{{ $note }}</div>@endforeach</div></section>
@endif
@if($product->how_to)
<section class="block"><h2>Cara pakai</h2><p>{{ $product->how_to }}</p></section>
@endif
@if($bundles->isNotEmpty())
<section class="block">
  <h2>Ada juga dalam paket</h2>
  @foreach($bundles as $bundle) @include('partials.bundle-card') @endforeach
</section>
@endif
@endsection
@section('sticky')
  <span><small>{{ $product->short }}</small><b>{{ rupiah($product->price) }}</b></span><a class="btn solid" href="{{ route('wa', ['produk' => $product->slug]) }}" rel="nofollow">Pesan lewat WhatsApp</a>
@endsection
