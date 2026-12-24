(function(){
var $=function(s,r){return (r||document).querySelector(s)},$$=function(s,r){return [].slice.call((r||document).querySelectorAll(s))};
var b=$('.burger'),n=$('#nav');
if(b)b.addEventListener('click',function(){var o=n.classList.toggle('open');b.setAttribute('aria-expanded',o);b.textContent=o?'Закрыть':'Меню'});
var calm=matchMedia('(prefers-reduced-motion:reduce)').matches,io='IntersectionObserver' in window;
function seen(els,fn,m){if(!io){els.forEach(fn);return}var o=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){o.unobserve(e.target);fn(e.target)}})},{rootMargin:m||'0px 0px -8% 0px'});els.forEach(function(x){o.observe(x)})}
/* появление блоков */
if(!calm&&io){$$('.card,.steps li,.reel figure,.m,.arts li,.faq details,.sec-head,.sec>h2,.fleet .wrap,.calc-in,.calc-out,.form,.map-box,.page .prose').forEach(function(x){if(x.getBoundingClientRect().top<innerHeight*.9)return;x.classList.add('rv');var i=[].indexOf.call(x.parentNode.children,x);if(x.matches('.card,.steps li,.reel figure,.m,.arts li'))x.style.setProperty('--d',i%4*.09+'s')});seen($$('.rv'),function(x){x.classList.add('in')})}
/* счётчики */
function tween(from,to,ms,fn){if(calm||document.hidden){fn(to);return}var t0;requestAnimationFrame(function f(t){t0=t0||t;var k=Math.min(1,(t-t0)/ms),v=from+(to-from)*(1-Math.pow(1-k,4));fn(k===1?to:v);if(k<1)requestAnimationFrame(f)})}
seen($$('[data-count]'),function(x){var n=+x.dataset.count;tween(0,n,1500,function(v){x.textContent=Math.round(v)})});
/* искры */
if(!calm)$$('.sparks').forEach(function(c){
  var g=c.getContext('2d'),w,h,d=Math.min(2,devicePixelRatio||1),p=[],on=false,n=+c.dataset.n*(innerWidth<800?.5:1),mx=-1,my,big=n>30;
  function size(){w=c.clientWidth;h=c.clientHeight;c.width=w*d;c.height=h*d}
  function born(o,first){var hot=mx>=0&&Math.random()<.25;o.x=hot?mx:w*(big&&w>800?.42+Math.random()*.6:Math.random()*1.05);o.y=hot?my:(first?Math.random()*h:h+10);o.r=.6+Math.random()*(big?2.2:1.5);o.v=.5+Math.random()*1.7;o.s=Math.random()*6.3;o.l=1;o.f=.0018+Math.random()*.004;return o}
  size();addEventListener('resize',size);for(var i=0;i<n;i++)p.push(born({},true));
  c.parentNode.addEventListener('pointermove',function(e){var b=c.getBoundingClientRect();mx=e.clientX-b.left;my=e.clientY-b.top});c.parentNode.addEventListener('pointerleave',function(){mx=-1});
  function draw(){if(!on)return;g.setTransform(d,0,0,d,0,0);g.clearRect(0,0,w,h);g.globalCompositeOperation='lighter';
    p.forEach(function(o){o.s+=.03;o.x+=Math.sin(o.s)*.7-.15;o.y-=o.v;o.l-=o.f;if(o.l<=0||o.y<-10)born(o);
      g.globalAlpha=Math.max(0,o.l)*.22;g.fillStyle='#ff5a1f';g.beginPath();g.arc(o.x,o.y,o.r*4,0,7);g.fill();
      g.globalAlpha=Math.max(0,o.l);g.fillStyle=o.l>.55?'#ffd58a':'#ff7a2a';g.beginPath();g.arc(o.x,o.y,o.r,0,7);g.fill()});
    requestAnimationFrame(draw)}
  if(io)new IntersectionObserver(function(e){var v=e[0].isIntersecting;if(v&&!on){on=true;draw()}else if(!v)on=false}).observe(c);else{on=true;draw()}});
/* видео играют, пока видны */
$$('video[data-auto]').forEach(function(v){if(calm||!io){v.controls=true;return}
  new IntersectionObserver(function(e){if(e[0].isIntersecting){if(!v.dataset.stop)v.play().catch(function(){v.controls=true})}else v.pause()},{threshold:.35}).observe(v);
  v.tabIndex=0;function tg(){if(v.paused){delete v.dataset.stop;v.play()}else{v.dataset.stop=1;v.pause()}}
  v.addEventListener('click',tg);v.addEventListener('keydown',function(e){if(e.key===' '||e.key==='Enter'){e.preventDefault();tg()}})});
/* карта с двумя адресами */
$$('[data-map]').forEach(function(m){var f;function put(src){if(!f){f=document.createElement('iframe');f.title='Карта: склад и офис Угольснаб22';f.allowFullscreen=true;m.replaceChildren(f)}f.src=src}
  seen([m],function(){if(!f)put(m.dataset.map)},'300px');
  $$('.map-tabs button',m.parentNode).forEach(function(b,i,all){b.addEventListener('click',function(){$$('.map-tabs button',m.parentNode).forEach(function(x){x.setAttribute('aria-pressed',x===b)});put(b.dataset.src)})})});
function goal(g){if(window.ym&&window.__ym)ym(window.__ym,'reachGoal',g)}
$$('a[href^="tel:"]').forEach(function(a){a.addEventListener('click',function(){goal('call')})});
$$('form.form').forEach(function(f){f.addEventListener('submit',function(e){
  e.preventDefault();var btn=$('button',f),msg=$('.form-msg',f);btn.disabled=true;msg.className='form-msg wide';msg.textContent='';
  fetch(f.action,{method:'POST',body:new FormData(f),headers:{Accept:'application/json'}}).then(function(r){return r.json()}).then(function(r){
    if(r.ok){f.reset();msg.classList.add('ok');msg.textContent='Заявка отправлена. Перезвоним в рабочее время.';goal('lead')}else msg.textContent=r.error;
  }).catch(function(){msg.textContent='Не получилось отправить. Проверьте интернет или позвоните нам.'}).then(function(){btn.disabled=false})})});
$$('[data-calc]').forEach(function(c){
  var a=c.elements.area,r=c.elements.area_r,t=0,shown=0,gen=0;
  function fmt(x,d){return x.toLocaleString('ru-RU',{maximumFractionDigits:d,minimumFractionDigits:d})}
  function run(){var my=++gen,s=Math.min(2000,Math.max(10,+a.value||0)),k=c.elements.kcal,o=k.options[k.selectedIndex],p=+o.dataset.price;
    t=s*c.elements.q.value/(k.value*1.163/1000*c.elements.k.value)/1000;t=Math.max(.1,Math.round(t*10)/10);
    var o1=$('[data-t]',c);tween(shown,t,450,function(v){if(my===gen)o1.textContent=fmt(v,1)});shown=t;r.style.setProperty('--p',(r.value-r.min)/(r.max-r.min)*100+'%');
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
