(() => {
    const form = document.querySelector('form');
    const field = form.querySelector('input');
    const send = form.querySelector('button');
    const starters = document.getElementById('starters');
    starters?.addEventListener('click', event => {
        const button = event.target.closest('button[data-question]');
        if (!button || conversation.turns.length || conversation.pending) return;
        field.value = button.dataset.question;
        form.requestSubmit();
    });
    const log = document.getElementById('log');
    const status = document.getElementById('status');
    const origin = document.body.dataset.origin;
    const fresh = () => ({session:crypto.randomUUID(), turns:[], draft:''});
    let conversation = fresh();
    let diagnostic = null;
    const reset = document.getElementById('new-chat');
    const approved = JSON.parse(document.body.dataset.approved||'{}');
    const routes = JSON.parse(document.body.dataset.routes||'{}');
    const words=JSON.parse(document.body.dataset.words||'{}');
    const guard=JSON.parse(document.body.dataset.guard);
    const secret=new RegExp(guard.secret,'iu');
    const personal=new RegExp(guard.visitor,'iu');
    const mask=(value,visitor=true)=>secret.test(value) || (visitor && personal.test(value)) ? guard.marker : value;
    // Clear likely incomplete secrets as well. Keep ordinary editable drafts across pages.
    const draft=value=>mask(value)===guard.marker || /\b(?:sk-|ghp_|bearer |password |api[ _-]?key )|@|\d(?:[ .()-]*\d){5}/i.test(value) ? '' : value;
    window.addEventListener('pagehide',()=>{field.value=draft(field.value)});
    function track(turn,target){
        if(!turn.tag)return;
        request({tag:turn.tag,target},'click').catch(()=>{});
    }
    let page = '';
    let contactReady = false;
    const trial=document.getElementById('c13-test');
    const pilot=trial?JSON.parse(sessionStorage.getItem('ccat13:pilot')||'null'):null;
    let terminated=false;
    async function testRequest(data,action='ccat13_front'){
        const response=await fetch(trial.dataset.url,{method:'POST',credentials:'same-origin',body:new URLSearchParams({
            action,nonce:trial.dataset.nonce,payload:JSON.stringify({...data,id:pilot.id})
        })});
        const json=await response.json();
        if(!json.success) throw Error(typeof json.data==='string'?json.data:'Test unavailable. Reopen Testing.');
        return json.data;
    }
    function testPairs(){
        const pairs=[];
        for(let i=0;i<conversation.turns.length-1;i++){
            const t=conversation.turns[i],a=conversation.turns[i+1];
            if(t.role==='visitor' && a.role==='assistant')pairs.push({question:t.text,answer:a.text,dialogue:a.dialogue,gap:a.gap});
        }
        return pairs.slice(-10);
    }
    if(trial){
        const restore=document.getElementById('c13-restore');
        const stop=async()=>{
            if(terminated)return;terminated=true;
            sessionStorage.removeItem('ccat13:pilot');
            if(pilot)sessionStorage.removeItem('ccat13:'+pilot.id);
            document.body.replaceChildren(document.createTextNode('Preview ended.'));
            parent.postMessage({type:'ccat:stop'},origin);
        };
        restore.onclick=async()=>{
            restore.disabled=true;
            try{await fetch(trial.dataset.url,{method:'POST',credentials:'same-origin',body:new URLSearchParams({action:'ccat13_launch',nonce:trial.dataset.nonce,stop:1})})}finally{stop()}
        };
        function clock(){
            if(!pilot || trial.dataset.grant!==pilot.id || Date.now()>=pilot.until*1000 || !sessionStorage.getItem('ccat13:pilot'))return stop();
            const seconds=Math.ceil((pilot.until*1000-Date.now())/1000);
            trial.querySelector('time').textContent=Math.floor(seconds/60)+':'+String(seconds%60).padStart(2,'0');
        }
        clock();setInterval(clock,1000);window.addEventListener('pageshow',clock);
    }
    const retry = document.getElementById('retry');
    let last = null;
    function notify(type) {
        if (parent !== window) parent.postMessage({type, conversation}, origin);
    }
    // Persist action names only. Resolve every button against current site settings.
    function actionRoutes(turn) {
        const available={};
        const destinations=new Set();
        for (let kind of String(turn.action||'').split('+').slice(0,2)) {
            if (!['book','human','call','portal'].includes(kind)) continue;
            if (kind==='portal' && !routes.portal?.customer_portal) kind='human';
            for (const [id,route] of Object.entries(routes[kind]||{})) {
                if (route.href && destinations.has(route.href)) continue;
                destinations.add(route.href);
                available[id]=route;
            }
        }
        return available;
    }
    // Build DOM nodes from verified answers. Visitor input always remains plain text.
    function answerText(line, text,turn) {
        const pattern = /https:\/\/[^\s<>"']+|(?<![\w$€£#.+-])(?:\+\d(?:[ ().-]*\d){6,14}|(?:1[ .-]?)?(?:\(\d{3}\)|\d{3})[ .-]?\d{3}[ .-]?\d{4}|\d{3}[ .-]\d{4})(?!\w)/gi;
        const calls=new Map();
        const configured=Object.values(actionRoutes(turn)).map(r=>r.href);
        let offset = 0;
        for (const match of text.matchAll(pattern)) {
            const exact = Object.prototype.hasOwnProperty.call(approved,match[0]);
            const value = exact ? match[0] : match[0].replace(/[.,;!?)]+$/, '');
            const phone = !/^https:/i.test(value);
            const a = document.createElement('a');
            if (phone) {
                const digits = value.replace(/\D/g,'');
                const international=value.startsWith('+');
                if (!international && digits.length===11 && digits[0]!=='1') continue;
                const before=text.slice(offset,match.index);
                const label=/\b(?:call|phone|telephone|tel)(?: us| the team)?(?: at)?\s*[:·]?\s*$/i;
                if (/[$€£#]\s*$/.test(before) || (!international && digits.length===7 && !label.test(before))) continue;
                const href=(international || digits.length>7?'tel:+':'tel:') + (!international && digits.length===10 ? '1' : '') + digits;
                if (!configured.includes(href) && !calls.has(href)) {
                    a.href=href;
                    a.className='quote ccat-phone';
                    a.dataset.control='dial'+calls.size;
                    a.textContent=(words.phone_button||'Call')+' · '+value;
                    a.addEventListener('click',()=>track(turn,href));
                    calls.set(href,a);
                }
                // Strip standalone labels, but preserve complete sentences when
                // the dial button replaces only the number within a sentence.
                const standalone=/(?:^|[\n.!?]\s*)(?:(?:you can|please|you may)\s+)?(?:call|phone|telephone|tel)(?: us| the team)?(?: at)?\s*[:·]?\s*$/i;
                let prefix=before;
                const bare=standalone.exec(before);
                if(bare){
                    const continues=/^[ \t]+\p{L}/u.test(text.slice(match.index+value.length));
                    prefix=continues
                        ? before.replace(/\b(?:call|phone|telephone|tel)(?: us| the team)?(?: at)?\s*[:·]?\s*$/i,s=>/^[A-Z]/.test(s)?'Call us':'call us')
                        : before.slice(0,bare.index)+(bare[0].match(/^[\n.!?]/)?.[0]||'');
                }else if(/\b(?:by|via|on the)\s+(?:phone|telephone)(?:\s+at)?\s*[:·]?\s*$/i.test(before)){
                    prefix=before.replace(/(?:\s+at)?\s*[:·]?\s*$/i,'');
                }else if(/\b(?:reach|contact)\b[^\n.!?]*\s+at\s*$/i.test(before)){
                    prefix=before.replace(/\s+at\s*$/i,' by phone');
                }else if(/\b(?:number|phone)\s+is\s*$/i.test(before)){
                    prefix=before.replace(/\s+is\s*$/i,' is below');
                }else if(label.test(before)){
                    prefix=before.replace(/\s+(?:call|phone)(?: at)?\s*$/i,' call us').replace(/(?:\s+at)?\s*[:·]?\s*$/i,'');
                }else if(/\S/.test(before)){
                    prefix=before.trimEnd();
                }
                if (prefix.trim() || offset) line.append(prefix);
                offset=match.index+value.length;
                if(/^[.,;:!?](?:\s|$)/.test(text.slice(offset)) && (bare || !prefix.trim()))offset++;
                continue;
            } else {
                let url;
                try { url = new URL(value); } catch { continue; }
                if (url.protocol !== 'https:' || url.username || url.password) continue;
                const source = match.index > 0 && text[match.index-1] === '\n';
                const external = url.origin !== origin;
                if (external && (!source || !exact || !turn.titles?.[value])) continue;
                a.href = url.href;
                a.target = external ? '_blank' : '_top';
                a.rel = 'noopener noreferrer';
                const fallback = url.pathname.split('/').filter(Boolean).pop()?.replace(/[-_]+/g,' ') || url.hostname;
                a.textContent = external ? approved[value] : source ? (turn.titles?.[value] || fallback) : (url.pathname === '/' ? url.hostname : url.hostname + url.pathname);
                if (source) {
                    a.className = 'source';
                    const index=Object.keys(turn.titles||{}).indexOf(value);
                    if(index>=0)a.dataset.control='link'+index;
                }
            }
            a.addEventListener('click',()=>track(turn,value));
            line.append(text.slice(offset,match.index),a);
            offset = match.index + value.length;
        }
        line.append(text.slice(offset));
        for (const button of calls.values())line.append(button);
    }
    // Restored turns only hold the action name. Destinations come from this site.
    function renderActions(line,turn) {
        if (turn.action==='handoff' && contactReady && routes.human?.contact_team) {
            const button=document.createElement('button');
            button.type='button';
            button.className='handoff';
            button.dataset.control='contact_team';
            button.textContent=words.human;
            button.addEventListener('click',()=>{ track(turn,'contact_team'); notify('ccat:human'); });
            line.append(button);
            return;
        }
        for (const [id,route] of Object.entries(actionRoutes(turn))) {
            if(trial && route.previewOnly){
                const placeholder=document.createElement('button');
                placeholder.type='button';
                placeholder.className='quote';
                placeholder.disabled=true;
                placeholder.textContent=words[route.label]+' · '+words.contact_preview;
                line.append(placeholder);
                continue;
            }
            const link = Boolean(route.href);
            if (link ? !/^(https:\/\/|tel:\+?\d+$)/.test(route.href) : !contactReady) continue;
            const el = document.createElement(link?'a':'button');
            el.className = 'quote';
            el.dataset.control=id;
            el.textContent = (id==='customer_portal' ? route.label : words[route.label]) + (route.number?' · '+route.number:'');
            if (link) {
                el.href=route.href;
                if (!(trial && id==='contact_team') && route.href.startsWith('https:') && new URL(route.href).origin === origin) {
                    el.target='_top';el.rel='noreferrer';
                } else if (route.href.startsWith('https:')) {
                    el.target='_blank';
                    el.rel='noopener noreferrer';
                    el.setAttribute('aria-label',el.textContent+' · '+words.new_tab);
                }
            } else el.type='button';
            el.addEventListener('click',()=>{
                track(turn,id);
                if (!link) notify('ccat:human');
            });
            line.append(el);
        }
    }
    // Frontend timings are tab-local. Never copy them into the visitor transcript.
    function previewTiming(result,started,sent,received){
        const d=result.diagnostics,server=result.performance;
        if(!d || !server || !document.getElementById('ccat-diagnostic'))return null;
        const ms=value=>Math.round(value)+' ms';
        d['Browser request to JSON']=ms(received-sent);
        if(Number.isFinite(server.startup) && Number.isFinite(server.handler)){
            const difference=received-sent-server.startup-server.handler;
            d['Outside PHP snapshot']=difference>=0?ms(difference)+' · network, queue and remaining server work':'Clock precision overlap';
        }
        d['Send to first content']='Waiting for text';
        d['Send to full reply']='Revealing reply';
        let first=false;
        return function(line,done){
            if(diagnostic!==d || !line.isConnected)return;
            const stamp=ms(performance.now()-started);
            function write(key){
                d[key]=stamp;
                const field=document.getElementById('ccat-diagnostic')?.querySelector('dl')?.children[Object.keys(d).indexOf(key)*2+1];
                if(field)field.textContent=stamp;
            }
            if(!first && (done || [...line.childNodes].some(n=>!n.hidden && n.textContent.trim()))){
                first=true;write('Send to first content');
            }
            if(done)write('Send to full reply');
        };
    }
    // Reveal only a newly completed answer. The full, checked transcript is
    // retained immediately for navigation, retry recovery and follow-ups.
    let revealFrame=0;
    function revealReply(line,choices,follow,timing) {
        const parts=[...line.childNodes].map(node=>({node,chars:Array.from(node.textContent)}));
        const length=parts.reduce((n,p)=>n+p.chars.length,0);
        if(!length || !window.requestAnimationFrame || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches){
            timing?.(line,true);return;
        }
        line.setAttribute('aria-busy','true');
        if(choices)choices.hidden=true;
        for(const p of parts){
            if(p.node.nodeType===3)p.node.data='';
            else p.node.hidden=true;
        }
        const start=performance.now(), duration=Math.min(4200, length*12);
        let drawn=0, lastScroll=log.scrollTop;
        function frame(now){
            if(!line.isConnected)return;
            const done=now-start>=duration;
            const n=done?length:Math.max(1,Math.floor(length*(now-start)/duration));
            if(n!==drawn){
                let remaining=n;
                for(const {node,chars} of parts){
                    if(node.nodeType===3)node.data=chars.slice(0,Math.max(0,remaining)).join('');
                    else node.hidden=remaining<chars.length;
                    remaining-=chars.length;
                }
                drawn=n;
            }
            if(done){
                line.removeAttribute('aria-busy');
                if(choices)choices.hidden=false;
            }
            if(Math.abs(log.scrollTop-lastScroll)>2)follow=false;
            if(follow){
                // Follow short replies until the first line reaches the top.
                const delta=line.getBoundingClientRect().top-log.getBoundingClientRect().top-12;
                log.scrollTop=Math.min(log.scrollHeight,log.scrollTop+Math.max(0,delta));
                lastScroll=log.scrollTop;
            }
            timing?.(line,done);
            if(!done)revealFrame=requestAnimationFrame(frame);
        }
        frame(start);
    }
    function render(newAnswer=false,timing=null) {
        if(revealFrame){cancelAnimationFrame(revealFrame);revealFrame=0;}
        const previous=log.scrollTop;
        const follow=log.scrollHeight-previous-log.clientHeight<32;
        let answerLine,choices;
        log.replaceChildren();
        if(document.body.dataset.welcome){
            const hello=document.createElement('p');
            hello.textContent=document.body.dataset.welcome;
            log.append(hello);
        }
        for (const turn of conversation.turns) {
            const line = document.createElement('p');
            line.className = turn.role;
            if (turn.role === 'assistant') {
                // The transcript includes the phone. Render it once, on its action button.
                let text=turn.text;
                for (const {number} of Object.values(actionRoutes(turn)).reverse()) {
                    if (number && text.endsWith('\n'+number)) text=text.slice(0,-number.length-1);
                }
                answerLine=line;
                answerText(line, text,turn);
                renderActions(line,turn);
                if (turn.action === 'quote' && contactReady) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'quote';
                    button.dataset.control='quote';
                    button.textContent = words.quote;
                    button.addEventListener('click',()=>{track(turn,'quote');notify('ccat:quote')});
                    line.append(button);
                }
            } else line.textContent = turn.text;
            log.append(line);
        }
        const details=document.getElementById('ccat-diagnostic');
        if (details) {
            details.hidden=!diagnostic;
            const list=details.querySelector('dl');
            list.replaceChildren();
            for(const [key,value] of Object.entries(diagnostic||{})){
                const title=document.createElement('dt'), content=document.createElement('dd');
                title.textContent=key;
                content.textContent=value;
                list.append(title,content);
            }
        }
        const latest=conversation.turns.at(-1);
        if (latest?.role==='assistant' && Array.isArray(latest.choices) && latest.choices.length && !conversation.pending) {
            const group=document.createElement('div');
            group.className='choices';group.setAttribute('role','group');
            group.setAttribute('aria-label',words.follow_choices||'Suggested replies');
            for (const label of latest.choices.slice(0,5)) {
                const b=document.createElement('button');
                b.type='button';b.textContent=label;b.dataset.control='choice'+group.childElementCount;
                b.addEventListener('click',()=>{
                    if(conversation.pending || latest!==conversation.turns.at(-1))return;
                    field.value=label;form.requestSubmit();
                });
                group.append(b);
            }
            choices=group;
            log.append(group);
        }
        field.value = conversation.draft;
        reset.hidden = !conversation.turns.length && !conversation.pending && !field.value;
        if (starters) starters.hidden = Boolean(conversation.turns.length || conversation.pending);
        if(latest?.role==='assistant' && answerLine && log.getBoundingClientRect){
            log.scrollTop=previous;
            if(!newAnswer || follow){
                const delta=answerLine.getBoundingClientRect().top-log.getBoundingClientRect().top-12;
                log.scrollTop=Math.max(0,log.scrollTop+delta);
            }
            if(newAnswer)revealReply(answerLine,choices,follow,timing);
        }else log.scrollTop = log.scrollHeight;
        send.disabled = Boolean(conversation.pending);
        if (retry) retry.hidden = !last || send.disabled;
        document.getElementById('ccat-dots').hidden=!send.disabled;
        status.classList.toggle('waiting',send.disabled);
        status.textContent = send.disabled ? words.waiting : '';
    }
    // Acknowledge only controls actually rendered in this fresh reply. Do not
    // track restored history, send labels or URLs, or count a display as a click.
    function confirmControls(line,extra,tag) {
        const keys=[...line.querySelectorAll('[data-control]'),...(line.nextElementSibling?.matches('.choices') ? line.nextElementSibling.querySelectorAll('[data-control]') : [])]
            .filter(el=>!el.hidden && !el.disabled && !el.closest('[hidden]'))
            .map(el=>el.dataset.control).slice(0,24);
        if (trial && pilot && !terminated) {
            testRequest({turn:extra.track_render,keys},'ccat284_shown').catch(()=>{});
        } else if (!trial && tag) {
            request({tag,keys},'shown').catch(()=>{});
        }
    }
    function finish(id, text, action='',tag='',extra={},timing=null) {
        if (conversation.pending?.id !== id) return;
        // Only a fresh server reply can refresh the route in an already-open tab.
        // Never save the destination in a conversation or take it from history.
        if (extra.portal) routes.portal=extra.portal;
        diagnostic=extra.diagnostics||null;
        conversation.turns.push({role:'assistant',text:mask(text,false),action,tag,dialogue:extra.dialogue,gap:extra.gap,titles:extra.titles||{},choices:extra.choices||[]});
        conversation.turns = conversation.turns.slice(-100);
        delete conversation.pending;
        render(true,(line,done)=>{
            timing?.(line,done);
            if(done && extra.track_render)confirmControls(line,extra,tag);
        });
        notify('ccat:state');
    }
    async function request(payload,method='reply') {
        if(trial) {
            if(!pilot||terminated||payload.lookup||method!=='reply')return {message:'Start a fresh test.'};
            try{return await testRequest({question:payload.question,page:payload.page,pairs:testPairs()})}catch(e){return {message:e.message}}
        }
        const response = await fetch(method==='reply'?form.dataset.endpoint:form.dataset.endpoint.replace(/reply$/,method),{
            method:'POST', credentials:form.dataset.nonce ? 'same-origin' : 'omit', keepalive:true,
            headers:{'Content-Type':'application/json', ...(form.dataset.nonce ? {'X-WP-Nonce':form.dataset.nonce} : {})},
            body:JSON.stringify({...payload, session:conversation.session})
        });
        return response.json();
    }
    async function recover({id, started}) {
        if(trial)return finish(id,'Test interrupted by navigation. Please ask again.');
        while (conversation.pending?.id === id && Date.now() - started < 45000) {
            try {
                const result = await request({lookup:id});
                if (result.answer) return finish(id, result.answer, result.action,result.tag,result);
            } catch { /* Retry while the original request completes. */ }
            await new Promise(resolve => setTimeout(resolve,2000));
        }
        finish(id, words.failed);
    }
    window.addEventListener('message',event => {
        if (event.source !== parent || event.origin !== origin || event.data?.type !== 'ccat:init') return;
        page = event.data.path;
        contactReady = event.data.contactReady === true;
        if (event.data.conversation) {
            if (conversation.session!==event.data.conversation.session) last=null;
            conversation = event.data.conversation;
            conversation.draft=draft(conversation.draft||'');
            for (const turn of conversation.turns) turn.text=mask(turn.text,turn.role!=='assistant');
        }
        document.body.style.setProperty('--accent',event.data.accent);
        render();
        if (conversation.pending) recover(conversation.pending);
    });
    // Admin diagnostic replays a known ID only. An absent receipt cannot create a paid call.
    retry?.addEventListener('click',async () => {
        if (!last || conversation.pending) return;
        const check = last;
        retry.disabled = true;
        try {
            const result = await request({...check.payload,retry_only:true});
            if (last === check) status.textContent = result.reused && result.answer === check.answer && result.action === check.action
                ? 'Retry verified. Reused the saved reply.' : 'Unable to verify the saved reply.';
        } catch { if (last === check) status.textContent = 'Could not reach the site.'; }
        finally { retry.disabled = false; }
    });
    reset.addEventListener('click', () => {
        conversation=fresh();diagnostic=null;
        last=null;
        render();
        notify('ccat:state');
        field.focus();
    });
    field.addEventListener('input', () => {
        reset.hidden=!conversation.turns.length && !conversation.pending && !field.value;
        conversation.draft = draft(field.value);
        notify('ccat:state');
    });
    document.addEventListener('keydown',event => {
        if (event.key === 'Escape') notify('ccat:close');
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const started=performance.now();
        const question = mask(field.value.trim());
        if (terminated || !question || conversation.pending) return;
        const id = crypto.randomUUID();
        last = null;
        diagnostic=null;
        conversation.pending = {id, started:Date.now()};
        conversation.turns.push({role:'visitor', text:question});
        conversation.draft = '';
        render();
        notify('ccat:state');
        field.focus();
        try {
            const payload = {question, page, request_id:id};
            const sent=performance.now();
            const result = await request(payload);
            if(terminated)return;
            if (conversation.pending?.id !== id) return;
            if (result.pending) return recover(conversation.pending);
            if (retry && result.answer) last = {payload,answer:result.answer,action:result.action};
            const timing=previewTiming(result,started,sent,performance.now());
            finish(id, result.answer || result.message || words.again,result.action,result.tag,result,timing);
        } catch { if (conversation.pending?.id === id) recover(conversation.pending); }
    });
    notify('ccat:ready');
})();
