@extends('layout')
@section('title', 'Cek kulit')
@section('back', 'Cek kulit')
@section('content')
<section class="block">
  <div>
    <h1>Cek kulitmu lewat 3 pertanyaan</h1>
    <p class="muted">Tanpa foto. Hasilnya perkiraan untuk memilih paket, bukan pemeriksaan dokter.</p>
  </div>
  @if($errors->any())<p class="quiz-error" role="alert">{{ $errors->first() }}</p>@endif
  <form method="post" action="{{ route('skin_check.submit') }}" class="quiz">@csrf
    @foreach($questions as $key => [$question, $options])
      <fieldset>
        <legend><span class="muted">{{ $loop->iteration }}.</span> {{ $question }}</legend>
        @foreach($options as $value => $label)
          <label class="opt"><input type="radio" name="{{ $key }}" value="{{ $value }}" @checked(old($key) === $value) required> <span>{{ $label }}</span></label>
        @endforeach
      </fieldset>
    @endforeach
    <button class="btn solid wide">Lihat hasil</button>
  </form>
  <p class="small muted">Jawabanmu dicatat tanpa nama dan nomor HP, supaya kami tahu keluhan apa yang paling sering muncul.</p>
  <a class="btn wide" href="{{ route('wa') }}" rel="nofollow">Mau langsung tanya CS? Chat WhatsApp</a>
</section>
@endsection
