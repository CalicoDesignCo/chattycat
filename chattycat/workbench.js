(()=>{
    const root=document.querySelector('.cat-dash');
    if(!root)return;
    const one=(s,p=root)=>p.querySelector(s), all=(s,p=root)=>[...p.querySelectorAll(s)];
    async function api(action,data) {
        const response=await fetch(ajaxurl,{method:'POST',credentials:'same-origin',body:new URLSearchParams({...data,action,nonce:root.dataset.nonce})});
        const json=await response.json();
        if(!json.success)throw Error(typeof json.data==='string'?json.data:'Reload the page and try again.');
        return json.data;
    }
    const f=one('#cc12-query');if(!f)return;
    const box=one('#cc12-output'), state=one('#cc12-state'), fields=f.elements;
    let seq=0;
    function clear(){
        seq++;
        box.replaceChildren();state.textContent='';all('[type=submit]',f).forEach(b=>b.disabled=false);
    }
    f.addEventListener('reset',()=>{clear();if(fields.trial_session)fields.trial_session.defaultValue=crypto.randomUUID()});
    window.addEventListener('pagehide',clear);
    function section(k,v,titles){
        const fold=['Approved directory','Evidence'].includes(k);
        const node=document.createElement(fold?'details':'section');
        const label=document.createElement(fold?'summary':'h3');label.textContent=k==='Standard response'?'AI-led response':k;
        const value=document.createElement('div');
        if(k==='Standard response' && titles){
            for(const [index,line] of String(v).split('\n').entries()){
                if(index)value.append('\n');
                if(!line.startsWith('https://') || !Object.hasOwn(titles,line)){value.append(line);continue}
                const a=document.createElement('a');a.href=line;a.textContent=titles[line];
                a.target='_blank';a.rel='noopener noreferrer';value.append(a);
            }
        }else value.textContent=v;
        node.className='cc12-answer';
        node.append(label,value);box.append(node);
    }
    f.onsubmit=async event=>{
        event.preventDefault();
        const run=++seq, payload=Object.fromEntries(new FormData(f));
        payload.operation=event.submitter?.value||'search';
        all('[type=submit]',f).forEach(b=>b.disabled=true);
        box.replaceChildren();state.textContent='Checking sources…';
        try{
            const result=await api('ccat12_trial',payload);
            if(seq!==run)return;
            state.textContent=payload.operation==='run'?'Test complete · See Conversations → Test for private history.':'Local search complete.';
            for(const [k,v] of Object.entries(result))if(k!=='titles')section(k,v,result.titles);
        } catch(err){if(seq===run)state.textContent=err.message}
        finally{if(seq===run)all('[type=submit]',f).forEach(b=>b.disabled=false)}
    };
})();
