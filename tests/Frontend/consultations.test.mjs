import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { filterConsultations, transcriptMatches, reviewCompletion } from '../../resources/js/consultations.js';

const records = [
    { name: 'Léa Martin', status:'awaiting', type:'followup', date:'2026-10-28' },
    { name: 'Léa Martin', status:'approved', type:'initial', date:'2026-09-02' },
    { name: 'Nora Petit', status:'draft', type:'followup', date:'2026-10-22' },
];
test('consultation filters combine patient, status, type and inclusive dates', () => {
    assert.equal(filterConsultations(records,{query:'martin lea',status:'awaiting',type:'followup',from:'2026-10-28',to:'2026-10-28'}).total,1);
    assert.equal(filterConsultations(records,{query:'lea',status:'draft'}).total,0);
    assert.equal(filterConsultations(records,{from:'2026-11-01',to:'2026-09-01'}).total,0);
});
test('consultation pagination clamps pages, sorts newest first and leaves fixtures unchanged', () => {
    const before = JSON.stringify(records);
    assert.equal(filterConsultations(records,{page:99,pageSize:2}).page,2);
    assert.equal(filterConsultations(records,{pageSize:2}).items[0].date,'2026-10-28');
    assert.equal(filterConsultations(records,{query:'none'}).pages,1);
    assert.equal(JSON.stringify(records), before);
});
test('transcript matching handles accents, literal punctuation and edits', () => {
    assert.equal(transcriptMatches('Préférences : repas simples','preferences'),true);
    assert.equal(transcriptMatches('Use <script> as plain text','<script>'),true);
    assert.equal(transcriptMatches('Nouveau texte','ancien'),false);
});
test('approval requires every section reviewed, no flags and no blank text', () => {
    const sections = Array.from({length:4},()=>({reviewed:true,flagged:false,text:'Fictional note'}));
    assert.deepEqual(reviewCompletion(sections),{done:4,total:4,canApprove:true});
    sections[0].flagged=true; assert.equal(reviewCompletion(sections).canApprove,false);
    sections[0].flagged=false; sections[1].text='   '; assert.equal(reviewCompletion(sections).done,3);
    sections[1].text='Edited'; sections[1].reviewed=false; assert.equal(reviewCompletion(sections).canApprove,false);
    assert.equal(reviewCompletion([]).canApprove,false);
});
test('consultation shell delegates live capture and retains no browser persistence', () => {
    const source = readFileSync(new URL('../../resources/js/consultations.js', import.meta.url),'utf8');
    assert.doesNotMatch(source, /getUserMedia|MediaRecorder|AudioContext|fetch\s*\(|XMLHttpRequest|\$\.ajax|localStorage|sessionStorage|indexedDB|sendBeacon/);
    assert.match(source,/event\.preventDefault\(\)/); assert.match(source,/initConsultationScribes/);
});
