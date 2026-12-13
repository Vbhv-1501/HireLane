// InfinityFree appends a numeric marker on first visits. Keep real filters and anchors.
const currentUrl=new URL(window.location.href);
if(/^[0-9]+$/.test(currentUrl.searchParams.get('i')??'')){
 currentUrl.searchParams.delete('i');
 history.replaceState(history.state,'',currentUrl.href);
}
const menu=document.querySelector('#menu');
menu.onclick=()=>menu.setAttribute('aria-expanded',document.querySelector('nav').classList.toggle('show'));
const accountMenu=document.querySelector('.account');
const strip=document.querySelector('.jobStrip');
if(strip && strip.firstElementChild){
 const controls=strip.nextElementSibling;
 const [prev,next]=controls.querySelectorAll('button');
 const sync=()=>{
  controls.hidden=strip.scrollWidth<=strip.clientWidth;
  prev.disabled=strip.scrollLeft<1;
  next.disabled=strip.scrollLeft+strip.clientWidth>=strip.scrollWidth-1;
 };
 prev.onclick=()=>strip.scrollBy(-strip.firstElementChild.offsetWidth-16,0);
 next.onclick=()=>strip.scrollBy(strip.firstElementChild.offsetWidth+16,0);
 strip.addEventListener('scroll',sync);
 new ResizeObserver(sync).observe(strip);
 sync();
}
document.addEventListener('click',event=>{
 if(accountMenu && !accountMenu.contains(event.target)) accountMenu.open=false;
});
document.addEventListener('keydown',event=>{
 if(event.key==='Escape' && accountMenu?.open){
  accountMenu.open=false;
  accountMenu.querySelector('summary').focus();
 }
});
document.querySelectorAll('.quickUpload input[type=file]').forEach(input=>{
 input.onchange=()=>{
  if(!input.files.length)return;
  if(input.form.elements.version_name) input.form.elements.version_name.value=input.files[0].name;
  input.form.requestSubmit();
 };
});
document.querySelectorAll('[form="search"]').forEach(el=>el.onchange=()=>el.form.requestSubmit());
let dirty=false;
document.addEventListener('input',()=>dirty=true);
const update=document.querySelector('#update');
update.onclick=()=>location.reload();
async function refresh(){
 if(document.querySelector("#messages")||document.hidden||!update.hidden)return;
 try{
 const response=await fetch('?p=version',{cache:'no-store'});
 const rev=await response.text();
 if(response.ok && rev!==document.body.dataset.rev){
 if(dirty||document.querySelector('input:focus,textarea:focus,select:focus,details:not(.filters details)[open]')) update.hidden=false;
 else location.reload();
 }
 }catch{}
}
setInterval(refresh,5000);
document.addEventListener('visibilitychange',refresh);
if(matchMedia('(max-width:720px)').matches) document.querySelectorAll('.filters details').forEach(d=>d.open=false);
const meeting=document.querySelector('#meeting');
if(meeting){
 const stage=meeting.closest('form').elements.stage;
 function switchFields(){
  meeting.hidden=stage.value!=='Interview';
  meeting.querySelectorAll('input').forEach(input=>input.required=!meeting.hidden);
 }
 stage.addEventListener('change',switchFields);
 switchFields();
}
