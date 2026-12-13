const feed=document.querySelector('#messages');
if(feed){
 const id=feed.dataset.peer,form=document.querySelector('.compose'),statusLine=document.querySelector('#presence');
 const source=new EventSource('?p=stream&id='+id);
 let last='',typed=0;
 source.onmessage=e=>{
  const data=JSON.parse(e.data);
  statusLine.textContent=data.typing?'Typing…':'';
  if(JSON.stringify(data.messages)===last)return;
  last=JSON.stringify(data.messages);
  feed.replaceChildren();
  for(const m of data.messages){
   const box=document.createElement('div'),time=document.createElement('small');
   const mine=m.sender==data.uid;
   box.className=mine?'bubble own':'bubble';box.textContent=m.body;
   if(+m.attachment){let a=document.createElement('a');a.href='?p=asset&area=message&id='+m.id;a.textContent=' Open attachment';box.append(a)}
   time.textContent=new Date(m.created*1000).toLocaleString()+(mine?(m.seen?' · Read':' · Sent'):'');
   box.append(time);feed.append(box)
  }
  feed.scrollTop=feed.scrollHeight
 };
 form.elements.body.oninput=()=>{if(Date.now()-typed>2000){typed=Date.now();fetch('?p=typing&id='+id,{method:'POST',body:new URLSearchParams({token:form.elements.token.value})}).catch(()=>{})}};
 source.onerror=()=>{if(source.readyState===2)statusLine.textContent='Conversation unavailable. Reload to check permissions.'};
}
document.querySelectorAll('.print').forEach(b=>b.onclick=()=>window.print());
document.querySelectorAll('.serif').forEach(b=>b.onclick=()=>document.body.classList.toggle('serifFont'));
document.querySelectorAll('[data-format]').forEach(b=>b.onclick=()=>{
 const field=document.querySelector('.editor'),symbol=b.dataset.format;
 const text=field.value.substring(field.selectionStart,field.selectionEnd)||'Text';
 const insert=symbol==='['?'['+text+'](https://example.com)':symbol.startsWith('|')?'\n'+symbol+'\n| '+text+' | Cell |\n':symbol+text+(['*','**','`'].includes(symbol)?symbol:'');
 field.setRangeText(insert,field.selectionStart,field.selectionEnd,'end');field.focus()
});
