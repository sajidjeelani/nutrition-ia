export const HISTORY_KEYS=['previous_consultation','previous_plan','open_goals','measurements','checkins','comments','follow_up'];
export function selectHistoricalContext(sections,keys){return Object.fromEntries(HISTORY_KEYS.filter(key=>keys.includes(key)&&Array.isArray(sections[key])).map(key=>[key,structuredClone(sections[key])]));}
export function historicalRequestKeys(root){if(root.dataset.previsitActive!=='true')return null;try{return [...new Set(JSON.parse(root.dataset.previsitKeys))].filter(key=>HISTORY_KEYS.includes(key));}catch{return [];}}
export function applyPreVisitSelection(form,workspace,patient){
    const brief=[...form.querySelectorAll('[data-previsit-brief]')].find(node=>node.dataset.previsitPatient===patient);
    const keys=brief?[...brief.querySelectorAll('[data-previsit-key]:checked')].map(control=>control.dataset.previsitKey):[];
    const selected=selectHistoricalContext(brief?JSON.parse(brief.dataset.previsitSections):{},keys),labels=brief?JSON.parse(brief.dataset.previsitLabels):{};
    const identityLabel=workspace.querySelector('[data-include-context-label]');if(identityLabel&&brief)identityLabel.textContent=brief.dataset.previsitIdentityLabel;
    workspace.dataset.previsitActive='true';workspace.dataset.previsitKeys=JSON.stringify(keys);
    const panel=workspace.querySelector('[data-previsit-workspace]'),content=workspace.querySelector('[data-previsit-selected-content]');content.replaceChildren();
    for(const [key,entries] of Object.entries(selected)){
        const section=document.createElement('section'),heading=document.createElement('h3'),list=document.createElement('ul');heading.textContent=labels[key];
        entries.forEach(entry=>{const item=document.createElement('li');item.textContent=[entry.date,entry.value,entry.status].filter(Boolean).join(' · ');list.append(item);});section.append(heading,list);content.append(section);
    }
    panel.hidden=false;workspace.querySelector('[data-previsit-none]').hidden=Object.keys(selected).length>0;
}
