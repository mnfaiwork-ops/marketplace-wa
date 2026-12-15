@extends('admin.layout')
@php
  $nav = [
    ['admin', null, 'Ringkasan', 'M3 3h7v9H3zM14 3h7v5h-7zM14 12h7v9h-7zM3 16h7v5H3z'],
    ['admin.page', 'analitik', 'Analitik', 'M3 3v18h18M7 15l4-4 3 3 6-6'],
    ['admin.page', 'paket', 'Paket', 'M21 8 12 3 3 8v8l9 5 9-5zM3 8l9 5 9-5M12 13v8'],
    ['admin.page', 'panduan', 'Panduan', 'M4 5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-2zM8 7h6M8 11h6'],
    ['admin.page', 'promo', 'Promo', 'M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8zM7.5 7.5h.01'],
    ['admin.page', 'cs', 'Link per CS', 'M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7'],
    ['admin.page', 'tampilan', 'Tampilan web', 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z'],
    ['admin.page', 'api', 'API & MCP', 'M15 7a4 4 0 1 1-3.9 5H3v3h3v3h3v-3h2.1A4 4 0 0 1 15 7zM16 11h.01'],
  ];
  $current = collect($nav)->first(fn ($n) => ($n[1] ?? 'ringkasan') === $page);
@endphp
@section('body')
<div class="shell">
  <header class="topbar">
    <span class="logo">{{ brand_name() }}<small>Katalog WA</small></span>
    <span class="top-act">
      <a class="ghost-btn" href="{{ route('home') }}" target="_blank" rel="noopener">Lihat web</a>
      <form method="post" action="{{ route('logout') }}">@csrf<button class="ghost-btn">Keluar</button></form>
    </span>
  </header>

  <div class="frame">
    <nav class="side" aria-label="Menu admin">
      <p class="side-label">Laporan</p>
      @foreach($nav as $i => [$route, $arg, $label, $icon])
        @if($i === 2)<p class="side-label">Kelola</p>@endif
        <a href="{{ route($route, $arg) }}" @if($current[2] === $label) aria-current="page" @endif>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg><span>{{ $label }}</span>
        </a>
      @endforeach
    </nav>

    <main class="content">
      <div class="page-head">
        <h1>{{ $current[2] }}</h1>
        @hasSection('lead')<p>@yield('lead')</p>@endif
      </div>
      @if(session('ok'))<p class="flash ok" role="status">{{ session('ok') }}</p>@endif
      @if($errors->any())<p class="flash error" role="alert">{{ $errors->first() }}</p>@endif
      @yield('page')
    </main>
  </div>
</div>
@endsection
