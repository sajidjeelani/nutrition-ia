import {HealthLiteracyState,patientPlanSections,createHealthLiteracyEditor,patientSectionLabel} from './health-literacy.js';
import {createEngagement} from './patient-engagement.js';
import {patientPlanData, renderPatientPlan} from './patient-plan-preview.js';
const clone = value => structuredClone(value);
const emptyNutrition = () => Object.fromEntries(['calories_kcal','protein_g','carbohydrate_g','fat_g','fibre_g','source'].map(key=>[key,null]));
export function blankMeal() {
    return {meal_type:'breakfast',title:null,description:null,ingredients:[],portion_guidance:null,preparation_steps:[],nutrition:emptyNutrition(),notes:null,evidence:[]};
}
export function mealHasContent(meal) {
    return Boolean(meal?.title?.trim()) && (Boolean(meal?.description?.trim()) || meal?.ingredients?.length > 0);
}
export function confirmPlanReplacement(hasPlan, confirm, message) { return !hasPlan || confirm(message); }
export async function requestNutritionDraft(url,payload,{signal,csrf,fetcher=globalThis.fetch}) {
    const response=await fetcher(url,{method:'POST',signal,headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(payload)});
    const result=await response.json();
    if(!response.ok||result.generation_state!=='draft'||!result.plan||!Array.isArray(result.review_flags))throw new Error('generation');
    return result;
}
export function planCanApprove(plan, states, stale=false) {
    const meals=plan?.meal_days.flatMap(day=>day.meals)??[], reviews=states.flat();
    return !stale && meals.length>0 && meals.every(mealHasContent) && reviews.length===meals.length && reviews.every(state=>state.reviewed&&!state.needs_changes);
}
export class NutritionPlanState {
    constructor(maxMeals=6,maxIngredients=20){this.maxMeals=maxMeals;this.maxIngredients=maxIngredients;this.plan=null;this.states=[];}
    install(payload,days){
        const draft=clone(payload.plan), original=draft.meal_days;
        this.states=[];
        draft.meal_days=Array.from({length:days},(_,index)=>{
            const position=original.findIndex(day=>day.day===index+1), day=position<0?{day:index+1,meals:[]}:original[position];
            this.states[index]=day.meals.map((meal,m)=>{
                const reasons=payload.review_flags.find(flag=>flag.day_index===position&&flag.meal_index===m)?.reasons??[];
                return {reviewed:false,needs_changes:reasons.length>0,reasons:clone(reasons)};
            });return day;
        });
        this.plan=draft;
    }
    resetReview(day,meal){this.states[day][meal].reviewed=false;}
    editMeal(day,meal,field,value){this.plan.meal_days[day].meals[meal][field]=value;this.resetReview(day,meal);}
    addMeal(day,meal=blankMeal(),reasons=[]){
        if(this.plan.meal_days[day].meals.length>=this.maxMeals)return false;
        this.plan.meal_days[day].meals.push(clone(meal));this.states[day].push({reviewed:false,needs_changes:reasons.length>0,reasons:clone(reasons)});return true;
    }
    removeMeal(day,meal){this.plan.meal_days[day].meals.splice(meal,1);this.states[day].splice(meal,1);}
    duplicateMeal(day,meal){const copy=clone(this.plan.meal_days[day].meals[meal]);delete copy._id;copy.ingredients.forEach(i=>delete i._id);return this.addMeal(day,copy,this.states[day][meal].reasons);}
    replaceMeal(day,meal,payload){const reasons=payload.review_flags[0]?.reasons??[];const id=this.plan.meal_days[day].meals[meal]._id;this.plan.meal_days[day].meals[meal]=clone(payload.plan.meal);if(id)this.plan.meal_days[day].meals[meal]._id=id;this.states[day][meal]={reviewed:false,needs_changes:reasons.length>0,reasons:clone(reasons)};}
    reviewMeal(day,meal,reviewed,needsChanges){this.states[day][meal].needs_changes=needsChanges;this.states[day][meal].reviewed=reviewed&&!needsChanges;}
}

