const {JSDOM}=require('jsdom'), assert=require('node:assert/strict'), fs=require('node:fs'), {join}=require('node:path');
const read=(name,root=process.env.SAMPLE)=>fs.readFileSync(join(root,name),'utf8');
function open(name){return new JSDOM(read(name+'.html'),{runScripts:'outside-only',url:'https://studio.test/'}).window}
for(const name of ['public-help','preview-help']){
 const w=open(name),doc=w.document,origin=doc.body.dataset.origin,events=[];
 const parent={postMessage:(m,to)=>{assert.equal(to,origin);events.push(m.type)}};
 Object.defineProperty(w,'parent',{value:parent});
 const reply=JSON.parse(read(name+'.json'));
 w.eval(read('conversation.js',process.env.PLUGIN));
 w.dispatchEvent(new w.MessageEvent('message',{origin,source:parent,data:{type:'ccat:init',contactReady:true,path:'/',conversation:{session:'help',turns:[{role:'assistant',text:reply.answer,action:reply.action}]}}}));
 const buttons=doc.querySelectorAll('#log .quote');
 assert.equal(buttons.length,2);
 assert.equal(buttons[0].href,'https://cp-customer.partners.test/Login#');
 assert.equal(buttons[0].textContent,'Open client dashboard');
 assert.equal(buttons[1].textContent,'Message a human');
 buttons[1].click();assert(events.includes('ccat:human'));
 console.log('PASS '+name+' renders both approved actions');w.close();
}
for(const name of ['safe-inbox','safe-admin']){
 const w=open(name),d=w.document,calls=[];
 w.ajaxurl='https://studio.test/ajax';
 w.fetch=async(url,o)=>{calls.push(Object.fromEntries(o.body));return {json:async()=>({success:false,data:'Test only'})}};
 w.eval(read('studio.js',process.env.PLUGIN));
 const f=d.querySelector('input[name=profile][value=balance]').closest('form');
 f.closest('details').open=true;
 if(name==='safe-inbox'){
   const button=d.querySelector('[aria-controls="'+f.id+'"]');
   assert.equal(button.textContent,'Edit safe response');assert(f.hidden);button.click();assert(!f.hidden);
   assert.equal(button.textContent,'Hide safe response');button.click();assert(f.hidden);button.click();
 }
 assert(!f.textContent.includes('5555'));assert(!f.querySelector('[name=question]'));
 f.elements.namedItem('hint').value='Use the support option.';f.elements.namedItem('buttons').value='human';
 f.querySelector('[type=submit]').click();assert.equal(calls.length,1);
 assert.equal(calls[0].op,'safe');assert.equal(calls[0].profile,'balance');assert.equal(calls[0].buttons,'human');
 assert.equal(calls[0].action,name==='safe-inbox'?'ccat13_review':'ccat13_manage');
 console.log('PASS '+name+' editor and submission payload');
}
