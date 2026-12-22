import $ from 'jquery';

export function audioFileError(file, maxBytes, extensions) {
    if (!file || file.size === 0) return 'upload';
    if (file.size > maxBytes) return 'size';
    if (!extensions.includes(file.name.split('.').pop().toLowerCase())) return 'format';
    return null;
}

/** Decode streamed NDJSON even when UTF-8 characters and lines cross network chunks. */
export async function consumeEvents(stream, onEvent) {
    const reader = stream.getReader(), decoder = new TextDecoder();
    let pending = '';
    try {
        while (true) {
            const { value, done } = await reader.read();
            pending += decoder.decode(value, { stream: !done });
            if (pending.length > 1000000) throw new Error('Invalid stream');
            let newline;
            while ((newline = pending.indexOf('\n')) >= 0) {
                const line = pending.slice(0, newline).trim(); pending = pending.slice(newline + 1);
                if (line) onEvent(JSON.parse(line));
            }
            if (done) { if (pending.trim()) onEvent(JSON.parse(pending)); break; }
        }
    } finally { reader.releaseLock(); }
}

export function fieldAgreement(a, b, field) {
    if (!a?.fields || !b?.fields) return 'unavailable';
    const left = a.fields[field], right = b.fields[field];
    if (left === null && right === null) return 'both_missing';
    return left === right ? 'match' : 'different';
}

export function comparisonStageStates(records) {
    const all=Object.values(records), total=all.length;
    const transcripts=all.filter(record=>record.transcript!==null).length;
    const fields=all.filter(record=>record.fields!==null).length;
    const outcome=count=>count===total&&total>0?'completed':count>0?'partial':'failed';
    return {received:'completed',transcribing:outcome(transcripts),extracting:transcripts===0?'not_run':outcome(fields),preparing:'completed'};
}

export function detectionSummary(records, fields) {
    const entries=Object.entries(records);
    const counts=Object.fromEntries(entries.map(([slot,record])=>[slot,fields.filter(field=>record.fields?.[field]!==null&&record.fields?.[field]!==undefined&&record.fields?.[field]!=='').length]));
    const successful=entries.filter(([,record])=>record.fields!==null).length;
    const first=entries[0]?.[1];
    const needsReview=entries.some(([slot,record])=>record.error||!record.fields||counts[slot]<fields.length||record.fields.warnings?.length)
        ||fields.some(field=>entries.some(([,record])=>record.fields?.[field]!==first?.fields?.[field]));
    return {counts,tested:entries.length,successful,needsReview};
}

export function analysisEvents(payload) {
    if(!payload||!Array.isArray(payload.events)||!payload.events.length||payload.events.length>100
        ||payload.events.some(event=>!event||typeof event.type!=='string')
        ||!['result','comparison_complete','error'].includes(payload.events.at(-1).type)) throw new Error('Invalid analysis response');
    const complete=payload.events.find(event=>event.type==='comparison_complete');
    if(complete&&(!complete.results||typeof complete.results!=='object'||Array.isArray(complete.results)
        ||Object.values(complete.results).some(record=>!record||!('transcript' in record)||!('fields' in record)))) throw new Error('Invalid analysis response');
    return payload.events;
}

