import {test} from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {patientPlanData,renderPatientPlan} from '../../resources/js/patient-plan-preview.js';
import {blankMeal} from '../../resources/js/nutrition-plan.js';
const plan=()=>({plan_title:'Breakfast plan',plan_summary:'A simple routine.',primary_goals:'Breakfast daily',follow_up:'Bring your diary.',practitioner_notes:'INTERNAL SOAP ADIME PES',uncertain_or_missing_information:'PRIVATE',provider:'PRIVATE',meal_days:[{day:1,meals:[{...blankMeal(),title:'Oats',ingredients:[{name:'Oats',amount:null,unit:null}],preparation_steps:['Mix and serve.'],evidence:[{source:'PRIVATE',quote:'PRIVATE'}]}]}]});
// Minimal text-only DOM for exercising the actual renderer without a browser package.
class Node{constructor(tag){this.tag=tag;this.children=[];this.textContent='';}append(...nodes){this.children.push(...nodes);}replaceChildren(...nodes){this.children=nodes;}get text(){return [this.textContent,...this.children.map(child=>child.text)].join(' ');}}
function render(data){const nodes=Object.fromEntries(['heading','name','content'].map(key=>[key,new Node('div')]));const root={ownerDocument:{createElement:tag=>new Node(tag)},querySelector:selector=>nodes[selector.match(/plan-(heading|name|content)/)[1]]};const labels={title:'Nutrition Plan',goals:'Your goals',meals:'Your meals',ingredients:'Ingredients',preparation:'Preparation',next_steps:'Next steps'};renderPatientPlan(root,data,labels,{day:'Day :number',meal_types:{breakfast:'Breakfast'},units:{g:'g'}});return Object.values(nodes).map(node=>node.text).join(' ');}
test('patient renderer includes approved content and omits internal fields, evidence and null nutrition',()=>{
 const data=patientPlanData(plan(),{patientName:'Fictional Léa Martin'}),text=render(data);
 for(const value of ['Breakfast plan','Breakfast daily','Fictional Léa Martin','Oats','Mix and serve.','Bring your diary.'])assert.ok(text.includes(value));
 assert.doesNotMatch(text,/INTERNAL|SOAP|ADIME|PES|PRIVATE|kcal|protein|unknown|evidence/);
 assert.equal('nutrition' in data.meal_days[0].meals[0],false);assert.equal('evidence' in data.meal_days[0].meals[0],false);
});
test('practitioner notes require explicit boolean visibility; presentation is an independent snapshot',()=>{
 const source=plan();assert.equal(patientPlanData(source).shared_note,null);assert.equal(patientPlanData(source,{patientVisibleNotes:'true'}).shared_note,null);
 assert.ok(render(patientPlanData(source,{patientVisibleNotes:true})).includes('INTERNAL SOAP ADIME PES'));
 const data=patientPlanData(source);data.meal_days[0].meals[0].ingredients[0].name='Changed';assert.equal(source.meal_days[0].meals[0].ingredients[0].name,'Oats');
 source.meal_days[0].meals[0].title='Latest edit';assert.ok(render(patientPlanData(source)).includes('Latest edit'));
});
test('renderer treats markup and long names as plain text and does not invent missing goals or follow-up',()=>{
 const source=plan();source.primary_goals=null;source.follow_up=null;source.meal_days[0].meals[0].title='<img src=x onerror=alert(1)>';
 const text=render(patientPlanData(source));assert.ok(text.includes('<img src=x onerror=alert(1)>'));assert.doesNotMatch(text,/Your goals|Next steps/);
});
test('preview is approval gated, invalidated on edits, print ready and has no storage or delivery',()=>{
 const js=readFileSync(new URL('../../resources/js/nutrition-plan.js',import.meta.url),'utf8'),component=readFileSync(new URL('../../resources/views/components/nutrition-plan/patient-preview.blade.php',import.meta.url),'utf8'),css=readFileSync(new URL('../../resources/css/consultations.css',import.meta.url),'utf8');
 assert.match(js,/if\(!approved\|\|busy\|\|stale/);assert.match(js,/hideApproval=\(\)=>\{approved=false/);assert.match(js,/window.print\(\)/);assert.match(component,/data-patient-plan-content/);assert.match(css,/@page\{size:A4/);assert.match(css,/break-inside:avoid/);
 assert.doesNotMatch(js,/localStorage|sessionStorage|indexedDB|sendBeacon/);assert.doesNotMatch(component,/data-meal-reviewed|data-meal-evidence|data-meal-regenerate/);
});
