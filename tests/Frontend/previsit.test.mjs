import {test} from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {selectHistoricalContext,historicalRequestKeys,HISTORY_KEYS} from '../../resources/js/previsit.js';
test('selection carries only explicit chosen sections and keeps source metadata independent',()=>{
 const data={measurements:[{value:'64 kg',source_type:'measurement',source_id:'fixture-weight'}],comments:[{value:'Lunch at work.'}],unknown:[{value:'never'}]};
 const selected=selectHistoricalContext(data,['measurements','unknown']);assert.deepEqual(Object.keys(selected),['measurements']);assert.equal(selected.measurements[0].source_id,'fixture-weight');selected.measurements[0].value='changed';assert.equal(data.measurements[0].value,'64 kg');assert.deepEqual(selectHistoricalContext(data,[]),{});
});
test('request transport carries only section keys; no source content enters URLs or browser storage',()=>{
 assert.equal(historicalRequestKeys({dataset:{}}),null);assert.deepEqual(historicalRequestKeys({dataset:{previsitActive:'true',previsitKeys:'["measurements","measurements","unknown"]'}}),['measurements']);
 assert.deepEqual(historicalRequestKeys({dataset:{previsitActive:'true',previsitKeys:'broken'}}),[]);assert.equal(HISTORY_KEYS.length,7);
 const js=readFileSync(new URL('../../resources/js/previsit.js',import.meta.url),'utf8'),scribe=readFileSync(new URL('../../resources/js/consultation-scribe.js',import.meta.url),'utf8');
 assert.doesNotMatch(js,/localStorage|sessionStorage|indexedDB|innerHTML|fetch\(/);assert.match(scribe,/body.append\('history_sections\[\]'/);assert.ok(scribe.includes("q('[data-live-transcript]').textContent=transcript"));assert.doesNotMatch(scribe,/transcript\s*\+=/);
});
