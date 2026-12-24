(function(){
var $=function(s,r){return (r||document).querySelector(s)},$$=function(s,r){return [].slice.call((r||document).querySelectorAll(s))};
var b=$('.burger'),n=$('#nav');
if(b)b.addEventListener('click',function(){var o=n.classList.toggle('open');b.setAttribute('aria-expanded',o);b.textContent=o?'Закрыть':'Меню'});
$$('[data-map]').forEach(function(m){$('button',m).addEventListener('click',function(){var f=document.createElement('iframe');f.src=m.dataset.map;f.title='Карта: склад угля';m.replaceChildren(f)})});
function goal(g){if(window.ym&&window.__ym)ym(window.__ym,'reachGoal',g)}
$$('a[href^="tel:"]').forEach(function(a){a.addEventListener('click',function(){goal('call')})});
$$('form.form').forEach(function(f){f.addEventListener('submit',function(e){
  e.preventDefault();var btn=$('button',f),msg=$('.form-msg',f);btn.disabled=true;msg.className='form-msg wide';msg.textContent='';
  fetch(f.action,{method:'POST',body:new FormData(f),headers:{Accept:'application/json'}}).then(function(r){return r.json()}).then(function(r){
    if(r.ok){f.reset();msg.classList.add('ok');msg.textContent='Заявка отправлена. Перезвоним в рабочее время.';goal('lead')}else msg.textContent=r.error;
  }).catch(function(){msg.textContent='Не получилось отправить. Проверьте интернет или позвоните нам.'}).then(function(){btn.disabled=false})})});
$$('[data-calc]').forEach(function(c){
  var a=c.elements.area,r=c.elements.area_r,t=0;
  function fmt(x,d){return x.toLocaleString('ru-RU',{maximumFractionDigits:d,minimumFractionDigits:d})}
  function run(){var s=Math.min(2000,Math.max(10,+a.value||0)),k=c.elements.kcal,o=k.options[k.selectedIndex],p=+o.dataset.price;
    t=s*c.elements.q.value/(k.value*1.163/1000*c.elements.k.value)/1000;t=Math.max(.1,Math.round(t*10)/10);
    $('[data-t]',c).textContent=fmt(t,1);
    $('[data-more]',c).textContent='Займёт около '+fmt(Math.max(.1,t*1.2),t<4?1:0)+' м³. Запас на морозы: ещё 10–15 %.'+(p?' Уголь без доставки: около '+fmt(Math.round(t*p/100)*100,0)+' ₽.':'')}
  c.addEventListener('input',function(e){if(e.target===r)a.value=r.value;if(e.target===a)r.value=a.value;run()});
  c.addEventListener('submit',function(e){e.preventDefault()});
  $('[data-calc-go]',c).addEventListener('click',function(){var f=$('#zayavka');if(f){f.elements.amount.value=fmt(t,1)+' т (расчёт на зиму)';var o=c.elements.kcal;f.elements.product.value=o.options[o.selectedIndex].text}});
  run()});
if(window.HTMLDialogElement)$$('[data-zoom]').forEach(function(a){a.addEventListener('click',function(e){e.preventDefault();
  var d=document.createElement('dialog'),i=new Image(),b=document.createElement('button');d.className='zoom';i.src=a.href;i.alt=$('img',a).alt;b.className='btn';b.textContent='Закрыть';d.append(i,b);document.body.append(d);
  d.addEventListener('click',function(){d.close()});d.addEventListener('close',function(){d.remove()});d.showModal()})});
var hv=$('video.hero-bg');if(hv&&matchMedia('(prefers-reduced-motion:reduce)').matches){hv.autoplay=false;hv.pause()}
var k=$('.cookie');
if(k){var id=+k.dataset.metrika,v=null;try{v=localStorage.getItem('metrika')}catch(e){}
  var on=function(){window.__ym=id;window.ym=window.ym||function(){(ym.a=ym.a||[]).push(arguments)};ym.l=+new Date;var s=document.createElement('script');s.async=1;s.src='https://mc.yandex.ru/metrika/tag.js';document.head.appendChild(s);ym(id,'init',{clickmap:true,trackLinks:true,accurateTrackBounce:true})};
  var set=function(x){try{localStorage.setItem('metrika',x)}catch(e){}k.hidden=true;if(x==='1')on()};
  if(v==='1')on();else if(v===null)k.hidden=false;
  $('[data-yes]',k).onclick=function(){set('1')};$('[data-no]',k).onclick=function(){set('0')}}
})();
