(() => {
    const root = document.getElementById('ccat-site');
    if (!root) return;
    const find = selector => root.querySelector(selector);
    const action = name => find('[data-action="' + name + '"]');
    const chat = find('[data-view=chat]');
    const hub = new URL(chat.dataset.src);
    let test=null;
    try{
        const stored=JSON.parse(sessionStorage.getItem('ccat13:pilot'));
        if(stored && stored.id===root.dataset.pilot && stored.until*1000>Date.now())test=stored;
        else if(stored){sessionStorage.removeItem('ccat13:pilot');sessionStorage.removeItem('ccat13:'+stored.id)}
    }catch{}
    if(test){
        hub.searchParams.set('ccat_testing','1');chat.dataset.src=hub.href;
        action('human')?.remove();find('[data-view=human]')?.remove();find('.ccat-contact-link')?.remove();
        const title=find('.ccat-title strong');if(title)title.textContent='Test · AI-led';
    }
    const key = test?'ccat13:'+test.id:'chattycat:3:' + hub.href;
    const guard=JSON.parse(root.dataset.guard);
    const secret=new RegExp(guard.secret,'iu');
    const personal=new RegExp(guard.visitor,'iu');
    function cleanConversation() {
        const c=state.conversation;
        if(!c)return;
        if(!Array.isArray(c.turns)){delete state.conversation;return}
        if(secret.test(c.draft)||personal.test(c.draft)||/\b(?:sk-|ghp_|bearer |password |api[ _-]?key )|@|\d(?:[ .()-]*\d){5}/i.test(c.draft))c.draft='';
        for(const turn of c.turns) {
            if(secret.test(turn.text)||(turn.role!=='assistant' && personal.test(turn.text)))turn.text=guard.marker;
        }
    }
    const teaser = find('.ccat-teaser');
    const panel = find('#ccat-panel');
    const toggle = action('toggle');
    const effect = toggle.dataset.effect;
    const period = Math.max(5, Math.min(300, Number(toggle.dataset.interval) || 5)) * 1000;
    const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)');
    let repeatTimer, finishTimer;
    function stopEffect(){
        clearTimeout(repeatTimer);
        clearTimeout(finishTimer);
        delete toggle.dataset.ccMotion;
    }
    function canAnimate(){
        return !state.open && !root.hidden && !toggle.hidden && !document.hidden && !reduced?.matches;
    }
    function playEffect(){
        if(!canAnimate())return;
        if(!toggle.matches(':hover, :focus-visible')){
            toggle.dataset.ccMotion=effect;
            finishTimer=setTimeout(()=>{delete toggle.dataset.ccMotion},1600);
        }
        repeatTimer=setTimeout(playEffect,period);
    }
    function scheduleEffect(){
        stopEffect();
        if(canAnimate())repeatTimer=setTimeout(playEffect,period);
    }
    const animated=effect && effect!=='off' && !toggle.hidden;
    if(animated){
        document.addEventListener('visibilitychange',scheduleEffect);
        reduced?.addEventListener?.('change',scheduleEffect);
        window.addEventListener('pagehide',stopEffect);
    }
    const contact = find('.ccat-contact-link');
    const words = JSON.parse(root.dataset.words||'{}');
    const startup = find('.ccat-startup');
    let chatReady = false, typingTimer;
    function showStartup() {
        if (!startup) return;
        const visible = state.open && state.view === 'chat' && !chatReady;
        if (visible === !startup.hidden) return;
        startup.hidden = !visible;
        clearTimeout(typingTimer);
        if (!visible) return;
        // Only the visual copy changes. Screen readers get one stable status.
        const bubble = startup.querySelector('div');
        const lines = [1,2,3,4].map(n=>words['chat_loading_'+n]).filter(Boolean);
        if (!lines.length) { startup.hidden=true; return; }
        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
            bubble.textContent=lines[0];
            return;
        }
        let phrase=0, length=0;
        const letters=lines.map(line=>Array.from(line));
        function type() {
            const current=letters[phrase];
            bubble.textContent=current.slice(0,++length).join('');
            const complete=length===current.length;
            if (complete) { phrase=(phrase+1)%letters.length; length=0; }
            typingTimer=setTimeout(type,complete?1050:52);
        }
        type();
    }
    function finishStartup() {
        chatReady=true;
        showStartup();
    }
    // Let a failed or redirected frame display its own response, too.
    chat.addEventListener('load',()=>{
        if (chat.hasAttribute('src') && chat.contentDocument?.URL!=='about:blank') finishStartup();
    });
    chat.addEventListener('error',finishStartup);
    const siteFace = getComputedStyle(document.body).fontFamily;
    root.style.setProperty('--cc-site-face',siteFace);
    for(const frame of root.querySelectorAll('iframe')) frame.addEventListener('load',()=>{
        try{
            const doc=frame.contentDocument;
            if(!doc)return;
            doc.documentElement.style.setProperty('--cc-site-face',siteFace);
            if(document.fonts && doc.fonts) for(const font of document.fonts) {
                try {doc.fonts.add(font)} catch { /* Stylesheet fonts may already be available. */ }
            }
        } catch { /* External form confirmations manage their own typography. */ }
    });
    const state = {firstVisit: Date.now(), open: false, view: 'choices', dismissed: false};
    function load() {
        try { Object.assign(state, JSON.parse(sessionStorage.getItem(key))); cleanConversation(); }
        catch { /* Private browsing may limit storage. */ }
    }
    function save() {
        try { sessionStorage.setItem(key, JSON.stringify(state)); }
        catch { /* In-memory chat remains available. */ }
    }
    function sendContext() {
        if (!chat.hasAttribute('src')) return;
        chat.contentWindow.postMessage({
            type: 'ccat:init', conversation: state.conversation,
            path: location.pathname, contactReady: Boolean(action('human')), accent: root.style.getPropertyValue('--ccat-accent')
        }, hub.origin);
    }
    let opener=toggle, motion=null;
    const triggers='button[data-ccat-launch]';
    function showPanel(animate) {
        motion?.cancel();
        motion=null;
        panel.inert=!state.open;
        if (!animate || !panel.animate || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
            panel.hidden=!state.open;
            return;
        }
        panel.hidden=false;
        const rise=root.dataset.position.startsWith('top') ? -12 : 12;
        const frames=[{opacity:0,transform:'translateY('+rise+'px) scale(.94)'},{opacity:1,transform:'none'}];
        const current=panel.animate(state.open ? frames : frames.reverse(),{
            duration:state.open ? 240 : 165,easing:state.open?'cubic-bezier(.18,.78,.28,1)':'ease-in'
        });
        motion=current;
        current.onfinish=()=>{
            if(motion===current){ panel.hidden=!state.open;motion=null; }
        };
    }
    function render(animate=false) {
        if (test)state.view='chat';
        if (state.view === 'human' && !find('[data-view=human]')) state.view = 'choices';
        root.hidden = false;
        if(animated)scheduleEffect();
        showPanel(animate);
        for(const button of document.querySelectorAll(triggers)) button.setAttribute('aria-expanded',String(state.open));
        if (state.dismissed || state.open) teaser.hidden = true;
        toggle.setAttribute('aria-expanded', String(state.open));
        toggle.setAttribute('aria-label', state.open ? words.close : (find('.ccat-launch-label') ? words.launch : words.open));
        find('.ccat-choices').hidden = state.view !== 'choices';
        action('back').hidden = !!test || state.view === 'choices';
        action('back').textContent = state.view === 'human' && state.fromChat ? words.back : words.options;
        if (contact) contact.hidden = state.view !== 'human';
        for (const frame of root.querySelectorAll('iframe')) {
            frame.hidden = state.view !== frame.dataset.view;
            if (state.open && !frame.hidden && !frame.hasAttribute('src')) frame.src = frame.dataset.src;
        }
        showStartup();
        save();
    }
    function minimize() {
        const wasOpen=state.open;
        state.open = false;
        render(wasOpen);
        const back=opener.isConnected && !opener.hidden ? opener : document.querySelector(triggers) || toggle;
        back.focus({preventScroll:true});
    }
    function focusPanel(){
        if (state.view==='choices') action('chat').focus({preventScroll:true});
        else find('iframe:not([hidden])')?.focus({preventScroll:true});
    }
    document.addEventListener('click',event=>{
        const button=event.target.closest(triggers);
        if(!button)return;
        opener=button;
        const wasOpen=state.open;
        state.dismissed=true;
        state.open=true;
        render(!wasOpen);
        focusPanel();
    });
    root.addEventListener('click', event => {
        const button = event.target.closest('button[data-action]');
        if (!button) return;
        const name = button.dataset.action;
        state.dismissed = true;
        if (name === 'dismiss' || name === 'close' || (name === 'toggle' && state.open)) return minimize();
        if (name === 'human' && !find('[data-view=human]')) {
            contact.click();
            return;
        }
        const wasOpen=state.open;
        if(!wasOpen)opener=toggle;
        state.open = true;
        if (name === 'chat' || name === 'human') {
            state.fromChat = false;
            state.view = name;
        }
        if (name === 'back') {
            state.view = state.view === 'human' && state.fromChat ? 'chat' : 'choices';
            state.fromChat = false;
        }
        render(!wasOpen);
        focusPanel();
    });
    root.addEventListener('keydown', event => {
        if (event.key === 'Escape') minimize();
    });
    window.addEventListener('message', event => {
        if (event.origin !== hub.origin || event.source !== chat.contentWindow) return;
        if(test && event.data?.type==='ccat:stop'){sessionStorage.removeItem(key);sessionStorage.removeItem('ccat13:pilot');location.reload();return}
        if (event.data?.type === 'ccat:ready') { sendContext(); finishStartup(); }
        if (event.data?.type === 'ccat:close') minimize();
        if (['ccat:quote','ccat:human'].includes(event.data?.type) && state.open && state.view === 'chat' && action('human')) {
            const frame = find('[data-view=human]');
            if (!frame) { contact?.click(); return; }
            state.fromChat = true;
            state.view = 'human';
            render();
            frame.focus();
        }
        if (event.data?.type === 'ccat:state') {
            state.conversation = event.data.conversation;
            cleanConversation();
            save();
        }
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        load();
        render();
        sendContext();
    });
    load();
    if(test){state.dismissed=true;state.view='chat';state.open=true;
        window.addEventListener('pageshow',ev=>{if(ev.persisted && !sessionStorage.getItem('ccat13:pilot')) location.reload()});
    }
    render();
    if (!toggle.hidden && !state.dismissed && action('open').lastElementChild.textContent.trim()) {
        const due = state.firstVisit + Number(root.dataset.delay) * 1000;
        setTimeout(() => {
            if (!state.dismissed && !state.open) teaser.hidden = false;
        }, Math.max(0, due - Date.now()));
    }
})();
