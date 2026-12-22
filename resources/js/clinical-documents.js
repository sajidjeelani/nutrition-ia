import {HealthLiteracyState,createHealthLiteracyEditor,documentPatientSections,decoratePatientSections} from './health-literacy.js';
const copy=value=>structuredClone(value);
export class ClinicalDocumentState {
    constructor(){this.items=[];this.current=-1;}
    get active(){return this.items[this.current]??null;}
    install(document,request,replace=false){const prior=replace?this.active:null;if(prior?.stored){document.sections.forEach(section=>{const old=prior.document.sections.find(s=>s.key===section.key);if(old?._id)section._id=old._id;});}const item={document:copy(document),request:copy(request),reviews:document.sections.map(section=>({reviewed:false,needsChanges:section.warnings.length>0})),previous:{},approved:false,...(prior?.stored?{stored:copy(prior.stored)}:{})};if(replace&&this.active)this.items[this.current]=item;else{this.items.push(item);this.current=this.items.length-1;}return item;}
    edit(index,field,value){this.active.document.sections[index][field]=value;this.active.reviews[index].reviewed=false;this.active.approved=false;}
    review(index,reviewed,needsChanges){this.active.reviews[index]={reviewed:reviewed&&!needsChanges,needsChanges};this.active.approved=false;}
    replaceSection(index,section){this.active.previous[index]=copy(this.active.document.sections[index]);this.active.document.sections[index]={...copy(section),heading:this.active.document.sections[index].heading,...(this.active.document.sections[index]._id?{_id:this.active.document.sections[index]._id}:{})};this.active.reviews[index]={reviewed:false,needsChanges:section.warnings.length>0};this.active.approved=false;}
    restore(index){if(!this.active.previous[index])return;this.active.document.sections[index]=this.active.previous[index];delete this.active.previous[index];this.active.reviews[index]={reviewed:false,needsChanges:false};this.active.approved=false;}
    canApprove(){const item=this.active;return Boolean(item&&item.document.title.trim()&&item.document.sections.length&&item.document.sections.every((s,i)=>!item.reviews[i].needsChanges&&((!s.required&&!s.content.trim())||item.reviews[i].reviewed)&&(!s.required||s.content.trim())&&s.heading.trim()));}
    reset(){this.items=[];this.current=-1;}
}
export async function requestClinicalDocument(url,input,{csrf,signal,fetcher=globalThis.fetch}){
    const response=await fetcher(url,{method:'POST',signal,headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(input)});
    const result=await response.json();if(!response.ok||result.generation_state!=='draft'||!Array.isArray(result.document?.sections))throw new Error('generation');return result.document;
}
export async function replaceClinicalDocument({hasDocument,confirm,request,onSuccess}){if(hasDocument&&!confirm())return false;const result=await request();onSuccess(result);return true;}

