@extends('layout')
@section('title', 'Kirish · RKS kartochkalar')
@section('subtitle', 'mutaxassis kirishi')
@section('content')
<div class="card" style="max-width:380px;margin:40px auto">
  <h2>Mutaxassis kirishi</h2>
  <p class="muted">Yangi ekskavator, sort yoki samosval qo'shish uchun. Chop etish uchun kirish shart emas.</p>
  <form method="post" action="{{ url('/login') }}">
    @csrf
    <p><label>Login<br><input type="text" name="login" value="{{ old('login') }}" required autofocus autocomplete="username"></label></p>
    <p><label>Parol<br><input type="password" name="password" required autocomplete="current-password"></label></p>
    <p><label><input type="checkbox" name="eslab" value="1"> Eslab qolish</label></p>
    <button class="p" type="submit">Kirish</button>
  </form>
</div>
@endsection
