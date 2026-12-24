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
    const retry = document.getElementById('retry');
    let last = null;
    function notify(type) {
        if (parent !== window) parent.postMessage({type, conversation}, origin);
    }
    // Build DOM nodes from verified answers. Visitor input always remains plain text.
    function answerText(line, text,turn) {
        const pattern = /https:\/\/[^\s<>"']+|(?:\+?1[ .-]?)?(?:\(\d{3}\)|\b\d{3})[ .-]\d{3}[ .-]\d{4}\b/gi;
        let offset = 0;
        for (const match of text.matchAll(pattern)) {
            const value = match[0].replace(/[.,;!?)]+$/, '');
            const phone = !/^https:/i.test(value);
            const a = document.createElement('a');
            if (phone) {
                const digits = value.replace(/\D/g,'');
                a.href = 'tel:+' + (digits.length === 10 ? '1' : '') + digits;
                a.textContent = value;
            } else {
                let url;
                try { url = new URL(value); } catch { continue; }
                if (url.protocol !== 'https:' || url.origin !== origin || url.username || url.password) continue;
                a.href = url.href;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                const source = match.index > 0 && text[match.index-1] === '\n';
                a.textContent = source ? words.source : (url.pathname === '/' ? url.hostname : url.hostname + url.pathname);
                if (source) a.className = 'source';
            }
            a.addEventListener('click',()=>track(turn,phone?a.getAttribute('href'):value));
            line.append(text.slice(offset,match.index),a);
            offset = match.index + value.length;
        }
        line.append(text.slice(offset));
    }
    // Restored turns only hold the action name. Destinations come from this site.
    function renderActions(line,turn) {
        if (!['book','human','call'].includes(turn.action)) return;
        for (const [id,route] of Object.entries(routes[turn.action]||{})) {
            const link = Boolean(route.href);
            if (link ? !/^(https:\/\/|tel:\+?\d+$)/.test(route.href) : !contactReady) continue;
            const el = document.createElement(link?'a':'button');
            el.className = 'quote';
            el.textContent = words[route.label] + (route.number?' · '+route.number:'');
            if (link) {
                el.href=route.href;
                if (route.href.startsWith('https:')) {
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
    function render() {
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
                const number=Object.values(routes[turn.action]||{}).find(route=>route.number)?.number;
                const text=number && turn.text.endsWith('\n'+number) ? turn.text.slice(0,-number.length-1) : turn.text;
                answerText(line, text,turn);
                renderActions(line,turn);
                if (turn.action === 'quote' && contactReady) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'quote';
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
                b.type='button';b.textContent=label;
                b.addEventListener('click',()=>{
                    if(conversation.pending || latest!==conversation.turns.at(-1))return;
                    field.value=label;form.requestSubmit();
                });
                group.append(b);
            }
            log.append(group);
        }
        field.value = conversation.draft;
        reset.hidden = !conversation.turns.length && !conversation.pending && !field.value;
        if (starters) starters.hidden = Boolean(conversation.turns.length || conversation.pending);
        log.scrollTop = log.scrollHeight;
        send.disabled = Boolean(conversation.pending);
        if (retry) retry.hidden = !last || send.disabled;
        status.textContent = send.disabled ? words.waiting : '';
    }
    function finish(id, text, action='',tag='',extra={}) {
        if (conversation.pending?.id !== id) return;
        diagnostic=extra.diagnostics||null;
        conversation.turns.push({role:'assistant',text:mask(text,false),action,tag,choices:extra.choices||[]});
        conversation.turns = conversation.turns.slice(-100);
        delete conversation.pending;
        render();
        notify('ccat:state');
    }
    async function request(payload,method='reply') {
        const response = await fetch(method==='reply'?form.dataset.endpoint:form.dataset.endpoint.replace(/reply$/,method),{
            method:'POST', credentials:form.dataset.nonce ? 'same-origin' : 'omit', keepalive:true,
            headers:{'Content-Type':'application/json', ...(form.dataset.nonce ? {'X-WP-Nonce':form.dataset.nonce} : {})},
            body:JSON.stringify({...payload, session:conversation.session})
        });
        return response.json();
    }
    async function recover({id, started}) {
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
        const question = mask(field.value.trim());
        if (!question || conversation.pending) return;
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
            const result = await request(payload);
            if (conversation.pending?.id !== id) return;
            if (result.pending) return recover(conversation.pending);
            if (retry && result.answer) last = {payload,answer:result.answer,action:result.action};
            finish(id, result.answer || result.message || words.again,result.action,result.tag,result);
        } catch { if (conversation.pending?.id === id) recover(conversation.pending); }
    });
    notify('ccat:ready');
})();
