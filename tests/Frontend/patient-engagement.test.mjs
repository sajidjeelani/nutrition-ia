import {test} from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {EngagementState,validMealPhoto} from '../../resources/js/patient-engagement.js';
import {patientPlanData} from '../../resources/js/patient-plan-preview.js';
import {blankMeal} from '../../resources/js/nutrition-plan.js';
const plan=()=>patientPlanData({primary_goals:'Regular breakfast\nProtein at breakfast',practitioner_notes:'PRIVATE',uncertain_or_missing_information:'PRIVATE',meal_days:[{day:1,meals:[{...blankMeal(),title:'Breakfast'},{...blankMeal(),title:'Lunch'}]},{day:2,meals:[blankMeal()]}]},{patientName:'Léa Martin'});
const photo=(type='image/png',bytes=[137,80,78,71,13,10,26,10])=>{const blob=new Blob([new Uint8Array(bytes)],{type});blob.name='<meal>.png';return blob;};
const harness=()=>{let made=0;const revoked=[];const state=new EngagementState({createObjectURL:()=>`blob:local-${++made}`,revokeObjectURL:url=>revoked.push(url)});state.install(plan());return {state,revoked,made:()=>made};};
test('meal status, bounded plain text, goal and daily entries survive navigation without deriving success',()=>{
 const {state}=harness();state.setMeal('0','status','completed');state.setMeal('1','status','partial');state.setMeal('0','note','<b>Easy</b>');state.setGoal(0,'on_track');state.setGoal(1,'help');state.setDaily('status','okay');state.setDaily('note','Work was busy.');
 assert.deepEqual(state.counts(),{done:2,total:2,onTrack:1});assert.equal(state.meal('0').note,'<b>Easy</b>');assert.equal(state.daily.note,'Work was busy.');assert.equal(state.daily.status,'okay');assert.equal(state.goals[1].status,'help');
 state.setMeal('0','note','x'.repeat(600));state.setDaily('note','y'.repeat(600));assert.equal(state.meal('0').note.length,500);assert.equal(state.daily.note.length,500);
 state.setMeal('0','status','invalid');state.setGoal(0,'invalid');state.setDaily('status','invalid');assert.equal(state.meal('0').status,'completed');assert.equal(state.goals[0].status,'on_track');assert.equal(state.daily.status,'okay');
 state.setMeal('0','status','not_yet');assert.equal(state.counts().done,1);state.setMeal('99','status','completed');assert.equal(state.counts().done,1);
});
test('photo validation rejects mismatched MIME, spoofed content, empty and oversized files',async()=>{
 assert.equal(await validMealPhoto(photo()),true);assert.equal(await validMealPhoto(photo('image/jpeg',[255,216,255,1])),true);
 assert.equal(await validMealPhoto(photo('image/webp',[82,73,70,70,0,0,0,0,87,69,66,80])),true);
 assert.equal(await validMealPhoto(photo('image/svg+xml')),false);assert.equal(await validMealPhoto(photo('image/jpeg')),false);assert.equal(await validMealPhoto(new Blob([],{type:'image/png'})),false);
 assert.equal(await validMealPhoto({type:'image/png',size:5*1024*1024+1}),false);
});
test('photos stay local; replace/remove/dispose revoke object URLs; rejected replacement preserves previous image',async()=>{
 const {state,revoked,made}=harness();assert.equal(await state.setPhoto('0',photo()),true);assert.equal(state.meal('0').photo.name,'<meal>.png');assert.equal(made(),1);
 assert.equal(await state.setPhoto('0',photo('image/jpeg')),false);assert.equal(state.meal('0').photo.url,'blob:local-1');assert.deepEqual(revoked,[]);
 await state.setPhoto('0',photo());assert.deepEqual(revoked,['blob:local-1']);state.removePhoto('0');assert.deepEqual(revoked,['blob:local-1','blob:local-2']);assert.equal(state.meal('0').photo,null);
 await state.setPhoto('1',photo());state.dispose();assert.deepEqual(revoked,['blob:local-1','blob:local-2','blob:local-3']);assert.equal(state.plan,null);
});
test('a photo validation result cannot restore an image after removal or disposal',async()=>{
 const {state,made}=harness();let finish;const file={size:12,type:'image/png',slice:()=>({arrayBuffer:()=>new Promise(resolve=>finish=resolve)})};const pending=state.setPhoto('0',file);state.removePhoto('0');finish(new Uint8Array([137,80,78,71,13,10,26,10]).buffer);assert.equal(await pending,null);assert.equal(made(),0);
 let finish2;const pending2=state.setPhoto('0',{...file,slice:()=>({arrayBuffer:()=>new Promise(resolve=>finish2=resolve)})});state.dispose();finish2(new Uint8Array([137,80,78,71,13,10,26,10]).buffer);assert.equal(await pending2,null);assert.equal(made(),0);
});
test('new page/new plan reset entries; reloading the fixture never loads patient check-in data',()=>{
 const {state}=harness();state.setMeal('0','status','completed');state.setGoal(0,'on_track');state.setDaily('status','great');state.install(plan());assert.deepEqual(state.counts(),{done:0,total:2,onTrack:0});assert.equal(state.daily.status,'unmarked');assert.deepEqual(new EngagementState().meals,{});
});
test('shared UI uses safe text, local events, accessible navigation and factual practitioner summary without network or AI',()=>{
 const source=readFileSync(new URL('../../resources/js/patient-engagement.js',import.meta.url),'utf8'),component=readFileSync(new URL('../../resources/views/components/nutrition-plan/engagement.blade.php',import.meta.url),'utf8');
 assert.doesNotMatch(source,/fetch\(|ajax\(|localStorage|sessionStorage|indexedDB|innerHTML|sendBeacon|openrouter|gpt-/);assert.match(source,/textContent=String/);assert.match(source,/labels\.meal_statuses\[entry.status\]/);assert.match(source,/entry.note\|\|labels.no_note/);assert.match(source,/labels\.daily_statuses\[state.daily.status\]/);assert.match(source,/labels\.goal_statuses\[goal.status\]/);assert.match(source,/data-engagement-tab/);assert.match(source,/aria-pressed/);assert.match(source,/label.htmlFor/);assert.match(source,/img.alt=labels.photo_alt/);assert.match(source,/pagehide/);assert.match(source,/sourceKey/);assert.match(component,/data-engagement-summary/);
 const safe=plan();assert.equal(safe.shared_note,null);assert.equal('practitioner_notes' in safe,false);assert.equal('evidence' in safe.meal_days[0].meals[0],false);assert.equal('nutrition' in safe.meal_days[0].meals[0],false);
});
