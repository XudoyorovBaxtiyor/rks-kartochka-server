@extends('layout')
@section('title', 'RKS · Foydalanuvchilar')
@section('subtitle', 'foydalanuvchilar')
@section('content')
<div class="row">
  <div class="card" style="flex:1 1 280px;max-width:380px">
    <h2>Yangi foydalanuvchi</h2>
    <form method="post" action="{{ route('foydalanuvchilar.qosh') }}" autocomplete="off">
      @csrf
      <p><label>Familiya, ism<br><input type="text" name="name" value="{{ old('name') }}" required maxlength="255"></label></p>
      <p><label>Login (kichik lotin harflari)<br><input type="text" name="login" value="{{ old('login') }}" required maxlength="64"></label></p>
      <p><label>Parol (kamida 8 belgi)<br><input type="text" name="password" required minlength="8" maxlength="72"></label></p>
      <button class="p" type="submit">Yaratish</button>
    </form>
    <p class="muted">Login va parolni foydalanuvchiga o'zingiz bering. Parol keyin ko'rsatilmaydi, faqat almashtirish mumkin.</p>
  </div>
  <div class="card" style="flex:3 1 480px;overflow-x:auto">
    <h2>Foydalanuvchilar <span class="muted">({{ $users->count() }})</span></h2>
    <table style="width:100%;border-collapse:collapse">
      <tr class="muted" style="text-align:left"><th>Login</th><th>Ism</th><th>Yangi parol</th><th></th></tr>
      @foreach ($users as $u)
      <tr style="border-top:1px solid var(--line)">
        <td style="padding:8px 8px 8px 0"><b>{{ $u->login }}</b> @if ($u->isAdmin())<span class="b b-faol">admin</span>@endif</td>
        <td style="padding:8px 8px 8px 0">{{ $u->name }}</td>
        <td style="padding:8px 8px 8px 0">
          <form method="post" action="{{ route('foydalanuvchilar.parol', $u) }}" class="tools" style="margin:0" autocomplete="off">
            @csrf
            <input type="text" name="password" aria-label="{{ $u->login }} uchun yangi parol" required minlength="8" maxlength="72">
            <button type="submit">Almashtirish</button>
          </form>
        </td>
        <td>
          @unless ($u->isAdmin())
          <form method="post" action="{{ route('foydalanuvchilar.ochir', $u) }}" style="margin:0" onsubmit="return confirm('Foydalanuvchi o\'chirilsinmi?')">
            @csrf
            <button type="submit" class="d">O'chirish</button>
          </form>
          @endunless
        </td>
      </tr>
      @endforeach
    </table>
  </div>
</div>
@endsection
