(function(){
var $=function(s,r){return (r||document).querySelector(s)},$$=function(s,r){return [].slice.call((r||document).querySelectorAll(s))};
var b=$('.burger'),n=$('#nav');
if(b)b.addEventListener('click',function(){var o=n.classList.toggle('open');b.setAttribute('aria-expanded',o);b.textContent=o?'Закрыть':'Меню'});
var calm=matchMedia('(prefers-reduced-motion:reduce)').matches,io='IntersectionObserver' in window,root=document.documentElement;
function seen(els,fn,m){if(!io){els.forEach(fn);return}var o=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){o.unobserve(e.target);fn(e.target)}})},{rootMargin:m||'0px 0px -10% 0px'});els.forEach(function(x){o.observe(x)})}
function clamp(x,a,b){return Math.max(a,Math.min(b,x))}
/* появление */
if(!calm&&io){$$('.tile,.film li,.duo figure,.job,.arts li,.form,.oval,.map-box,.faq details').forEach(function(x){if(x.getBoundingClientRect().top<innerHeight*.9)return;x.classList.add('rv');var i=[].indexOf.call(x.parentNode.children,x);if(!x.matches('.form,.oval,.map-box'))x.style.setProperty('--d',i%4*.08+'s')});
  $$('.head h2,.sec>.wrap>h2,.duo>h2').forEach(function(x){if(x.getBoundingClientRect().top>innerHeight*.9)x.classList.add('cutin')});seen($$('.rv,.cutin'),function(x){x.classList.add('in')})}
/* полоса чтения */
if(!$('[data-bore]'))addEventListener('scroll',function(){root.style.setProperty('--read',clamp(scrollY/(root.scrollHeight-innerHeight||1),0,1))},{passive:true});
/* видео играют, пока видны */
$$('video[data-auto]').forEach(function(v){if(calm||!io){v.controls=true;return}
  new IntersectionObserver(function(e){if(e[0].isIntersecting){if(!v.dataset.stop)v.play().catch(function(){v.controls=true})}else v.pause()},{threshold:.3}).observe(v);if(v.getAttribute('aria-hidden'))return;
  v.tabIndex=0;function tg(){if(v.paused){delete v.dataset.stop;v.play()}else{v.dataset.stop=1;v.pause()}}
  v.addEventListener('click',function(){if(!v.closest('.film-in').dataset.moved)tg()});v.addEventListener('keydown',function(e){if(e.key===' '||e.key==='Enter'){e.preventDefault();tg()}})});
/* лента этапов */
$$('.film').forEach(function(f){var s=$('.film-in',f),bar=$('.film-bar',f);function up(){var m=s.scrollWidth-s.clientWidth;bar.style.setProperty('--f',m>4?Math.max(.06,s.scrollLeft/m):1);$('.film-nav',f).style.visibility=m>4?'':'hidden'}
  s.addEventListener('scroll',up,{passive:true});addEventListener('resize',up);up();
  $$('button[data-dir]',f).forEach(function(b){b.addEventListener('click',function(){s.scrollBy({left:b.dataset.dir*(s.firstElementChild.offsetWidth+16),behavior:calm?'auto':'smooth'})})});
  var x0=null,l0,mv;s.addEventListener('pointerdown',function(e){if(e.pointerType==='mouse'){x0=e.clientX;l0=s.scrollLeft;mv=false}});addEventListener('pointermove',function(e){if(x0===null)return;if(Math.abs(e.clientX-x0)>5){mv=true;s.dataset.moved=1;s.classList.add('drag')}if(mv)s.scrollLeft=l0-(e.clientX-x0)});
  addEventListener('pointerup',function(){if(x0===null)return;x0=null;s.classList.remove('drag');setTimeout(function(){delete s.dataset.moved},30)});s.addEventListener('dragstart',function(e){e.preventDefault()});s.addEventListener('click',function(e){if(s.dataset.moved){e.preventDefault();e.stopPropagation()}},true)});
