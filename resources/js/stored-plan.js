import {initNutritionPlan,blankMeal} from './nutrition-plan.js';
import {patientPlanData,renderPatientPlan} from './patient-plan-preview.js';
import {planFoodMatches} from './plan-food-matches.js';
export function initStoredPlans($,bootstrap){
 document.querySelectorAll('[data-stored-plan]').forEach(root=>{
  const cfg=JSON.parse(root.dataset.storedPlan),initial=cfg.initial;let editor=null,saved=null,busy=false;
  const expand=field=>{field.style.height='auto';field.style.height=(field.scrollHeight+2)+'px';};
  const expandAll=()=>root.querySelectorAll('.nutrition-plan-overview textarea, .nutrition-meal-card textarea').forEach(expand);
  root.addEventListener('input',event=>{if(event.target.matches('.nutrition-plan-overview textarea, .nutrition-meal-card textarea'))expand(event.target);});
  new MutationObserver(()=>requestAnimationFrame(expandAll)).observe(root.querySelector('[data-plan-days-list]'),{childList:true});
  const foodMatches=planFoodMatches(root,$);
  root.querySelector('[data-stored-locale]').addEventListener('change',event=>{initial.locale=event.target.value;editor.sourceChanged();});
  const message=root.querySelector('[data-stored-status]'),save=root.querySelector('[data-stored-save]');
  const approvalDialog=root.querySelector('[data-stored-approve-modal]');
  const approvalError=approvalDialog.querySelector('[data-stored-approve-error]');
  const approvalButton=approvalDialog.querySelector('[data-stored-confirm-approve]');
  const csrf=document.querySelector('meta[name="csrf-token"]').content;
  const payload=()=>{const data=editor?.getSnapshot();if(!data)return null;const goals=(data.plan.primary_goals??'').split(/\r?\n/).map(s=>s.trim()).filter(Boolean);initial.goal_ids.length=goals.length;for(let i=0;i<goals.length;i++)initial.goal_ids[i]??=crypto.randomUUID();return {...data,public_id:initial.public_id,version:initial.version,locale:initial.locale,goal_ids:initial.goal_ids,matches:foodMatches.matches(data.plan)};};
  const signature=()=>JSON.stringify(payload());
  editor=initNutritionPlan(root,$,{getSource:()=>cfg.source,hasDraft:()=>true,persistence:{
   onChange:()=>{const data=payload();save.disabled=busy||!data;if(editor)message.textContent=JSON.stringify(data)===saved?cfg.labels.saved:cfg.labels.unsaved;if(data)foodMatches.refresh(data,JSON.stringify(data)===saved);},
   renderIngredient:foodMatches.render,
   locale:()=>initial.locale,
   onApprove:()=>{approvalError.hidden=true;bootstrap.Modal.getOrCreateInstance(approvalDialog).show();}
  }});
  if(initial.plan){editor.loadSnapshot(initial);saved=signature();}
  if(root.dataset.generatedPlan){
   editor.loadGenerated(JSON.parse(root.dataset.generatedPlan));
  }
  requestAnimationFrame(expandAll);
  editor.sourceChanged();
  root.querySelector('[data-stored-example]')?.addEventListener('click',()=>{
   const plan=Object.fromEntries(Object.keys(cfg.fields).map(k=>[k,null])),meal=blankMeal(),f=cfg.fixtures[initial.locale];
   Object.assign(plan,{plan_title:f.title,plan_summary:f.summary,primary_goals:f.goals,follow_up:f.follow_up});
   Object.assign(meal,{title:f.breakfast,description:f.description,ingredients:[{name:f.oats,amount:40,unit:'g'},{name:f.yogurt,amount:125,unit:'g'}],preparation_steps:f.preparation.split('\n')});plan.meal_days=[{day:1,meals:[meal]}];
   editor.loadSnapshot({plan,states:[[{reviewed:false,needs_changes:false,reasons:[]}]],patient_visible_notes:false});root.querySelector('[data-stored-example]').hidden=true;
  });
  async function persistDraft(){
   const data=payload();if(!data)throw new Error(cfg.labels.invalid);
   if(root.querySelector('[data-nutrition-plan] :invalid'))throw new Error(cfg.labels.invalid);
   if(initial.version>0&&JSON.stringify(data)===saved)return {snapshot:{version:initial.version},url:cfg.approveUrl};
   busy=true;save.disabled=true;message.textContent=cfg.labels.saving;
   try{
    const response=await fetch(cfg.saveUrl,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(data)});
    const result=await response.json();
    if(!response.ok)throw new Error(Object.values(result.errors??{}).flat()[0]||result.message||cfg.labels.error);
    initial.version=result.snapshot.version;
    initial.public_id=result.snapshot.public_id;
    initial.goal_ids=result.snapshot.goal_ids;
    saved=signature();
    return result;
   }finally{busy=false;editor.sourceChanged();}
  }
  save.addEventListener('click',async()=>{
   if(busy)return;
   try{const result=await persistDraft();window.location.assign(result.url);}
   catch(error){message.textContent=error.message||cfg.labels.error;save.disabled=false;}
  });
  approvalButton.addEventListener('click',async()=>{
   if(busy)return;
   approvalError.hidden=true;
   approvalButton.disabled=true;
   approvalButton.textContent=cfg.labels.approving;
   editor.confirmReview();
   try{
    const savedPlan=await persistDraft();
    busy=true;
    editor.sourceChanged();
    const response=await fetch(cfg.approveUrl,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({version:savedPlan.snapshot.version,confirmed:1})});
    const result=await response.json();
    if(!response.ok)throw new Error(Object.values(result.errors??{}).flat()[0]||result.message||cfg.labels.approve_failed);
    window.location.assign(result.url);
   }catch(error){
    busy=false;
    editor.sourceChanged();
    approvalError.textContent=error.message||cfg.labels.approve_failed;
    approvalError.hidden=false;
    approvalButton.disabled=false;
    approvalButton.textContent=cfg.labels.approve_confirm;
   }
  });
 });
 document.querySelectorAll('[data-stored-patient-plan]').forEach(root=>{const cfg=JSON.parse(root.dataset.storedPatientPlan);renderPatientPlan(root,patientPlanData(cfg.plan,{patientName:cfg.patientName,patientVisibleNotes:cfg.share,preferredLanguage:cfg.locale}),cfg.labels.patient_preview,cfg.labels,cfg.annotations?.length?{model:{sections:cfg.sections,accepted:()=>cfg.annotations},labels:cfg.healthLabels}:null);});
}
