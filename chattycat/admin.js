(()=>{
const root=document.querySelector('.cat-dash');
if(!root)return;
const one=(s,el=root)=>el.querySelector(s), many=(s,el=root)=>Array.from(el.querySelectorAll(s));
async function api(action,fields={}){
 const res=await fetch(ajaxurl,{method:'POST',body:new URLSearchParams({action,nonce:root.dataset.nonce,...fields})});
 const data=await res.json();
 if(!data.success)throw Error(data.data||'Request failed. Reload the page and try again.');
 return data.data;
}
for(const zone of many('.cc16-danger')){
 const f=one('form',zone);
 one('[data-cancel]',zone).onclick=()=>{f.reset();zone.open=false};
 f.addEventListener('submit',e=>{if(!confirm(one('p',zone).textContent+' This cannot be undone. Continue?'))e.preventDefault()});
}
for(const row of many('[data-clock]')){
 const select=one('select',row);
 function change(){many('label',row).forEach((label,i)=>label.hidden=i===1?!['daily','weekly','monthly'].includes(select.value):i===2?select.value!=='weekly':i===3?select.value!=='monthly':false)}
 select.onchange=change;change();
}
const form=one('#ccat-config');
if(form){
 const input=name=>form.elements.namedItem(name);
 const formStatus=one('#cat-form-count'), picker=input('form_choice'), provider=input('provider');
 let catalog=JSON.parse(formStatus.dataset.catalog);
 const choices={};
 let active=provider.value;
 const saved={type:active,id:picker.value,caption:picker.selectedOptions[0]?.textContent};
 function populate(){
  choices[active]=picker.value;
  active=provider.value;
  const available=Object.entries(catalog[active]||{}).sort((a,b)=>a[1].localeCompare(b[1]));
  const selected=choices[active]||'';
  picker.closest('label').hidden=active==='link';
  picker.required=active!=='link';
  picker.replaceChildren(new Option('Choose a form',''),...available.map(([key,label])=>new Option(label,key)));
  if(active===saved.type && saved.id && !available.some(([id])=>id===saved.id))picker.add(new Option(saved.caption,saved.id));
  picker.value=selected;
  if(picker.selectedIndex<0)picker.value='';
  formStatus.textContent=Object.keys(catalog.gravity).length+' Gravity Forms · '+Object.keys(catalog.elementor).length+' Elementor Pro forms found.'+
   (active!=='link'&&!available.length?' Check for an active form or a published Elementor Form widget.':'');
 }
 populate();
 form.addEventListener('change',()=>{if(active!==provider.value)populate()});
 one('#cat-scan-forms').onclick=async function(){
  this.disabled=true;formStatus.textContent='Checking published forms…';
  try{catalog=await api('ccat_scan_forms');populate()}catch(e){formStatus.textContent=e.message}finally{this.disabled=false}
 };
 one('#cat-reset-limits').onclick=()=>{input('keep_months').value=12;input('keep_count').value=5000};
 one('#cat-send-now').onclick=async function(){
  const message=one('#cat-send-status'),start=input('report_start').value,end=input('report_end').value,logs=input('report_logs').checked;
  if(!start||!end||start>end||end>input('report_end').max){message.textContent='Choose a valid date range ending today or earlier.';return}
  if(['inbox','cc','sender'].some(k=>input(k).value!==input(k).defaultValue)||input('zone').selectedOptions[0]?.defaultSelected===false||
    ['enabled','preview'].some(k=>input(k).checked!==input(k).defaultChecked)){
    message.textContent='Save the new settings before sending.';return;
  }
  if(!confirm('Send the report for '+start+' through '+end+'?\n'+one('#cat-mail-to').textContent+'\n'+(logs?'Includes conversation logs.':'Summary only.')))return;
  this.disabled=true;message.textContent='Preparing report…';
  try{message.textContent=await api('ccat_manual_send',{start,end,logs:logs?'1':'0',recipient:one('#cat-manual').dataset.recipient})}
  catch(e){message.textContent=e.message}finally{this.disabled=false}
 };
 function open(key){
  if(!many('[data-tab]').some(b=>b.dataset.tab===key))key='general';
  for(const b of many('[data-tab]'))b.setAttribute('aria-pressed',String(b.dataset.tab===key));
  for(const p of many('[data-panel]'))p.hidden=p.dataset.panel!==key;
 }
 for(const b of many('[data-tab]'))b.onclick=()=>{open(b.dataset.tab);history.replaceState(null,'','#'+b.dataset.tab)};
 one('#cat-edit-launch').onclick=()=>{
  one('[data-tab=copy]').click();
  const launch=input('words[launch]');
  launch.focus();launch.scrollIntoView({block:'center'});
 };
 open(location.hash.slice(1));
 form.addEventListener('invalid',e=>{const p=e.target.closest('[data-panel]');if(p)open(p.dataset.panel)},true);
 for(const name of ['preview','enabled'])input(name).onchange=()=>{if(input(name).checked)input(name==='preview'?'enabled':'preview').checked=false};
 one('#cat-media').onclick=()=>{
  const media=wp.media({title:'Choose a chat avatar',library:{type:'image'},multiple:false,button:{text:'Use as avatar'}});
  media.on('select',()=>{const item=media.state().get('selection').first().toJSON();input('avatar_id').value=item.id;input('avatar_clear').value='0';one('#cat-avatar').src=item.sizes?.thumbnail?.url||item.url;one('#cat-avatar').hidden=false});
  media.open();
 };
 one('#cat-remove').onclick=()=>{input('avatar_id').value=0;input('avatar_clear').value=1;one('#cat-avatar').hidden=true};
 const effortNote=one('#cat-effort-note');
 if(effortNote){
  const choice=input('reasoning_effort'),model=input('model'),help=effortNote.textContent;
  const supported=new RegExp(effortNote.dataset.pattern);
  function syncEffort(){
   choice.disabled=!supported.test(model.value);
   if(choice.disabled)choice.value='default';
   effortNote.textContent=choice.disabled?'This model uses its default reasoning. Choose a supported model to adjust effort.':help;
  }
  model.addEventListener('change',syncEffort);
  syncEffort();
 }
 one('#cat-models').onclick=async function(){
  const msg=one('#cat-model-status');this.disabled=true;msg.textContent='Checking project access…';
  try{const models=await api('ccat_models'),select=input('model'),current=select.value;
   select.replaceChildren(...[...new Set([current,...models])].map(id=>new Option(id,id)));select.value=current;
   msg.textContent=models.length+' text candidates found.'+(models.includes(current)?'':' Saved model is outside this list.');
  }catch(e){msg.textContent=e.message}finally{this.disabled=false}
 };
 const hexes=many('[data-hex]',form);
 function fullHex(text){
  let digits=text.trim().replace(/^#/,'');
  if(!/^(?:[a-f\d]{3}|[a-f\d]{6})$/i.test(digits))return '';
  if(digits.length===3)digits=digits.replace(/./g,c=>c+c);
  return '#'+digits.toUpperCase();
 }
 function updateHex(el,format){
  const color=fullHex(el.value);
  if(color){
   el.previousElementSibling.value=color;
   if(format)el.value=color;
  }
 }
 for(const el of hexes){
  const picker=el.previousElementSibling;
  picker.oninput=picker.onchange=()=>{el.value=picker.value.toUpperCase()};
  el.oninput=()=>updateHex(el,false);
  el.onchange=el.onblur=()=>updateHex(el,true);
 }
 // The template importer updates all settings and dispatches one form-level change.
 form.addEventListener('change',e=>{if(e.target===form)for(const el of hexes)updateHex(el,true)});
 function sample(mode){
  one('.cat-mock-chat').hidden=mode!=='chat';
  one('.cat-mock-human').hidden=mode!=='form';
  for(const b of many('[data-sample]'))b.setAttribute('aria-pressed',String(b.dataset.sample===mode));
 }
 for(const b of many('[data-sample]'))b.onclick=()=>sample(b.dataset.sample);
 one('[data-panel=design]').addEventListener('focusin',e=>{
  const el=e.target.closest('.cat-hex')?.querySelector('[data-hex]')||e.target;
  if(el.name?.startsWith('design['))sample(el.name.startsWith('design[form_')?'form':'chat');
 });
 const val=el=>el.hasAttribute('data-hex')?el.previousElementSibling.value:el.value;
 function preview(){
  const d=k=>val(input('design['+k+']'));
  const word=k=>input('words['+k+']').value||input('words['+k+']').placeholder;
  const font=k=>d(k+'_font')==='custom'?d(k+'_custom'):d(k+'_font');
  function paint(sel,bg,color,content,area='body'){
   const el=one('.cat-mock '+sel);
   Object.assign(el.style,{backgroundColor:bg,color,fontFamily:font(area),fontSize:d(area+'_size')+'px',fontWeight:d(area+'_weight')});
   if(content)el.textContent=content;
  }
  paint('header',d('header'),d('heading'),input('bot_name').value||word('title'),'header');
  paint('.cat-mock-chat',d('surface'),d('text'));paint('span',d('user_bg'),d('user_text'));
  paint('p',d('bot_bg'),d('bot_text'),input('welcome').value||word('hello'));
  paint('.cat-mock-quote',d('cta_bg'),d('cta_text'),word('quote'));
  paint('.cat-mock-handoff',d('handoff_bg'),d('handoff_text'),word('human'),'handoff');
  const handoff=one('.cat-mock-handoff');
  Object.assign(handoff.style,{border:d('handoff_width')+'px solid '+d('handoff_border'),borderRadius:d('handoff_radius')+'px',padding:d('handoff_y')+'px '+d('handoff_x')+'px'});
  for(const k of ['hover','hover_text','focus'])handoff.style.setProperty('--handoff-'+k,d('handoff_'+k));
  const dots=one('.cat-mock-wait');
  dots.style.setProperty('--dot-size',d('dot_size')+'px');
  for(const k of ['active','idle'])dots.style.setProperty('--dots-'+k,d('dots_'+k));
  paint('.cat-mock-field',d('field'),d('hint'),word('placeholder'));
  paint('.cat-mock-send',d('send_bg'),d('send_text'),word('send'));
  paint('.cat-mock-human',d('form_bg'),d('form_text'),'','form');
  paint('.cat-mock-submit',d('form_button'),d('form_submit'),'','form');
  for(const [part,key] of Object.entries({quote:'cta',field:'field',send:'send',submit:'form_button'})){
   one('.cat-mock-'+part).style.borderRadius=d(key+'_radius')+'px';
  }
  one('.cat-mock-submit').style.border=d('form_button_width')+'px solid '+d('form_button_border');
  one('.cat-mock-field').style.border='1px solid '+d('border');
  for(const el of many('.cat-mock-input'))Object.assign(el.style,{backgroundColor:d('form_field'),color:d('form_placeholder'),border:'1px solid '+d('form_border'),borderRadius:d('form_field_radius')+'px'});
  const launch=one('.cat-mock-launch');
  launch.hidden=input('hide_bubble').checked||!input('text_launcher').checked;
  launch.textContent=word('launch');
  Object.assign(launch.style,{backgroundColor:val(input('color')),color:d('bubble'),fontFamily:font('body'),fontSize:d('body_size')+'px',borderRadius:d('launcher_radius')+'px'});
  const area=one('#cat-starter-preview');
  const labels=input('starters').value.split(/\r?\n/).map(x=>x.split('|')[0].trim()).filter(Boolean);
  area.replaceChildren();
  for(const label of (labels.length?labels:['Hours','Reservations']).slice(0,4)){
   const chip=document.createElement('button');chip.type='button';chip.textContent=label;
   Object.assign(chip.style,{fontFamily:font('body'),fontSize:d('starter_size')+'px',fontWeight:d('starter_weight'),borderRadius:d('starter_radius')+'px',border:'1px solid '+d('starter_border')});
   const paintChip=hover=>{chip.style.backgroundColor=d(hover?'starter_hover':'starter_bg');chip.style.color=d(hover?'starter_hover_text':'starter_text')};
   chip.onmouseenter=chip.onfocus=()=>paintChip(true);chip.onmouseleave=chip.onblur=()=>paintChip(false);paintChip(false);area.append(chip);
  }
 }
 form.addEventListener('input',preview);form.addEventListener('change',preview);preview();
}
root.addEventListener('click',async e=>{
 const box=e.target.closest('#cat-review');
 if(!box || box.getAttribute('aria-busy')==='true')return;
 const tab=e.target.closest('[data-gap-view]');
 if(tab){
  for(const t of many('[data-gap-view]',box))t.setAttribute('aria-pressed',String(tab===t));
  for(const list of many('[data-gap-group]',box))list.hidden=tab.dataset.gapView!==list.dataset.gapGroup;
  one('#cat-review-status').textContent='';return;
 }
 const control=e.target.closest('[data-review]');
 if(!control)return;
 const row=control.closest('[data-gap]');
 if(control.dataset.review==='delete'&&!confirm('Delete these matching gap occurrences in the current filters? The original conversations and corrections will stay.'))return;
 const controls=many('button,input',box);controls.forEach(el=>el.disabled=true);
 box.setAttribute('aria-busy','true');
 try{
  const result=await api('ccat_review_gap',{...box.dataset,op:control.dataset.review,confirm:control.dataset.review==='delete'?'1':'',hash:row.dataset.gap,last:row.dataset.last});
  if(control.dataset.review==='delete'){location.reload();return;}
  const fresh=new DOMParser().parseFromString(result.html,'text/html').getElementById('cat-review');
  if(!fresh)throw Error('Reload to check your changes.');
  box.replaceWith(fresh);
  one('#cat-review-status').textContent=result.message;
  one('#cat-review-status').focus({preventScroll:true});
 }catch(err){
  if(control.type==='checkbox')control.checked=!control.checked;
  box.removeAttribute('aria-busy');controls.forEach(el=>el.disabled=false);
  one('#cat-review-status').textContent=err.message;
 }
});
const eventBox=one('#cc18-events');
if(eventBox){
 const type=one('[name="cc18-type"]',eventBox);
 const forms=many('form[data-event-type]',eventBox);
 type.onchange=()=>{for(const f of forms)f.hidden=f.dataset.eventType!==type.value};
 for(const f of forms){
  const output=one('.cc18-preview',f),btn=one('[data-cc18-preview]',f);
  for(const key of many('[data-cc18-key]',f)){
   const select=one('select',key),text=one('input',key);
   const update=()=>{text.closest('label').hidden=select.value!=='custom';text.required=select.value==='custom'};
   select.addEventListener('change',update);update();
  }
  let revision=0;
  f.addEventListener('input',e=>{
   if(e.target.name==='confirm_hold')return;
   const confirm=one('[name="confirm_hold"]',f);
   if(confirm){confirm.checked=false;confirm.disabled=true}
   revision++;output.textContent='Unsaved mapping. Preview the dates before saving.';
  });
  btn.onclick=async()=>{
   const fields=Object.fromEntries(new FormData(f)),start=revision;
   delete fields.action;
   btn.disabled=true;output.textContent='Checking event dates…';
   try{
    const html=await api('ccat18_preview',fields);
    if(start===revision)output.innerHTML=html;
   }catch(e){output.textContent=e.message}finally{btn.disabled=false}
  };
 }
}
const lib=one('#ccat-library');
if(!lib)return;
const pages=()=>many('[data-page]'), shown=el=>many('[data-page]',el).filter(p=>!p.closest('label').hidden);
function mark(control,items){
 const count=items.filter(i=>i.checked).length;
 control.indeterminate=count>0&&count<items.length;control.checked=count>0&&count===items.length;control.disabled=!items.length;
}
const extra=one('#c13-extra'), undo=one('#c13-undo'), stack=[],query=one('#cat-search');
let eventFilter='';
const extras=()=>extra.value.split(/\r?\n/).map(x=>x.trim()).filter(Boolean);
const md=()=>many('[data-md]',lib);
const snapshot=()=>({md:new Set(md().filter(p=>p.checked).map(p=>p.value)),selected:new Set(pages().filter(p=>p.checked).map(p=>p.value)),urls:extra.value});
let prior=snapshot(),initial=snapshot();
const item=p=>p.closest('.c13-row'), kids=(row,items)=>items.filter(p=>item(p).dataset.chain.split(' ').includes(row.dataset.id));
function lamp(el,items,why=''){
 const n=items.filter(p=>item(p).dataset.ready==='1').length;
 el.dataset.lit=n===0?'red':n===items.length?'green':'orange';
 const text=(items.length>1?n+' of '+items.length+' available · ':why==='Saved availability'?(n?'Available · ':'Unavailable · '):'')+why;
 el.title=text;el.setAttribute('aria-label',text);
}
function paint(){
 const all=pages();
 const overall=one('.cat-tools .c13-dot');if(overall)lamp(overall,all,'Saved availability');
 for(const type of many('.cat-type')){
  const list=many('[data-page]',type);
  const n=list.filter(p=>p.checked).length;
  one('[data-tally]',type).textContent=n+'/'+list.length+' selected';
  for(const light of many('summary .c13-dot,.c13-parent .c13-dot',type))lamp(light,list,'Saved availability');
  for(const p of list){
   const el=item(p),children=el.querySelector('.c13-kids')?kids(el,list):[];
   lamp(one('.c13-dot',el),[p,...children],(children.length?'Parent page · ':'')+el.dataset.why);
   el.classList.toggle('pending',p.checked!==initial.selected.has(p.value));
  }
 }
 const now=snapshot(), included=new Set([...now.selected,...extras()]);
 for(const btn of many('[data-remove-page]'))btn.textContent=included.has(btn.closest('li').dataset.url)?'Remove from Knowledge Base':'Undo removal';
 for(const btn of many('[data-restore]'))btn.disabled=included.has(btn.dataset.restore);
 let n=all.filter(p=>initial.selected.has(p.value)!==p.checked).length+md().filter(p=>initial.md.has(p.value)!==p.checked).length;
 one('#c13-dirty').textContent=(query.value||eventFilter?'Bulk controls affect filtered rows only. ':'')+(n||extra.value!==initial.urls?'Unsaved changes · '+n+' page selections'+(extra.value!==initial.urls?' and additional URLs':'')+'. Save changes to apply.':'');
 undo.disabled=!stack.length;
}
function refresh(){
 for(const type of many('.cat-type'))mark(one('[data-group]',type),shown(type));
 mark(one('#cat-all'),shown(lib));
 one('#cat-total').textContent=pages().filter(p=>p.checked).length+' of '+pages().length+' selected';
 prior=snapshot();paint();
}
function applySelection(items,on){
 const affected=items.filter(p=>p.checked!==on);
 if(!affected.length || (!on&&affected.length>1&&!confirm('Remove '+affected.length+' pages from the bot on save? WordPress content stays on the site.'))){refresh();return}
 stack.push(prior);for(const p of affected)p.checked=on;refresh();
}
lib.onchange=e=>{
 if(e.target.matches('#cat-all,[data-group]'))return applySelection(shown(e.target.closest('.cat-type')||lib),e.target.checked);
 if(e.target.matches('[data-page],#c13-extra,[data-md]')){stack.push(prior);refresh()}
};
root.addEventListener('click',e=>{
 const btn=e.target.closest('[data-bulk],[data-restore],[data-remove-page]');if(!btn)return;
 e.preventDefault();
 if(btn.hasAttribute('data-bulk')){
  const scope=btn.closest('.cat-type')||lib,row=btn.closest('[data-id]'),items=shown(scope);
  applySelection(row?kids(row,items):items,btn.dataset.bulk==='1');return;
 }
 const u=btn.dataset.restore||btn.closest('li').dataset.url;
 const p=pages().find(p=>p.value===u);
 stack.push(prior);
 if(p)p.checked=!p.checked;
 else{const urls=new Set(extras());if(urls.has(u))urls.delete(u);else urls.add(u);extra.value=Array.from(urls).join('\n')}
 refresh();
});
lib.addEventListener('click',e=>{
 const b=e.target.closest('[data-md-bulk]');if(!b)return;
 stack.push(prior);md().filter(p=>!p.closest('.c13-row')?.hidden&&(!eventFilter||p.closest('.c13-row'))).forEach(p=>p.checked=b.dataset.mdBulk==='1');refresh();
});
undo.onclick=()=>{
 const s=stack.pop();if(!s)return;
 md().forEach(p=>p.checked=s.md.has(p.value));pages().forEach(p=>p.checked=s.selected.has(p.value));extra.value=s.urls;refresh();
};
lib.addEventListener('click',e=>{
 const chip=e.target.closest('[data-cc181-filter]');if(!chip)return;
 eventFilter=chip.dataset.cc181Filter;
 query.oninput();
});
query.oninput=function(){
 const q=this.value.toLowerCase().trim(),chips=one('.cc181-chips',lib);
 if(!chips)eventFilter='';
 else {
  chips.hidden=false;
  for(const b of many('[data-cc181-filter]',chips))b.setAttribute('aria-pressed',String(eventFilter===b.dataset.cc181Filter));
 }
 let count=0;
 for(const el of many('.cat-page')){
  const row=el.closest('.c13-row');
  const match=(!eventFilter||one('.cc18-badge',row)?.dataset.status===eventFilter)&&(!q||el.textContent.toLowerCase().includes(q));
  row.hidden=el.hidden=!match;
  if(match)count++;
 }
 if(chips)one('.cc181-count',chips).textContent=(eventFilter||q)?count+' matches':'';
 for(const t of many('.cat-type')){t.hidden=!shown(t).length;if((q||eventFilter)&&!t.hidden)t.open=true}
 refresh();
};
one('#cat-scan').onclick=async function(){
 this.disabled=true;
 try{
  const doc=new DOMParser().parseFromString(await (await fetch(location.href,{cache:'no-store'})).text(),'text/html');
  const fresh=doc.getElementById('cat-catalog');if(!fresh)throw Error();
  const selection=new Map(pages().map(i=>[i.value,i.checked]));
  one('#cat-catalog').replaceWith(fresh);
  for(const p of md())if(initial.md.has(p.value)||prior.md.has(p.value)||selection.has(p.value))p.checked=prior.md.has(p.value);
  for(const item of pages())if(selection.has(item.value))item.checked=selection.get(item.value);
  one('#cat-search').oninput();this.textContent='Scan again';
 }catch{this.textContent='Scan failed. Retry'}finally{this.disabled=false}
};
lib.addEventListener('submit',()=>{const field=one('#cc16-selection');if(field)field.value=JSON.stringify(Object.fromEntries(md().map(p=>[p.value,p.checked])))});
lib.addEventListener('submit',()=>one('#cat-selection').value=JSON.stringify(pages().filter(p=>p.checked).map(p=>p.value)));query.oninput();
const addDoc=one('#cat-add-doc'),docList=one('#cat-doc-list');
if(addDoc&&docList){
 let index=docList.children.length;
 const update=()=>{addDoc.disabled=docList.children.length>=20};
 addDoc.onclick=()=>{
  if(docList.children.length>=20)return;
  const row=one('#cat-doc-template').content.firstElementChild.cloneNode(true);
  for(const field of many('[data-field]',row))field.name=field.dataset.field+'['+index+']';
  index++;docList.append(row);update();one('[data-field=doc_url]',row).focus();
 };
 docList.addEventListener('click',e=>{
  const remove=e.target.closest('[data-remove-doc]');if(!remove)return;
  remove.closest('.cat-doc-row').remove();update();addDoc.focus();
 });
 update();
}
async function refreshLights(){
 const response=await fetch(location.href,{cache:'no-store'});
 if(!response.ok)throw Error();
 const doc=new DOMParser().parseFromString(await response.text(),'text/html');
 if(!doc.getElementById('cat-catalog'))throw Error();
 // Refresh saved rows without discarding unsaved text, timing or selection edits.
 const totals=one('#cc18-totals',doc);
 if(totals&&one('#cc18-totals'))one('#cc18-totals').replaceWith(totals);
 const summary=one('#cc161-summary',doc);
 if(summary&&one('#cc161-summary'))one('#cc161-summary').replaceWith(summary);
 const freshStatus=one('#ccat-source-status',doc);
 const coverage=one('#ccat-doc-coverage',doc);
 if(coverage&&one('#ccat-doc-coverage'))one('#ccat-doc-coverage').replaceWith(coverage);
 if(freshStatus){
  one('#ccat-source-status').replaceWith(freshStatus);
  for(const b of many('[data-sync-doc]'))b.onclick=()=>sync(false,b.closest('li'));
 }
 if(!one('#c13-dirty').textContent.includes('Unsaved changes')){
  const open=many('.cat-type',lib).map(t=>t.open);
  one('#cat-catalog').replaceWith(one('#cat-catalog',doc));
  many('.cat-type',lib).forEach((t,i)=>{if(i<open.length)t.open=open[i]});
  const more=one('#cc161-extra-controls',doc);
  if(more)one('#cc161-extra-controls').replaceWith(more);
  const saved=one('#c13-extra',doc);
  if(saved)extra.value=saved.value;
  initial=snapshot();stack.length=0;query.oninput();return;
 }
 const rows=new Map(many('#cat-catalog [data-page]',doc).map(p=>[p.value,item(p)]));
 const filters=one('#cc181-filters',doc);
 if(filters&&one('#cc181-filters'))one('#cc181-filters').replaceWith(filters);
 for(const p of pages()){
  const fresh=rows.get(p.value);
  item(p).dataset.ready=fresh?.dataset.ready||'0';
  item(p).dataset.why=fresh?.dataset.why||'Unavailable · Scan the website again';
  const badge=fresh&&one('.cc18-badge',fresh);
  if(badge)one('.cc18-badge',item(p))?.replaceWith(badge);
 }
 query.oninput();
}
async function sync(rebuild,single=null){
 if(rebuild&&!confirm('Clear previous copies and fetch each saved source again? Unavailable sources will be left out until they sync.'))return;
 const panel=one('#cc161-progress'),status=one('#ccat-progress'),percent=one('#cc161-percent');
 const meter=one('#cc161-meter'),errors=one('#cc161-failures'),failed=one('ul',errors);
 const set=v=>{for(const button of many('#ccat-sync,#ccat-rebuild,[data-sync-doc],#cat-scan,#ccat-library [type=submit]'))button.disabled=v};
 set(true);
 panel.hidden=false;panel.classList.remove('cc161-warning');failed.replaceChildren();errors.hidden=true;errors.open=false;
 meter.hidden=false;meter.removeAttribute('value');percent.textContent='';
 status.textContent=single?'Preparing document…':'Scanning for new public pages…';
 try{
  let rows=single?[single]:many('#ccat-source-status li');
  if(!single){
   const urls=await api('ccat16_discover',{});
   const known=new Map(rows.filter(r=>!r.dataset.doc).map(r=>[r.dataset.url,r]));
   const docs=rows.filter(r=>r.dataset.doc);
   rows=[...new Set(urls)].map(url=>{
    if(known.has(url))return known.get(url);
    const row=document.createElement('li');row.dataset.url=url;row.append(document.createTextNode(url),document.createElement('span'));
    one('#ccat-source-status').append(row);return row;
   }).concat(docs);
  }
  let done=0,ok=0;
  const total=rows.length;
  meter.max=Math.max(total,1);meter.hidden=!total;
  function progress(){
   meter.value=done;
   const count=ok+' of '+total+' synced';
   percent.textContent=Math.floor(done*100/total)+'% processed';
   status.textContent=(done===total?'Finished · ':'Syncing · ')+count+(done>ok?' · '+(done-ok)+' failed':'');
  }
  if(!total)status.textContent='No eligible sources to sync. Check your saved selections.';
  else progress();
  for(const row of rows){
   const label=one('span',row);
   label.textContent='Syncing…';row.classList.remove('cc161-failed');
   try{
    const result=await api('ccat_sync_page',{detail:'1',url:row.dataset.url,doc:row.dataset.doc||'0',rebuild:rebuild?'1':'0'});
    if(!result.ok)throw Error(result.message);
    label.textContent=result.message;ok++;
   }catch(e){
    label.textContent=e.message;row.classList.add('cc161-failed');
    const line=document.createElement('li');
    line.textContent=(one('a',row)?.textContent||row.dataset.url)+' · '+e.message;
    failed.append(line);errors.hidden=false;panel.classList.add('cc161-warning');
   }
   done++;progress();
  }
  try{await refreshLights()}catch{status.textContent+=' · Reload to refresh availability.'}
 }catch(e){
  meter.hidden=true;panel.classList.add('cc161-warning');
  status.textContent='Scan failed. '+e.message;
 }finally{set(false)}
}
for(const button of many('[data-sync-doc]'))button.onclick=()=>sync(false,button.closest('li'));
one('#ccat-sync').onclick=()=>sync(false);one('#ccat-rebuild').onclick=()=>sync(true);
})();
