// Explicit persistence adapter; never called on generation, input or review changes.
export function clinicalPayload(root,transcript) {
    const panel=root.querySelector('[data-live-review]');
    if(panel.hidden)return {transcript:transcript??null,documentation:null,review:null};
    const documentation={soap:{},adime:{}};
    root.querySelectorAll('[data-draft-field]').forEach(control=>{
        const format=control.dataset.draftFormat,key=control.dataset.draftField,value=control.value.trim()?control.value:null;
        if(format==='general')documentation[key]=value;else documentation[format][key]=value;
    });
    documentation.pes_statement=root.dataset.pes||null;
    const format=root.querySelector('[data-scribe-format]').value,sections={};
    root.querySelector('[data-scribe-group="'+format+'"]').querySelectorAll('[data-scribe-section]').forEach(section=>{
        sections[section.querySelector('[data-draft-field]').dataset.draftField]={reviewed:section.querySelector('[data-scribe-reviewed]').checked,needs_clarification:section.querySelector('[data-scribe-flag]').checked};
    });
    const formats={};
    root.querySelectorAll('[data-scribe-group]').forEach(group=>{
        const states={};group.querySelectorAll('[data-scribe-section]').forEach(section=>{
            states[section.querySelector('[data-draft-field]').dataset.draftField]={reviewed:section.querySelector('[data-scribe-reviewed]').checked,needs_clarification:section.querySelector('[data-scribe-flag]').checked};
        });formats[group.dataset.scribeGroup]=states;
    });
    return {transcript:transcript??null,documentation,review:{format,sections,formats},pes_reviewed:root.querySelector('[data-pes-reviewed]')?.checked??false};
}
export async function saveClinicalDraft(url,payload,{csrf,fetcher=globalThis.fetch,signal}={}) {
    const response=await fetcher(url,{method:'POST',signal,headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(payload)});
    const result=await response.json();
    if(!response.ok){const error=new Error(response.status===422?Object.values(result.errors??{}).flat().join(' '):'');error.validation=response.status===422&&Boolean(error.message);throw error;}
    return result;
}
