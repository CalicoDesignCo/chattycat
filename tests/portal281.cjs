// Use actual widget markup, replies and action settings from disposable WordPress.
const {JSDOM} = require('jsdom');
const {readFileSync} = require('node:fs');
const {join} = require('node:path');
const assert = require('node:assert/strict');
const read = key => readFileSync(join(process.env.SAMPLE,key),'utf8');
const script = readFileSync(join(process.env.PLUGIN,'conversation.js'),'utf8');
for (const name of ['preview','public','deny-preview','deny-public','revoked','unset','custom','stale','pilot-portal','pilot-trouble','pilot-revoked','pilot-unset','pilot-disabled']) {
    const current = name==='stale'?'revoked':name;
    const reply=JSON.parse(read((name==='stale'?'public':name)+'.json'));
    const dom = new JSDOM(read(current+'.html'),{runScripts:'outside-only',url:'https://studio.test/'});
    const win=dom.window, origin=win.document.body.dataset.origin;
    const events=[];
    const host={postMessage:(msg,to)=>{assert.equal(to,origin);events.push(msg.type)}};
    Object.defineProperty(win,'parent',{value:host});
    const pilot=name.startsWith('pilot-');
    if(pilot)win.sessionStorage.setItem('ccat13:pilot',read('grant.json'));
    win.eval(script);
    const turn={role:'assistant',text:reply.answer,action:reply.action,portal:{customer_portal:{label:'Untrusted',href:'https://untrusted.test/'}}};
    const chat={session:'thread-'+name,turns:[turn]};
    win.dispatchEvent(new win.MessageEvent('message',{origin,source:host,data:{
        type:'ccat:init',contactReady:!pilot,path:'/',conversation:chat,accent:'#123456'
    }}));
    const buttons=win.document.querySelectorAll('#log .quote');
    const route=buttons[0];
    if(name==='pilot-disabled'){
        assert.equal(buttons.length,1);
        assert(route.disabled && route.textContent.includes('Disabled in preview'));
        assert(!win.document.querySelector('#log a'));
    }else if(pilot && name!=='pilot-portal'){
        assert.equal(buttons.length,1);
        assert.equal(route.href,'https://studio.test/contact/');
        assert.equal(route.textContent,'Message a human');
        assert.equal(route.target,'_blank');
        assert.equal(route.rel,'noopener noreferrer');
        assert.deepEqual(events,['ccat:ready']);
    }else if(name.startsWith('deny')){
        assert.equal(win.document.querySelectorAll('#log a, #log button').length,0);
    }else if(['revoked','unset','stale'].includes(name)){
        assert.equal(buttons.length,1);
        assert.equal(route.textContent,'Message a human');
        assert(!win.document.querySelector('#log a'));
        route.click();
        assert.deepEqual(events,['ccat:ready','ccat:human']);
    }else{
        assert.equal(buttons.length,1);
        assert.equal(route.href,'https://cp-customer.partners.test/Login#');
        assert.equal(route.textContent,(name==='custom'||name==='pilot-portal')?'Open client dashboard':'Customer Portal');
        assert.equal(route.target,'_blank');
        assert.equal(route.rel,'noopener noreferrer');
        assert(route.getAttribute('aria-label').startsWith(route.textContent));
    }
    const regex = new RegExp(JSON.parse(win.document.body.dataset.guard).visitor,'iu');
    assert(regex.test('portal reset code 123456') && regex.test('customer portal my account number is 4444'));
    assert(!regex.test('how do i log in') && !regex.test('can i get a link to the customer portal?'));
    console.log('PASS widget '+name);
    win.close();
}
