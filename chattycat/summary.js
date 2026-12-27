(()=>{
 const root=document.querySelector('#cc250-summary');
 if(!root)return;
 const one=s=>root.querySelector(s), all=s=>Array.from(root.querySelectorAll(s));
 const input=one('#cc250-text'), approved=one('#cc250-approved'), status=one('[role=status]');
 const preview=one('#cc250-preview'), template=preview.textContent, suggestion=one('#cc250-suggestion');
 const generate=one('[data-summary=generate]'),remove=one('[data-summary=remove]');
 const live=root.dataset.live==='1';
 let busy=false,hasApproved=!remove.disabled,saved=input.value;
 const selected=()=>all('[data-bytes]:checked');
 function render(text){
  const plain=text.replace(/\s+/g,' ').trim();
  return plain?template.replace('\n\n',()=>'\n\n> '+plain+'\n\n'):template;
 }
 function paint(){
  preview.textContent=render(input.value);
  one('#cc250-length').textContent=input.value.length+' / 600'+(saved!==input.value?' · Unsaved':'');
  if(generate){
   const pages=selected(),bytes=pages.reduce((n,p)=>n+Number(p.dataset.bytes),0);
   one('#cc250-size').textContent=' · '+pages.length+' selected · '+Math.ceil(bytes/1024)+' / 64 KiB'+(bytes>65536?' · Select fewer pages':'');
   generate.disabled=busy||!pages.length||bytes>65536;
  }
  remove.disabled=busy||!hasApproved;
 }
 input.addEventListener('input',paint);
 window.addEventListener('beforeunload',event=>{
  if(saved===input.value)return;
  event.preventDefault();event.returnValue='';
 });
 if(generate){
  root.addEventListener('change',paint);
  one('#cc250-use').onclick=()=>{
   input.value=one('#cc250-suggestion p').textContent;
   suggestion.hidden=true;paint();input.focus();status.textContent='Suggestion copied to your draft. Review it before approval.';
  };
  one('#cc250-dismiss').onclick=()=>{suggestion.hidden=true;status.textContent='Suggestion dismissed.'};
 }
 async function run(operation){
  if(busy)return;
  if(operation==='approve'&&!confirm(live?'Replace the summary in the public llms.txt index with this text?':'Approve this text for the index? Publishing will stay off.'))return;
  if(operation==='remove'&&!confirm('Remove the approved summary from the index? Your draft will remain available.'))return;
  const fields=new URLSearchParams({action:'ccat250_summary',operation,nonce:root.closest('.cat-dash').dataset.nonce,revision:root.dataset.revision});
  if(operation==='generate')selected().forEach(p=>fields.append('pages[]',p.value));
  else if(operation!=='remove')fields.set('text',input.value);
  busy=true;all('button,input,textarea').forEach(el=>el.disabled=true);
  status.textContent=operation==='generate'?'Reading the selected public pages…':'Saving…';
  try{
   const res=await fetch(ajaxurl,{method:'POST',body:fields,credentials:'same-origin'});
   const json=await res.json();
   if(!json.success)throw Error(typeof json.data==='string'?json.data:'Reload the page and try again.');
   const data=json.data;
   if(operation==='generate'){
    one('#cc250-suggestion p').textContent=data.text;
    one('#cc250-suggestion small').textContent='Pages supplied · '+data.sources.join(', ');
    suggestion.hidden=false;generate.textContent='Regenerate';
    status.textContent='Compare the suggestion with your draft. Nothing has been saved.';
   }else{
    root.dataset.revision=data.revision;
    hasApproved=!!data.approved;
    approved.textContent=data.approved||'No approved summary.';
    if(operation!=='remove')input.value=saved=data.draft;
    const index=document.querySelector('#cc250-index');
    if(index)index.textContent=render(data.approved);
    status.textContent=operation==='draft'?'Draft saved privately.':operation==='remove'?'Approval removed.':'Summary approved. Publishing settings are unchanged.';
   }
  }catch(e){status.textContent=e.message}
  finally{busy=false;all('button,input,textarea').forEach(el=>el.disabled=false);paint()}
 }
 all('[data-summary]').forEach(b=>b.onclick=()=>run(b.dataset.summary));
 paint();
})();
