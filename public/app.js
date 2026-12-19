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

const board=document.querySelector('.hiringBoard');
if(board){
 let card;
 board.addEventListener('dragstart',event=>{
  card=event.target.closest('article[draggable=true]');
  if(card)event.dataTransfer.setData('text/plain',card.innerText);
 });
 board.addEventListener('dragend',()=>card=null);
 for(const column of board.querySelectorAll('[data-drop]')){
  const status=column.dataset.drop;
  if(!status)continue;
  column.ondragover=event=>{if(card)event.preventDefault()};
  column.ondrop=event=>{
   event.preventDefault();
   if(!card||column.contains(card))return;
   const form=card.querySelector('form');
   form.elements.stage.value=status;
   if(form.elements.stage.value)form.requestSubmit();
  };
 }
}

if('serviceWorker' in navigator&&window.isSecureContext){
 navigator.serviceWorker.register(new URL('sw.js',document.baseURI)).catch(()=>{});
}

const template=document.querySelector('#stageTemplate');
if(template){
 template.onclick=()=>{
  const {stage,note}=template.form.elements;
  if(note.value.trim()&&!confirm('Replace your current note?'))return;
  note.value=({
   Shortlisted:'We have shortlisted your application and will be in touch with the next steps.',
   Assessment:'Please check your application for the skills assessment and submission instructions.',
   Interview:'Please review the interview details and confirm your availability.',
   Rejected:'Thank you for your time and interest. We have decided to move forward with another candidate.',
   Offer:'We are pleased to move to the offer stage. Please review the terms when they are shared.'
  })[stage.value]||'Thank you for applying. Your application status has changed to '+stage.value+'.';
  note.focus();
 };
}

const payOutput=document.querySelector('#takeHome');
if(payOutput){
 const inputs=Array.from(payOutput.parentElement.querySelectorAll('input'));
 const updatePay=()=>{
  const [annual,variable,deductions]=inputs.map(input=>Number(input.value));
  const monthly=(annual*100000-variable)/12-deductions;
  payOutput.textContent=!annual?'':monthly<0||inputs.some(input=>!input.validity.valid)?'Check your amounts':
   'Estimated monthly pay ₹'+Math.round(monthly).toLocaleString('en-IN');
 };
 inputs.forEach(input=>input.addEventListener('input',updatePay));
}
