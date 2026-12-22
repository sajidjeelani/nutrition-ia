import {test} from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {fileError, reportData, patientFields} from '../../resources/js/voice-note.js';
test('audio guard rejects empty, large and unsupported files',()=>{
 assert.equal(fileError(null,100,['wav']),'upload');
 assert.equal(fileError({name:'test.wav',size:101},100,['wav']),'size');
 assert.equal(fileError({name:'test.exe',size:20},100,['wav']),'format');
 assert.equal(fileError({name:'test.WAV',size:20},100,['wav']),null);
});
test('report preserves actual transcript and all seven values, with nulls left blank',()=>{
 const fields=Object.fromEntries(patientFields.map(k=>[k,null]));
 fields.first_name='Alex';fields.chief_complaint='Patient words';
 const report=reportData({transcript:' Actual statement. ',fields});
 assert.equal(report.transcript,' Actual statement. '); assert.equal(report.fields.chief_complaint,'Patient words');assert.equal(report.fields.age,null);assert.equal(report.missing,true);
 assert.throws(()=>reportData({fields}));assert.throws(()=>reportData({transcript:'text',fields:{}}));
 assert.throws(()=>reportData({transcript:'text',fields:{...fields,age:'35'}}));
});
test('UI uses safe text, local editable values, full reset and bounded waiting',()=>{
 const js=readFileSync(new URL('../../resources/js/voice-note.js',import.meta.url),'utf8');
 assert.doesNotMatch(js,/innerHTML|localStorage|sessionStorage|setInterval|Camille|John Smith|openrouter|OpenAI/);
 assert.match(js,/form.reset\(\)/);assert.match(js,/selected = null/);assert.match(js,/data-transcript.*textContent = ''/);
 assert.match(js,/clearTimeout\(timer\)/);assert.match(js,/new AbortController/);assert.match(js,/finally/);
 const view=readFileSync(new URL('../../resources/views/poc/voice-patient-extraction.blade.php',import.meta.url),'utf8');
 assert.doesNotMatch(view,/readonly|data-comparison|data-metric|poc_compare/);assert.match(view,/data-report hidden/);
 assert.match(view,/data-field=/);assert.match(view,/@csrf/);
});
