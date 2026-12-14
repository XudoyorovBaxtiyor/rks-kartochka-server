@extends('layout')
@section('title', 'RKS · Raqamlarni boshqarish')
@section('subtitle', 'mutaxassis')
@section('content')
<div class="card muted">
  <b>Faol</b> — haqiqiy raqam, kamera spravochnikiga kiradi (o'qilgan raqam shu ro'yxat bilan tekshiriladi).
  <b>Zaxira</b> — oldindan yaratilgan, kartochkasini chop etish mumkin, lekin spravochnikda yo'q.
  <b>Olib tashlangan</b> — ro'yxatlarda ko'rinmaydi, marker ID si band qoladi.<br>
  Marker ID bir marta beriladi va <b>hech qachon o'zgarmaydi</b> — bosilgan kartochkalar yaroqli qoladi.
  Kamera veb-ilovasi o'zgarishlarni bir necha daqiqada o'zi oladi.
  <span style="float:right">Lug'atlar: ekskavator {{ $lugat['ekskavator'] }} · sort {{ $lugat['sort'] }} (teskari) · garaj {{ $lugat['garaj'] }} · versiya {{ $versiya }}</span>
</div>
<div class="row">
@foreach (['ekskavator' => 'Ekskavatorlar', 'sort' => 'Sortlar', 'garaj' => 'Garajlar (samosvallar)'] as $tur => $sarlavha)
  @php($list = $rows[$tur])
  <div class="card adm" style="flex:1 1 330px" data-t="{{ $tur }}">
    <h2>{{ $sarlavha }}
      <span class="muted">(faol {{ collect($list)->where('holat','faol')->count() }},
        zaxira {{ collect($list)->where('holat','zaxira')->count() }},
        olib {{ collect($list)->where('holat','olib')->count() }})</span></h2>
    <form method="post" action="{{ route('admin.qosh') }}" class="tools">
      @csrf
      <input type="hidden" name="tur" value="{{ $tur }}">
      <input type="text" name="raqam" placeholder="{{ $tur === 'garaj' ? 'masalan 701' : ($tur === 'sort' ? 'masalan 8' : 'masalan 72 yoki 25Г') }}" required maxlength="20">
      <button class="p" type="submit">Qo'shish</button>
    </form>
    <div class="tools">
      <input type="text" class="q" placeholder="qidirish" oninput="filtr(this)">
      <select class="h" onchange="filtr(this)" style="border:1px solid #d1d5db;border-radius:6px;padding:6px">
        <option value="">hammasi</option><option value="faol">faol</option><option value="zaxira">zaxira</option><option value="olib">olib tashlangan</option>
      </select>
    </div>
    <form method="post" action="{{ route('admin.holat') }}">
      @csrf
      <input type="hidden" name="tur" value="{{ $tur }}">
      <div class="list">
        @foreach ($list as $r)
          <label data-r="{{ $r->raqam }}" data-h="{{ $r->holat }}" title="{{ $r->ozgartirgan ? 'oxirgi: '.$r->ozgartirgan.' '.$r->updated_at : '' }}">
            <input type="checkbox" name="raqamlar[]" value="{{ $r->raqam }}">
            <b>{{ $r->raqam }}</b>
            <span class="mk"><span class="b b-{{ $r->holat }}">{{ $r->holat === 'olib' ? 'olib tashlangan' : $r->holat }}</span> · marker {{ $r->marker }}</span>
          </label>
        @endforeach
      </div>
      <div class="tools" style="margin-top:8px">
        <button type="submit" name="holat" value="faol" title="Spravochnikka kiritish">✓ Faol qilish</button>
        <button type="submit" name="holat" value="zaxira">Zaxiraga</button>
        <button type="submit" name="holat" value="olib" class="d" onclick="return confirm('Belgilangan raqamlar ro\'yxatdan olib tashlansinmi? Marker ID lari band qoladi.')">Olib tashlash</button>
      </div>
    </form>
  </div>
@endforeach
</div>
@endsection

@push('scripts')
<script>
function filtr(el){
  const box = el.closest('.adm'), q = box.querySelector('.q').value.trim().toUpperCase(), h = box.querySelector('.h').value;
  box.querySelectorAll('.list label').forEach(l => {
    const ok = (!q || l.dataset.r.toUpperCase().includes(q)) && (!h || l.dataset.h === h);
    l.style.display = ok ? '' : 'none';
    if(!ok) l.querySelector('input').checked = false;
  });
}
</script>
@endpush
