import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { audioFileError, consumeEvents } from '../../resources/js/poc-voice-patient.js';
const extensions=['wav','mp3','m4a','webm'];
test('audio selection validates empty, oversize and extension with uppercase support',()=>{
 assert.equal(audioFileError(null,1024,extensions),'upload');
 assert.equal(audioFileError({name:'test.wav',size:0},1024,extensions),'upload');
 assert.equal(audioFileError({name:'test.wav',size:1025},1024,extensions),'size');
 assert.equal(audioFileError({name:'test.exe',size:20},1024,extensions),'format');
 assert.equal(audioFileError({name:'test.WAV',size:20},1024,extensions),null);
});
test('stream decoding retains UTF8 text across chunks and all stage events',async()=>{
 const encoder=new TextEncoder();const bytes=encoder.encode('{"type":"stage","stage":"transcribing"}\n{"type":"transcript","text":"Léa, 1 mètre 68"}\n{"type":"result"}');
 const stream=new ReadableStream({start(controller){for(let i=0;i<bytes.length;i+=3)controller.enqueue(bytes.slice(i,i+3));controller.close();}});
 const events=[];await consumeEvents(stream,event=>events.push(event));
 assert.deepEqual(events.map(e=>e.type),['stage','transcript','result']);assert.equal(events[1].text,'Léa, 1 mètre 68');
});
test('malformed streams and processing failures reject without claiming completion',async()=>{
 const encoder=new TextEncoder();const stream=new ReadableStream({start(c){c.enqueue(encoder.encode('not json\n'));c.close();}});
 await assert.rejects(consumeEvents(stream,()=>{}));
});
test('POC renders untrusted content as text, uses CSRF and has no client persistence or fake progress',()=>{
 const source=readFileSync(new URL('../../resources/js/poc-voice-patient.js',import.meta.url),'utf8');
 assert.doesNotMatch(source,/innerHTML|localStorage|sessionStorage|setInterval/);
 assert.match(source,/body.append\('_token'/);assert.match(source,/event.preventDefault\(\)/);
 assert.match(source,/fields\[field\]/);assert.match(source,/value\?\?''/);
 const view=readFileSync(new URL('../../resources/views/poc/voice-lab.blade.php',import.meta.url),'utf8');
 assert.match(view,/@csrf/);assert.match(view,/novalidate data-voice-upload/);assert.match(view,/fieldset disabled/);assert.doesNotMatch(view,/OPENAI_API_KEY/);
});
