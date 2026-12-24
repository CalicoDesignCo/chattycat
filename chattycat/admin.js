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
  launch.hidden=!input('text_launcher').checked;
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
 const controls=many('button,input',box);controls.forEach(el=>el.disabled=true);
 box.setAttribute('aria-busy','true');
 try{
  const result=await api('ccat_review_gap',{...box.dataset,op:control.dataset.review,hash:row.dataset.gap,last:row.dataset.last});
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
const lib=one('#ccat-library');
if(!lib)return;
const pages=()=>many('[data-page]'), shown=el=>many('[data-page]',el).filter(p=>!p.closest('label').hidden);
function mark(control,items){
 const count=items.filter(i=>i.checked).length;
 control.indeterminate=count>0&&count<items.length;control.checked=count>0&&count===items.length;control.disabled=!items.length;
}
function count(){
 mark(one('#cat-all'),shown(lib));
 for(const type of many('.cat-type'))mark(one('[data-group]',type),shown(type));
 one('#cat-total').textContent=pages().filter(p=>p.checked).length+' of '+pages().length+' selected';
}
lib.onchange=e=>{
 if(e.target.matches('#cat-all,[data-group]'))for(const p of shown(e.target.closest('.cat-type')||lib))p.checked=e.target.checked;
 count();
};
one('#cat-search').oninput=function(){
 const q=this.value.toLowerCase().trim();
 for(const el of many('.cat-page'))el.hidden=!el.textContent.toLowerCase().includes(q);
 for(const t of many('.cat-type')){t.hidden=!shown(t).length;if(q&&!t.hidden)t.open=true}
 count();
};
one('#cat-scan').onclick=async function(){
 this.disabled=true;
 try{
  const doc=new DOMParser().parseFromString(await (await fetch(location.href,{cache:'no-store'})).text(),'text/html');
  const fresh=doc.getElementById('cat-catalog');if(!fresh)throw Error();
  const selection=new Map(pages().map(i=>[i.value,i.checked]));
  one('#cat-catalog').replaceWith(fresh);
  for(const item of pages())if(selection.has(item.value))item.checked=selection.get(item.value);
  one('#cat-search').oninput();this.textContent='Scan again';
 }catch{this.textContent='Scan failed. Retry'}finally{this.disabled=false}
};
lib.addEventListener('submit',()=>one('#cat-selection').value=JSON.stringify(pages().filter(p=>p.checked).map(p=>p.value)));count();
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
async function sync(rebuild,single=null){
 if(rebuild&&!confirm('Clear previous copies and fetch each saved source again? Unavailable sources will be left out until they sync.'))return;
 const rows=single?[single]:many('#ccat-source-status li'),status=one('#ccat-progress');
 const set=v=>{for(const button of many('#ccat-sync,#ccat-rebuild,[data-sync-doc]'))button.disabled=v};set(true);
 let failures=0;
 for(const [i,row] of rows.entries()){
  status.textContent='Refreshing '+(i+1)+' of '+rows.length;
  const label=one('span',row);
  try{label.textContent=await api('ccat_sync_page',{url:row.dataset.url,doc:row.dataset.doc||'0',rebuild:rebuild?'1':'0'});if(!label.textContent.startsWith('Last successful')||label.textContent.includes('failed'))failures++}
  catch(e){label.textContent=e.message;failures++}
 }
 status.textContent=(rows.length-failures)+' refreshed · '+failures+' need attention';set(false);
}
for(const button of many('[data-sync-doc]'))button.onclick=()=>sync(false,button.closest('li'));
one('#ccat-sync').onclick=()=>sync(false);one('#ccat-rebuild').onclick=()=>sync(true);
})();