/* овальность */
$$('[data-oval]').forEach(function(f){var a=f.elements.a,b=f.elements.b,ed=false;function n(x){return parseFloat(x.value.replace(',','.'))||0}
  function run(){var A=n(a),B=n(b),ok=A>0&&B>0,lo=Math.min(A,B),d=Math.abs(A-B),say=$('[data-say]',f);$('[data-d]',f).textContent=ok?d.toLocaleString('ru-RU',{maximumFractionDigits:2}):'—';if(!ok){say.textContent='Введите оба диаметра в миллиметрах.';return}
    if(d>lo*.4){say.textContent='Разница слишком большая. Проверьте, нет ли опечатки.'}else if(!ed)say.textContent='Введите свои замеры, числа выше взяты для примера.';else say.textContent=d<.005?'Диаметры равны. Замерьте ещё раз под углом 45° и у другого края.':'Отверстие шире в одну сторону. Нужен ли ремонт, мастер скажет по допуску вашего узла.';
    var k=function(v){return 100*(1+clamp((v-lo)/lo*8,0,.5))},x=k(A),y=k(B),e=$('.o-now',f);e.setAttribute('rx',x);e.setAttribute('ry',y);e.style.rx=x+'px';e.style.ry=y+'px';$('[data-x]',f).setAttribute('d','M'+-x+' 0H'+x);$('[data-y]',f).setAttribute('d','M0 '+-y+'V'+y)}
  f.addEventListener('input',function(){ed=true;run()});f.addEventListener('submit',function(e){e.preventDefault()});run();
  $('[data-oval-go]',f).addEventListener('click',function(){var z=$('#zayavka');if(z&&ed){z.elements.amount.value='Ø '+a.value+' × '+b.value+' мм';z.elements.product.value='Расточка отверстий'}})});
/* сцена */
(function(){var sec=$('[data-bore]');if(!sec)return;var st=$$('.bs',sec),rail=$('.bore-rail',sec),fx=$('.bore-fx',sec),g=fx.getContext('2d'),dim=$('.bore-dim',sec),dp=$('path',dim),dt=$('text',dim);
  if(calm){sec.classList.add('calm');return}
  var lim=[.36,.98,2,2.96],P=0,to=0,vis=true,last=0,mx=0,my=0,ps=[],S=null,slow=0,frames=0,idle=0,small;
  function step(p){var n=0;while(n<4&&p>lim[n])n++;st.forEach(function(x,i){x.classList.toggle('now',i===n);x.classList.toggle('past',i<n);x.toggleAttribute('inert',i!==n)})}
  function read(){var h=sec.offsetHeight-innerHeight;to=clamp((scrollY-sec.offsetTop)/h,0,1)*3.75;idle=0}
  function size(){small=innerWidth<=800;fx.width=fx.clientWidth;fx.height=fx.clientHeight;if(S){S.ox=small?0:clamp(innerWidth/innerHeight*.3,.2,.62);S.oy=small?.36:0;S.zoom=small?clamp(innerWidth/innerHeight*3.1,1.2,2):2.05;S.size()}idle=0;read()}
  function start(){if(!window.Bore)return;S=Bore($('.bore-gl',sec),{scale:innerWidth<800?1.3:Math.min(1.2,1700/innerWidth)});if(S){size();sec.classList.add('on')}}
  function spark(n,weld){var a=S.A,t=S.project(Math.cos(a)*.92,Math.sin(a)*.92,weld?S.zw:S.zb);for(var i=0;i<n&&ps.length<260;i++){var q=Math.random()*6.28,v=(weld?2:1)+Math.random()*(weld?9:5);ps.push({x:t[0],y:t[1],vx:Math.cos(q)*v-(weld?2:1.5),vy:Math.sin(q)*v-(weld?3:1.5),l:1,f:.012+Math.random()*.03,w:weld})}}
  function particles(k){g.clearRect(0,0,fx.width,fx.height);if(!ps.length)return;g.globalCompositeOperation='lighter';g.lineCap='round';ps=ps.filter(function(o){var x=o.x,y=o.y;o.vy+=.22*k;o.x+=o.vx*k;o.y+=o.vy*k;o.l-=o.f*k;if(o.l<=0)return false;g.globalAlpha=Math.min(1,o.l*1.6);g.strokeStyle=o.w?(o.l>.6?'#fff1cf':o.l>.3?'#ffae45':'#ff5a1c'):(o.l>.5?'#dfeeff':'#7f9ccf');g.lineWidth=o.w?1.7:2.4;g.beginPath();g.moveTo(x-o.vx*1.3,y-o.vy*1.3);g.lineTo(o.x,o.y);g.stroke();return true});g.globalAlpha=1}
  function frame(t){requestAnimationFrame(frame);if(!vis||document.hidden){last=t;return}var dtm=Math.min(100,t-last||16);last=t;P+=(to-P)*(1-Math.pow(.0015,dtm/1000));if(Math.abs(to-P)<.0008)P=to;step(P);rail.style.setProperty('--p',P/3.75);
    if(!S)return;S.p=P;S.mx+=(mx-S.mx)*.06;S.my+=(my-S.my)*.06;var act=P!==to||S.weld||S.bore||ps.length||Math.abs(mx-S.mx)>.004;idle=act?0:idle+1;if(idle>3)return;
    S.draw(t/1000,dtm/1000);frames++;slow=slow*.9+dtm*.1;if(frames>12&&slow>34&&S.k>.42){S.k*=.82;S.size();frames=0;slow=16}else if(frames>25&&slow>240){S=null;ps=[];particles(1);sec.classList.remove('on');dim.style.setProperty('--off',1);return}
    if(S.weld)spark(4,true);else if(S.bore)spark(1,false);particles(dtm/16);
    var o=clamp((P-3.2)/.4,0,1);dim.style.setProperty('--off',1-o);dim.style.setProperty('--lab',o>.9?1:0);if(o>0){var a=S.project(-1,0,1.06),b=S.project(1,0,1.06),c=S.project(-.62,.1,1.06);dp.setAttribute('pathLength',1);dp.setAttribute('d','M'+a[0]+' '+a[1]+'L'+b[0]+' '+b[1]+'M'+a[0]+' '+(a[1]-14)+'v28M'+b[0]+' '+(b[1]-14)+'v28');dt.setAttribute('x',c[0]);dt.setAttribute('y',c[1])}}
  if(io)new IntersectionObserver(function(e){vis=e[0].isIntersecting}).observe(sec);
  addEventListener('scroll',read,{passive:true});addEventListener('resize',size);sec.addEventListener('pointermove',function(e){if(e.pointerType==='mouse'){mx=e.clientX/innerWidth*2-1;my=e.clientY/innerHeight*2-1;idle=0}});
  $('.bore-gl',sec).addEventListener('webglcontextlost',function(e){e.preventDefault();S=null;sec.classList.remove('on')});
  read();P=to;step(P);start();size();requestAnimationFrame(frame)})();
