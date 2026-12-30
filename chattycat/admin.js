(()=>{
const root=document.querySelector('.cat-dash');
if(!root)return;
const one=(s,el=root)=>el.querySelector(s), many=(s,el=root)=>Array.from(el.querySelectorAll(s));
const typeFilter=one('[data-cc287-filter]');
if(typeFilter){
 const rows=many('[data-cc287-type]');
 const filter=()=>rows.forEach(row=>{row.hidden=!!typeFilter.value && row.dataset.cc287Type!==typeFilter.value});
 typeFilter.closest('label').hidden=false;
 typeFilter.addEventListener('change',filter);
 filter();
}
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
function setupDisplay(){
 const panel=one('#ccat-display',form);if(!panel)return;
 const el=id=>one('#cc263-'+id,panel);
 const picker=el('picker'),list=el('list'),query=el('search'),group=el('group'),selected=el('selected');
 const saved=form.elements.namedItem('display_pages'),mode=()=>form.elements.namedItem('display_mode').value;
 const chosen=new Set(JSON.parse(saved.value));
 let items=null,matches=[],limit=60,busy=false;
 function summary(){
  saved.value=JSON.stringify([...chosen]);
  if(items===null)return;
  const count=items.filter(item=>!item.missing&&chosen.has(item.key)).length;
  const hidden=chosen.size-count,only=mode()==='only';
  const status=count?(only?'Show chat only on ':'Hide chat on ')+count+' selected page'+(count===1?'':'s')+'.':
   (only?'No pages selected. Chat will be hidden everywhere.':'No exclusions. Chat will appear on all pages.');
  el('summary').textContent=status+(hidden?' '+hidden+' saved selection'+(hidden===1?' is':'s are')+' currently unavailable.':'');
 }
 function render(){
  if(!items)return;
  const search=query.value.trim().toLowerCase();
  matches=items.filter(item=>(!group.value||item.group===group.value)&&(!selected.checked||chosen.has(item.key))&&item.search.includes(search));
  const fragment=document.createDocumentFragment();
  for(const item of matches.slice(0,limit)){
   const row=document.createElement('label'),box=document.createElement('input'),caption=document.createElement('span');
   const path=document.createElement('small'),type=document.createElement('small');
   box.type='checkbox';box.value=item.key;box.checked=chosen.has(item.key);
   caption.textContent=item.title;path.textContent=item.path;caption.append(path);
   type.textContent=item.note||item.label;
   row.append(box,caption,type);fragment.append(row);
  }
  list.replaceChildren(fragment);
  list.hidden=!matches.length;
  el('matches').textContent=matches.length?Math.min(limit,matches.length)+' of '+matches.length+' matching':'No matching pages';
  el('more').hidden=matches.length<=limit;
  el('add').disabled=!matches.some(item=>!item.missing&&!chosen.has(item.key));
  el('clear').disabled=!matches.some(item=>chosen.has(item.key));
  summary();
 }
 function filter(){limit=60;list.scrollTop=0;render()}
 query.oninput=group.onchange=selected.onchange=filter;
 query.onkeydown=e=>{if(e.key==='Enter')e.preventDefault()};
 list.onchange=e=>{
  const box=e.target;
  if(box.checked)chosen.add(box.value);else chosen.delete(box.value);
  const pos=Array.from(list.querySelectorAll('input')).indexOf(box);
  const top=list.scrollTop;
  render();list.scrollTop=top;
  const boxes=list.querySelectorAll('input');
  (boxes[Math.min(pos,boxes.length-1)]||selected).focus({preventScroll:true});
 };
 el('add').onclick=()=>{for(const item of matches)if(!item.missing)chosen.add(item.key);render()};
 el('clear').onclick=()=>{for(const item of matches)chosen.delete(item.key);render()};
 el('more').onclick=()=>{const next=limit;limit+=60;render();list.children[next]?.querySelector('input').focus()};
 async function change(){
  picker.hidden=mode()==='all';
  if(picker.hidden||busy)return;
  if(items){summary();return}
  busy=true;el('retry').hidden=true;el('message').textContent='Loading website pages…';
  try{
   const data=await api('ccat_display_targets');
   if(!Array.isArray(data))throw Error();
   const found=new Set(data.map(item=>item.key));
   for(const key of chosen)if(!found.has(key))data.push({key,title:'Unavailable · '+key,path:'Uncheck to forget this selection',group:'@missing',label:'Unavailable',missing:true});
   for(const item of data)item.search=[item.title,item.path,item.note].join(' ').toLowerCase();
   const groups=new Map(data.map(item=>[item.group,item.label]));
   for(const [key,title] of groups)group.add(new Option(title,key));
   items=data.sort((a,b)=>Number(b.group==='page')-Number(a.group==='page')||a.label.localeCompare(b.label)||a.title.localeCompare(b.title));
   el('message').textContent='';el('tools').hidden=false;render();
  }catch{
   el('message').textContent='Could not load the page list. Your selections are preserved. Retry or refresh Settings.';
   el('retry').hidden=false;
  }finally{busy=false}
 }
 for(const option of many('[name="display_mode"]',panel))option.onchange=change;
 el('retry').onclick=change;
 change();
}
if(form){
 setupDisplay();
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
  const group=launch.closest('details');if(group)group.open=true;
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
 const test=one('#ccat-test-connection');
 if(test){
  const badge=one('#ccat-connection'),note=one('#ccat-connection-note');
  const model=input('model'),effort=input('reasoning_effort'),key=input('api_key'),remove=input('remove_key');
  const savedModel=model.value,savedEffort=effort.value;
  let last={state:badge.dataset.state,label:badge.textContent,note:note.textContent},busy=false,error='';
  const dirty=()=>key.value.trim()!==''||remove.checked||model.value!==savedModel||effort.value!==savedEffort;
  function updateTest(){
   const view=dirty()?{state:'untested',label:'Unsaved changes',note:'Save changes before testing the connection.'}:
    busy?{state:'busy',label:'Testing…',note:'Waiting for a reply from '+savedModel+'…'}:last;
   badge.dataset.state=view.state;badge.textContent=view.label;
   note.textContent=(view===last && error?error+' ':'')+view.note;
   test.disabled=busy||dirty()||last.state==='missing';
  }
  for(const field of [key,remove,model,effort]){
   field.addEventListener('change',updateTest);
   field.addEventListener('input',updateTest);
  }
  test.onclick=async()=>{
   if(busy||dirty()||last.state==='missing'){updateTest();return}
   busy=true;error='';updateTest();
   try{last=await api('ccat_test_connection')}
   catch(e){error=e instanceof SyntaxError?'Check failed. Reload the page and try again.':e.message}
   finally{busy=false;updateTest()}
  };
  updateTest();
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
 const motionPreview=one('#cc288-play');
 const reducedMotion=window.matchMedia?.('(prefers-reduced-motion: reduce)');
 const modeGroups=many('.cc288-sizes');
 let previewTimer;
 function stopMotion(){
  clearTimeout(previewTimer);
  for(const el of many('.cc288-demo [data-cc-motion]'))delete el.dataset.ccMotion;
 }
 function playMotion(){
  stopMotion();
  if(motionPreview.disabled)return;
  const group=one('.cc288-sizes:not([hidden])');
  void group.offsetWidth;
  for(const el of many('.cat-mock-launch',group))el.dataset.ccMotion=input('design[launch_effect]').value;
  previewTimer=setTimeout(stopMotion,1600);
 }
 motionPreview.onclick=playMotion;
 for(const b of many('[data-launch-px]'))b.onclick=()=>{
  const field=one('input',b.closest('.cc288-controls'));
  field.value=b.dataset.launchPx;
  field.dispatchEvent(new Event('input',{bubbles:true}));
 };
 for(const el of many('.cc288-controls input'))el.addEventListener('invalid',()=>{
  input('text_launcher').checked=el.closest('.cc288-sizes').dataset.launchMode==='text';
  preview();
 });
 reducedMotion?.addEventListener?.('change',()=>{stopMotion();preview()});
 form.addEventListener('change',e=>{if(e.target===input('design[launch_effect]')){preview();playMotion()}});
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
  paint('p',d('bot_bg'),d('bot_text'),input('welcome').value||word('choose'));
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
  const isText=input('text_launcher').checked;
  const effect=d('launch_effect');
  motionPreview.disabled=effect==='off'||!!reducedMotion?.matches;
  one('#cc288-motion-note').textContent=reducedMotion?.matches?'Reduced motion is on.':input('hide_bubble').checked?'The floating button is set to hidden.':'';
  if(motionPreview.disabled)stopMotion();
  for(const group of modeGroups){
   group.hidden=(group.dataset.launchMode==='text')!==isText;
   if(group.hidden)continue;
   for(const row of many('.cc288-size',group)){
    const el=one('input',row),btn=one('.cat-mock-launch',row);
    const size=Math.min(+el.max,Math.max(+el.min,Number(el.value)));
    for(const b of many('[data-launch-px]',row))b.setAttribute('aria-pressed',String(b.dataset.launchPx===el.value));
    for(const [key,value] of Object.entries({'--cc-launch':size+'px','--ccat-accent':val(input('color')),'--cc-bubble':d('bubble'),'--cc-icon-radius':d('icon_radius')+'px','--cc-launcher-radius':d('launcher_radius')+'px'}))btn.style.setProperty(key,value);
    btn.toggleAttribute('data-round',!isText && Number(d('icon_radius'))===29);
    if(isText){
     if(!btn.firstElementChild)btn.append(document.createElement('span'));
     btn.firstElementChild.textContent=word('launch');
     btn.style.fontFamily=font('body');btn.style.fontSize=d('body_size')+'px';
    }
   }
  }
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
const typeRules=()=>many('[data-exclude-type],[data-exclude-urls],[data-quarantine]',lib);
const typeChanges=()=>Object.fromEntries(typeRules().filter(b=>b.checked!==b.defaultChecked).map(b=>[b.value,b.checked]));
const branchRules=()=>many('[data-exclude-branch]',lib);
const branchChanges=()=>Object.fromEntries(branchRules().filter(b=>b.checked!==b.defaultChecked).map(b=>[b.value,b.checked]));
const editable=el=>shown(el).filter(p=>!p.disabled);
function mark(control,items){
 const count=items.filter(i=>i.checked).length;
 control.indeterminate=count>0&&count<items.length;control.checked=count>0&&count===items.length;control.disabled=!items.length;
}
const extra=one('#c13-extra'), undo=one('#c13-undo'), stack=[],query=one('#cat-search');
let eventFilter='';
const extras=()=>extra.value.split(/\r?\n/).map(x=>x.trim()).filter(Boolean);
const md=()=>many('[data-md]',lib);
const snapshot=()=>({branches:new Set(branchRules().filter(b=>b.checked).map(b=>b.value)),excluded:new Set(typeRules().filter(b=>b.checked).map(b=>b.value)),menu:new Set(many('[data-menu]:checked',lib).map(p=>p.value)),priority:new Map(many('[data-priority]',lib).map(p=>[p.dataset.priority,p.value])),md:new Set(md().filter(p=>p.checked).map(p=>p.value)),selected:new Set(pages().filter(p=>p.checked).map(p=>p.value)),urls:extra.value});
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
 const roots=new Map(branchRules().filter(b=>b.checked).map(b=>[b.value,b.closest('[data-url]')?.dataset.url||'#'+b.value]));
 const overall=one('.cc250-tools .c13-dot');if(overall)lamp(overall,all,'Saved availability');
 const quarantine=one('[data-quarantine-list]',lib);
 let heldCount=0;
 for(const type of many('.cat-type')){
  const list=many('[data-page]',type);
  const rule=one('[data-exclude-type],[data-exclude-urls][value="@urls"]',type);
  const held=!!one('[data-quarantine]',type)?.checked;
  const move=one('[data-move-group]',type);
  if(move&&quarantine){
   if(held){
    heldCount++;
    if(type.parentNode!==quarantine)quarantine.append(type);
   }else if(type.parentNode===quarantine)quarantine.before(type);
   move.textContent=held?'Restore':'Move to quarantine';
   move.setAttribute('aria-label',move.textContent+' · '+move.dataset.label);
  }
  if(rule)rule.disabled=held;
  const excluded=held||!!rule?.checked;
  const archives=one('[data-exclude-urls][value="@archives"]',type);
  if(archives){
   archives.disabled=excluded;
   one('[data-archive-status]',type).textContent=excluded||archives.checked?'· Excluded from chat':'';
  }
  type.classList.toggle('is-excluded',excluded);
  for(const b of many('[data-bulk]',type))b.disabled=excluded||!list.length;
  for(const light of many('summary .c13-dot,.c13-parent .c13-dot',type))lamp(light,list,'Saved availability');
  for(const p of list){
   const el=item(p),children=el.querySelector('.c13-kids')?kids(el,list):[];
   const ancestor=el.dataset.chain.split(' ').find(id=>roots.has(id));
   const own=roots.has(el.dataset.id),note=one('[data-branch-note]',el);
   p.disabled=excluded||own||!!ancestor||!!(archives?.checked&&p.hasAttribute('data-archive'));
   el.classList.toggle('cc261-blocked',own||!!ancestor);
   if(note){
    note.hidden=!ancestor&&!own;
    note.textContent=ancestor?'Excluded by parent · '+roots.get(ancestor):own?'Page and all descendants excluded from chat':'';
   }
   for(const b of many('[data-bulk]',el))b.disabled=p.disabled;
   lamp(one('.c13-dot',el),[p,...children],(children.length?'Parent page · ':'')+el.dataset.why);
   const menu=one('[data-menu]',el);
   if(menu){menu.disabled=p.disabled||!p.checked;if(!p.checked)menu.checked=false}
   el.classList.toggle('pending',p.checked!==initial.selected.has(p.value));
  }
  const n=list.filter(p=>p.checked&&!p.disabled).length;
  one('[data-tally]',type).textContent=held?'Quarantined':excluded?'Excluded from chat':n+'/'+list.length+' selected';
 }
 if(quarantine)one('[data-quarantine-count]',quarantine).textContent=heldCount;
 const now=snapshot(), included=new Set([...now.selected,...extras()]);
 for(const btn of many('[data-restore]'))btn.disabled=included.has(btn.dataset.restore);
 const n=all.filter(p=>initial.selected.has(p.value)!==p.checked||initial.menu.has(p.value)!==now.menu.has(p.value)||initial.md.has(p.value)!==now.md.has(p.value)).length;
 const rules=Object.keys(typeChanges()),urls=rules.includes('@urls')||rules.includes('@archives');
 const moves=rules.filter(k=>k.startsWith('@hold:')).length;
 const types=rules.filter(k=>!k.startsWith('@')).length;
 const branches=Object.keys(branchChanges()).length;
 const priorities=[...now.priority].filter(([k,v])=>initial.priority.get(k)!==v).length;
 one('#c13-dirty').textContent=(n||priorities||rules.length||branches||extra.value?'Unsaved changes · '+(moves?'Quarantine changes · '+moves+' · ':'')+(urls?'Additional URLs and sitemap · ':'')+(types?types+' post type'+(types===1?'':'s')+' · ':'')+(branches?branches+' parent rule'+(branches===1?'':'s')+' · ':'')+n+' page selections · '+priorities+' priorities'+(extra.value?' and additional URLs':'')+'. Save changes to apply.':'');
 undo.disabled=!stack.length;
}
function refresh(){
 paint();prior=snapshot();
 for(const type of many('.cat-type'))mark(one('[data-group]',type),editable(type));
 mark(one('#cat-all'),editable(lib));
 one('#cat-total').textContent=shown(lib).length+' shown · '+pages().filter(p=>p.checked&&!p.disabled).length+' of '+pages().length+' selected';
}
function applySelection(items,on){
 const affected=items.filter(p=>p.checked!==on);
 if(!affected.length || (!on&&affected.length>1&&!confirm('Remove '+affected.length+' pages from the bot on save? WordPress content stays on the site.'))){refresh();return}
 stack.push(prior);for(const p of affected)p.checked=on;refresh();
}
lib.onchange=e=>{
 if(e.target.matches('#cat-all,[data-group]'))return applySelection(editable(e.target.closest('.cat-type')||lib),e.target.checked);
 if(e.target.matches('[data-exclude-branch]')){
  stack.push(prior);
  if(e.target.checked)for(const p of pages()){
   const el=item(p),id=e.target.value;
   if(el.dataset.id===id||el.dataset.chain.split(' ').includes(id)){
    p.checked=p.defaultChecked;
    const menu=one('[data-menu]',el);if(menu)menu.checked=menu.defaultChecked;
   }
  }
  refresh();return;
 }
 if(e.target.matches('[data-exclude-type],[data-exclude-urls]')){
  stack.push(prior);
  // The type rule preserves the saved choices, including any menu preference.
  if(e.target.checked)for(const b of many('[data-page],[data-menu]',e.target.closest('[data-archives],.cat-type')))b.checked=b.defaultChecked;
  refresh();return;
 }
 if(e.target.matches('[data-page],#c13-extra,[data-md],[data-menu],[data-priority]')){stack.push(prior);refresh()}
};
root.addEventListener('click',e=>{
 const move=e.target.closest('[data-move-group]');
 if(move){
  e.preventDefault();
  const type=move.closest('.cat-type'),hold=one('[data-quarantine]',type);
  stack.push(prior);
  hold.checked=!hold.checked;
  if(hold.checked){
   for(const b of many('[data-page],[data-menu],[data-exclude-type],[data-exclude-urls]',type))b.checked=b.defaultChecked;
   type.open=false;
   one('[data-quarantine-list]',lib).hidden=false;
  }
  refresh();
  if(hold.checked&&!one('[data-quarantine-list]',lib).open)one('[data-quarantine-list] summary',lib).focus({preventScroll:true});
  else move.focus({preventScroll:true});
  return;
 }
 const btn=e.target.closest('[data-bulk],[data-restore]');if(!btn)return;
 e.preventDefault();
 if(btn.hasAttribute('data-bulk')){
  const scope=btn.closest('.cat-type')||lib,row=btn.closest('[data-id]'),items=editable(scope);
  applySelection(row?kids(row,items):items,btn.dataset.bulk==='1');return;
 }
 const u=btn.dataset.restore;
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
 branchRules().forEach(b=>b.checked=s.branches.has(b.value));
 typeRules().forEach(b=>b.checked=s.excluded.has(b.value));
 many('[data-menu]',lib).forEach(p=>p.checked=s.menu.has(p.value));
 many('[data-priority]',lib).forEach(p=>p.value=s.priority.get(p.dataset.priority));
 md().forEach(p=>p.checked=s.md.has(p.value));pages().forEach(p=>p.checked=s.selected.has(p.value));extra.value=s.urls;refresh();
};
lib.addEventListener('click',e=>{
 const chip=e.target.closest('[data-cc181-filter]');if(!chip)return;
 eventFilter=chip.dataset.cc181Filter;
 query.oninput();
});
const filter=one('#cc250-filter'),master=one('#cc161-all'),notice=one('#cc161-result');
const rows=()=>many('.cc250-row',lib);
const boxes=r=>many('[data-review-hash]',r).filter(b=>!b.hidden);
const visible=()=>rows().filter(r=>!r.hidden).flatMap(boxes);
const batches=many('[data-batch]'),apply=one('#cc16-apply');
let busy=false;
function selection(){
 for(const box of many('[data-review-page]',lib))mark(box,boxes(item(box)));
 const items=visible(), n=new Set(items.filter(b=>b.checked).map(b=>b.dataset.reviewHash)).size;
 one('#cc161-tools').hidden=!items.length||(!n&&filter.value!=='Review recommended');
 mark(master,items);
 one('#cc161-selected').textContent=n+' selected';
 batches.forEach(b=>b.disabled=busy||!n);
}
function lock(on){
 busy=on;
 for(const el of many('[data-decision],[data-batch],[data-review-hash],[data-again],#cc16-apply,#ccat-sync,#ccat-rebuild,[data-sync-doc],[data-doc-preview],#cat-scan,#ccat-library [type=submit]'))el.disabled=on;
 selection();
}
function expand(row,open){
 one('.cc250-detail',row).hidden=!open;
 one('[data-expand]',row).setAttribute('aria-expanded',String(open));
}
master.onchange=()=>{visible().forEach(b=>b.checked=master.checked);selection()};
lib.addEventListener('change',e=>{
 const target=e.target;
 if(target.hasAttribute('data-review-page')){
  boxes(item(target)).forEach(b=>b.checked=target.checked);
 }else if(target.hasAttribute('data-review-hash')){
  boxes(item(target)).filter(b=>b.dataset.reviewHash===target.dataset.reviewHash).forEach(b=>b.checked=target.checked);
 }else return;
 selection();
});
lib.addEventListener('click',async e=>{
 const b=e.target.closest('[data-expand],[data-peek],[data-again]');
 if(!b)return;
 const row=item(b),out=one('.cc12-preview',row);
 if(b.hasAttribute('data-expand')){
  const open=one('.cc250-detail',row).hidden;
  expand(row,open);
  const review=one('.cc16-reviews',row);
  if(review)review.open=open;
  return;
 }
 if(b.hasAttribute('data-again')){
  if(busy)return;
  lock(true);out.textContent='Refreshing…';
  notice.hidden=false;notice.textContent='Refreshing '+row.dataset.url;
  try{
   const result=await api('ccat_sync_page',{url:row.dataset.url,detail:'1'});
   notice.textContent=row.dataset.url+' · '+result.message;
   notice.classList.toggle('cc161-warning',!result.ok);
   await refreshLights();
  }catch(err){out.textContent=notice.textContent=err.message}
  finally{lock(false)}
  return;
 }
 if(b.textContent==='Close'){out.textContent='';b.textContent='Preview';return}
 b.disabled=true;out.textContent='Loading passages…';
 try{out.textContent=await api('ccat12_peek',{url:row.dataset.url});b.textContent='Close'}
 catch(err){out.textContent=err.message}finally{b.disabled=false}
});
root.addEventListener('click',e=>{
 const b=e.target.closest('[data-count]');
 if(b){filter.value=b.dataset.count;query.oninput()}
});
filter.onchange=()=>query.oninput();
query.oninput=function(){
 const q=this.value.toLowerCase().trim(),chips=one('.cc181-chips',lib),key=filter.value;
 for(const b of many('[data-count]'))b.setAttribute('aria-pressed',String(b.dataset.count===key));
 if(!chips)eventFilter='';
 else {
  chips.hidden=false;
  for(const b of many('[data-cc181-filter]',chips))b.setAttribute('aria-pressed',String(eventFilter===b.dataset.cc181Filter));
 }
 let count=0;
 for(const el of many('.cat-page')){
  const row=item(el);
  const match=row.dataset.flags.split('|').includes(key)&&(!eventFilter||one('.cc18-badge',row)?.dataset.status===eventFilter)&&(!q||(el.textContent+' '+row.dataset.url).toLowerCase().includes(q));
  row.hidden=el.hidden=!match;
  if(match)count++;
  for(const b of many('[data-review-hash]',row)){
   b.hidden=key==='Review recommended'&&b.dataset.state!=='pending'&&b.dataset.state!=='hold';
   if(b.hidden||!match)b.checked=false;
  }
  const review=one('.cc16-reviews',row);
  if(match&&key==='Review recommended'&&review){expand(row,true);review.open=true}
 }
 const filtering=!!(q||eventFilter||key!=='Discovered');
 for(const group of many('[data-archives],[data-quarantine-list]',lib)){
  group.hidden=filtering&&!shown(group).length;
  if(filtering&&!group.hidden)group.open=true;
 }
 one('#cc250-empty').hidden=!!count||(!filtering&&typeRules().length>0);
 if(chips)one('.cc181-count',chips).textContent=(eventFilter||q)?count+' matches':'';
 for(const t of many('.cat-type')){t.hidden=filtering&&!shown(t).length;if(filtering&&!t.hidden)t.open=true}
 refresh();selection();
};
one('#cat-scan').onclick=async function(){
 if(busy)return;
 lock(true);
 try{await refreshLights();this.textContent='Scan again'}
 catch{this.textContent='Scan failed. Retry'}finally{lock(false)}
};
lib.addEventListener('submit',e=>{
 if(busy){e.preventDefault();return}
 const changes={},newMenus=[];
 for(const row of rows()){
  const priority=one('[data-priority]',row),menu=one('[data-menu]',row),delta={};
  if(!priority.selectedOptions[0].defaultSelected)delta.priority=priority.value;
  if(menu&&menu.checked!==menu.defaultChecked){
   delta.menu=menu.checked;
   if(menu.checked)newMenus.push(row.dataset.url);
  }
  if(Object.keys(delta).length)changes[row.dataset.url]=delta;
 }
 if(newMenus.length&&!confirm('Enable menu image recognition on '+newMenus.length+' page(s)? Each new or changed menu image uses a paid OpenAI request, up to eight per page per sync.')){e.preventDefault();return}
 one('#cc250-changes').value=JSON.stringify(changes);
 one('#cat-type-changes').value=JSON.stringify(typeChanges());
 one('#cat-branch-changes').value=JSON.stringify(branchChanges());
 one('#cc16-selection').value=JSON.stringify(Object.fromEntries(md().map(p=>[p.value,p.checked])));
 one('#cat-selection').value=JSON.stringify(pages().filter(p=>p.checked&&!p.hasAttribute('data-extra')).map(p=>p.value));
 one('#cc250-extra').value=JSON.stringify(pages().filter(p=>p.checked&&p.hasAttribute('data-extra')).map(p=>p.value));
});
query.oninput();
// Suggestions are a separate, explicit save. Only checked parents cover
// children, and unchecking the parent restores individual review controls.
function reviewDefaults(){
 const form=one('#cc261-form');if(!form)return;
 const covered=new Set();
 for(const box of many('[data-tree]',form)){
  box.disabled=!one('[data-proposal]',box.closest('.cc261-choice')).checked;
  if(!box.disabled&&box.checked)covered.add(box.value);
 }
 for(const row of many('.cc261-choice',form)){
  const inherited=row.dataset.parents.split(' ').some(id=>covered.has(id));
  const pick=one('[data-proposal]',row),note=one('[data-covered]',row);
  pick.disabled=inherited;
  if(note)note.hidden=!inherited;
 }
 const n=many('[data-proposal]:checked:not(:disabled)',form).length;
 one('#cc261-total',form).textContent=n+' selected';
 one('[value=apply]',form).disabled=!n;
}
reviewDefaults();
root.addEventListener('change',e=>{if(e.target.closest('#cc261-form'))reviewDefaults()});
let editing=false;
lib.addEventListener('input',e=>{if(e.target.name)editing=true});
root.addEventListener('submit',e=>{
 if(e.target.id!=='cc261-form')return;
 if(busy||((editing||one('#c13-dirty').textContent)&&!confirm('This review reloads the page. Discard your unsaved Knowledge Base edits?')))e.preventDefault();
});
async function decide(decisions){
    const entries=Object.entries(decisions);
    if(busy||!entries.length)return;
    lock(true);notice.hidden=false;notice.textContent='Saving selections…';
    const jobs=new Map(), issues=[];
    let saved=0,synced=0,done=0;
    try{
        for(let i=0;i<entries.length;i+=500){
            const part=Object.fromEntries(entries.slice(i,i+500));
            const data=await api('ccat16_review',{detail:'1',decisions:JSON.stringify(part)});
            saved+=data.saved;
            for(const [url,hashes] of Object.entries(data.sync)){
                jobs.set(url,[...(jobs.get(url)||[]),...hashes]);
            }
        }
        if(saved<entries.length)issues.push((entries.length-saved)+' no longer match. Review the current passages.');
    }catch(e){issues.push('Some decisions could not be confirmed. '+e.message)}
    for(const [url,hashes] of jobs){
        notice.textContent=saved+' saved · Syncing page '+(++done)+' of '+jobs.size+'…';
        try{
            const result=await api('ccat_sync_page',{url,detail:'1',kept:JSON.stringify(hashes)});
            if(!result.ok)throw Error(result.message);
            synced++;
            if(result.changed)issues.push(url+' · Content changed. Review the updated page.');
        }catch(e){issues.push(url+' · Sync failed. '+e.message)}
    }
    try{await refreshLights()}catch{issues.push('Reload Knowledge Base to see the latest counts.')}
    notice.textContent=saved+' decision'+(saved===1?'':'s')+' saved'+(jobs.size?' · '+synced+' of '+jobs.size+' pages synced':'')+'.';
    for(const text of issues){const line=document.createElement('p');line.textContent=text;notice.append(line)}
    notice.classList.toggle('cc161-warning',!!issues.length);
    lock(false);
}
for(const b of batches)b.onclick=()=>decide(Object.fromEntries(visible().filter(i=>i.checked).map(i=>[i.dataset.reviewHash,b.dataset.batch])));
lib.addEventListener('click',e=>{
    const b=e.target.closest('[data-decision]');if(!b)return;
    decide({[b.dataset.fingerprint]:b.dataset.decision});
});
if(apply)apply.onclick=async()=>{
    try{
        const f=one('#cc16-import').files[0];
        if(!f||f.size>100000)throw Error('Choose a small review JSON file.');
        const data=JSON.parse(await f.text());
        if(data.site!==location.origin)throw Error('This file belongs to another site.');
        if(confirm('Apply '+Object.keys(data.decisions).length+' decisions to matching passages on this site?'))decide(data.decisions);
    }catch(e){alert(e.message)}
};
const addDoc=one('#cat-add-doc'),docList=one('#cat-doc-list');
if(addDoc&&docList){
 let index=docList.children.length;
 const tabLimit=Number(docList.dataset.tabLimit),docLimit=Number(docList.dataset.docLimit);
 const counter=one('#ccat-google-count');
 function update(){
  const seen=new Set();
  let tabCount=0,docCount=0;
  for(const row of many('.cat-doc-row',docList)){
   const url=one('[data-field=doc_url]',row),sheet=url.value.trim().match(/^https:\/\/docs\.google\.com\/spreadsheets\/(?:u\/\d+\/)?d\/((?:e\/)?[A-Za-z0-9_-]+)/);
   let error='';
   if(sheet){
    const saved=one('[data-field=doc_tabs]',row).value;
    const gid=url.value.match(/[?&#]gid=(\d+)(?:[&#]|$)/)?.[1];
    const ids=saved?JSON.parse(saved):gid?[gid]:[];
    if(!ids.length)error='Choose tabs and select at least one tab, or remove this source.';
    for(const id of ids){
     const key=sheet[1]+'#'+id;
     if(seen.has(key))error='This tab is already listed. Keep one copy.';
     seen.add(key);
    }
    tabCount+=ids.length;
    if(tabCount>tabLimit&&!error)error='Choose up to '+tabLimit+' tabs across all spreadsheets.';
   }else if(url.value.trim()){
    docCount++;
    if(docCount>docLimit)error='Use up to '+docLimit+' Google Docs. Remove a Doc before adding another.';
   }
   url.setCustomValidity(error);
  }
  const excess=tabCount>tabLimit?' Reduce your selection to '+tabLimit+' tabs before saving.':
   docCount>docLimit?' Reduce your selection to '+docLimit+' Docs before saving.':'';
  counter.textContent=tabCount+' of '+tabLimit+' sheet tabs · '+docCount+' of '+docLimit+' Google Docs.'+excess;
  counter.classList.toggle('cc161-warning',!!excess);
  addDoc.disabled=(tabCount>=tabLimit && docCount>=docLimit)||docList.children.length>=tabLimit+docLimit;
 }
 function setupSheet(row){
  const url=one('[data-field=doc_url]',row),selection=one('[data-field=doc_tabs]',row);
  const panel=one('.cc270-picker',row),tabs=one('.cc270-tabs',row);
  const trigger=one('[data-sheet-tabs]',row),notice=one('[data-sheet-notice]',row);
  let revision=0;
  function selected(){
   const chosen=many('input:checked',tabs).map(item=>item.value);
   selection.value=JSON.stringify(chosen);
   notice.textContent=chosen.length?chosen.length+' selected. Each tab will be saved separately.':'Select at least one tab or remove this source.';
   update();
  }
  url.addEventListener('input',()=>{
   revision++;trigger.disabled=false;tabs.replaceChildren();tabs.hidden=true;selection.value='';
   trigger.textContent='Choose tabs';update();panel.hidden=!/^https:\/\/docs\.google\.com\/spreadsheets\//.test(url.value.trim());
   notice.textContent='Choose the tabs to include. A direct tab link works on its own.';
  });
  tabs.addEventListener('change',selected);
  trigger.onclick=async()=>{
   const request=++revision,link=url.value.trim();
   trigger.disabled=true;notice.textContent='Checking available tabs…';
   try{
    const info=await api('ccat_sheet_tabs',{url:link});
    if(request!==revision || link!==url.value.trim())return;
    const checked=new Set(selection.value?JSON.parse(selection.value):[info.gid]);
    const fragment=document.createDocumentFragment();
    for(const tab of info.tabs){
     const label=document.createElement('label'),box=document.createElement('input');
     box.type='checkbox';box.value=tab.gid;box.checked=checked.has(tab.gid);
     label.append(box,document.createTextNode(tab.name));fragment.append(label);
    }
    tabs.replaceChildren(fragment);tabs.hidden=false;selected();
    trigger.textContent='Refresh tabs';
   }catch(e){if(request===revision)notice.textContent=e.message||'Could not load the tabs. Try again.'}
   finally{if(request===revision)trigger.disabled=false}
  };
 }
 for(const row of many('.cat-doc-row',docList))setupSheet(row);
 addDoc.onclick=()=>{
  if(addDoc.disabled)return;
  const row=one('#cat-doc-template').content.firstElementChild.cloneNode(true);
  for(const field of many('[data-field]',row))field.name=field.dataset.field+'['+index+']';
  index++;docList.append(row);setupSheet(row);update();one('[data-field=doc_url]',row).focus();
 };
 docList.addEventListener('click',e=>{
  const remove=e.target.closest('[data-remove-doc]');if(!remove)return;
  remove.closest('.cat-doc-row').remove();update();addDoc.focus();
 });
 update();
 one('#cat-docs').addEventListener('click',async event=>{
  const button=event.target.closest('[data-doc-preview]');if(!button)return;
  const row=button.closest('li'),preview=one('.cc270-preview',row);
  const open=preview.hidden;
  preview.hidden=!open;preview.textContent='';
  button.setAttribute('aria-expanded',String(open));button.textContent=open?'Hide preview':'Preview';
  if(!open)return;
  button.disabled=true;preview.textContent='Loading saved text…';
  try{
   const result=await api('ccat_document_preview',{url:row.dataset.url});
   preview.textContent=(result.filtered?result.filtered+' excluded by source filters\n\n':'')+result.text;
  }catch(e){preview.textContent=e.message||'Could not preview this source.'}
  finally{button.disabled=false}
 });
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
 // Preserve only unsaved row deltas. New or changed rows inherit the server defaults.
 const pending=new Map();
 for(const row of rows()){
  const state={open:!one('.cc250-detail',row).hidden,review:one('.cc16-reviews',row)?.open};
  for(const selector of ['[data-page]','[data-md]','[data-menu]']){
   const b=one(selector,row);
   if(b&&b.defaultChecked!==b.checked)state[selector]=b.checked;
  }
  const p=one('[data-priority]',row);
  if(!p.selectedOptions[0].defaultSelected)state.priority=p.value;
  pending.set(row.dataset.url,state);
 }
 const pendingTypes=typeChanges();
 const pendingBranches=branchChanges();
 const review=one('#cc261-review'),nextReview=one('#cc261-review',doc);
 if(review&&nextReview){
  nextReview.open=review.open;
  for(const b of many('input[type=checkbox]',review)){
   const next=one('input[name="'+b.name+'"][value="'+b.value+'"]',nextReview);
   if(next)next.checked=b.checked;
  }
  review.replaceWith(nextReview);reviewDefaults();
 }
 const opened=new Map(many('.cat-type').map(t=>[t.dataset.type,t.open]));
 const expanded=['[data-archives]','[data-quarantine-list]'].filter(selector=>one(selector,lib)?.open);
 const scroll=one('#cat-catalog').scrollTop;
 one('#cat-catalog').replaceWith(one('#cat-catalog',doc));
 for(const selector of expanded)if(one(selector,lib))one(selector,lib).open=true;
 initial=snapshot();stack.length=0;
 for(const b of branchRules())if(typeof pendingBranches[b.value]==='boolean')b.checked=pendingBranches[b.value];
 for(const b of typeRules())if(typeof pendingTypes[b.value]==='boolean')b.checked=pendingTypes[b.value];
 for(const type of many('.cat-type'))if(opened.has(type.dataset.type))type.open=opened.get(type.dataset.type);
 for(const row of rows()){
  const state=pending.get(row.dataset.url);
  if(!state)continue;
  for(const selector of ['[data-page]','[data-md]','[data-menu]']){
   const b=one(selector,row);
   if(b&&selector in state)b.checked=state[selector];
  }
  if(state.priority)one('[data-priority]',row).value=state.priority;
  if(state.open)expand(row,true);
  if(state.review&&one('.cc16-reviews',row))one('.cc16-reviews',row).open=true;
 }
 query.oninput();
 one('#cat-catalog').scrollTop=scroll;
}
async function sync(rebuild,single=null){
 if(rebuild&&!confirm('Clear previous copies and fetch each saved source again? Unavailable sources will be left out until they sync.'))return;
 const panel=one('#cc161-progress'),status=one('#ccat-progress'),percent=one('#cc161-percent');
 const meter=one('#cc161-meter'),errors=one('#cc161-failures'),failed=one('ul',errors);
 if(busy)return;
 lock(true);
 panel.hidden=false;panel.classList.remove('cc161-warning');failed.replaceChildren();errors.hidden=true;errors.open=false;
 meter.hidden=false;meter.removeAttribute('value');percent.textContent='';
 status.textContent=single?'Preparing source…':'Scanning for new public pages…';
 try{
  let rows=single?[single]:many('#ccat-source-status li');
  if(!single){
   const urls=await api('ccat16_discover',{});
   rows=[...new Set(urls)].map(url=>({dataset:{url}})).concat(rows);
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
   const label=row.dataset.doc?one('span',row):null;
   if(label){
    label.textContent='Syncing…';row.classList.remove('cc161-failed');
    const preview=one('.cc270-preview',row),button=one('[data-doc-preview]',row);
    if(preview && button){preview.hidden=true;preview.textContent='';button.textContent='Preview';button.setAttribute('aria-expanded','false')}
   }
   try{
    const result=await api('ccat_sync_page',{detail:'1',url:row.dataset.url,doc:row.dataset.doc||'0',rebuild:rebuild?'1':'0'});
    if(!result.ok)throw Error(result.message);
    if(label)label.textContent=result.message;ok++;
   }catch(e){
    if(label){label.textContent=e.message;row.classList.add('cc161-failed')}
    const line=document.createElement('li');
    line.textContent=(label?one('a',row).textContent:row.dataset.url)+' · '+e.message;
    failed.append(line);errors.hidden=false;panel.classList.add('cc161-warning');
   }
   done++;progress();
  }
  try{await refreshLights()}catch{status.textContent+=' · Reload to refresh availability.'}
 }catch(e){
  meter.hidden=true;panel.classList.add('cc161-warning');
  status.textContent='Scan failed. '+e.message;
 }finally{lock(false)}
}
for(const button of many('[data-sync-doc]'))button.onclick=()=>sync(false,button.closest('li'));
one('#ccat-sync').onclick=()=>sync(false);one('#ccat-rebuild').onclick=()=>sync(true);
})();
