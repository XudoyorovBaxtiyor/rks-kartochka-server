@extends('layout')
@section('title', 'RKS · Kartochkalarni chop etish')
@section('subtitle', "ko'rish va chop etish")
@section('content')
<div class="card muted">
  <b>Ekskavator</b>: A4, oq qog'oz. <b>Sort</b>: A4, pastki qismi qora. <b>Garaj</b>: A4 ning yarmi (yotiq), oynaning tepasiga yopishtiriladi.
  Kerakli kartochkalarni galochka bilan belgilang, pastda qanday chiqishini ko'rasiz.
  Ro'yxatda yo'q yangi ekskavator, sort yoki samosval kerak bo'lsa — <b>mutaxassisga murojaat qiling</b>.
</div>
<div class="row">
  <div class="card" style="flex:1 1 260px" data-t="ekskavator"><h2>Ekskavatorlar <span class="muted cnt"></span></h2></div>
  <div class="card" style="flex:0 1 300px" data-t="sort"><h2>Sortlar <span class="muted cnt"></span></h2></div>
  <div class="card" style="flex:1 1 260px" data-t="garaj"><h2>Garajlar (samosvallar) <span class="muted cnt"></span></h2></div>
</div>
<div class="card">
  <div class="row" style="align-items:flex-end">
    <div style="flex:0 0 130px"><div class="muted">Har biridan nusxa</div><input id="n" type="number" min="1" max="50" value="1" oninput="prev()"></div>
    <div><button class="p" style="padding:9px 18px" onclick="chop()">🖨 Chop etish sahifasini ochish</button></div>
    <div class="muted" style="flex:1 1 300px" id="sum">Kartochkalarni galochka bilan belgilang.</div>
  </div>
  <div class="muted" style="margin-top:8px">Chop etishda: qog'oz <b>A4</b>, masshtab <b>100%</b>, "Fon grafikasi / Background graphics" yoqilgan bo'lsin.
    Garaj tasmalari bitta varaqqa ikkitadan chiqadi — chiziqdan qirqing.</div>
</div>
<div class="card"><h2>Oldindan ko'rish</h2><div class="prev" id="prev"></div></div>
@endsection

@push('head')
<style>
  .prev{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-start}
  .prev figure{margin:0;background:#fff;border:1px solid var(--line);border-radius:6px;padding:6px;text-align:center}
  .prev img{display:block;height:230px;width:auto;box-shadow:0 1px 4px rgba(0,0,0,.25)}
  .prev img.g{height:115px}
  .prev figcaption{font-size:12px;color:var(--muted);margin-top:4px}
</style>
@endpush

@push('scripts')
<script>
const URL_ROYXAT = @json(route('royxat', [], false));
const URL_SVG = @json(route('kartochka.svg', [], false));
const URL_CHOP = @json(route('kartochka.chop', [], false));
const T = ['ekskavator','sort','garaj'], N = {ekskavator:'Ekskavator', sort:'Sort', garaj:'Garaj'};
const data = {ekskavator:[], sort:[], garaj:[]}, sel = {ekskavator:new Set(), sort:new Set(), garaj:new Set()};
const $ = s => document.querySelector(s);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function toast(m){ const t=$('#toast'); t.textContent=m; t.style.display='block'; clearTimeout(t._h); t._h=setTimeout(()=>t.style.display='none',4000); }
function box(t){ return document.querySelector(`.card[data-t="${t}"]`); }
for(const t of T){
  box(t).insertAdjacentHTML('beforeend', `<div class="tools"><input type="text" placeholder="qidirish" oninput="render('${t}')">
    <button onclick="all_('${t}',true)">✓ Hammasi</button><button onclick="all_('${t}',false)">✕</button></div><div class="list"></div>`);
}
async function load(){
  try { const r = await fetch(URL_ROYXAT, {cache:'no-store'}); if(!r.ok) throw new Error('HTTP '+r.status);
    const j = await r.json(); for(const t of T){ data[t] = j[t] || []; render(t); } prev();
  } catch(e){ toast('Ro\'yxatni olib bo\'lmadi: '+e.message); }
}
function render(t){
  const q = (box(t).querySelector('.tools input').value || '').trim().toUpperCase();
  const rows = data[t].filter(x => !q || String(x.raqam).toUpperCase().includes(q));
  box(t).querySelector('.list').innerHTML = rows.map(x => `<label><input type="checkbox" value="${esc(x.raqam)}" ${sel[t].has(x.raqam)?'checked':''}
     onchange="tick('${t}',this)"><b>${esc(x.raqam)}</b><span class="mk">${x.zaxira?'<i title="Oldindan yaratilgan, kamera spravochnikida hali yo\'q">zaxira</i> · ':''}marker ${x.marker}</span></label>`).join('')
     || '<div class="muted" style="padding:6px">Topilmadi</div>';
  box(t).querySelector('.cnt').textContent = `(${data[t].length} ta${sel[t].size ? ', belgilangan '+sel[t].size : ''})`;
}
function tick(t, cb){ cb.checked ? sel[t].add(cb.value) : sel[t].delete(cb.value); render(t); prev(); }
function all_(t, on){
  box(t).querySelectorAll('.list input').forEach(cb => on ? sel[t].add(cb.value) : sel[t].delete(cb.value));
  if(!on && !(box(t).querySelector('.tools input').value || '').trim()) sel[t].clear();
  render(t); prev();
}
function chosen(){ const o={}; for(const t of T) o[t] = data[t].map(x=>x.raqam).filter(v => sel[t].has(v)); return o; }
function prev(){
  const n = Math.max(1, Math.min(50, +$('#n').value || 1)), c = chosen(), items = [];
  for(const t of T) for(const v of c[t]){
    const m = (data[t].find(x=>x.raqam===v)||{}).marker;
    items.push(`<figure><img class="${t==='garaj'?'g':''}" loading="lazy" src="${URL_SVG}?tur=${t}&raqam=${encodeURIComponent(v)}&m=${m}">
      <figcaption>${N[t]} <b>${esc(v)}</b></figcaption></figure>`);
  }
  $('#prev').innerHTML = items.join('') || '<div class="muted">Hali hech narsa belgilanmagan.</div>';
  const a4 = (c.ekskavator.length + c.sort.length) * n + Math.ceil(c.garaj.length * n / 2);
  $('#sum').innerHTML = items.length
    ? `Belgilangan: ekskavator <b>${c.ekskavator.length}</b>, sort <b>${c.sort.length}</b>, garaj <b>${c.garaj.length}</b> · har biridan ${n} nusxa · jami <b>${a4}</b> ta A4 varaq`
    : 'Kartochkalarni galochka bilan belgilang.';
}
function chop(){
  const c = chosen(), q = new URLSearchParams(); let any = false;
  for(const t of T) if(c[t].length){ q.set(t, c[t].join(',')); any = true; }
  if(!any) return toast('Avval kartochkalarni galochka bilan belgilang');
  q.set('n', Math.max(1, Math.min(50, +$('#n').value || 1)));
  if(!window.open(URL_CHOP + '?' + q.toString(), '_blank')) toast('Brauzer yangi oynani blokladi — ruxsat bering');
}
load();
</script>
@endpush