/* карта с двумя адресами */
$$('[data-map]').forEach(function(m){var f;function put(src){if(!f){f=document.createElement('iframe');f.title='Карта: адреса СпецСервис22';f.allowFullscreen=true;m.replaceChildren(f)}f.src=src}
  seen([m],function(){if(!f)put(m.dataset.map)},'300px');
  $$('.map-tabs button',m.parentNode).forEach(function(b,i,all){b.addEventListener('click',function(){$$('.map-tabs button',m.parentNode).forEach(function(x){x.setAttribute('aria-pressed',x===b)});put(b.dataset.src)})})});
function goal(g){if(window.ym&&window.__ym)ym(window.__ym,'reachGoal',g)}
$$('a[href^="tel:"]').forEach(function(a){a.addEventListener('click',function(){goal('call')})});
$$('form.form').forEach(function(f){f.addEventListener('submit',function(e){
  e.preventDefault();var btn=$('button',f),msg=$('.form-msg',f);btn.disabled=true;msg.className='form-msg wide';msg.textContent='';
  fetch(f.action,{method:'POST',body:new FormData(f),headers:{Accept:'application/json'}}).then(function(r){return r.json()}).then(function(r){
    if(r.ok){f.reset();msg.classList.add('ok');msg.textContent='Заявка отправлена. Перезвоним в рабочее время.';goal('lead')}else msg.textContent=r.error;
  }).catch(function(){msg.textContent='Не получилось отправить. Проверьте интернет или позвоните нам.'}).then(function(){btn.disabled=false})})});
if(window.HTMLDialogElement)$$('[data-zoom]').forEach(function(a){a.addEventListener('click',function(e){e.preventDefault();
  var d=document.createElement('dialog'),i=new Image(),b=document.createElement('button');d.className='zoom';i.src=a.href;i.alt=$('img',a).alt;b.className='btn';b.textContent='Закрыть';d.append(i,b);document.body.append(d);
  d.addEventListener('click',function(){d.close()});d.addEventListener('close',function(){d.remove()});d.showModal()})});
var k=$('.cookie');
if(k){var id=+k.dataset.metrika,v=null;try{v=localStorage.getItem('metrika')}catch(e){}
  var on=function(){window.__ym=id;window.ym=window.ym||function(){(ym.a=ym.a||[]).push(arguments)};ym.l=+new Date;var s=document.createElement('script');s.async=1;s.src='https://mc.yandex.ru/metrika/tag.js';document.head.appendChild(s);ym(id,'init',{clickmap:true,trackLinks:true,accurateTrackBounce:true})};
  var set=function(x){try{localStorage.setItem('metrika',x)}catch(e){}k.hidden=true;if(x==='1')on()};
  if(v==='1')on();else if(v===null)k.hidden=false;
  $('[data-yes]',k).onclick=function(){set('1')};$('[data-no]',k).onclick=function(){set('0')}}
})();
