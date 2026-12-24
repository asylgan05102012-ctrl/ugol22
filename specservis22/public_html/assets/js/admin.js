(function(){
[].forEach.call(document.querySelectorAll('[data-confirm]'),function(b){var ready=false;b.addEventListener('click',function(e){if(!ready){e.preventDefault();ready=true;b.textContent='Точно удалить? Вернуть нельзя';setTimeout(function(){ready=false;b.textContent='Удалить'},5000)}})});
[].forEach.call(document.querySelectorAll('[data-md]'),function(b){b.addEventListener('click',function(){
  var t=b.closest('.md').querySelector('textarea'),m=b.dataset.md,s=t.selectionStart,e=t.selectionEnd,x=t.value.slice(s,e),r;
  if(m==='**')r='**'+(x||'текст')+'**';else if(m==='link')r='['+(x||'текст ссылки')+'](/uslugi/)';
  else r=(s&&t.value[s-1]!=='\n'?'\n\n':'')+(x||'текст').split('\n').map(function(l){return m+l}).join('\n');
  t.setRangeText(r,s,e,'end');t.focus();dirty=true})});
var dirty=false,f=document.querySelector('form.edit');
if(f){f.addEventListener('input',function(){dirty=true});document.addEventListener('submit',function(){dirty=false});addEventListener('beforeunload',function(e){if(dirty)e.preventDefault()})}
})();
