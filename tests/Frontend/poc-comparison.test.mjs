import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { fieldAgreement, comparisonStageStates, detectionSummary, analysisEvents } from '../../resources/js/poc-voice-patient.js';
test('comparison reports exact field agreement without treating missing or failed extractions as accurate',()=>{
 const record=value=>({fields:{height_cm:value}});
 assert.equal(fieldAgreement(record(168),record(168),'height_cm'),'match');
 assert.equal(fieldAgreement(record(168),record(178),'height_cm'),'different');
 assert.equal(fieldAgreement(record(null),record(null),'height_cm'),'both_missing');
 assert.equal(fieldAgreement(record(null),record(168),'height_cm'),'different');
 assert.equal(fieldAgreement({fields:null},record(168),'height_cm'),'unavailable');
});
test('comparison rendering stays independent, preserves raw text, and submits the selected engine once',()=>{
 const js=readFileSync(new URL('../../resources/js/poc-voice-patient.js',import.meta.url),'utf8');
 assert.match(js,/body.append\('engine'/);assert.match(js,/event.type==='comparison_error'/);
 assert.match(js,/comparison_transcript/);assert.match(js,/textContent=event.text/);
 assert.match(js,/if\(busy\)return/);assert.doesNotMatch(js,/innerHTML|localStorage|sessionStorage|setInterval/);
 assert.match(js,/value=result.fields\[key\]/);assert.match(js,/comparisonTable\(event.results\)/);
 const css=readFileSync(new URL('../../resources/css/poc-voice-patient.css',import.meta.url),'utf8');
 assert.match(css,/voice-comparison-columns \{ grid-template-columns:minmax\(0,1fr\)/);
});

test('failed comparisons never mark transcription and extraction as successfully completed',()=>{
 const failed={transcript:null,fields:null},transcribed={transcript:'text',fields:null},complete={transcript:'text',fields:{age:32}};
 assert.deepEqual(comparisonStageStates({a:failed,b:failed}),{received:'completed',transcribing:'failed',extracting:'not_run',preparing:'completed'});
 assert.deepEqual(comparisonStageStates({a:failed,b:complete}),{received:'completed',transcribing:'partial',extracting:'partial',preparing:'completed'});
 assert.equal(comparisonStageStates({a:transcribed,b:transcribed}).extracting,'failed');
 assert.equal(comparisonStageStates({a:complete,b:complete}).extracting,'completed');
});

test('client summary counts detected fields without scoring accuracy or selecting a winner',()=>{
 const fields=['first_name','last_name','age','height_cm','weight_kg'];
 const complete={fields:{first_name:'Jordan',last_name:'Example',age:41,height_cm:175,weight_kg:72,warnings:[]},error:null};
 assert.deepEqual(detectionSummary({a:complete,b:complete},fields),{counts:{a:5,b:5},tested:2,successful:2,needsReview:false});
 const different={fields:{...complete.fields,height_cm:180},error:null};assert.equal(detectionSummary({a:complete,b:different},fields).needsReview,true);
 const missing={fields:{...complete.fields,first_name:null,last_name:null},error:null};const summary=detectionSummary({a:missing,b:complete},fields);assert.equal(summary.counts.a,3);assert.equal(summary.needsReview,true);
 assert.equal(detectionSummary({a:{fields:null,error:'failed'},b:{fields:null,error:'failed'}},fields).successful,0);
});
test('ordinary JSON results must be complete before any results are rendered',()=>{
 const payload={events:[{type:'comparison_complete',results:{a:{transcript:null,fields:null},b:{transcript:'text',fields:{age:41}}}}]};
 assert.equal(analysisEvents(payload),payload.events);
 assert.throws(()=>analysisEvents({events:[{type:'stage'}]}));assert.throws(()=>analysisEvents({events:null}));assert.throws(()=>analysisEvents({events:[{type:'comparison_complete',results:[]}]}));
 assert.equal(analysisEvents({events:[{type:'error',message:'safe error'}]}).length,1);
 const js=readFileSync(new URL('../../resources/js/poc-voice-patient.js',import.meta.url),'utf8');assert.match(js,/body.append\('response_mode','json'\)/);assert.match(js,/AbortController/);assert.match(js,/clearTimeout\(timeout\)/);assert.doesNotMatch(js,/Camille|Martin|3373|3265/);
});
