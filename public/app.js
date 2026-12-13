const menu=document.querySelector('#menu');
menu.onclick=()=>document.querySelector('nav').classList.toggle('show');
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
