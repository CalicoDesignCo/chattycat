(() => {
    const form = document.getElementById('ccat-config');
    const result = document.getElementById('ccat-result');
    const fields = ['greeting','delay','color','provider','model','ccat_instructions'];
    const input = name => form.elements.namedItem(name);
    function normalizeColors(settings) {
        for (const [name,value] of Object.entries(settings)) {
            if (name!=='color' && !input(name)?.hasAttribute('data-hex')) continue;
            const match=/^#?([a-f\d]{3}|[a-f\d]{6})$/i.exec(value.trim());
            if (!match) throw Error();
            const digits=match[1].toLowerCase();
            settings[name]='#'+(digits.length===3?digits.replace(/./g,c=>c+c):digits);
        }
    }
    // Older templates may contain retired translations. Accept only known names.
    const legacy=JSON.parse(form.querySelector('[data-legacy-words]')?.dataset.legacyWords||'{}');
    const retired=Object.keys(legacy);
    const optional=Array.from(form.elements).map(x=>x.name).filter(x=>/^(?:bot_name|welcome|starters|text_launcher|hide_bubble|design\[[a-z_]+\]|words\[[a-z0-9_]+\])$/.test(x));
    document.getElementById('ccat-export').addEventListener('click', () => {
        const settings = Object.fromEntries(Object.entries(legacy).filter(([,value])=>value!==''));
        for (const name of [...fields,...optional]) settings[name] = input(name).type==='checkbox'?String(+input(name).checked):input(name).value;
        if(document.getElementById('ccat-include-rules')?.checked)settings.personality=input('personality').value;
        else settings.ccat_instructions='';
        if (document.getElementById('ccat-include-faq').checked) settings.faq = input('faq').value;
        try {normalizeColors(settings)} catch {
            result.textContent='Correct the highlighted hex color in Design before exporting.';
            return;
        }
        const data = JSON.stringify({format:'chattycat-1',settings},null,2);
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([data],{type:'application/json'}));
        link.download = 'chattycat-template.json';
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href),1000);
    });
    document.getElementById('ccat-import').addEventListener('change', async event => {
        const file = event.target.files[0];
        if (!file) return;
        try {
            if (file.size > 262144) throw Error();
            const {format,settings} = JSON.parse(await file.text());
            const keys = Object.keys(settings);
            normalizeColors(settings);
            if (format !== 'chattycat-1' || !fields.every(name => keys.includes(name)) ||
                !keys.every(name => [...fields,...optional,...retired,'faq','restrictions','personality'].includes(name) && typeof settings[name] === 'string') ||
                !/^#[a-f0-9]{6}$/i.test(settings.color) || !/^\d{1,4}$/.test(settings.delay) ||
                Number(settings.delay)>3600 || !['gravity','elementor','link'].includes(settings.provider) ||
                !/^gpt-[a-z0-9.-]+$/.test(settings.model)) throw Error();
            // Earlier exports carried rules separately. An omitted private field keeps this site's text.
            const special=input('ccat_instructions');
            if(settings.ccat_instructions || settings.restrictions){
                let content=settings.ccat_instructions;
                const rules=settings.restrictions??special.dataset.oldRules;
                if(rules && !/^## Business restrictions[ \t]*\r?$/mi.test(content))
                    content+=(content?'\n\n':'')+'## Business restrictions\n'+rules;
                special.value=content;
            }
            for (const name of keys) {
                if(name==='ccat_instructions'||name==='restrictions')continue;
                const el=input(name),value=settings[name];
                if(retired.includes(name)){
                    if(value.trim()){
                        const hidden=el||document.createElement('input');
                        hidden.type='hidden';hidden.name=name;hidden.value=legacy[name]=value;
                        if(!el)form.append(hidden);
                    }
                    continue;
                }
                if(el.type==='checkbox')el.checked=value==='1';
                else {
                    if(name==='model'&&el.tagName==='SELECT'&& ![...el.options].some(o=>o.value===value))el.add(new Option(value,value));
                    el.value=value;
                }
            }
            if(input('imported')){
                input('imported').value='1';
                document.getElementById('cat-import-review').hidden=false;
                form.dispatchEvent(new Event('change'));
            }
            result.textContent = 'Template loaded for review. Check personality, special instructions, FAQs, contact form and business details before saving.';
        } catch {
            result.textContent = 'Choose a valid ChattyCat JSON template under 256 KB.';
        }
        event.target.value = '';
    });
})();
