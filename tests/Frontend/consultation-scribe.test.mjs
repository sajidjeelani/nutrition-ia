import {test} from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {ConsultationRecorder, recorderMime, microphoneError, scribeFileError} from '../../resources/js/consultation-scribe.js';
class Recorder {
 static isTypeSupported(type){return type==='audio/webm;codecs=opus';}
 constructor(stream,options){this.stream=stream;this.mimeType=options.mimeType;this.state='inactive';Recorder.last=this;}
 start(){this.state='recording';} pause(){this.state='paused';} resume(){this.state='recording';}
 stop(){this.state='inactive';this.ondataavailable?.({data:new Blob(['actual captured bytes'],{type:this.mimeType})});this.onstop?.();}
}
function harness(overrides={}){
 let allowed=true, now=0, requests=0, stopped=0;const states=[],errors=[],audio=[];
 const track={enabled:true,stop(){stopped++;},onended:null};
 const media={async getUserMedia(){requests++;return {getTracks:()=>[track]};}};
 const engine=new ConsultationRecorder({Recorder,media,consent:()=>allowed,now:()=>now,onState:s=>states.push(s),onAudio:(...args)=>audio.push(args),onError:e=>errors.push(e),maxBytes:1000,...overrides});
 return {engine,states,errors,audio,track,setConsent(v){allowed=v;},advance(v){now+=v;},requests:()=>requests,stopped:()=>stopped};
}
test('permission is requested only by explicit consented start; pause/resume/stop captures a supported blob once',async()=>{
 const h=harness();assert.equal(h.requests(),0);h.setConsent(false);await h.engine.start();assert.equal(h.requests(),0);
 h.setConsent(true);await h.engine.start();assert.equal(h.requests(),1);assert.equal(h.engine.state,'recording');
 h.advance(2100);h.engine.pause();assert.equal(h.engine.time(),2100);assert.equal(h.track.enabled,false);
 h.advance(9000);assert.equal(h.engine.time(),2100);h.engine.resume();assert.equal(h.track.enabled,true);h.advance(1900);
 h.engine.stop();h.engine.stop();assert.equal(h.audio.length,1);assert.equal(h.audio[0][0].type,'audio/webm;codecs=opus');assert.equal(h.audio[0][1],'webm');assert.equal(h.audio[0][2],true);assert.equal(h.engine.time(),4000);assert.ok(h.stopped()>0);
 assert.equal(await h.audio[0][0].text(),'actual captured bytes');
});
test('withdrawn consent mutes capture, blocks resume and prevents automatic analysis',async()=>{
 const h=harness();await h.engine.start();h.setConsent(false);h.engine.withdraw();assert.equal(h.engine.state,'paused');assert.equal(h.track.enabled,false);
 h.engine.resume();assert.equal(h.engine.state,'paused');h.engine.stop();assert.equal(h.audio[0][2],false);
});
test('incomplete acknowledgements before capture do not report a paused recording',()=>{
 const h=harness();h.setConsent(false);h.engine.withdraw();
 assert.equal(h.engine.state,'ready');assert.deepEqual(h.errors,[]);assert.equal(h.requests(),0);
});
test('pending permission resolution cannot record after consent withdrawal or page disposal',async()=>{
 let grant;let stopped=0;const h=harness({media:{getUserMedia:()=>new Promise(resolve=>{grant=resolve;})}});
 const pending=h.engine.start();h.setConsent(false);h.engine.withdraw();grant({getTracks:()=>[{stop(){stopped++;}}]});await pending;
 assert.equal(h.engine.recorder,null);assert.equal(stopped,1);assert.equal(h.audio.length,0);
});
test('permission denial, unavailable microphone, unsupported browsers, and native capture errors are safe',async()=>{
 const h=harness({media:{getUserMedia:async()=>{throw {name:'NotAllowedError'};}}});await h.engine.start();assert.equal(h.engine.state,'error');assert.deepEqual(h.errors,['denied']);
 assert.equal(microphoneError({name:'NotFoundError'}),'unavailable');assert.equal(recorderMime(null),null);
 const unsupported=harness({Recorder:null});await unsupported.engine.start();assert.equal(unsupported.engine.state,'unsupported');assert.equal(unsupported.requests(),0);
 const interrupted=harness();await interrupted.engine.start();interrupted.track.onended();assert.equal(interrupted.audio[0][2],false);assert.ok(interrupted.errors.includes('interrupted'));
});
test('disposal discards capture, size guards block oversized retry, mp4 uses m4a extension',async()=>{
 const h=harness();await h.engine.start();h.engine.dispose();assert.equal(h.audio.length,0);assert.equal(h.engine.chunks.length,0);
 const config={maxBytes:100,extensions:['wav','m4a','webm']};assert.equal(scribeFileError({name:'test.webm',size:101},config),'size');assert.equal(scribeFileError({name:'test.exe',size:10},config),'validation');assert.equal(scribeFileError(null,config),'empty');
 class Mp4 extends Recorder{static isTypeSupported(type){return type==='audio/mp4';}}
 const mp4=harness({Recorder:Mp4});await mp4.engine.start();mp4.engine.stop();assert.equal(mp4.audio[0][1],'m4a');
});
test('one submit path, manual retry, in-memory cleanup and human review contain no persistence or injected output',()=>{
 const source=readFileSync(new URL('../../resources/js/consultation-scribe.js',import.meta.url),'utf8');
 assert.doesNotMatch(source,/localStorage|sessionStorage|indexedDB|serviceWorker|innerHTML|sendBeacon|openrouter|gpt-/);
 assert.equal((source.match(/await fetch\(/g)||[]).length,2);assert.match(source,/if\(busy\) return/);assert.match(source,/URL.revokeObjectURL/);assert.match(source,/pagehide/);assert.match(source,/clearInterval/);assert.match(source,/clearTimeout/);
 assert.match(source,/if \(auto\) analyze/);assert.match(source,/data-scribe-retry/);assert.match(source,/data-scribe-reviewed/);assert.match(source,/data-scribe-flag/);
 const view=readFileSync(new URL('../../resources/views/components/consultations/workspace.blade.php',import.meta.url),'utf8');assert.doesNotMatch(view,/poc_compare|Model A|HTTP status|simulation|data-recorder /);assert.match(view,/data-live-review hidden/);
});

test('stored recorder server authorization denies capture before requesting microphone',async()=>{
 const h=harness({authorize:async()=>false});await h.engine.start();assert.equal(h.requests(),0);assert.equal(h.engine.state,'ready');assert.deepEqual(h.errors,['consent']);
});
test('server authorization is checked again before a fresh capture',async()=>{
 let allowed=true;const h=harness({authorize:async()=>allowed});await h.engine.start();assert.equal(h.requests(),1);h.engine.dispose();allowed=false;await h.engine.start();assert.equal(h.requests(),1);
});
