<!doctype html>
@php $cat = config('brand.chat_url') && \App\Models\Setting::flag('chat_cat') && ! View::hasSection('bare'); @endphp
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'Paket, promo, dan cara pakai') · {{ brand_name() }}</title>
<meta name="description" content="Paket, promo, dan cara pakai {{ brand_name() }}. Pesan langsung lewat WhatsApp CS.">
<meta property="og:title" content="Paket, promo, dan cara pakai {{ brand_name() }}.">
<meta property="og:description" content="Pesan langsung lewat WhatsApp CS.">
<meta property="og:image" content="{{ brand_img('og-share.jpg') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Instrument+Serif&family=Plus+Jakarta+Sans:wght@400;600;700&family=Manrope:wght@400;600;700;800&display=swap">
<link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
</head>
<body class="{{ config('brand.key') }} {{ $cat ? 'has-cat' : '' }}" @hasSection('viewed') data-bundle="@yield('viewed')" @endif @if(request()->attributes->get('pv')) data-pv="{{ request()->attributes->get('pv') }}" @endif>
<div class="page wide">
  @unless(View::hasSection('bare'))
  <header class="top">
    @hasSection('back')
      <a class="back" href="@yield('up', route('home'))" data-back aria-label="Kembali"><svg width="22" height="22" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><path d="M12.5 4 6.5 10l6 6"/></svg></a>
      <span class="title">@yield('back')</span>
      <a href="{{ route('home') }}" class="logo small-logo">{{ brand_name() }}</a>
    @else
      <a href="{{ route('home') }}" class="logo">{{ brand_name() }}</a>
      @unless(request()->routeIs('home'))<a href="{{ route('bundles') }}">Semua paket</a>@endunless
    @endif
  </header>
  @endunless
  <main>@yield('content')</main>
  <div class="sticky {{ View::hasSection('bare') ? 'bare-cookie' : '' }}">
    <p class="cookie" hidden>Kami pakai cookie untuk menghitung kunjungan. Tidak ada nama atau nomor HP yang disimpan. <button type="button">Oke</button></p>
    @unless(View::hasSection('bare'))
      @if($cat)@include('partials.chat-cat')@endif
      @hasSection('sticky')
        @yield('sticky')
      @else
        <span><small>Bingung pilih paket?</small><b>Tanya CS dulu</b></span><a class="btn solid" href="{{ route('wa') }}" rel="nofollow">Chat WhatsApp</a>
      @endif
    @endunless
  </div>
</div>
@if($recentOrders->isNotEmpty() && ! View::hasSection('bare'))
  <div class="notif" hidden role="status" data-rows="{{ $recentOrders->map(fn ($o) => "{$o->label()} di {$o->city} membeli {$o->bundle_name}")->toJson() }}"><span></span><button type="button" aria-label="Tutup notifikasi">&times;</button></div>
@endif
<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
</body>
</html>
