(()=>{
'use strict';
const root=document.querySelector('.cat-dash');
if(!root)return;
const find=(q,el=root)=>el.querySelector(q);
async function api(key,data){
 const r=await fetch(ajaxurl,{method:'POST',credentials:'same-origin',body:new URLSearchParams({action:'ccat13_'+key,nonce:root.dataset.nonce,...data})});
 const json=await r.json();
 if(!json.success)throw Error(typeof json.data==='string'?json.data:'Reload this page and try again.');
 return json.data;
}
function element(tag,text='',cls=''){
 const e=document.createElement(tag);e.className=cls;e.textContent=text;return e;
}
function field(label,value){
 const node=element('section','','c13-field');node.append(element('strong',label),element('p',value||'—'));return node;
}
const launch=find('#c13-launch');
if(launch){
 const off=find('#c13-off'),note=find('[role=status]',launch);
 off.checked=false;
 off.onchange=()=>{find('#c13-warning').hidden=!off.checked};
 const run=async stop=>{
  const btn=find('#c13-start');btn.disabled=true;
  try{
   const g=await api('launch',{raw:Number(off.checked),stop:Number(stop)});
   const prior=JSON.parse(sessionStorage.getItem('ccat13:pilot')||'null');
   if(prior)sessionStorage.removeItem('ccat13:'+prior.id);
   sessionStorage.removeItem('ccat13:pilot');
   if(stop){note.textContent='Test ended. Your saved site mode applies.';off.checked=false;off.onchange();return}
   sessionStorage.setItem('ccat13:pilot',JSON.stringify(g));
   location.assign(launch.dataset.home);
  }catch(e){note.textContent=e.message}finally{btn.disabled=false}
 };
 find('#c13-start').onclick=()=>run(false);find('#c13-end').onclick=()=>run(true);
 window.addEventListener('pageshow',()=>{off.checked=false;off.onchange()});
}
const editor=find('#c13-editor');
if(!editor)return;
const form=find('#c13-draft'),save=find('#c13-approve'),info=find('[role=status]',form),box=find('.c13-results',form);
let proof=null,seq=0;
function clear(){
 seq++;proof=null;save.disabled=true;info.textContent='';box.replaceChildren();
}
function edit(data){
 form.reset();clear();
 for(const key of ['id','rev','question','aliases','answer','source','context'])form.elements.namedItem(key).value=data[key]||'';
 if(data.source && !form.elements.namedItem('source').value)info.textContent='The earlier source is unavailable. Choose another approved source.';
 editor.showModal();form.elements.namedItem('question').focus();
}
root.querySelectorAll('button[data-close]').forEach(b=>b.onclick=()=>b.closest('dialog').close());
editor.addEventListener('close',()=>{form.reset();clear()});
form.oninput=clear;
form.onsubmit=async event=>{
 event.preventDefault();clear();const local=seq;
 const btn=find('[type=submit]',form);btn.disabled=true;
 info.textContent='Checking the standard answer and your draft…';
 try{
  const d=await api('manage',{op:'test',...Object.fromEntries(new FormData(form))});
  if(seq!==local)return;
  box.replaceChildren(field('Standard answer',d.before),field('With correction',d.after));
  info.textContent=d.pass?'Verified. Approve to use this answer on this site.':'Cannot approve · '+d.result;
  if(d.pass){proof={proof:d.proof,until:d.until};save.disabled=false}
 }catch(e){if(seq===local)info.textContent=e.message}finally{btn.disabled=false}
};
save.onclick=async()=>{
 if(!proof)return;save.disabled=true;
 try{await api('manage',{op:'approve',...Object.fromEntries(new FormData(form)),...proof});editor.close();location.reload()}
 catch(e){info.textContent=e.message}
};
const add=find('#c13-new');
if(add){
 add.onclick=()=>edit({});
 const filter=find('#c13-find');
 filter.oninput=()=>root.querySelectorAll('.c13-rule').forEach(el=>{el.hidden=!el.textContent.toLowerCase().includes(filter.value.trim().toLowerCase())});
 root.addEventListener('click',async event=>{
  const b=event.target.closest('[data-manage]');if(!b)return;
  const {rule:id,rev}=b.closest('[data-rule]').dataset,op=b.dataset.manage;
  if(op==='remove'&&!confirm('Remove this correction from this site?'))return;
  b.disabled=true;
  try{
   const r=await api('manage',{op,id,rev});if(op==='edit')edit(r);else location.reload()
  }catch(e){find('#c13-rule-status').textContent=e.message}finally{b.disabled=false}
 });
}
const modal=find('#c13-replay');
if(!modal)return;
const list=find('#c13-turns'),run=find('#c13-run'),stop=find('#c13-stop'),status=find('[role=status]',modal);
let batch=[],mode='',epoch=0;
function details(title,data){
 const d=element('details');d.append(element('summary',title));
 for(const [key,value] of Object.entries(data||{}))d.append(field(key,value));
 return d;
}
function show(){
 list.replaceChildren();
 for(const [i,row] of batch.entries()){
  const item=element('article','','c13-reply');
  item.append(element('h3',(i+1)+'. '+row.question),element('small',row.profile));
  const cols=element('div','','c13-results');cols.append(field('Original reply',row.answer),field('Replay',mode==='fixed'&&i<batch.length-1?'Keep the original exchange':row.safe?'Ready to test':'Protected turn withheld'));
  item.append(cols,details('Recorded evidence · '+(row.reason||'No reason saved'),row.trace));
  if(row.next)item.append(element('p','Suggested fix · '+row.next));
  if(row.safe){
   const correct=element('button','Correct answer','button');correct.type='button';
   correct.onclick=()=>{modal.close();edit({question:row.resolved})};
   item.append(correct);
  }
  list.append(item);
 }
}
modal.addEventListener('close',()=>{epoch++;list.replaceChildren();batch=[];run.disabled=false;stop.disabled=true});
stop.onclick=()=>{stop.disabled=true;status.textContent='Stopping after this exchange…'};
root.addEventListener('click',async event=>{
 const b=event.target.closest('[data-play],[data-review]');if(!b)return;
 const turn=b.closest('[data-turn]').dataset.turn,op=b.dataset.play||'flag';
 b.disabled=true;
 try{
  const response=await api('replay',{test:document.getElementById('ccat-inbox')?.dataset.tests||'0',turn,op,flag:b.dataset.review||0});
  if(op==='flag'){location.reload();return}
  if(op==='correct'){
   const row=response.at(-1);if(!row.safe)throw Error('This protected turn cannot be used for a correction.');
   edit({question:row.resolved});return;
  }
  mode=op;batch=response;show();status.textContent=op==='fixed'?'Retry the last reply with fixed history.':batch.length+' exchanges · New replies will supply context for the next question.';
  modal.showModal();
 }catch(e){const out=find('[role=status]',b.closest('.ccat-thread'));if(out)out.textContent=e.message}
 finally{b.disabled=false}
});
run.onclick=async()=>{
 const ticket=++epoch;run.disabled=true;stop.disabled=false;show();
 let first=0,n=0;const prior=[];
 try{
  for(const [i,row] of batch.entries()){
   if(ticket!==epoch||stop.disabled)break;
   if(mode==='fixed'&&i<batch.length-1)continue;
   if(!row.safe){prior.length=0;continue}
   status.textContent='Replaying '+(i+1)+' of '+batch.length+'…';
   const result=await api('replay',{test:document.getElementById('ccat-inbox')?.dataset.tests||'0',op:'run',turn:row.id,...(mode==='fixed'?{}:{prior:JSON.stringify(prior.slice(-10))})});
   if(ticket!==epoch)return;
   const block=list.children[i];find('.c13-results',block).lastChild.replaceWith(field('Replay · current settings',result.answer));
   if(row.answer.trim()!==result.answer.trim()&&!first){
    first=i+1;block.classList.add('changed');block.prepend(element('strong','First difference','c13-issue'));
   }
   const more=details('Current evidence and checks',result.diagnostics);block.append(more);
   if(result.next)block.append(element('p',result.next));
   prior.push({question:row.question,answer:result.answer,dialogue:result.dialogue,gap:result.gap});n++;
  }
  if(ticket===epoch)status.textContent=n+' replies tested. '+(first?'First difference at exchange '+first+'.':'No differences among tested replies.');
 }catch(e){status.textContent=e.message}
 finally{if(ticket===epoch){run.disabled=false;stop.disabled=true}}
};
})();
