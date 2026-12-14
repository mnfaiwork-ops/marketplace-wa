@extends('layout')
@section('title', $bundle->name)
@section('viewed', $bundle->slug)
@section('content')
<div class="story">
  @foreach($bundle->story as $c)
    <section class="chapter" id="c{{ $loop->iteration }}" data-chapter="{{ $loop->iteration }}">
      @isset($c['image'])<img src="{{ brand_img($c['image']) }}" alt="{{ $c['alt'] ?? '' }}" @unless($loop->first) loading="lazy" @endunless>@endisset
      <p class="small muted">{{ sprintf('%02d / %02d', $loop->iteration, $loop->count) }}</p>
      <h1>{{ $c['title'] }}</h1>
      @if(!empty($c['body']))<p>{{ $c['body'] }}</p>@endif
      @isset($c['facts'])<div class="facts">@foreach($c['facts'] as [$name, $note])<div><b>{{ $name }}</b>{{ $note }}</div>@endforeach</div>@endisset
      @isset($c['routine'])<div class="facts">@foreach($c['routine'] as $time => $list)<div><b>{{ $time }}</b><ol style="margin:4px 0 0;padding-left:18px">@foreach($list as $step)<li>{{ $step }}</li>@endforeach</ol></div>@endforeach</div>@endisset
      @if(!empty($c['price']))
        @include('partials.price')
        @if($bundle->available)<a class="btn solid wide" href="{{ route('order', $bundle->slug) }}">Pesan {{ $bundle->name }} lewat WhatsApp</a>@endif
        <a class="btn wide" href="{{ route('bundles') }}">Lihat paket lain</a>
      @elseif(! $loop->last)
        <a href="#c{{ $loop->iteration + 1 }}" class="small">Lanjut</a>
      @endif
    </section>
  @endforeach
</div>
@endsection
@section('sticky')
  <span><small>{{ $bundle->name }}</small>@include('partials.price')</span>
  @if($bundle->available)<a class="btn solid" href="{{ route('order', $bundle->slug) }}">Pesan lewat WhatsApp</a>@else<a class="btn solid" href="{{ route('wa') }}" rel="nofollow">Tanya CS</a>@endif
@endsection
