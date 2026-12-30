// Render actual WordPress widget HTML with simulated parent messages, offline.
const {JSDOM} = require('jsdom');
const {readFileSync} = require('node:fs');
const {join} = require('node:path');
const assert = require('node:assert/strict');
const read = (key) => readFileSync(join(process.env.SAMPLE,key),'utf8');
const script = readFileSync(join(process.env.PLUGIN,'conversation.js'),'utf8');
const admin=new JSDOM(read('links-admin.html'),{runScripts:'outside-only',url:'https://business.test/wp-admin/admin.php?page=ccat-knowledge&view=links'});
const w=admin.window,d=w.document;
w.eval(readFileSync(join(process.env.PLUGIN,'admin.js'),'utf8'));
const form=d.querySelector('[value="add"]').form;
const type=form.elements.link_type;
assert.equal(type.value,'general');
assert.deepEqual([...type.options].map(o=>o.textContent),['General','Customer Portal','Reviews','Social Media','Reservations','Gift Cards','Online Ordering']);
assert(type.querySelector('[value="portal"]').disabled);
type.value='reviews';
assert.equal(new w.FormData(form).get('link_type'),'reviews');
const filter=d.querySelector('[data-cc287-filter]');
assert(!filter.closest('label').hidden);
const list=[...d.querySelectorAll('[data-cc287-type]')];
assert(list.length===10);
for(const row of list)assert.equal(row.querySelector('[name="link_type"]').value,row.dataset.cc287Type);
for(const opt of filter.options){
    filter.value=opt.value;
    filter.dispatchEvent(new w.Event('change'));
    const visible=list.filter(x=>!x.hidden);
    assert(visible.every(x=>!opt.value||x.dataset.cc287Type===opt.value));
    assert(opt.textContent.includes('('+visible.length+')'));
    if(opt.value==='reviews')assert.equal(visible.length,2);
}
filter.value='';
filter.dispatchEvent(new w.Event('change'));
assert(list.every(row=>!row.hidden));
console.log('PASS add/edit dropdowns, saved type, single portal, every filter count and reset');
w.close();
for(const [name,expected] of Object.entries(JSON.parse(read('cases.json')))){
    const ready=true;
    const reply = JSON.parse(read(name+'.json'));
    const dom = new JSDOM(read(name+'.html'),{runScripts:'outside-only',url:'https://studio.test/'});
    const win = dom.window;
    const origin = win.document.body.dataset.origin;
    const sent = [];
    const host = {postMessage: (msg,to) => {assert.equal(to,origin);sent.push(msg.type);}};
    Object.defineProperty(win,'parent',{value:host});
    win.eval(script);
    const chat = {session:'case-'+name,turns:[{role:'assistant',text:reply.answer,action:reply.action,titles:reply.titles}]};
    win.dispatchEvent(new win.MessageEvent('message',{origin,source:host,data:{
        type:'ccat:init',contactReady:ready,path:'/',conversation:chat,accent:'#123456'
    }}));
    const links=win.document.querySelectorAll('#log a.source');
    assert.equal(links.length,expected.length);
    for(const [idx,[url,label]] of expected.entries()){
        assert.equal(links[idx].textContent,label);
        assert.equal(links[idx].href,url);
        assert.equal(links[idx].target,'_blank');
        assert(links[idx].rel.includes('noopener'));
    }
    console.log('PASS widget '+name);
    win.close();
}
