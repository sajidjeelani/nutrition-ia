import {HealthLiteracyState,patientPlanSections,createHealthLiteracyEditor,decoratePatientSections,patientSectionLabel} from './health-literacy.js';
import {patientPlanData,renderPatientPlan} from './patient-plan-preview.js';
export const MEAL_STATUSES=['not_yet','completed','partial','skipped'];
export const GOAL_STATUSES=['unmarked','on_track','working','help'];
export const DAILY_STATUSES=['unmarked','great','okay','difficult'];
const note=value=>String(value??'').slice(0,500);
export async function validMealPhoto(file) {
    if(!file||!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size<=0||file.size>5*1024*1024)return false;
    const b=new Uint8Array(await file.slice(0,12).arrayBuffer());
    if(file.type==='image/jpeg')return b[0]===255&&b[1]===216&&b[2]===255;
    if(file.type==='image/png')return [137,80,78,71,13,10,26,10].every((value,index)=>b[index]===value);
    return String.fromCharCode(...b.slice(0,4))==='RIFF'&&String.fromCharCode(...b.slice(8,12))==='WEBP';
}
// In-memory adapter; future persistence can consume explicit snapshots separately.
export class EngagementState {
    constructor(urls=globalThis.URL){this.urls=urls;this.version=0;this.plan=null;this.meals={};this.goals=[];this.daily={status:'unmarked',note:''};this.photoVersions={};}
    install(plan){this.dispose();this.plan=structuredClone(plan);this.goals=(plan.primary_goals??'').split(/\r?\n/).map(value=>value.trim()).filter(Boolean).map(text=>({text,status:'unmarked'}));this.daily={status:'unmarked',note:''};}
    meal(key){return this.meals[key]??(this.meals[key]={status:'not_yet',note:'',photo:null});}
    setMeal(key,field,value){if(!this.plan?.meal_days[0]?.meals[Number(key)])return;if(field==='status'&&MEAL_STATUSES.includes(value))this.meal(key).status=value;if(field==='note')this.meal(key).note=note(value);}
    setGoal(index,value){if(this.goals[index]&&GOAL_STATUSES.includes(value))this.goals[index].status=value;}
    setDaily(field,value){if(field==='status'&&DAILY_STATUSES.includes(value))this.daily.status=value;if(field==='note')this.daily.note=note(value);}
    async setPhoto(key,file){
        if(!this.plan?.meal_days[0]?.meals[Number(key)])return false;
        const version=this.version,request=(this.photoVersions[key]??0)+1;this.photoVersions[key]=request;
        let valid=false;try{valid=await validMealPhoto(file);}catch{}
        if(version!==this.version||request!==this.photoVersions[key])return null;
        if(!valid)return false;
        const photo={url:this.urls.createObjectURL(file),name:file.name};const old=this.meal(key).photo;if(old)this.urls.revokeObjectURL(old.url);this.meal(key).photo=photo;return true;
    }
    removePhoto(key){this.photoVersions[key]=(this.photoVersions[key]??0)+1;const meal=this.meal(key);if(meal.photo)this.urls.revokeObjectURL(meal.photo.url);meal.photo=null;}
    counts(){return {total:this.plan?.meal_days[0]?.meals.length??0,done:Object.values(this.meals).filter(meal=>meal.status!=='not_yet').length,onTrack:this.goals.filter(goal=>goal.status==='on_track').length};}
    dispose(){++this.version;Object.values(this.meals).forEach(meal=>{if(meal.photo)this.urls.revokeObjectURL(meal.photo.url);});this.meals={};this.goals=[];this.daily={status:'unmarked',note:''};this.photoVersions={};this.plan=null;}
}
let sequence=0;
export function createEngagement(root,$,{literacyModel=null,literacyLabels=null}={}) {
    const config=JSON.parse(root.dataset.engagementConfig),labels=config.labels,planLabels=config.planLabels;
    const state=new EngagementState(),doc=root.ownerDocument,q=selector=>root.querySelector(selector),id='engagement-'+(++sequence);
    let view='today',sourceKey=null,literacyEditor=null;const healthModel=literacyModel??new HealthLiteracyState({preferredLanguage:config.preferredLanguage??'fr',maxAnnotations:JSON.parse(q('[data-health-literacy-editor]').dataset.hlConfig).maxAnnotations,maxExplanation:JSON.parse(q('[data-health-literacy-editor]').dataset.hlConfig).maxExplanation});const healthPanel=q('[data-health-literacy-editor]');const healthLabels=literacyLabels??JSON.parse(healthPanel.dataset.hlConfig).labels;if(literacyModel)q('[data-engagement-literacy]').hidden=true;
    const el=(tag,text,cls)=>{const node=doc.createElement(tag);if(text!=null)node.textContent=String(text);if(cls)node.className=cls;return node;};
    const card=(type,title)=>{const block=el('article',null,'engagement-card');block.dataset.careType=type;if(title)block.append(el('h3',title));return block;};
    const button=(title,action)=>{const node=el('button',title,'btn btn-outline-primary');node.type='button';node.dataset.engagementAction=action;return node;};
    function field(parent,title,values,value,data){const control=el('select',null,'form-select');control.id=id+'-'+(++sequence);for(const [key,text] of Object.entries(values)){const option=el('option',text);option.value=key;control.append(option);}control.value=value;Object.assign(control.dataset,data);const label=el('label',title,'form-label');label.htmlFor=control.id;parent.append(label,control);return control;}
    function textarea(parent,title,value,data){const control=el('textarea',null,'form-control');control.id=id+'-'+(++sequence);control.maxLength=500;control.rows=3;control.value=value;Object.assign(control.dataset,data);const label=el('label',title,'form-label');label.htmlFor=control.id;const hint=el('small',labels.note_hint);hint.id=control.id+'-hint';control.setAttribute('aria-describedby',hint.id);parent.append(label,control,hint);}
    function photoArea(parent,key){const holder=el('div',null,'engagement-photo');holder.dataset.photoArea=key;const photo=state.meal(key).photo;
        if(photo){const img=el('img');img.src=photo.url;img.alt=labels.photo_alt;holder.append(img,el('p',photo.name));const remove=button(labels.remove_photo,'remove-photo');remove.dataset.meal=key;holder.append(remove);}
        const input=el('input',null,'form-control');input.type='file';input.accept='image/jpeg,image/png,image/webp';input.id=id+'-photo-'+key;input.dataset.engagementPhoto=key;
        const label=el('label',labels.photo,'form-label');label.htmlFor=input.id;const hint=el('small',labels.photo_hint);hint.id=input.id+'-hint';input.setAttribute('aria-describedby',hint.id);holder.append(label,input,hint);parent.append(holder);
    }
    function mealControls(parent,key){const block=el('section',null,'engagement-meal-checkin');field(block,labels.meal_status,labels.meal_statuses,state.meal(key).status,{engagementMeal:key});textarea(block,labels.meal_note,state.meal(key).note,{engagementMealNote:key});photoArea(block,key);parent.append(block);}
    function planView(parent,today){
        const presentation=el('article',null,'patient-plan');const header=el('header',null,'patient-plan-header'),heading=el('h2');heading.dataset.patientPlanHeading='';const name=el('p');name.dataset.patientPlanName='';header.append(heading,name);const body=el('div');body.dataset.patientPlanContent='';presentation.append(header,body);
        const plan=structuredClone(state.plan);if(today)plan.meal_days=plan.meal_days.slice(0,1);
        renderPatientPlan(presentation,plan,planLabels.patient_preview,planLabels,{model:healthModel,labels:healthLabels});
        // The first plan day is the explicit preview "today"; no calendar dates are inferred.
        const first=presentation.querySelector('.patient-plan-day');if(first)first.querySelectorAll('.patient-plan-meal').forEach((meal,index)=>mealControls(meal,String(index)));
        parent.append(presentation);
        if(!state.plan.meal_days[0]?.meals.length)parent.append(el('p',labels.no_meals));
    }
    function goals(parent){const block=card('goal',labels.goals);if(!state.goals.length)block.append(el('p',labels.no_goals));state.goals.forEach((goal,index)=>{const item=el('div',null,'engagement-goal');item.append(el('p',goal.text));field(item,labels.goal_status,labels.goal_statuses,goal.status,{engagementGoal:String(index)});block.append(item);});parent.append(block);}
    function daily(parent){const block=card('question',labels.daily);field(block,labels.daily_question,labels.daily_statuses,state.daily.status,{engagementDaily:'status'});textarea(block,labels.daily_note,state.daily.note,{engagementDaily:'note'});parent.append(block);}
    function followup(parent){const block=card('action',labels.next_steps);if(state.plan.follow_up)block.append(el('p',state.plan.follow_up));block.append(button(labels.book,'book'));parent.append(block);}
    function progress(parent){const block=card('question',labels.progress),counts=state.counts();block.append(el('p',labels.meal_count.replace(':done',counts.done).replace(':total',counts.total)),el('p',labels.goal_count.replace(':count',counts.onTrack)));parent.append(block);}
    function summary(){const content=q('[data-engagement-summary-content]');content.replaceChildren();content.append(el('h3',labels.since));progress(content);
        (state.plan.meal_days[0]?.meals??[]).forEach((meal,index)=>{const entry=state.meal(String(index)),block=card('meal',meal.title||planLabels.meal_types[meal.meal_type]);block.append(el('p',labels.meal_statuses[entry.status]),el('p',entry.note||labels.no_note));if(entry.photo){const img=el('img');img.src=entry.photo.url;img.alt=labels.photo_alt;img.className='engagement-summary-photo';block.append(img);}content.append(block);});
        state.goals.forEach(goal=>{const block=card('goal',goal.text);block.append(el('p',labels.goal_statuses[goal.status]));content.append(block);});const block=card('question',labels.daily);block.append(el('p',state.daily.status==='unmarked'?labels.no_checkin:labels.daily_statuses[state.daily.status]),el('p',state.daily.note||labels.no_note));content.append(block);if(state.plan.follow_up){const follow=card('action',labels.next_steps);follow.append(el('p',state.plan.follow_up));content.append(follow);}
    }
    function render(){if(!state.plan)return;q('[data-engagement-feedback]').textContent='';q('[data-engagement-heading]').textContent=labels.hello.replace(':name',state.plan.patient_name.split(' ')[0]);q('[data-engagement-day-notice]').textContent=labels.day_notice.replace(':day',state.plan.meal_days[0]?.day??1);root.querySelectorAll('[data-engagement-tab]').forEach(tab=>{tab.setAttribute('aria-pressed',String(tab.dataset.engagementTab===view));});const content=q('[data-engagement-content]');content.replaceChildren();if(view==='today'){planView(content,true);goals(content);daily(content);followup(content);}else if(view==='plan')planView(content,false);else{summary();const copy=q('[data-engagement-summary-content]').cloneNode(true);copy.removeAttribute('data-engagement-summary-content');content.append(copy);} }
    function showPatient(){q('[data-engagement-patient]').hidden=false;q('[data-engagement-summary]').hidden=true;q('[data-engagement-summary-toggle]').textContent=labels.practitioner_view;}
    $(root).on('click','[data-engagement-fixture-apply]',()=>{if(!config.fixtureEditing||!state.plan)return;state.plan.education_text=q('[data-engagement-fixture-text]').value;healthModel.sync(patientPlanSections(state.plan));literacyEditor?.sync();render();});
    $(root).on('click','[data-engagement-print]',()=>{if(view==='progress'){view='plan';render();}window.print();});
    $(root).on('click','[data-engagement-tab]',function(){view=this.dataset.engagementTab;render();const content=q('[data-engagement-content]');content.tabIndex=-1;content.scrollIntoView({block:'start'});content.focus({preventScroll:true});});
    $(root).on('change','[data-engagement-meal]',function(){state.setMeal(this.dataset.engagementMeal,'status',this.value);});
    $(root).on('input','[data-engagement-meal-note]',function(){state.setMeal(this.dataset.engagementMealNote,'note',this.value);});
    $(root).on('change','[data-engagement-goal]',function(){state.setGoal(Number(this.dataset.engagementGoal),this.value);});
    $(root).on('input change','[data-engagement-daily]',function(){state.setDaily(this.dataset.engagementDaily,this.value);});
    $(root).on('change','[data-engagement-photo]',async function(){const key=this.dataset.engagementPhoto,file=this.files?.[0];if(!file)return;const result=await state.setPhoto(key,file);if(result===null)return;if(!result){this.value='';q('[data-engagement-feedback]').textContent=labels.photo_error;return;}const old=root.querySelector('[data-photo-area="'+key+'"]');if(old){const holder=el('div');photoArea(holder,key);old.replaceWith(holder.firstElementChild);q('[data-engagement-feedback]').textContent='';}});
    $(root).on('click','[data-engagement-action]',function(){if(this.dataset.engagementAction==='book'){q('[data-engagement-feedback]').textContent=labels.booking_notice;return;}if(this.dataset.engagementAction==='remove-photo'){const key=this.dataset.meal;state.removePhoto(key);const old=this.closest('[data-photo-area]'),holder=el('div');photoArea(holder,key);old.replaceWith(holder.firstElementChild);}});
    $(root).on('click','[data-engagement-summary-toggle]',()=>{if(!state.plan)return;const showing=q('[data-engagement-summary]').hidden;if(showing){summary();q('[data-engagement-patient]').hidden=true;q('[data-engagement-summary]').hidden=false;q('[data-engagement-summary-toggle]').textContent=labels.patient_view;q('[data-engagement-summary-heading]').focus();}else{showPatient();render();q('[data-engagement-heading]').focus();}});
    const controller={load(plan,options={}){const safe=patientPlanData(plan,{patientName:config.patientName,preferredLanguage:healthModel.preferredLanguage,...options}),key=JSON.stringify(safe);if(key!==sourceKey){state.install(safe);sourceKey=key;view='today';}healthModel.sync(patientPlanSections(safe));literacyEditor?.sync();showPatient();render();},repaint(){render();},dispose(){literacyEditor?.dispose();state.dispose();sourceKey=null;q('[data-engagement-content]').replaceChildren();q('[data-engagement-summary-content]').replaceChildren();}};
    if(!literacyModel)literacyEditor=createHealthLiteracyEditor(healthPanel,$,{model:healthModel,getSource:()=>patientPlanSections(state.plan),onChange:()=>render(),sectionLabel:key=>patientSectionLabel(key,planLabels,healthLabels)});
    if(config.plan)controller.load(config.plan);return controller;
}
export function initEngagementPreviews($){document.querySelectorAll('[data-engagement-standalone] [data-engagement]').forEach(root=>{const controller=createEngagement(root,$);window.addEventListener('pagehide',()=>controller.dispose(),{once:true});});}
