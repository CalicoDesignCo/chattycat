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
 const note=find('[role=status]',launch);
 const run=async stop=>{
  const btn=find('#c13-start');btn.disabled=true;
  try{
   const g=await api('launch',{stop:Number(stop)});
   const prior=JSON.parse(sessionStorage.getItem('ccat13:pilot')||'null');
   if(prior)sessionStorage.removeItem('ccat13:'+prior.id);
   sessionStorage.removeItem('ccat13:pilot');
   if(stop){note.textContent='Private preview ended.';return}
   sessionStorage.setItem('ccat13:pilot',JSON.stringify(g));
   location.assign(launch.dataset.home);
  }catch(e){note.textContent=e.message}finally{btn.disabled=false}
 };
 find('#c13-start').onclick=()=>run(false);find('#c13-end').onclick=()=>run(true);
}
const editor=find('#c13-editor');
root.querySelectorAll('button[data-close]').forEach(b=>b.onclick=()=>b.closest('dialog').close());
const profile=find('#ccat-profile');
let dirty=false;
if(profile){
 const note=find('[role=status]',profile),button=find('[type=submit]',profile);
 profile.addEventListener('input',()=>{dirty=true;note.className='';note.textContent='Unsaved changes.'});
 profile.addEventListener('submit',async e=>{
  e.preventDefault();if(button.disabled)return;
  const fields=Object.fromEntries(new FormData(profile));
  button.disabled=true;note.className='';note.textContent='Saving…';
  try{
   const saved=await api('profile',fields);
   for(const key of ['personality','special','faq','revision']){
    const el=profile.elements.namedItem(key);
    if(el.value===fields[key])el.value=saved[key];
   }
   dirty=['personality','special','faq'].some(k=>profile.elements.namedItem(k).value!==saved[k]);
   note.textContent=dirty?'Earlier changes saved. Save your latest edits too.':'Saved for this site.';
  }catch(err){note.className='error-text';note.textContent=err.message}
  finally{button.disabled=false}
 });
 window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue=''}});
}
const guide=find('#ccat-instruction');
const picker=find('#ccat-guide-pages');
const inbox=find('#ccat-inbox');
const test=inbox?.dataset.tests||'0';
const fieldOf=(form,key)=>form.elements.namedItem(key);
function setup(form){
 if(form.dataset.ready)return;
 const select=fieldOf(form,'source');
 select.append(picker.content.cloneNode(true));
 select.value=form.dataset.source||'';
 form.dataset.ready='1';
}
function showInstruction(data={}){
 const draft=find('.ccat-guide',guide);setup(draft);
 draft.reset();draft.dataset.id=data.id||'';draft.dataset.rev=data.rev||'';
 const status=find('[role=status]',draft);status.textContent='';
 for(const key of ['question','source','answer'])fieldOf(draft,key).value=data[key]||'';
 if(data.source&&!fieldOf(draft,'source').value){
  status.textContent='The saved page is unavailable. Choose another page or explicitly select any approved source.';
  fieldOf(draft,'source').selectedIndex=-1;
 }
 find('#ccat-instruction-heading').textContent=data.id?'Edit instruction':'Add instruction';
 guide.showModal();fieldOf(draft,'question').focus();
}
if(inbox){
 const linked=find('#ccat-linked-reply',inbox);
 if(linked){
  const draft=find('.ccat-guide',linked);
  if(draft)setup(draft);
  linked.focus({preventScroll:true});
  linked.scrollIntoView?.({block:'start'});
 }
 inbox.addEventListener('click',async e=>{
  const suggest=e.target.closest('button[data-suggest]');
  if(suggest){
   const panel=document.getElementById(suggest.getAttribute('aria-controls'));
   const safe=panel.matches('.ccat-safe-form');
   if(panel.hidden && !safe)setup(panel);
   panel.hidden=!panel.hidden;suggest.setAttribute('aria-expanded',String(!panel.hidden));
   suggest.textContent=safe?(panel.hidden?'Edit safe response':'Hide safe response'):(panel.hidden?'Suggest instruction':'Hide instruction');
   return;
  }
  const b=e.target.closest('button[data-review]');if(!b)return;
  const area=b.closest('[data-turn]');b.disabled=true;
  try{
   await api('review',{op:b.dataset.review,turn:area.dataset.turn,test});
   location.reload();
  }catch(e){find('[role=status]',area).textContent=e.message;b.disabled=false}
 });
}
root.addEventListener('submit',async e=>{
 const draft=e.target;
 if(draft.matches('.ccat-safe-form')){
  e.preventDefault();
  const buttons=draft.querySelectorAll('button[type=submit]'),status=find('[role=status]',draft);
  if(draft.dataset.busy)return;
  const fields=Object.fromEntries(new FormData(draft)),turn=draft.dataset.turn;
  if(e.submitter?.value==='restore')fields.restore='1';
  draft.dataset.busy='1';buttons.forEach(b=>b.disabled=true);status.textContent='Saving…';
  try{
   await api(turn==='0'?'manage':'review',{...fields,op:'safe',turn,test});
   status.textContent='Saved to Custom Corrections.';location.reload();
  }catch(err){status.textContent=err.message;delete draft.dataset.busy;buttons.forEach(b=>b.disabled=false)}
  return;
 }
 if(!draft.matches('.ccat-guide'))return;
 e.preventDefault();setup(draft);
 const status=find('[role=status]',draft),btn=find('[type=submit]',draft);
 if(btn.disabled)return;
 if(fieldOf(draft,'source').selectedIndex<0){status.textContent='Choose an approved source.';return}
 const turn=draft.dataset.turn;
 const fields=Object.fromEntries(new FormData(draft));
 btn.disabled=true;status.textContent='Saving…';
 try{
  if(turn!=='0')await api('review',{op:'add',turn,test,...fields});
  else await api('manage',{op:'instruction',id:draft.dataset.id,rev:draft.dataset.rev,...fields});
  status.textContent='Saved to Custom Corrections.';location.reload();
 }catch(err){status.textContent=err.message;btn.disabled=false}
});
let editSavedAnswer;
if(editor){
const form=find('#c13-draft'),save=find('#c13-approve'),info=find('[role=status]',form),box=find('.c13-results',form);
let proof=null,seq=0;
function clear(){
 seq++;proof=null;save.disabled=true;info.textContent='';box.replaceChildren();
}
editSavedAnswer=data=>{
 form.reset();clear();
 for(const key of ['id','rev','question','aliases','answer','source','context'])form.elements.namedItem(key).value=data[key]||'';
 if(data.source && !form.elements.namedItem('source').value)info.textContent='The earlier source is unavailable. Choose another approved source.';
 editor.showModal();form.elements.namedItem('question').focus();
}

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
}
const add=find('#c13-new');
if(add){
 add.onclick=()=>{if(dirty){find('[role=status]',profile).textContent='Save your edits first.';profile.scrollIntoView();return}showInstruction()};
 const filter=find('#c13-find');
 filter.oninput=()=>root.querySelectorAll('.c13-rule').forEach(el=>{el.hidden=!el.textContent.toLowerCase().includes(filter.value.trim().toLowerCase())});
 root.addEventListener('click',async event=>{
  const b=event.target.closest('[data-manage]');if(!b)return;
  if(dirty){find('[role=status]',profile).textContent='Save your edits first.';profile.scrollIntoView();return}
  const {rule:id,rev}=b.closest('[data-rule]').dataset,op=b.dataset.manage;
  if(op==='remove'&&!confirm('Remove this correction from this site?'))return;
  b.disabled=true;
  try{
   const r=await api('manage',{op,id,rev});if(op==='edit'){
    if(r.kind==='instruction')showInstruction(r);
    else if(editSavedAnswer)editSavedAnswer(r);
   }else location.reload()
  }catch(e){find('#c13-rule-status').textContent=e.message}finally{b.disabled=false}
 });
}
})();
