import test from 'node:test';
import assert from 'node:assert/strict';
import {saveClinicalDraft,clinicalPayload} from '../../resources/js/clinical-persistence.js';

test('explicit save transport posts one CSRF-protected request and retains source payload',async()=>{
 const payload={transcript:'Fictional transcript',documentation:null,review:null},before=structuredClone(payload),calls=[];
 const result=await saveClinicalDraft('/en/nutritionist/consultations/test/save',payload,{csrf:'csrf',fetcher:async(url,options)=>{calls.push({url,options});return {ok:true,json:async()=>({message:'saved'})};}});
 assert.equal(calls.length,1);assert.equal(calls[0].options.method,'POST');assert.equal(calls[0].options.headers['X-CSRF-TOKEN'],'csrf');assert.deepEqual(JSON.parse(calls[0].options.body),before);assert.deepEqual(payload,before);assert.equal(result.message,'saved');
});
test('save validation and network failures never retry or alter the working draft',async()=>{
 const payload={transcript:'Still available'},before=structuredClone(payload);let calls=0;
 await assert.rejects(saveClinicalDraft('/save',payload,{fetcher:async()=>{calls++;return {ok:false,status:422,json:async()=>({errors:{review:['Review required']}})};}}),/Review required/);
 assert.equal(calls,1);assert.deepEqual(payload,before);
 await assert.rejects(saveClinicalDraft('/save',payload,{fetcher:async()=>{calls++;throw new Error('offline');}}),/offline/);assert.equal(calls,2);assert.deepEqual(payload,before);
});
test('transcript-only save excludes hidden failed or unavailable documentation',()=>{
 const root={querySelector:selector=>selector==='[data-live-review]'?{hidden:true}:null};
 assert.deepEqual(clinicalPayload(root,'Fictional transcript'),{transcript:'Fictional transcript',documentation:null,review:null});
});
