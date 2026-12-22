import {test} from 'node:test';
import assert from 'node:assert/strict';
import {NutritionPlanState,blankMeal,mealHasContent,planCanApprove,confirmPlanReplacement,requestNutritionDraft} from '../../resources/js/nutrition-plan.js';
const draft=()=>({plan:{plan_title:'Test',meal_days:[{day:1,meals:[{...blankMeal(),title:'First',ingredients:[{name:'oats',amount:null,unit:null}]}]}]},review_flags:[],generation_state:'draft'});
test('empty meal shells cannot count as complete suggestions even if reviewed',()=>{
 const state=new NutritionPlanState();state.install(draft(),1);state.addMeal(0);state.reviewMeal(0,0,true,false);state.reviewMeal(0,1,true,false);
 assert.equal(mealHasContent(state.plan.meal_days[0].meals[1]),false);
 assert.equal(planCanApprove(state.plan,state.states),false);
 state.editMeal(0,1,'title','Dinner idea');state.editMeal(0,1,'description','An ordinary food option to review.');state.reviewMeal(0,1,true,false);
 assert.equal(planCanApprove(state.plan,state.states),true);
});
test('meal edits reset review; duplicate and remove are local independent operations with limits',()=>{
 const state=new NutritionPlanState(2);state.install(draft(),1);state.reviewMeal(0,0,true,false);assert.equal(planCanApprove(state.plan,state.states),true);
 state.editMeal(0,0,'title','Edited');assert.equal(planCanApprove(state.plan,state.states),false);
 assert.equal(state.duplicateMeal(0,0),true);state.plan.meal_days[0].meals[1].ingredients[0].name='changed';assert.equal(state.plan.meal_days[0].meals[0].ingredients[0].name,'oats');assert.equal(state.addMeal(0),false);
 state.removeMeal(0,1);assert.equal(state.plan.meal_days[0].meals.length,1);assert.equal(state.states[0].length,1);
});
test('restriction flags block review approval until practitioner resolves them; stale source blocks approval',()=>{
 const state=new NutritionPlanState(),payload=draft();payload.review_flags=[{day_index:0,meal_index:0,reasons:['restriction']}];state.install(payload,1);
 state.reviewMeal(0,0,true,true);assert.equal(planCanApprove(state.plan,state.states),false);
 state.reviewMeal(0,0,true,false);assert.equal(planCanApprove(state.plan,state.states),true);assert.equal(planCanApprove(state.plan,state.states,true),false);
 state.removeMeal(0,0);assert.equal(planCanApprove(state.plan,state.states),false);
});
test('single meal replacement preserves other meals, plan edits, source payload and review states',()=>{
 const state=new NutritionPlanState();state.install(draft(),3);state.addMeal(0,{...blankMeal(),title:'Second'});state.reviewMeal(0,1,true,false);state.plan.plan_title='Practitioner title';
 const old=structuredClone(state.plan.meal_days[0].meals[1]);state.replaceMeal(0,0,{plan:{meal:{...blankMeal(),title:'Replacement'}},review_flags:[]});
 assert.deepEqual(state.plan.meal_days[0].meals[1],old);assert.equal(state.states[0][1].reviewed,true);assert.equal(state.states[0][0].reviewed,false);assert.equal(state.plan.plan_title,'Practitioner title');assert.equal(state.plan.meal_days.length,3);
});
test('whole-plan replacement explicitly confirms when a draft exists and cancellation makes no request',async()=>{
 let confirms=0,calls=0;const confirm=()=>{confirms++;return false;};
 assert.equal(confirmPlanReplacement(false,confirm,'replace?'),true);assert.equal(confirms,0);
 if(confirmPlanReplacement(true,confirm,'replace?'))await requestNutritionDraft('/test',{}, {csrf:'test',fetcher:async()=>{calls++;}});
 assert.equal(confirms,1);assert.equal(calls,0);
});
test('one explicit request includes CSRF and reviewed source; failure never retries or mutates prior draft',async()=>{
 let calls=0;const state=new NutritionPlanState();state.install(draft(),1);const before=structuredClone(state.plan),input={reviewed_consultation:{fields:{nutrition_goals:'Reviewed edit'}},days:1};
 await assert.rejects(requestNutritionDraft('/test',input,{csrf:'test-token',fetcher:async(url,options)=>{calls++;assert.equal(url,'/test');assert.equal(options.headers['X-CSRF-TOKEN'],'test-token');assert.equal(JSON.parse(options.body).reviewed_consultation.fields.nutrition_goals,'Reviewed edit');return {ok:false,json:async()=>({generation_state:'error'})};}}));
 assert.equal(calls,1);assert.deepEqual(state.plan,before);
 const result=await requestNutritionDraft('/test',input,{csrf:'test-token',fetcher:async()=>({ok:true,json:async()=>draft()})});assert.equal(result.generation_state,'draft');
});
test('unsupported values start blank, nutrition numbers remain null and unpopulated days do not invent meals',()=>{
 const state=new NutritionPlanState();state.install({plan:{plan_title:null,meal_days:[]},review_flags:[]},7);assert.equal(state.plan.meal_days.length,7);assert.ok(state.plan.meal_days.every(day=>day.meals.length===0));
 state.addMeal(0);assert.ok(Object.values(state.plan.meal_days[0].meals[0].nutrition).every(value=>value===null));assert.equal(state.plan.meal_days[0].meals[0].portion_guidance,null);
});

for(const kind of ['plan','meal'])test(`${kind} regeneration: cancel zero calls; confirm one call; prior draft visible while pending and preserved on failure`,async()=>{
 const state=new NutritionPlanState();state.install(draft(),1);state.addMeal(0,{...blankMeal(),title:'Untouched'});state.editMeal(0,0,'title','Edited meal');
 const before=structuredClone(state.plan);let calls=0,finish;
 const input={reviewed_consultation:{fields:{nutrition_goals:'Reviewed edit'}},plan_constraints:{plan_title:state.plan.plan_title},current_meal:structuredClone(state.plan.meal_days[0].meals[0])};
 const fetcher=async(url,options)=>{calls++;assert.deepEqual(JSON.parse(options.body),input);return new Promise(resolve=>{finish=resolve;});};
 if(confirmPlanReplacement(true,()=>false,'Confirm?'))await requestNutritionDraft('/'+kind,input,{csrf:'test',fetcher});assert.equal(calls,0);
 let pending;if(confirmPlanReplacement(true,()=>true,'Confirm?'))pending=requestNutritionDraft('/'+kind,input,{csrf:'test',fetcher});
 assert.equal(calls,1);assert.deepEqual(state.plan,before);finish({ok:false,json:async()=>({generation_state:'error'})});await assert.rejects(pending);assert.equal(calls,1);assert.deepEqual(state.plan,before);
});

test('stored meal edits keep identity while duplication creates independent identities',()=>{
 const state=new NutritionPlanState();state.install(draft(),1);const meal=state.plan.meal_days[0].meals[0];meal._id='existing-meal';meal.ingredients[0]._id='existing-ingredient';
 state.editMeal(0,0,'title','Edited');assert.equal(meal._id,'existing-meal');
 state.duplicateMeal(0,0);assert.equal(state.plan.meal_days[0].meals[1]._id,undefined);assert.equal(state.plan.meal_days[0].meals[1].ingredients[0]._id,undefined);
 state.replaceMeal(0,0,{plan:{meal:blankMeal()},review_flags:[]});assert.equal(state.plan.meal_days[0].meals[0]._id,'existing-meal');assert.equal(state.states[0][0].reviewed,false);
});
