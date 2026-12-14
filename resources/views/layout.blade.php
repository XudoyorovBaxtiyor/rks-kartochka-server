<!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>@yield('title', 'RKS kartochkalar')</title>
<style>
  :root{--bg:#f3f4f6;--card:#fff;--line:#e5e7eb;--text:#111827;--muted:#6b7280;--acc:#2563eb;--ok:#047857;--warn:#b45309;--bad:#b91c1c}
  *{box-sizing:border-box}
  body{margin:0;background:var(--bg);color:var(--text);font:14px/1.45 "Segoe UI",Inter,Arial,sans-serif}
  header{background:#1f2430;color:#fff;padding:12px 22px;display:flex;align-items:center;gap:18px;flex-wrap:wrap}
  header .t{font-weight:700;font-size:17px}
  header .s{color:#aab;font-size:13px}
  header nav{margin-left:auto;display:flex;gap:14px;align-items:center}
  header a{color:#cfd8ff;text-decoration:none}
  header a:hover{text-decoration:underline}
  header form{margin:0}
  header button{background:none;border:1px solid #556;color:#dde;border-radius:6px;padding:4px 10px;cursor:pointer}
  main{padding:16px 20px;max-width:1400px;margin:0 auto}
  .card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:14px 16px;margin-bottom:14px}
  h2{font-size:15px;margin:0 0 10px}
  .muted{color:var(--muted);font-size:13px}
  .row{display:flex;gap:14px;flex-wrap:wrap;align-items:stretch}
  .tools{display:flex;gap:6px;margin-bottom:6px;flex-wrap:wrap}
  input[type=text],input[type=number],input[type=password]{border:1px solid #d1d5db;border-radius:6px;padding:7px 9px;font:inherit;width:100%}
  .tools input{flex:1;min-width:60px;width:auto}
  button,.btn{border:1px solid #d1d5db;background:#fff;border-radius:6px;padding:7px 12px;font:inherit;cursor:pointer;white-space:nowrap;color:inherit;text-decoration:none;display:inline-block}
  button:hover,.btn:hover{background:#f9fafb}
  button.p{background:var(--acc);border-color:var(--acc);color:#fff;font-weight:600}
  button.p:hover{background:#1d4ed8}
  button.d{color:var(--bad);border-color:#fecaca}
  .list{height:340px;overflow:auto;border:1px solid var(--line);border-radius:6px;padding:4px 6px}
  .list label{display:flex;align-items:center;gap:8px;padding:3px 4px;border-radius:4px;cursor:pointer;font:15px Consolas,monospace}
  .list label:hover{background:#eef2ff}
  .list input{width:18px;height:18px;margin:0}
  .mk{color:var(--muted);font-size:12px;margin-left:auto}
  .b{font:11px "Segoe UI",Arial;border-radius:10px;padding:1px 7px}
  .b-faol{background:#d1fae5;color:var(--ok)} .b-zaxira{background:#fef3c7;color:var(--warn)} .b-olib{background:#fee2e2;color:var(--bad)}
  .msg{padding:10px 14px;border-radius:8px;margin-bottom:14px}
  .msg.ok{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46}
  .msg.err{background:#fef2f2;border:1px solid #fecaca;color:#991b1b}
  #toast{position:fixed;right:20px;bottom:20px;background:#1f2430;color:#fff;padding:10px 16px;border-radius:8px;display:none}
</style>
@stack('head')
</head>
<body>
<header>
  <span class="t">RKS · Kartochkalar</span>
  <span class="s">@yield('subtitle')</span>
  <nav>
    <a href="{{ route('chop') }}">Chop etish</a>
    @auth
      <a href="{{ route('admin') }}">Raqamlarni boshqarish</a>
      @can('foydalanuvchilar')<a href="{{ route('foydalanuvchilar') }}">Foydalanuvchilar</a>@endcan
      <span class="s">{{ auth()->user()->name }}</span>
      <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Chiqish</button></form>
    @else
      <a href="{{ route('login') }}">Mutaxassis kirishi</a>
    @endauth
  </nav>
</header>
<main>
  @if (session('status'))
    <div class="msg ok">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="msg err">{{ $errors->first() }}</div>
  @endif
  @yield('content')
</main>
<div id="toast"></div>
@stack('scripts')
</body>
</html>