function initVoicePoc() {
    const root = document.querySelector('[data-voice-poc]');
    if (!root) return;
    const config = JSON.parse(document.getElementById('voice-poc-config').textContent), t = config.labels, c = config.comparisonLabels;
    const form = root.querySelector('[data-voice-upload]'), fieldset = root.querySelector('[data-voice-fields]');
    const input = root.querySelector('#voice-audio'), error = root.querySelector('[data-voice-error]');
    const results = root.querySelector('[data-voice-results]');
    const stages = [...root.querySelectorAll('[data-stage]')];
    const comparisonPanel = root.querySelector('[data-comparison-results]');
    const branch = slot => comparisonPanel.querySelector(`[data-comparison-slot="${slot}"]`);
    const ms = value => value === null || value === undefined ? c.unavailable : c.milliseconds.replace(':value', number(value));
    const number = value => new Intl.NumberFormat(config.locale,{maximumFractionDigits:2}).format(value);
    const interpolate = (text, value) => text.replace(':value', number(value));
    let selected = null, busy = false, stageIndex = -1, comparisonRunning=false, observedComparison={};
    function setStage(key,state){const node=stages.find(item=>item.dataset.stage===key);if(!node)return;node.classList.remove('is-active','is-done','is-error','is-partial');node.classList.add(...({active:['is-active'],completed:['is-done'],failed:['is-error'],partial:['is-partial']}[state]??[]));node.dataset.stageState=state;node.lastElementChild.textContent=t.stages[key]+' · '+c['stage_'+state];if(state==='active'){stageIndex=stages.indexOf(node);node.setAttribute('aria-current','step');}else node.removeAttribute('aria-current');}
    function showError(message) { error.textContent = message; error.hidden = false; error.focus(); }
    function resetResults() {
        comparisonRunning=false;observedComparison={};
        root.querySelector('[data-demo-empty]').hidden=false;
        comparisonPanel.querySelector('[data-detection-summary]').hidden=true;
        comparisonPanel.hidden = true;
        comparisonPanel.querySelector('[data-comparison-complete]').textContent = '';
        comparisonPanel.querySelector('[data-comparison-table]').hidden = true;
        comparisonPanel.querySelector('[data-comparison-rows]').replaceChildren();
        comparisonPanel.querySelectorAll('[data-comparison-metric], [data-branch-metric], [data-branch-transcript]').forEach(node=>node.textContent='—');
        comparisonPanel.querySelectorAll('[data-comparison-field]').forEach(node=>{node.value='';node.classList.remove('is-extracted');});
        comparisonPanel.querySelectorAll('[data-branch-status]').forEach(node=>node.textContent=c.pending);
        comparisonPanel.querySelectorAll('[data-branch-json], [data-branch-missing]').forEach(node=>node.textContent='');
        comparisonPanel.querySelectorAll('[data-branch-error], [data-branch-fields], [data-extraction-reused], [data-branch-diagnostics]').forEach(node=>{node.hidden=true;if(node.matches('[data-branch-diagnostics]'))node.textContent='';});
        comparisonPanel.querySelectorAll('[data-branch-http], [data-branch-cost]').forEach(node=>node.textContent='—');
        comparisonPanel.querySelectorAll('[data-branch-warnings]').forEach(node=>node.replaceChildren());
        results.hidden = true; error.hidden = true; error.textContent = '';
        root.querySelector('[data-transcript]').textContent = '';
        root.querySelector('[data-extraction-json]').textContent = '';
        root.querySelector('[data-extraction-warnings]').replaceChildren();
        root.querySelector('[data-extraction-section]').hidden = true;
        root.querySelector('[data-patient-section]').hidden = true;
        root.querySelector('[data-complete-message]').textContent = '';
        root.querySelectorAll('[data-metric]').forEach(node => node.textContent = '—');
        root.querySelectorAll('[data-extracted-field]').forEach(node => { node.value = ''; node.classList.remove('is-extracted'); root.querySelector(`[data-field-state="${node.dataset.extractedField}"]`).textContent = t.not_detected; });
        stages.forEach(node => { node.classList.remove('is-active','is-done','is-error','is-partial'); node.removeAttribute('aria-current');delete node.dataset.stageState;node.lastElementChild.textContent=t.stages[node.dataset.stage]; });
        root.querySelector('[data-stage-status]').textContent = ''; stageIndex = -1;
    }
    function selectFile(file) {
        if (busy) return;
        resetResults();
        const reason = audioFileError(file, config.maxBytes, config.extensions);
        selected = reason ? null : file;
        root.querySelector('[data-selected-file]').hidden = !selected;
        if (reason) { input.value = ''; if (file) showError(t.errors[reason]); return; }
        root.querySelector('[data-file-name]').textContent = file.name;
        root.querySelector('[data-file-size]').textContent = interpolate(t.size_kb,file.size / 1024);
    }
    $(input).on('change',()=>selectFile(input.files[0]));
    $('[data-remove-file]').on('click',()=>{input.value='';selected=null;root.querySelector('[data-selected-file]').hidden=true;resetResults();input.focus();});
    $('[data-voice-drop]').on('dragover',event=>{event.preventDefault();if(!busy)event.currentTarget.classList.add('is-dragging');})
        .on('dragleave',event=>event.currentTarget.classList.remove('is-dragging'))
        .on('drop',event=>{event.preventDefault();event.currentTarget.classList.remove('is-dragging');if(busy)return;input.value='';selectFile(event.originalEvent.dataTransfer.files[0]);});
    function metric(key,value) { root.querySelector(`[data-metric="${key}"]`).textContent = value; }
    function comparisonTable(records) {
        const body=comparisonPanel.querySelector('[data-comparison-rows]');body.replaceChildren();
        const fields=Object.keys(t.fields);
        const rows=['transcript',...fields,'missing_fields','warnings','transcription_ms','extraction_ms','total_ms'];
        const names={transcript:t.transcript,missing_fields:c.missing,warnings:t.warnings,transcription_ms:t.transcription_time,extraction_ms:t.extraction_time,total_ms:c.model_total};
        function value(record,key){
            if(!record)return c.unavailable;
            if(key.endsWith('_ms'))return ms(record[key]);
            if(key==='transcript')return record.transcript??c.unavailable;
            if(!record.fields)return c.unavailable;
            if(key==='missing_fields')return record.fields.missing_fields.map(field=>t.fields[field]).join(', ')||c.none;
            if(key==='warnings')return record.fields.warnings.join('\n')||c.none;
            return record.fields[key]??t.not_detected;
        }
        rows.forEach(key=>{
            const row=document.createElement('tr'),heading=document.createElement('th');heading.scope='row';heading.textContent=t.fields[key]??names[key];row.append(heading);
            ['a','b'].forEach(slot=>{const cell=document.createElement('td');cell.textContent=value(records[slot],key);if(fields.includes(key)&&slot==='b'){const agreement=fieldAgreement(records.a,records.b,key),indicator=document.createElement('span');indicator.className='voice-comparison-indicator is-'+agreement;indicator.textContent=c[agreement];cell.append(indicator);}row.append(cell);});body.append(row);
        });comparisonPanel.querySelector('[data-comparison-table]').hidden=false;
    }
    function eventReceived(event) {
        if(event.type.startsWith('comparison_')) {
            comparisonPanel.hidden=false;root.querySelector('[data-demo-empty]').hidden=true;
            if(event.type==='comparison_metadata') {
                comparisonRunning=true;observedComparison=Object.fromEntries(Object.keys(event.models).map(slot=>[slot,{transcript:null,fields:null}]));
                setStage('received','completed');
                const values={provider:event.provider,extraction_provider:event.extraction_provider+' / '+event.extraction_model,format:event.format,processed_at:new Intl.DateTimeFormat(config.locale,{dateStyle:'medium',timeStyle:'long',timeZone:'Europe/Paris'}).format(new Date(event.processed_at))};
                Object.entries(values).forEach(([key,value])=>comparisonPanel.querySelector(`[data-comparison-metric="${key}"]`).textContent=value);
                comparisonPanel.querySelector('[data-comparison-file]').textContent=selected.name;
                comparisonPanel.querySelector('[data-comparison-size]').textContent=interpolate(t.size_kb,selected.size/1024);
            } else if(event.type==='comparison_stage') {
                if(event.stage==='extracting')setStage('transcribing',comparisonStageStates(observedComparison).transcribing);
                setStage(event.stage,'active');
                branch(event.slot).querySelector('[data-branch-status]').textContent=t.stages[event.stage];
                root.querySelector('[data-stage-status]').textContent=c['model_'+event.slot]+' · '+t.stages[event.stage];
            } else if(event.type==='comparison_transcript') {
                observedComparison[event.slot].transcript=event.text;
                branch(event.slot).querySelector('[data-branch-transcript]').textContent=event.text;
                branch(event.slot).querySelector('[data-branch-status]').textContent=c.transcribed;
                branch(event.slot).querySelector('[data-branch-metric="transcription_time"]').textContent=ms(event.milliseconds);
            } else if(event.type==='comparison_error') {
                const box=branch(event.slot).querySelector('[data-branch-error]');box.hidden=false;box.textContent=event.message;
                branch(event.slot).querySelector('[data-branch-status]').textContent=c.failure;
            } else if(event.type==='comparison_result') {
                const box=branch(event.slot), result=event.result;observedComparison[event.slot]=result;
                box.querySelector('[data-branch-http]').textContent=result.http_status??c.no_http;
                box.querySelector('[data-branch-cost]').textContent=result.usage_cost===null?c.not_reported:new Intl.NumberFormat(config.locale,{maximumFractionDigits:10}).format(result.usage_cost);
                const diagnostic=box.querySelector('[data-branch-diagnostics]');diagnostic.hidden=!result.diagnostics;diagnostic.textContent=result.diagnostics?JSON.stringify(result.diagnostics,null,2):'';
                box.querySelector('[data-branch-status]').textContent=result.error?c.failure:c.success;
                [['transcription_time','transcription_ms'],['extraction_time','extraction_ms'],['total','total_ms']].forEach(([key,value])=>box.querySelector(`[data-branch-metric="${key}"]`).textContent=ms(result[value]));
                box.querySelector('[data-extraction-reused]').hidden=!result.extraction_reused;
                if(result.fields){
                    box.querySelector('[data-branch-fields]').hidden=false;
                    box.querySelector('[data-branch-json]').textContent=JSON.stringify(result.fields,null,2);
                    box.querySelector('[data-branch-missing]').textContent=result.fields.missing_fields.map(field=>t.fields[field]).join(', ')||c.none;
                    const warnings=box.querySelector('[data-branch-warnings]');warnings.replaceChildren();
                    (result.fields.warnings.length?result.fields.warnings:[t.no_warnings]).forEach(text=>{const li=document.createElement('li');li.textContent=text;warnings.append(li);});
                    box.querySelectorAll('[data-comparison-field]').forEach(input=>{const key=input.dataset.comparisonField,value=result.fields[key];input.value=value??'';input.classList.toggle('is-extracted',value!==null);box.querySelector(`[data-comparison-field-state="${key}"]`).textContent=result.fields.review_fields.includes(key)?t.review:value===null?t.not_detected:t.detected;});
                }
            } else if(event.type==='comparison_complete') {
                const summary=detectionSummary(event.results,Object.keys(t.fields));
                const summaryBox=comparisonPanel.querySelector('[data-detection-summary]');summaryBox.hidden=false;
                summaryBox.querySelector('[data-summary-title]').textContent=summary.successful===0?c.summary_failed:summary.needsReview?c.summary_review:c.summary_title;
                summaryBox.querySelector('[data-summary-tested]').textContent=c.summary_tested.replace(':count',summary.tested);
                Object.entries(summary.counts).forEach(([slot,count])=>summaryBox.querySelector(`[data-summary-model="${slot}"]`).textContent=c.summary_fields.replace(':model',c['model_'+slot]).replace(':count',count));
                comparisonTable(event.results);
                comparisonPanel.querySelector('[data-comparison-metric="total"]').textContent=ms(event.total_ms);
                const count=Object.values(event.results).filter(result=>result.fields).length;
                const text=(count===0?c.failed_complete:count<Object.keys(event.results).length?c.partial_complete:c.complete).replace(':count',count);
                comparisonPanel.querySelector('[data-comparison-complete]').textContent=text;
                root.querySelector('[data-stage-status]').textContent=text;
                Object.entries(comparisonStageStates(event.results)).forEach(([key,state])=>setStage(key,state));
            }
            return;
        }
        if(event.type==='stage'&&comparisonRunning&&event.stage==='preparing'){Object.entries(comparisonStageStates(observedComparison)).forEach(([key,state])=>setStage(key,key==='preparing'?'active':state));return;}
        if (event.type === 'stage') {
            stageIndex = stages.findIndex(node=>node.dataset.stage===event.stage);
            stages.forEach((node,index)=>{node.classList.toggle('is-done',index<stageIndex);node.classList.toggle('is-active',index===stageIndex);if(index===stageIndex)node.setAttribute('aria-current','step');else node.removeAttribute('aria-current');});
            root.querySelector('[data-stage-status]').textContent = t.stages[event.stage] ?? '';
        } else if (event.type === 'transcript') {
            results.hidden=false;root.querySelector('[data-demo-empty]').hidden=true;
            root.querySelector('[data-transcript]').textContent=event.text;
            metric('transcription_model',event.model);metric('transcription_time',interpolate(t.seconds,event.seconds));
        } else if (event.type === 'result') {
            results.hidden=false;
            root.querySelector('[data-extraction-section]').hidden=false;
            root.querySelector('[data-patient-section]').hidden=false;
            root.querySelector('[data-extraction-json]').textContent=JSON.stringify(event.fields,null,2);
            const warnings=root.querySelector('[data-extraction-warnings]');
            (event.fields.warnings.length?event.fields.warnings:[t.no_warnings]).forEach(text=>{const item=document.createElement('li');item.textContent=text;warnings.append(item);});
            root.querySelectorAll('[data-extracted-field]').forEach(node=>{
                const field=node.dataset.extractedField, value=event.fields[field];node.value=value??'';node.classList.toggle('is-extracted',value!==null);
                root.querySelector(`[data-field-state="${field}"]`).textContent=event.fields.review_fields.includes(field)?t.review:value===null?t.not_detected:t.detected;
            });
            metric('extraction_model',event.model);metric('extraction_time',interpolate(t.seconds,event.seconds));metric('total_time',interpolate(t.seconds,event.total_seconds));
            stages.forEach(node=>{node.classList.remove('is-active');node.classList.add('is-done');node.removeAttribute('aria-current');});
            root.querySelector('[data-complete-message]').textContent=t.complete;
            root.querySelector('[data-stage-status]').textContent=t.complete;
        } else if (event.type === 'error') { throw new Error(event.message); }
    }
    $(form).on('submit',async event=>{
        event.preventDefault();if(busy)return;
        const reason=audioFileError(selected,config.maxBytes,config.extensions);
        if(reason){showError(t.errors[reason]);return;}
        if(!root.querySelector('#voice-consent').checked){showError(t.errors.consent);return;}
        resetResults();busy=true;fieldset.disabled=true;root.querySelector('[data-clear-results]').disabled=true;root.querySelector('[data-clear-comparison]').disabled=true;root.setAttribute('aria-busy','true');
        // Build FormData explicitly: drag/drop does not need to mutate FileList.
        const body=new FormData();body.append('audio',selected);body.append('fictional_consent','1');body.append('engine',form.querySelector('[name="engine"]:checked').value);body.append('response_mode','json');body.append('_token',form.querySelector('[name="_token"]').value);
        root.querySelector('[data-original-name]').textContent=selected.name;root.querySelector('[data-original-size]').textContent=interpolate(t.size_kb,selected.size/1024);
        metric('filename',selected.name);metric('filesize',interpolate(t.size_kb,selected.size/1024));
        root.querySelector('[data-demo-empty]').hidden=true;
        root.querySelector('[data-waiting]').hidden=false;
        root.querySelector('[data-progress-intro]').hidden=true;
        root.querySelector('[data-stages]').hidden=true;
        const abortController=new AbortController();
        const timeout=setTimeout(()=>abortController.abort(),config.clientTimeoutMs);
        let completed=false;
        try {
            const response=await fetch(form.action,{method:'POST',body,headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin',cache:'no-store',signal:abortController.signal});
            if(!response.ok){const payload=await response.json().catch(()=>({}));const message=response.status===419?t.errors.csrf:response.status===413?t.errors.size:response.status===429?t.errors.throttled:payload.message||t.errors.unexpected;throw new Error(message);}
            if(!response.headers.get('content-type')?.includes('application/json'))throw new Error(c.invalid_result);
            const payload=await response.json().catch(()=>{throw new Error(c.invalid_result);});
            let events;try{events=analysisEvents(payload);}catch{throw new Error(c.invalid_result);}
            // These are completed server observations, rendered together, not simulated live stages.
            events.forEach(message=>{eventReceived(message);if(message.type==='result'||message.type==='comparison_complete')completed=true;});
            if(!completed)throw new Error(t.errors.network);
        } catch(exception) {
            const message=exception.name==='AbortError'?c.client_timeout:[...Object.values(t.errors),c.invalid_result].includes(exception.message)?exception.message:t.errors.network;
            showError(message);
            if(stages[stageIndex]){stages[stageIndex].classList.remove('is-active');stages[stageIndex].classList.add('is-error');}
            root.querySelector('[data-stage-status]').textContent=message;
        } finally {clearTimeout(timeout);root.querySelector('[data-waiting]').hidden=true;root.querySelector('[data-progress-intro]').hidden=false;root.querySelector('[data-stages]').hidden=false;busy=false;fieldset.disabled=false;root.querySelector('[data-clear-results]').disabled=false;root.querySelector('[data-clear-comparison]').disabled=false;root.setAttribute('aria-busy','false');}
    });
    $('[name="engine"]').on('change',()=>{if(busy)return;resetResults();const compare=form.querySelector('[name="engine"]:checked').value==='compare';root.querySelector('[data-transfer-copy]').textContent=compare?c.transfer:t.transfer;root.querySelector('[for="voice-consent"]').textContent=compare?c.consent:t.consent;root.querySelector('#voice-consent').checked=false;});
    $('[data-comparison-field]').on('input',function(){this.classList.remove('is-extracted');this.closest('[data-comparison-slot]').querySelector(`[data-comparison-field-state="${this.dataset.comparisonField}"]`).textContent=t.manual;});
    $('[data-clear-results], [data-clear-comparison]').on('click',()=>{if(busy)return;resetResults();input.value='';selected=null;root.querySelector('[data-selected-file]').hidden=true;root.querySelector('#voice-consent').checked=false;input.focus();});
    $('[data-extracted-field]').on('input',function(){this.classList.remove('is-extracted');root.querySelector(`[data-field-state="${this.dataset.extractedField}"]`).textContent=t.manual;});
    window.addEventListener('pageshow',event=>{if(event.persisted)location.reload();});
    fieldset.disabled=false;
}
if(typeof document!=='undefined') initVoicePoc();
