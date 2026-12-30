// All browser requests intercepted. Runs the installed assets with fixture HTML.
const {chromium}=require('playwright'),fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const read=(file,root=process.env.SAMPLE)=>fs.readFileSync(path.join(root,file),'utf8');
const asset=file=>read(file,process.env.PLUGIN);
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true});
 try{
 const p=await browser.newPage({viewport:{width:1350,height:860},reducedMotion:'no-preference'});
 const errors=[];
 p.on('pageerror',e=>errors.push(e.message));
 await p.route('**/*',route=>route.fulfill({status:200,contentType:'text/html',body:'<!doctype html><html lang="en"><head><meta charset="utf-8"></head><body></body></html>'}));
 async function load(name,effect){
  await p.goto('https://studio.test/'+name);
  await p.evaluate(html=>{sessionStorage.clear();document.body.innerHTML=html},read(name+'.html'));
  await p.addStyleTag({content:asset('launcher.css')});
  if(name==='settings'){
   await p.addStyleTag({content:asset('admin.css')});
   await p.addScriptTag({content:asset('admin.js')});
   await p.evaluate(()=>{document.querySelectorAll('[data-panel]').forEach(el=>el.hidden=el.dataset.panel!=='design')});
  }else{
   if(effect)await p.evaluate(fx=>document.querySelector('[data-action="toggle"]').dataset.effect=fx,effect);
   await p.addScriptTag({content:asset('launcher.js')});
  }
 }
 const btn=p.locator('[data-action=toggle]');
 for(const [name,a,b] of [['default',58,58],['default-text',50,50],['icon',72,44],['custom',72,96],['text',64,46]]){
  await load(name);
  for(const [width,size] of [[1200,a],[768,a],[767,b],[375,b]]){
   await p.setViewportSize({width,height:760});
   const box=await btn.boundingBox();
   assert.equal(box.height,size,name+' height '+width);
   if(!name.includes('text')){
    assert.equal(box.width,size);
    assert(Math.abs((await btn.locator('svg').boundingBox()).width-size*30/58)<0.15);
    assert.equal(await btn.evaluate(el=>getComputedStyle(el).borderRadius),name==='custom'?'7px':'50%');
   }
  }
  console.log('PASS responsive '+name);
 }
 await load('long');
 await p.setViewportSize({width:320,height:540});
 const long=await btn.boundingBox();assert(long.width<=280 && long.height>=46 && long.x>=0);
 assert(await btn.evaluate(el=>el.scrollWidth<=el.clientWidth));
 await load('custom');
 for(const pos of ['bottom-left','bottom-center','bottom-right','top-left','top-center','top-right']){
  await p.locator('#ccat-site').evaluate((el,pos)=>el.dataset.position=pos,pos);
  await btn.click();
  const [box,panel]=await Promise.all([btn.boundingBox(),p.locator('#ccat-panel').boundingBox()]);
  assert(box.x>=0 && box.x+box.width<=320 && box.y>=0 && box.y+box.height<=540);
  assert(panel.y>=-1 && panel.y+panel.height<=541 && panel.x>=-1);
  await btn.click();
  await p.locator('#ccat-panel').waitFor({state:'hidden'});
 }
 console.log('PASS long text and all six positions at maximum size');
 await p.setViewportSize({width:1360,height:840});
 await load('settings');
 const row=p.locator('[data-launch-mode=icon] .cc288-size').first();
 await row.locator('[data-launch-px="58"]').click();assert.equal(await row.locator('input').inputValue(),'58');
 assert.equal((await row.locator('.cat-mock-launch').boundingBox()).width,58);
 await row.locator('input').fill('80');
 assert.equal((await row.locator('.cat-mock-launch').boundingBox()).width,80);
 const select=p.locator('[name="design[launch_effect]"]');
 for(const [fx,anim] of Object.entries({bounce:'ccat-hop',wiggle:'ccat-wiggle',spin:'ccat-spin',hello:'ccat-hi',pulse:'ccat-ring',shine:'ccat-shine'})){
  await select.selectOption(fx);
  await p.locator('#cc288-play').click();
  const animations=await row.locator('.cat-mock-launch').evaluate(el=>el.getAnimations({subtree:true}).map(a=>a.animationName));
  assert(animations.includes(anim),fx+' keyframe missing '+JSON.stringify(animations));
 }
 await p.locator('[name=text_launcher]').check();
 const text=p.locator('[data-launch-mode=text] .cat-mock-launch').first();
 assert.equal((await text.boundingBox()).height,64);
 await p.locator('[name=text_launcher]').uncheck();
 assert.equal(await row.locator('input').inputValue(),'80');
 console.log('PASS live samples, presets, switching modes and all six keyframes');
 await p.clock.install();
 await load('icon','hello');
 await p.mouse.move(40,30);
 await p.clock.fastForward(4500);
 const motion=()=>btn.getAttribute('data-cc-motion');
 assert.equal(await motion(),null);
 await p.clock.fastForward(600);
 assert.equal(await motion(),'hello');
 await p.waitForTimeout(340);
 const hi=await btn.evaluate(el=>[getComputedStyle(el,'::after').content,getComputedStyle(el,'::after').opacity,getComputedStyle(el.firstElementChild).opacity]);
 assert.equal(hi[0],'"Hi!"');assert(+hi[1]>.8 && +hi[2]<.15,JSON.stringify(hi));
 await p.clock.fastForward(1750);assert.equal(await motion(),null);
 assert.equal(await btn.locator('svg').evaluate(el=>getComputedStyle(el).opacity),'1');
 await p.clock.fastForward(3500);assert.equal(await motion(),'hello');
 await btn.evaluate(el=>el.click());assert.equal(await motion(),null);
 await p.clock.fastForward(11000);assert.equal(await motion(),null);
 await btn.evaluate(el=>el.click());await btn.evaluate(el=>el.blur());
 await p.clock.fastForward(5100);assert.equal(await motion(),'hello');
 await p.emulateMedia({reducedMotion:'reduce'});await p.waitForTimeout(110);
 await p.clock.fastForward(6000);assert.equal(await motion(),null);
 await p.emulateMedia({reducedMotion:'no-preference'});
 await load('default');
 assert.equal(await btn.getAttribute('data-effect'),'bounce');
 assert.equal(await btn.getAttribute('data-interval'),'5');
 await p.clock.fastForward(4500);assert.equal(await motion(),null);
 await p.clock.fastForward(600);assert.equal(await motion(),'bounce');
 assert(await btn.evaluate(el=>el.getAnimations().some(a=>a.animationName==='ccat-hop')));
 await p.clock.fastForward(2000);assert.equal(await motion(),null);
 await p.clock.fastForward(3000);assert.equal(await motion(),'bounce');
 console.log('PASS default Bounce after five seconds and five-second repeat');
 await load('default','off');await p.clock.fastForward(25000);assert.equal(await motion(),null);
 console.log('PASS first interval, Hi! swap and return, repeat, open cancel, closed resume, reduced motion and Off');
 assert.deepEqual(errors,[]);
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exit(1)});