export function initClinicalDocuments(root,$,{getConsultation,getPlan,persistence=null}){
    const panel=root.querySelector('[data-clinical-documents]');if(!panel)return null;
    const config=JSON.parse(panel.dataset.docConfig),l=config.labels,templates=config.templates,q=s=>panel.querySelector(s),state=new ClinicalDocumentState();
    const annotationModels=new WeakMap();let literacyEditor=null;
    let templateId=persistence?'consultation_summary':'gp_progress_letter',busy=false,controller=null,version=0,originFields=null,originText='';
    const selected=control=>control.type==='checkbox'?control.checked:control.value==='1';
    const setSelected=(control,value)=>{if(control.type==='checkbox')control.checked=Boolean(value);else control.value=value?'1':'0';};
    const text=(tag,value,parent,cls)=>{const node=document.createElement(tag);node.textContent=value??'';if(cls)node.className=cls;parent.append(node);return node;};
    const showError=message=>{q('[data-doc-error]').textContent=message;q('[data-doc-error]').hidden=false;};
    function selectedTemplate(){return templateId==='custom'?{name:q('[data-doc-custom-name]').value,document_type:q('[data-doc-custom-type]').value,patient_visible:['consultation_summary','nutrition_care_plan'].includes(q('[data-doc-custom-type]').value)}:templates[templateId];}
    function selectTemplate(id){templateId=id;panel.querySelectorAll('[data-doc-template]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.docTemplate===id)));q('[data-doc-custom]').hidden=id!=='custom';const allowed=selectedTemplate().patient_visible;q('[data-doc-patient-copy]').disabled=!allowed;if(!allowed)setSelected(q('[data-doc-patient-copy]'),false);}
    const recipient=()=>Object.fromEntries([...panel.querySelectorAll('[data-doc-recipient]')].map(c=>[c.dataset.docRecipient,c.value.trim()||null]));
    function buildRequest(){
        const source=q('[data-doc-source]').value.trim(),plan=selected(q('[data-doc-include-plan]'))?getPlan():null;
        if(!source||source.length>6000||!selected(q('[data-doc-reviewed-source]'))||!selected(q('[data-doc-fictional]'))||(selected(q('[data-doc-include-plan]'))&&!plan)||[...q('[data-doc-setup]').querySelectorAll('input,textarea,select')].some(control=>!control.checkValidity()))throw new Error('validation');
        const result={document_type:selectedTemplate().document_type,template_id:templateId,patient_copy:selected(q('[data-doc-patient-copy]')),
            ...(persistence?{}:{fictional_consent:true}),reviewed:true,reviewed_consultation:{format:'general',fields:originFields&&source===originText?copy(originFields):{summary:source}},
            reviewed_plan:plan,plan_reviewed:Boolean(plan),transcript:'',include_patient:selected(q('[data-doc-include-patient]')),
            history_sections:[...panel.querySelectorAll('[data-doc-history]:checked')].map(c=>c.dataset.docHistory),
            recipient_context:recipient(),practitioner_instructions:q('[data-doc-instructions]').value};
        if(templateId==='custom'){const headings=q('[data-doc-custom-headings]').value.split('\n').map(s=>s.trim()).filter(Boolean);if(!q('[data-doc-custom-name]').value.trim()||!headings.length||headings.length>8||headings.some(h=>h.length>100))throw new Error('validation');result.custom_template={name:q('[data-doc-custom-name]').value.trim(),headings,instructions:q('[data-doc-template-instructions]').value};}
        return result;
    }
    function directory(){const list=q('[data-doc-directory]');list.replaceChildren();if(!state.items.length){text('p',l.empty,list,'consultation-caption');return;}state.items.forEach((item,i)=>{const b=document.createElement('button');b.type='button';b.className='document-directory-item';b.dataset.docOpen=String(i);b.setAttribute('aria-pressed',String(i===state.current));text('strong',item.document.title,b);text('span',item.approved?l.approved:l.draft,b);if(!item.stored&&persistence)text('small',persistence.unsavedLabel,b);if(item.stored){text('span',l.types[item.document.document_type].name,b);text('small',new Date(item.stored.updated_at).toLocaleString(document.documentElement.lang),b);if(item.stored.approved_at)text('small',new Date(item.stored.approved_at).toLocaleString(document.documentElement.lang),b);}list.append(b);});}
    function refresh(){
        const item=state.active,locked=busy||Boolean(persistence?.busy()),immutable=Boolean(persistence&&item?.approved);
        if(persistence)q('[data-doc-setup]').hidden=Boolean(item);
        q('[data-doc-editor]').hidden=!item||!q('[data-doc-print-shell]').hidden;
        q('[data-doc-approve]').disabled=locked||immutable||!item||(persistence?false:!state.canApprove());q('[data-doc-print]').disabled=busy||!item?.approved;
        q('[data-doc-approval]').hidden=!item?.approved;
        q('[data-doc-setup]').disabled=locked||immutable;
        q('[data-doc-regenerate]').disabled=locked||immutable||!item;
        q('[data-doc-generate]').disabled=locked||immutable;
        panel.querySelectorAll('[data-doc-section]').forEach(card=>{const i=Number(card.dataset.docSection),r=item.reviews[i];card.classList.toggle('is-reviewed',r.reviewed);card.classList.toggle('is-flagged',r.needsChanges);card.querySelector('[data-doc-section-reviewed]').checked=r.reviewed;card.querySelector('[data-doc-section-changes]').checked=r.needsChanges;card.querySelector('[data-doc-restore]').hidden=!item.previous[i];});
        panel.querySelectorAll('[data-doc-editor] input,[data-doc-editor] textarea,[data-doc-editor] select,[data-doc-redraft],[data-doc-restore]').forEach(control=>control.disabled=locked||immutable);
        if(literacyEditor){if(item){let annotations=annotationModels.get(item);if(!annotations){annotations=new HealthLiteracyState({sourceType:'patient_document',preferredLanguage:JSON.parse(q('[data-doc-health] [data-health-literacy-editor]').dataset.hlConfig).locale});annotationModels.set(item,annotations);}if(literacyEditor.model!==annotations)literacyEditor.setModel(annotations);else literacyEditor.sync();}q('[data-doc-health]').hidden=Boolean(persistence)||!item?.approved||!item.document.patient_copy||!['consultation_summary','nutrition_care_plan'].includes(item.document.document_type);}
        if(persistence){panel.querySelectorAll('[data-doc-template],[data-doc-patient-copy],[data-doc-custom-type],[data-doc-custom-headings],[data-doc-custom-name]').forEach(control=>control.disabled=locked||Boolean(item?.stored));persistence.onChange(state);}
        directory();if(persistence)q('[data-doc-directory]').hidden=state.items.length<=1;
    }
    function restoreSetup(request){
        selectTemplate(request.template_id);q('[data-doc-source]').value=Object.values(request.reviewed_consultation.fields).filter(Boolean).join('\n');originFields=copy(request.reviewed_consultation.fields);originText=q('[data-doc-source]').value;
        setSelected(q('[data-doc-reviewed-source]'),true);setSelected(q('[data-doc-fictional]'),true);setSelected(q('[data-doc-include-patient]'),request.include_patient);setSelected(q('[data-doc-include-plan]'),Boolean(request.reviewed_plan));setSelected(q('[data-doc-patient-copy]'),request.patient_copy);q('[data-doc-instructions]').value=request.practitioner_instructions??'';
        panel.querySelectorAll('[data-doc-history]').forEach(c=>c.checked=request.history_sections.includes(c.dataset.docHistory));
        if(request.custom_template){q('[data-doc-custom-name]').value=request.custom_template.name;q('[data-doc-custom-type]').value=request.document_type;q('[data-doc-custom-headings]').value=request.custom_template.headings.join('\n');q('[data-doc-template-instructions]').value=request.custom_template.instructions??'';selectTemplate('custom');}
    }
    function render(){
        const item=state.active;if(!item){q('[data-doc-sections]').replaceChildren();refresh();return;}
        const d=item.document;q('[data-doc-title]').value=d.title;q('[data-doc-date]').value=d.date??new Date().toISOString().slice(0,10);d.date=q('[data-doc-date]').value;
        q('[data-doc-closing]').value=d.closing;q('[data-doc-note]').value=d.practitioner_note;
        q('[data-doc-internal-label]').hidden=d.patient_copy;
        const sections=q('[data-doc-sections]');sections.replaceChildren();
        d.sections.forEach((section,i)=>{
            const card=q('[data-doc-section-template]').content.firstElementChild.cloneNode(true);card.dataset.docSection=String(i);
            card.querySelector('[data-doc-heading]').value=section.heading;card.querySelector('[data-doc-heading]').setAttribute('aria-label',l.headings_label);
            card.querySelector('[data-doc-content]').value=section.content;card.querySelector('[data-doc-content-label]').textContent=section.heading;
            card.querySelector('[data-doc-required]').textContent=section.required?l.required:l.optional;
            const warning=card.querySelector('[data-doc-warning]');warning.hidden=!section.warnings.length;warning.textContent=l.unsupported;
            card.querySelector('[data-doc-sources-label]').textContent=l.based_on;
            const categories=[...new Set(section.source_refs.map(ref=>ref.startsWith('current.')?l.current:ref.startsWith('plan.')?l.plan:l.historical))];categories.forEach(value=>text('li',value,card.querySelector('[data-doc-refs]')));
            sections.append(card);
        });refresh();
    }
    async function generate(redraftIndex=null,regenerate=false){
        if(busy)return;
        const original=state.active;let request;
        try {
            if(redraftIndex!==null){if(!original)return;request=copy(original.request);const card=q('[data-doc-section="'+redraftIndex+'"]'),style=card.querySelector('[data-doc-style]').value;request.redraft={key:original.document.sections[redraftIndex].key,source_refs:copy(original.document.sections[redraftIndex].source_refs),content:original.document.sections[redraftIndex].content,instruction:style==='custom_style'?card.querySelector('[data-doc-style-text]').value:l[style]};if(!request.redraft.content||!request.redraft.instruction.trim())throw new Error('validation');}
            else request=buildRequest();
            if(persistence)request.document_locale=persistence.locale();
        }catch{showError(l.validation);return;}
        busy=true;const token=++version;controller=new AbortController();let timer=null;
        q('[data-doc-error]').hidden=true;q('[data-doc-status]').textContent=l.generating;refresh();
        try{
            await replaceClinicalDocument({hasDocument:regenerate&&Boolean(original),confirm:()=>window.confirm(l.confirm),
                request:()=>{timer=setTimeout(()=>controller.abort(),config.timeoutMs);return requestClinicalDocument(panel.dataset.url,request,{signal:controller.signal,csrf:document.querySelector('meta[name="csrf-token"]').content});},
                onSuccess:result=>{
                    if(token!==version)return;
                    if(redraftIndex!==null){if(state.active!==original||result.sections.length!==1||result.sections[0].key!==original.document.sections[redraftIndex].key)throw new Error('generation');state.replaceSection(redraftIndex,result.sections[0]);}
                    else state.install(result,request,regenerate);
                    q('[data-doc-print-shell]').hidden=true;render();
                },
            });
        }catch{if(token===version)showError(l.error);}
        finally{clearTimeout(timer);if(token===version){busy=false;q('[data-doc-status]').textContent='';refresh();}}
    }
    function paper(){
        const d=state.active.document,p=q('[data-doc-paper]');p.replaceChildren();const header=text('header','',p,'document-letterhead');text('strong',config.practice.practice_name,header);text('p',[config.practice.practitioner_name,config.practice.profession,config.practice.address,config.practice.phone,config.practice.email].filter(Boolean).join('\n'),header);
        text('p',d.date,p);text('h1',d.title,p);
        const rec=Object.values(d.recipient).filter(Boolean);if(rec.length)text('p',rec.join('\n'),p,'document-recipient');
        if(d.patient.name)text('p',l.patient+': '+d.patient.name+(d.patient.birth_date?' · '+l.birth_date+': '+d.patient.birth_date:''),p);
        d.sections.filter(s=>s.key!=='practitioner_notes'&&s.content.trim()).forEach(s=>{const section=text('section','',p);text('h2',s.heading,section);const content=text('p',s.content,section);content.dataset.hlSection='document.'+s.key;});
        if(d.closing)text('p',d.closing,p);text('footer',config.practice.practitioner_name+'\n'+config.practice.profession,p);const annotations=annotationModels.get(state.active);if(d.patient_copy&&annotations)decoratePatientSections(p,annotations,literacyEditor.labels);persistence?.decoratePaper(p,state.active);
    }
    $(panel).on('click','[data-doc-template]',function(){if(!busy)selectTemplate(this.dataset.docTemplate);});
    $(panel).on('change','[data-doc-custom-type]',()=>selectTemplate('custom'));
    $(panel).on('click','[data-doc-fixture]',()=>{originFields=null;q('[data-doc-source]').value=l.fixture_text;q('[data-doc-reviewed-source]').checked=false;});
    $(panel).on('click','[data-doc-use-current]',()=>{const source=getConsultation();if(!source){showError(l.no_current);return;}originFields=copy(source.reviewed_consultation.fields);originText=Object.values(originFields).filter(Boolean).join('\n');q('[data-doc-source]').value=originText;setSelected(q('[data-doc-reviewed-source]'),Boolean(persistence));if(persistence)setSelected(q('[data-doc-include-plan]'),Boolean(getPlan()));});
    $(panel).on('input','[data-doc-source]',()=>setSelected(q('[data-doc-reviewed-source]'),false));
    $(panel).on('click','[data-doc-generate]',()=>generate());
    $(panel).on('click','[data-doc-regenerate]',()=>generate(null,true));
    $(panel).on('click','[data-doc-open]',function(){if(busy)return;state.current=Number(this.dataset.docOpen);const item=state.active;restoreSetup(item.request);panel.querySelectorAll('[data-doc-recipient]').forEach(c=>c.value=item.document.recipient[c.dataset.docRecipient]??'');q('[data-doc-print-shell]').hidden=true;render();});
    $(panel).on('input','[data-doc-heading],[data-doc-content]',function(){state.edit(Number(this.closest('[data-doc-section]').dataset.docSection),this.matches('[data-doc-heading]')?'heading':'content',this.value);refresh();});
    $(panel).on('change','[data-doc-section-reviewed],[data-doc-section-changes]',function(){const card=this.closest('[data-doc-section]');state.review(Number(card.dataset.docSection),card.querySelector('[data-doc-section-reviewed]').checked,card.querySelector('[data-doc-section-changes]').checked);refresh();});
    $(panel).on('input change','[data-doc-title],[data-doc-closing],[data-doc-note],[data-doc-recipient],[data-doc-date]',function(){if(!state.active)return;const d=state.active.document;if(this.dataset.docRecipient)d.recipient[this.dataset.docRecipient]=this.value.trim()||null;else {const field=this.matches('[data-doc-title]')?'title':this.matches('[data-doc-closing]')?'closing':this.matches('[data-doc-note]')?'practitioner_note':'date';d[field]=this.type==='checkbox'?this.checked:this.value;}state.active.approved=false;state.active.reviews.forEach(r=>r.reviewed=false);refresh();});
    $(panel).on('click','[data-doc-redraft]',function(){generate(Number(this.closest('[data-doc-section]').dataset.docSection));});
    $(panel).on('click','[data-doc-restore]',function(){if(!busy){state.restore(Number(this.closest('[data-doc-section]').dataset.docSection));render();}});
    $(panel).on('click','[data-doc-approve]',()=>{if(!busy&&state.active){if(persistence){persistence.onApprove(state.active);return;}if(state.canApprove()){state.active.approved=true;refresh();}}});
    let printing=false;
    $(panel).on('click','[data-doc-print]',async()=>{if(!state.active?.approved||busy||printing)return;const item=state.active;printing=true;q('[data-doc-print]').disabled=true;try{if(persistence?.beforePrint&&!await persistence.beforePrint(item))return;if(state.active!==item||!item.approved||busy)return;paper();q('[data-doc-editor]').hidden=true;q('[data-doc-setup]').hidden=true;q('[data-doc-print-shell]').hidden=false;root.dataset.documentPrint='true';window.print();}finally{printing=false;q('[data-doc-print]').disabled=busy||!state.active?.approved;}});
    $(panel).on('click','[data-doc-print-back]',()=>{delete root.dataset.documentPrint;q('[data-doc-print-shell]').hidden=true;q('[data-doc-setup]').hidden=false;refresh();});
    literacyEditor=createHealthLiteracyEditor(q('[data-doc-health] [data-health-literacy-editor]'),$,{getSource:()=>documentPatientSections(state.active?.document),documentType:()=>state.active?.document.document_type,sectionLabel:key=>state.active?.document.sections.find(s=>'document.'+s.key===key)?.heading??key,onChange:()=>{if(!q('[data-doc-print-shell]').hidden)paper();}});
    selectTemplate(templateId);directory();refresh();
    if(persistence)setSelected(q('[data-doc-patient-copy]'),true);
    if (persistence && getConsultation() && !state.active) q('[data-doc-use-current]').click();
    return {
        refresh,
        get active(){return state.active;},
        get busy(){return busy;},
        restore(items,selected){state.items=copy(items);state.current=state.items.findIndex(i=>i.stored.public_id===selected);if(state.current<0&&state.items.length)state.current=0;if(state.active){restoreSetup(state.active.request);panel.querySelectorAll('[data-doc-recipient]').forEach(c=>c.value=state.active.document.recipient[c.dataset.docRecipient]??'');}render();},
        newDocument(){if(busy||persistence?.busy())return;state.current=-1;q('[data-doc-print-shell]').hidden=true;q('[data-doc-setup]').hidden=false;panel.querySelectorAll('[data-doc-recipient]').forEach(c=>c.value='');setSelected(q('[data-doc-patient-copy]'),Boolean(persistence));if(persistence){setSelected(q('[data-doc-include-plan]'),Boolean(getPlan()));q('[data-doc-use-current]').click();}render();},
        loadExample(request,fixture){if(state.active||busy)return;const template=selectedTemplate();request={...request,template_id:templateId,document_type:template.document_type,patient_copy:q('[data-doc-patient-copy]').checked,recipient_context:recipient()};if(templateId==='custom'){const headings=q('[data-doc-custom-headings]').value.split('\n').map(s=>s.trim()).filter(Boolean);if(!headings.length||headings.length>8){showError(l.validation);return;}request.custom_template={name:q('[data-doc-custom-name]').value,headings,instructions:q('[data-doc-template-instructions]').value};template.sections=headings.map((_,i)=>'custom_'+(i+1));template.headings=Object.fromEntries(template.sections.map((k,i)=>[k,headings[i]]));template.required_sections=[template.sections[0]];}
          const keys=template.sections.filter(k=>!request.patient_copy||k!=='practitioner_notes');state.install({title:template.name,date:new Date().toISOString().slice(0,10),document_type:template.document_type,recipient:request.recipient_context,patient:request.patient_context??{},sections:keys.map(k=>({key:k,heading:template.headings[k],content:k===keys[0]?(request.patient_copy?fixture.patient_text:fixture.professional_text):'',source_refs:[],warnings:[],required:template.required_sections.includes(k)})),closing:'',practitioner_note:'',patient_copy:request.patient_copy},request);render();},
        reset(){literacyEditor?.reset();++version;controller?.abort();busy=false;state.reset();delete root.dataset.documentPrint;q('[data-doc-print-shell]').hidden=true;q('[data-doc-setup]').hidden=false;q('[data-doc-error]').hidden=true;render();},dispose(){literacyEditor?.dispose();++version;controller?.abort();state.reset();}};
}
