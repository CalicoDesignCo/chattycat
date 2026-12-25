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
    const list=one('#cc12-pages');
    if(list){
        const field=one('#cc12-filter'), tools=one('#cc161-tools'), master=one('#cc161-all');
        const notice=one('#cc161-result'), batches=all('[data-batch]'), apply=one('#cc16-apply');
        let rows=all('.cc12-page',list), key='Discovered', busy=false;
        const boxes=row=>all('[data-review-hash]',row).filter(box=>!box.hidden);
        const visible=()=>rows.filter(r=>!r.hidden).flatMap(boxes);
        function mark(box,items){
            const n=items.filter(i=>i.checked).length;
            box.checked=n>0&&n===items.length;
            box.indeterminate=n>0&&n<items.length;
            box.disabled=busy||!items.length;
        }
        function selection(){
            for(const row of rows){
                const page=one('[data-review-page]',row);
                if(page)mark(page,boxes(row));
            }
            const items=visible();
            const n=new Set(items.filter(i=>i.checked).map(i=>i.dataset.reviewHash)).size;
            tools.hidden=!items.length;
            mark(master,items);
            one('#cc161-selected').textContent=n+' selected';
            batches.forEach(b=>b.disabled=busy||!n);
        }
        function lock(on){
            busy=on;
            for(const el of all('[data-review-hash],[data-count],#cc16-apply,#cc12-filter,#cc12-pages select,#cc12-pages button'))el.disabled=on;
            for(const el of all('button[type="submit"],button:not([type])',list.closest('form')))el.disabled=on;
            selection();
        }
        function filter(){
            const term=field.value.toLowerCase().trim();let count=0;
            rows.forEach(r=>{
                r.hidden=!r.dataset.flags.split('|').includes(key) || !r.firstElementChild.textContent.toLowerCase().includes(term);
                if(!r.hidden)count++;
                for(const box of all('[data-review-hash]',r)){
                    box.hidden=key==='Review recommended'&&box.dataset.state!=='pending';
                    if(box.hidden||r.hidden)box.checked=false;
                }
                const details=one('.cc16-reviews',r);
                if(details && !r.hidden && key==='Review recommended')details.open=true;
            });
            one('#cc12-shown').textContent=count+' of '+rows.length+' sources';
            selection();
        }
        master.onchange=()=>{visible().forEach(b=>b.checked=master.checked);selection()};
        list.addEventListener('change',e=>{
            const target=e.target;
            if(target.hasAttribute('data-review-page')){
                boxes(target.closest('.cc12-page')).forEach(b=>b.checked=target.checked);
            }else if(target.hasAttribute('data-review-hash')){
                // Repeated text on the same page shares one saved decision.
                boxes(target.closest('.cc12-page')).filter(b=>b.dataset.reviewHash===target.dataset.reviewHash).forEach(b=>b.checked=target.checked);
            }else return;
            selection();
        });
        async function refreshCoverage(){
            const res=await fetch(location.href,{cache:'no-store'});
            if(!res.ok)throw Error();
            const doc=new DOMParser().parseFromString(await res.text(),'text/html'), fresh=one('#cc12-pages',doc);
            if(!fresh)throw Error();
            const weights=new Map(all('select',list).map(s=>[s.name,s.value]));
            const opened=new Set(rows.filter(r=>one('.cc16-reviews',r)?.open).map(r=>r.dataset.url));
            for(const s of all('select',fresh))if(weights.has(s.name))s.value=weights.get(s.name);
            for(const b of all('[data-count]',doc)){
                const old=all('[data-count]').find(el=>el.dataset.count===b.dataset.count);
                if(old)one('strong',old).textContent=one('strong',b).textContent;
            }
            list.replaceChildren(...fresh.children);
            rows=all('.cc12-page',list);
            for(const row of rows)if(opened.has(row.dataset.url)&&one('.cc16-reviews',row))one('.cc16-reviews',row).open=true;
            filter();
        }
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
            try{await refreshCoverage()}catch{issues.push('Reload Coverage to see the latest counts.')}
            notice.textContent=saved+' decision'+(saved===1?'':'s')+' saved'+(jobs.size?' · '+synced+' of '+jobs.size+' pages synced':'')+'.';
            for(const text of issues){const line=document.createElement('p');line.textContent=text;notice.append(line)}
            notice.classList.toggle('cc161-warning',!!issues.length);
            lock(false);
        }
        for(const b of batches)b.onclick=()=>decide(Object.fromEntries(visible().filter(i=>i.checked).map(i=>[i.dataset.reviewHash,b.dataset.batch])));
        list.addEventListener('click',e=>{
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
        all('[data-count]').forEach(b=>b.onclick=()=>{
            key=b.dataset.count;all('[data-count]').forEach(c=>c.setAttribute('aria-pressed',String(c===b)));filter();
        });
        field.addEventListener('input',filter);filter();
        list.addEventListener('click',async e=>{
            const button=e.target.closest('[data-peek],[data-again]');
            if(!button)return;
            const row=button.closest('.cc12-page'), out=one('.cc12-preview',row), peek=button.hasAttribute('data-peek');
            if(peek && button.textContent==='Close'){out.textContent='';button.textContent='Preview';return}
            button.disabled=true;out.textContent=peek?'Loading passages…':'Refreshing…';
            try{
                out.textContent=await api(peek?'ccat12_peek':'ccat_sync_page',{url:row.dataset.url});
                if(peek)button.textContent='Close';
                else {out.textContent+=' · Reload Coverage for new counts.';const p=one('[data-peek]',row);if(p)p.textContent='Preview';}
            }catch(err){out.textContent=err.message}finally{button.disabled=false}
        });
    }
    const limits=one('#cc12-limits');
    if(limits){
        const update=()=>{
            const budget=JSON.parse(one('[data-budget]:checked',limits).dataset.budget);
            all('[data-window]',limits).forEach((el,i)=>{el.readOnly=!!budget.length;if(budget.length)el.value=budget[i]});
        };
        all('[data-budget]',limits).forEach(b=>b.addEventListener('change',update));update();
    }
    const f=one('#cc12-query');if(!f)return;
    const box=one('#cc12-output'), state=one('#cc12-state'), controls=one('#cc12-controls'), fields=f.elements;
    let grant=null, expiry, seq=0;
    function clear(){
        seq++;grant=null;clearTimeout(expiry);fields.consent.checked=false;fields.compare.checked=false;controls.hidden=true;
        box.replaceChildren();state.textContent='';all('[type=submit]',f).forEach(b=>b.disabled=false);
    }
    f.addEventListener('reset',()=>{clear();if(fields.trial_session)fields.trial_session.defaultValue=crypto.randomUUID()});
    window.addEventListener('pagehide',clear);
    fields.compare.onchange=()=>{if(fields.compare.checked) controls.hidden=false;else clear()};
    fields.consent.onchange=()=>{if(!fields.consent.checked)clear()};
    function section(k,v,titles){
        const fold=['Ranked pages','Evidence'].includes(k);
        const node=document.createElement(fold?'details':'section');
        const label=document.createElement(fold?'summary':'h3');label.textContent=k;
        const value=document.createElement('div');
        if(['Standard response','Comparison'].includes(k) && titles){
            for(const [index,line] of String(v).split('\n').entries()){
                if(index)value.append('\n');
                if(!line.startsWith('https://') || !Object.hasOwn(titles,line)){value.append(line);continue}
                const a=document.createElement('a');a.href=line;a.textContent=titles[line];
                a.target='_blank';a.rel='noopener noreferrer';value.append(a);
            }
        }else value.textContent=v;
        node.className='cc12-answer'+(k==='Comparison'?' cc12-warning':'');
        node.append(label,value);box.append(node);
    }
    f.onsubmit=async event=>{
        event.preventDefault();
        const run=++seq, payload=Object.fromEntries(new FormData(f));
        payload.operation=event.submitter?.value||'search';
        if(payload.compare && payload.operation==='run' && !payload.consent){state.textContent='Please acknowledge the warning.';return}
        all('[type=submit]',f).forEach(b=>b.disabled=true);
        box.replaceChildren();state.textContent='Checking sources…';
        try{
            if(payload.compare && payload.operation==='run' && !grant){
                const permission=await api('ccat12_enable',{consent:1});
                if(seq!==run)return;
                grant=permission;expiry=setTimeout(clear,600000);
            }
            const result=await api('ccat12_trial',{...payload,...(grant||{})});
            if(seq!==run)return;
            state.textContent=payload.operation==='run'?'Test complete · See Conversations → Test for private history.':'Local search complete.';
            for(const [k,v] of Object.entries(result))if(k!=='titles')section(k,v,result.titles);
        } catch(err){if(seq===run)state.textContent=err.message}
        finally{if(seq===run)all('[type=submit]',f).forEach(b=>b.disabled=false)}
    };
})();