export function initNutritionPlan(root,$,{getSource,hasDraft,persistence=null}) {
    const panel=root.querySelector('[data-nutrition-plan]');if(!panel)return null;
    const config=JSON.parse(panel.dataset.planConfig), labels=config.labels, q=selector=>root.querySelector(selector);
    const model=new NutritionPlanState(config.maxMeals,config.maxIngredients);
    let busy=false,controller=null,revision=0,sourceKey=null,pendingKey=null,stale=false,sequence=0,errorShown=false,approved=false,patientVisibleNotes=false,engagementController=null,literacyController=null;const healthPanel=panel.querySelector("[data-plan-literacy] [data-health-literacy-editor]"),healthConfig=JSON.parse(healthPanel.dataset.hlConfig),healthModel=new HealthLiteracyState({maxAnnotations:healthConfig.maxAnnotations,maxExplanation:healthConfig.maxExplanation,preferredLanguage:healthConfig.locale});
    const options=()=>({days:Number(q('[data-plan-days]').value),detail:q('[data-plan-detail]').value,instructions:q('[data-plan-instructions]').value});
    const currentSource=()=>{const source=getSource();return source?{...source,...options()}:null;};
    const key=source=>JSON.stringify(source);
    const setView=view=>{
        root.dataset.workspaceMode=view;q('[data-plan-consultation]').hidden=['plan','documents'].includes(view);panel.hidden=view!=='plan';if(q('[data-clinical-documents]'))q('[data-clinical-documents]').hidden=view!=='documents';
        if(view!=='plan'){q('[data-patient-engagement-shell]').hidden=true;q('[data-patient-preview-shell]').hidden=true;q('[data-plan-editor]').hidden=!model.plan;}
        root.querySelectorAll('[data-workspace-view]').forEach(button=>{button.setAttribute('aria-selected',String(button.dataset.workspaceView===view));button.classList.toggle('is-active',button.dataset.workspaceView===view);button.tabIndex=button.dataset.workspaceView===view?0:-1;});
    };
    const hideApproval=()=>{approved=false;q('[data-plan-literacy]').hidden=true;literacyController?.sync();q('[data-patient-engagement-open]').hidden=true;q('[data-patient-engagement-shell]').hidden=true;q('[data-plan-approval]').hidden=true;q('[data-patient-preview-open]').hidden=true;q('[data-patient-preview-shell]').hidden=true;q('[data-plan-editor]').hidden=!model.plan;};
    const patientPreview=()=>{if(!approved||busy||stale||errorShown||!planCanApprove(model.plan,model.states))return;q('[data-patient-engagement-shell]').hidden=true;renderPatientPlan(q('[data-patient-plan]'),patientPlanData(model.plan,{patientName:panel.dataset.patientName,patientVisibleNotes,preferredLanguage:healthModel.preferredLanguage}),labels.patient_preview,labels,{model:healthModel,labels:healthConfig.labels});q('[data-plan-editor]').hidden=true;q('[data-patient-preview-shell]').hidden=false;q('[data-patient-plan-heading]').focus();};
    const error=message=>{errorShown=true;q('[data-plan-error]').textContent=message;q('[data-plan-error]').hidden=false;};
    function sourceChanged(){
        const source=currentSource();
        if(model.plan)stale=(!persistence&&!source)||sourceKey!==key(source);
        if(busy&&(!source||key(source)!==pendingKey)){++revision;controller?.abort();busy=false;q('[data-plan-status]').textContent='';error(labels.error);}
        q('[data-plan-entry]').hidden=!hasDraft();q('[data-plan-create]').disabled=!source||busy;
        q('[data-plan-review-required]').hidden=Boolean(source);
        q('[data-workspace-tabs]').hidden=false;
        if(stale||busy)hideApproval();
        q('[data-plan-stale]').hidden=!stale;
        refreshReview();
    }
    function refreshReview(){
        const states=model.states.flat(),done=states.filter(state=>state.reviewed&&!state.needs_changes).length;
        const reviewCount=q('[data-plan-review-count]');
        if(reviewCount)reviewCount.textContent=labels.review_count.replace(':done',done).replace(':total',states.length);
        const reviewAll=q('[data-plan-reviewed-all]');
        const completeMeals=model.plan?.meal_days.flatMap(day=>day.meals).every(mealHasContent)??false;
        if(reviewAll){reviewAll.checked=states.length>0&&done===states.length&&completeMeals;reviewAll.disabled=busy||!model.plan||states.length===0||!completeMeals;}
        q('[data-plan-editor]').disabled=busy;q('[data-plan-editor]').hidden=!model.plan||!q('[data-patient-preview-shell]').hidden||!q('[data-patient-engagement-shell]').hidden;
        q('[data-plan-regenerate]').disabled=busy||!model.plan||!currentSource();
        q('[data-plan-approve]').disabled=persistence?(busy||!model.plan):(busy||errorShown||!planCanApprove(model.plan,model.states,stale)||Boolean(panel.querySelector(':invalid')));
        q('[data-plan-empty]').hidden=states.length>0;
        panel.querySelectorAll('[data-plan-meal]').forEach(card=>{
            const state=model.states[Number(card.dataset.day)]?.[Number(card.dataset.meal)];if(!state)return;
            card.classList.toggle('is-reviewed',state.reviewed);card.classList.toggle('is-flagged',state.needs_changes);
            if(!persistence){card.querySelector('[data-meal-reviewed]').checked=state.reviewed;card.querySelector('[data-meal-needs-changes]').checked=state.needs_changes;}
            const meal=model.plan.meal_days[card.dataset.day].meals[card.dataset.meal],incomplete=!mealHasContent(meal);
            const badge=card.querySelector('[data-meal-state]');badge.textContent=incomplete?labels.incomplete_meal:state.needs_changes?labels.needs_changes:state.reviewed?labels.reviewed:labels.not_reviewed;
            badge.className='badge rounded-pill '+(incomplete||state.needs_changes?'text-bg-warning':state.reviewed?'text-bg-success':'text-bg-light');
            card.querySelector('[data-meal-duplicate]').disabled=busy||model.plan.meal_days[card.dataset.day].meals.length>=config.maxMeals;
            card.querySelector('[data-meal-regenerate]').disabled=busy||stale||!currentSource();
            card.querySelector('[data-ingredient-add]').disabled=busy||model.plan.meal_days[card.dataset.day].meals[card.dataset.meal].ingredients.length>=config.maxIngredients;
        });
        persistence?.onChange();
        panel.querySelectorAll('[data-plan-add]').forEach(button=>{button.disabled=busy||model.plan.meal_days[Number(button.dataset.day)].meals.length>=config.maxMeals;});
    }
    function associate(container,labelSelector,controlSelector,prefix){
        container.querySelectorAll(controlSelector).forEach(control=>{
            const field=control.dataset.mealField??control.dataset.ingredientField??control.dataset.planTop;
            control.id=prefix+'-'+field;
            container.querySelector(labelSelector+'="'+field+'"]')?.setAttribute('for',control.id);
        });
    }
    // IDs remain unique when the same ingredient or meal is duplicated locally.
    panel.querySelectorAll('[data-plan-top]').forEach(control=>{control.id=root.dataset.patient+'-plan-'+control.dataset.planTop;panel.querySelector('[data-plan-top-label="'+control.dataset.planTop+'"]').htmlFor=control.id;});
    const make=selector=>q(selector).content.firstElementChild.cloneNode(true);
    function renderIngredients(card,meal){
        const list=card.querySelector('[data-meal-ingredients]');list.replaceChildren();
        meal.ingredients.forEach((ingredient,index)=>{
            const row=make('[data-plan-ingredient-template]');row.dataset.ingredient=String(index);
            row.querySelectorAll('[data-ingredient-field]').forEach(control=>{control.value=ingredient[control.dataset.ingredientField]??'';});
            associate(row,'[data-ingredient-label','[data-ingredient-field]',root.dataset.patient+'-ingredient-'+(++sequence));list.append(row);
            if (persistence?.renderIngredient) {
                ingredient._id ??= crypto.randomUUID();
                persistence.renderIngredient(row, ingredient, () => {
                    model.resetReview(Number(card.dataset.day), Number(card.dataset.meal));
                    hideApproval();
                    refreshReview();
                });
            }
        });
    }
    function render(){
        if(!model.plan){refreshReview();return;}
        panel.querySelectorAll('[data-plan-top]').forEach(control=>{control.value=model.plan[control.dataset.planTop]??'';});
        const days=q('[data-plan-days-list]');days.replaceChildren();
        model.plan.meal_days.forEach((day,d)=>{
            const section=make('[data-plan-day-template]');section.querySelector('[data-plan-day-title]').textContent=labels.day.replace(':number',day.day);section.querySelector('[data-plan-add]').dataset.day=String(d);
            day.meals.forEach((meal,m)=>{
                const card=make('[data-plan-meal-template]');card.dataset.day=String(d);card.dataset.meal=String(m);
                card.querySelector('[data-meal-heading]').textContent=persistence?(labels.meal_types[meal.meal_type]||meal.meal_type):(meal.title||labels.meal_types[meal.meal_type]);
                card.querySelectorAll('[data-meal-field]').forEach(control=>{control.value=control.dataset.mealField==='preparation_steps'?meal.preparation_steps.join('\n'):meal[control.dataset.mealField]??'';});
                associate(card,'[data-meal-label','[data-meal-field]',root.dataset.patient+'-meal-'+(++sequence));
                renderIngredients(card,meal);
                const refs=card.querySelector('[data-meal-evidence]');
                (meal.evidence.length?meal.evidence.map(ref=>ref.quote):[labels.no_evidence]).forEach(quote=>{const item=document.createElement('li');item.textContent=quote;refs.append(item);});
                const warnings=card.querySelector('[data-meal-warnings]');
                model.states[d][m].reasons.forEach(reason=>{const item=document.createElement('li');item.textContent=labels.flags[reason]??labels.no_evidence;warnings.append(item);});
                section.querySelector('[data-plan-meals]').append(card);
            });days.append(section);
        });refreshReview();
    }
    async function generate(target=null){
        if(busy)return;const source=currentSource();if(!source){error(labels.validation);return;}
        if(!confirmPlanReplacement(Boolean(model.plan),message=>window.confirm(message),target?labels.regenerate_meal_confirm:labels.regenerate_confirm))return;
        const payload={...source};if(persistence)payload.plan_locale=persistence.locale();
        if(target){payload.current_meal=JSON.parse(JSON.stringify(model.plan.meal_days[target.day].meals[target.meal],(k,v)=>k==='_id'?undefined:v));payload.plan_constraints=Object.fromEntries(Object.keys(labels.fields).map(field=>[field,model.plan[field]]));}
        busy=true;errorShown=false;pendingKey=key(source);const version=++revision;controller=new AbortController();
        q('[data-plan-error]').hidden=true;hideApproval();q('[data-plan-status]').textContent=target?labels.regenerating_meal:labels.generating;
        q('[data-workspace-tabs]').hidden=false;setView('plan');sourceChanged();
        const timer=setTimeout(()=>controller.abort(),config.timeoutMs);
        try{
            const result=await requestNutritionDraft(target?panel.dataset.mealUrl:panel.dataset.generateUrl,payload,{signal:controller.signal,csrf:document.querySelector('meta[name="csrf-token"]').content});
            if(version!==revision)return;
            if(target){if(!result.plan.meal)throw new Error('generation');model.replaceMeal(target.day,target.meal,result);}
            else {if(!Array.isArray(result.plan.meal_days))throw new Error('generation');model.install(result,source.days);patientVisibleNotes=false;q('[data-patient-notes-visible]').checked=false;}
            sourceKey=pendingKey;stale=false;render();q('[data-plan-heading]').focus();
        }catch{if(version===revision)error(labels.error);}
        finally{clearTimeout(timer);if(version===revision){busy=false;q('[data-plan-status]').textContent='';sourceChanged();}}
    }
    const location=control=>{const card=control.closest('[data-plan-meal]');return {card,day:Number(card.dataset.day),meal:Number(card.dataset.meal)};};
    $(root).on('click','[data-plan-create], [data-plan-regenerate]',()=>generate());
    $(root).on('click','[data-workspace-view]',function(){setView(this.dataset.workspaceView);});
    root.querySelectorAll('[data-workspace-view]').forEach(button=>{button.id=root.dataset.patient+'-tab-'+button.dataset.workspaceView;const target=q(({plan:'[data-plan-view]',documents:'[data-clinical-documents]',transcript:'[data-live-transcript-panel]',documentation:'[data-live-review]',consultation:'[data-plan-consultation]'})[button.dataset.workspaceView]);if(!target.id)target.id=root.dataset.patient+'-view-'+button.dataset.workspaceView;button.setAttribute('aria-controls',target.id);target.setAttribute('role','tabpanel');target.setAttribute('aria-labelledby',button.id);});
    $(root).on('keydown','[data-workspace-view]',function(event){if(!['ArrowLeft','ArrowRight','Home','End'].includes(event.key))return;event.preventDefault();const buttons=[...root.querySelectorAll('[data-workspace-view]')],index=buttons.indexOf(this),next=event.key==='Home'?0:event.key==='End'?buttons.length-1:(index+(event.key==='ArrowRight'?1:-1)+buttons.length)%buttons.length;setView(buttons[next].dataset.workspaceView);buttons[next].focus();});
    $(root).on('click','[data-plan-back]',()=>setView('consultation'));
    $(root).on('input change','[data-plan-days], [data-plan-detail], [data-plan-instructions]',()=>{hideApproval();sourceChanged();});
    $(panel).on('input','[data-plan-top]',function(){if(busy)return;model.plan[this.dataset.planTop]=this.value||null;model.states.flat().forEach(state=>{state.reviewed=false;});hideApproval();refreshReview();});
    $(panel).on('input change','[data-meal-field]',function(){if(busy)return;const {card,day,meal}=location(this),field=this.dataset.mealField;model.editMeal(day,meal,field,field==='preparation_steps'?this.value.split('\n').filter(Boolean).slice(0,12):this.value||null);const updated=model.plan.meal_days[day].meals[meal];card.querySelector('[data-meal-heading]').textContent=persistence?(labels.meal_types[updated.meal_type]||updated.meal_type):(updated.title||labels.meal_types[updated.meal_type]);hideApproval();refreshReview();});
    $(panel).on('input change','[data-ingredient-field]',function(){if(busy)return;const {day,meal}=location(this),index=Number(this.closest('[data-ingredient]').dataset.ingredient),field=this.dataset.ingredientField;model.plan.meal_days[day].meals[meal].ingredients[index][field]=field==='amount'?(this.value===''?null:Number(this.value)):this.value||null;model.resetReview(day,meal);hideApproval();refreshReview();});
    $(panel).on('change','[data-meal-reviewed], [data-meal-needs-changes]',function(){const {card,day,meal}=location(this);model.reviewMeal(day,meal,card.querySelector('[data-meal-reviewed]').checked,card.querySelector('[data-meal-needs-changes]').checked);hideApproval();refreshReview();});
    $(panel).on('change','[data-plan-reviewed-all]',function(){
        model.states.forEach(day=>day.forEach(state=>{state.reviewed=this.checked;state.needs_changes=false;}));
        hideApproval();refreshReview();
    });
    $(panel).on('click','[data-plan-add]',function(){if(!busy&&model.addMeal(Number(this.dataset.day))){hideApproval();render();}});
    $(panel).on('click','[data-meal-remove], [data-meal-duplicate], [data-meal-regenerate]',function(){if(busy)return;const {day,meal}=location(this);if(this.matches('[data-meal-regenerate]')){generate({day,meal});return;}if(this.matches('[data-meal-remove]'))model.removeMeal(day,meal);else model.duplicateMeal(day,meal);hideApproval();render();});
    $(panel).on('click','[data-ingredient-add], [data-ingredient-remove]',function(){if(busy)return;const {card,day,meal}=location(this),item=model.plan.meal_days[day].meals[meal];if(this.matches('[data-ingredient-add]')){if(item.ingredients.length>=config.maxIngredients)return;item.ingredients.push({name:'',amount:null,unit:null});}else item.ingredients.splice(Number(this.closest('[data-ingredient]').dataset.ingredient),1);model.resetReview(day,meal);hideApproval();renderIngredients(card,item);refreshReview();});
    $(panel).on('click','[data-plan-approve]',()=>{refreshReview();if(!q('[data-plan-approve]').disabled){if(persistence){persistence.onApprove();return;}approved=true;q('[data-plan-literacy]').hidden=false;literacyController?.sync();q('[data-patient-engagement-open]').hidden=false;q('[data-plan-approval]').hidden=false;q('[data-patient-preview-open]').hidden=false;}});
    $(panel).on('change','[data-patient-notes-visible]',function(){patientVisibleNotes=this.checked;hideApproval();refreshReview();});
    $(panel).on('click','[data-patient-preview-open]',patientPreview);
    $(panel).on('click','[data-patient-engagement-open]',()=>{if(!approved||busy||stale||errorShown)return;engagementController??=createEngagement(q('[data-patient-engagement-shell] [data-engagement]'),$,{literacyModel:healthModel,literacyLabels:healthConfig.labels});engagementController.load(model.plan,{patientName:panel.dataset.patientName,patientVisibleNotes,preferredLanguage:healthModel.preferredLanguage});q('[data-patient-preview-shell]').hidden=true;q('[data-plan-editor]').hidden=true;q('[data-patient-engagement-shell]').hidden=false;q('[data-engagement-heading]').focus();});
    $(panel).on('click','[data-patient-preview-edit]',()=>{q('[data-patient-engagement-shell]').hidden=true;q('[data-patient-preview-shell]').hidden=true;q('[data-plan-editor]').hidden=false;q('[data-plan-heading]').focus();});
    $(panel).on('click','[data-patient-preview-print]',()=>{if(approved&&!busy&&!stale)window.print();});
    literacyController=createHealthLiteracyEditor(healthPanel,$,{model:healthModel,getSource:()=>model.plan?patientPlanSections(patientPlanData(model.plan,{patientName:panel.dataset.patientName,patientVisibleNotes,preferredLanguage:healthConfig.locale})):{},onChange:()=>{if(!q('[data-patient-preview-shell]').hidden)patientPreview();engagementController?.repaint();},sectionLabel:key=>patientSectionLabel(key,labels,healthConfig.labels)});
    return {
        sourceChanged,
        loadGenerated(payload) {
            q('[data-plan-days]').value = String(payload.days);
            model.install(payload, payload.days);
            sourceKey = key(currentSource());
            setView('plan');
            render();
            sourceChanged();
        },
        getSnapshot(){
            if(!model.plan)return null;
            if(persistence)model.plan.meal_days.forEach(day=>{day._id??=crypto.randomUUID();day.meals.forEach(meal=>{meal._id??=crypto.randomUUID();meal.ingredients.forEach(i=>i._id??=crypto.randomUUID());});});
            return clone({plan:model.plan,states:model.states,patient_visible_notes:patientVisibleNotes});
        },
        confirmReview(){
            model.states.forEach(day=>day.forEach(state=>{state.reviewed=true;state.needs_changes=false;}));
            refreshReview();
        },
        loadSnapshot(data){model.plan=clone(data.plan);model.states=clone(data.states);patientVisibleNotes=data.patient_visible_notes;q('[data-patient-notes-visible]').checked=patientVisibleNotes;q('[data-plan-days]').value=String(model.plan.meal_days.length);sourceKey=key(currentSource());stale=false;errorShown=false;setView('plan');render();sourceChanged();},
        getReviewedPlan(){if(!approved||busy||stale||!planCanApprove(model.plan,model.states))return null;const plan=Object.fromEntries(Object.entries(model.plan).filter(([key,value])=>key!=='meal_days'&&(value===null||typeof value==='string')));plan.meal_strategy=model.plan.meal_days.flatMap(day=>day.meals.map(meal=>[meal.title,meal.description,meal.portion_guidance,...meal.ingredients.map(item=>[item.name,item.amount,item.unit].filter(value=>value!==null).join(' ')),...meal.preparation_steps].filter(Boolean).join(' — '))).join('\n').slice(0,6000);return structuredClone(plan);},
        reset(){healthModel.reset();literacyController?.reset();engagementController?.dispose();++revision;controller?.abort();busy=false;model.plan=null;model.states=[];patientVisibleNotes=false;q('[data-patient-notes-visible]').checked=false;sourceKey=null;stale=false;errorShown=false;setView('consultation');hideApproval();q('[data-plan-error]').hidden=true;q('[data-plan-status]').textContent='';sourceChanged();},
        dispose(){literacyController?.dispose();engagementController?.dispose();++revision;controller?.abort();model.plan=null;model.states=[];},
    };
}
