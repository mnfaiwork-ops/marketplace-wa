@extends('admin.layout')
@section('body')
<main class="login">
  <h1>Katalog WA {{ brand_name() }}</h1>
  @error('email')<p class="error" role="alert">{{ $message }}</p>@enderror
  <form method="post" action="{{ route('login') }}">
    @csrf
    <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
    <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="primary">Masuk</button>
  </form>
</main>
@endsection
