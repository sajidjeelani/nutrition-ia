import {clinicalPayload,saveClinicalDraft} from './clinical-persistence.js';
import {initClinicalDocuments} from './clinical-documents.js';
import {historicalRequestKeys} from './previsit.js';
import {initNutritionPlan} from './nutrition-plan.js';
// Native capture engine. Dependencies can be replaced in tests; production uses real browser APIs.
export function recorderMime(Recorder) {
    return ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4'].find(type => Recorder?.isTypeSupported?.(type)) ?? null;
}
export function microphoneError(error) {
    return ['NotAllowedError', 'SecurityError'].includes(error?.name) ? 'denied' : error?.name === 'NotSupportedError' ? 'unsupported' : 'unavailable';
}
export class ConsultationRecorder {
    constructor({ Recorder = globalThis.MediaRecorder, media = globalThis.navigator?.mediaDevices, now = () => performance.now(), consent, authorize = null, onState, onAudio, onError, maxBytes, onLevel = () => {} }) {
        Object.assign(this, { Recorder, media, now, consent, authorize, onState, onAudio, onError, maxBytes, onLevel });
        this.state = 'ready'; this.version = 0; this.elapsed = 0; this.chunks = []; this.stream = null; this.recorder = null;
    }
    supported() { return Boolean(this.media?.getUserMedia && recorderMime(this.Recorder)); }
    setState(state) { this.state = state; this.onState(state); }
    time() { return this.elapsed + (this.state === 'recording' ? this.now() - this.since : 0); }
    release() {
        this.stream?.getTracks().forEach(track => { track.onended = null; track.stop(); }); this.stream = null;
        this.audioContext?.close().catch(() => {}); this.audioContext = null; this.analyser = null; this.onLevel(0);
    }
    async start() {
        if (!['ready','error'].includes(this.state)) return;
        if (!this.consent()) { this.onError('consent'); return; }
        if (!this.supported()) { this.setState('unsupported'); this.onError('unsupported'); return; }
        const version = ++this.version; this.setState('requesting');
        try {
            if (this.authorize && !await this.authorize()) { this.setState('ready'); this.onError('consent'); return; }
            if (version !== this.version || !this.consent()) return;
            const stream = await this.media.getUserMedia({ audio: true, video: false });
            if (version !== this.version || !this.consent()) { stream.getTracks().forEach(track => track.stop()); if (version === this.version) this.setState('ready'); return; }
            this.stream = stream; this.chunks = []; this.bytes = 0; this.elapsed = 0;
            const mimeType = recorderMime(this.Recorder);
            const recorder = new this.Recorder(stream, { mimeType, audioBitsPerSecond: 32000 });
            this.recorder = recorder;
            recorder.ondataavailable = event => {
                if (version !== this.version || !event.data.size) return;
                this.chunks.push(event.data); this.bytes += event.data.size;
                if (this.bytes > this.maxBytes && recorder.state !== 'inactive') { this.onError('size'); this.stop(false); }
            };
            recorder.onerror = () => { this.onError('interrupted'); this.stop(false); };
            stream.getTracks().forEach(track => { track.onended = () => { if (version === this.version) { this.onError('interrupted'); this.stop(false); } }; });
            recorder.onstop = () => {
                if (version !== this.version) return; this.release();
                const type = recorder.mimeType || mimeType;
                const blob = new Blob(this.chunks, { type }); this.chunks = []; this.recorder = null;
                if (!blob.size) { this.setState('error'); this.onError('empty'); return; }
                this.setState('captured');
                this.onAudio(blob, type.startsWith('audio/mp4') ? 'm4a' : 'webm', this.autoAnalyze && this.consent() && blob.size <= this.maxBytes);
            };
            recorder.start(1000); this.since = this.now(); this.setState('recording');
            // Real microphone level only; no decorative/simulated waveform.
            try {
                const Context = globalThis.AudioContext || globalThis.webkitAudioContext;
                if (Context) { this.audioContext = new Context(); this.analyser = this.audioContext.createAnalyser(); this.analyser.fftSize = 256; this.audioContext.createMediaStreamSource(stream).connect(this.analyser); }
            } catch { /* Capture works even without an audio level meter. */ }
        } catch (error) {
            if (version !== this.version) return; this.release();
            this.setState('error'); this.onError(microphoneError(error));
        }
    }
    sampleLevel() {
        if (!this.analyser || this.state !== 'recording') { this.onLevel(0); return; }
        const values = new Uint8Array(this.analyser.fftSize); this.analyser.getByteTimeDomainData(values);
        this.onLevel(Math.min(1, Math.sqrt(values.reduce((sum,value) => sum + ((value-128)/128)**2, 0)/values.length)*4));
    }
    pause() {
        if (this.state !== 'recording') return;
        this.elapsed = this.time(); this.recorder.pause(); this.stream.getTracks().forEach(track => { track.enabled = false; }); this.setState('paused'); this.onLevel(0);
    }
    resume() {
        if (this.state !== 'paused' || !this.consent()) return;
        this.stream.getTracks().forEach(track => { track.enabled = true; }); this.recorder.resume(); this.since = this.now(); this.setState('recording');
    }
    stop(autoAnalyze = true) {
        if (!['recording','paused'].includes(this.state)) return;
        this.elapsed = this.time(); this.autoAnalyze = autoAnalyze; this.setState('stopping');
        this.recorder.stop(); this.release();
    }
    withdraw() {
        if (!['recording','paused','requesting'].includes(this.state)) return;
        if (this.state === 'recording') this.pause();
        if (this.state === 'requesting') { ++this.version; this.release(); this.setState('ready'); }
        this.onError('withdrawn');
    }
    dispose() {
        ++this.version;
        if (this.recorder && this.recorder.state !== 'inactive') this.recorder.stop();
        this.release(); this.recorder = null; this.chunks = []; this.elapsed = 0; this.setState('ready');
    }
}

export function scribeFileError(file, config) {
    if (!file || !file.size) return 'empty';
    if (file.size > config.maxBytes) return 'size';
    return config.extensions.includes(file.name.split('.').pop().toLowerCase()) ? null : 'validation';
}
export function validDraft(payload) {
    return payload && typeof payload.transcript === 'string' && payload.draft && typeof payload.draft === 'object';
}

export function initConsultationScribes(scope, $) {
    scope.querySelectorAll('[data-scribe]').forEach(root => {
        if (root.dataset.mounted) return; root.dataset.mounted = 'true';
        const config = JSON.parse(root.dataset.config), labels = config.labels;
        const persistence=root.querySelector('[data-clinical-persistence]');
        const q = selector => root.querySelector(selector);
        const previewApprove = q('[data-scribe-approve]'), previewNotice = q('[data-scribe-approval]');
        const saveReviewed = q('[data-clinical-save-reviewed]');
        const hidePreviewNotice = () => { if (previewNotice) previewNotice.hidden = true; };
        const consent = () => root.dataset.recordingAuthorized !== '0' && q('[data-scribe-consent]').checked && q('[data-scribe-fictional]').checked;
        let state = 'ready', file = null, transcript = null, objectUrl = null, busy = false, controller = null, revision = 0, mode = 'record';
        let saving = false;
        let planController = null, documentsController = null;
        const error = code => { q('[data-scribe-error]').textContent = labels.errors[code] ?? labels.errors.analysis; q('[data-scribe-error]').hidden = false; };
        const clearError = () => { q('[data-scribe-error]').hidden = true; q('[data-scribe-error]').textContent = ''; };
        function render(next = state) {
            if (next === 'ready' && mode !== 'upload' && !engine.supported()) next = 'unsupported';
            state = next; root.dataset.scribeState = state; q('[data-live-recorder]').dataset.state = state;
            q('[data-scribe-status]').textContent = labels.states[state] ?? labels.states.ready;
            const active = ['recording','paused','requesting','stopping'].includes(state);
            root.querySelectorAll('[data-scribe-mode]').forEach(button => { button.disabled = active || busy || Boolean(file); button.setAttribute('aria-pressed', String(button.dataset.scribeMode === mode)); button.classList.toggle('btn-primary', button.dataset.scribeMode === mode); button.classList.toggle('btn-outline-primary', button.dataset.scribeMode !== mode); });
            root.querySelectorAll('[data-scribe-action]').forEach(button => {
                const action = button.dataset.scribeAction;
                button.hidden = !({start:['ready','error'],pause:['recording'],resume:['paused'],stop:['recording','paused']}[action].includes(state)) || mode === 'upload' || Boolean(file);
                button.disabled = busy || (['start','resume'].includes(action) && !consent()) || (action === 'start' && !engine.supported());
            });
            q('[data-scribe-context-panel]').hidden = active || busy;
            q('[data-capture-controls]').hidden = mode === 'upload'; q('[data-scribe-upload]').hidden = mode !== 'upload';
            q('[data-scribe-file]').disabled = active || busy;
            q('[data-scribe-send]').disabled = busy || !file || !consent() || Boolean(scribeFileError(file,config));
            q('[data-scribe-retry]').disabled = busy || !consent() || !file || Boolean(scribeFileError(file,config));
            q('[data-scribe-discard]').disabled = busy;
            q('[data-scribe-retry]').hidden = !file || busy || state === 'complete';
            q('[data-scribe-audio-panel]').hidden = !file;
            q('[data-scribe-context]').disabled = busy; q('[data-include-context]').disabled = busy;
            root.setAttribute('aria-busy',String(busy));
        }
        const authorize = async () => {
            if (!root.dataset.recordingCheckUrl) return true;
            try { const response = await fetch(root.dataset.recordingCheckUrl, {headers:{Accept:'application/json'}, cache:'no-store'}); const allowed = response.ok && (await response.json()).allowed === true; root.dataset.recordingAuthorized = allowed ? '1' : '0'; return allowed; } catch { return false; }
        };
        const engine = new ConsultationRecorder({ consent, authorize, maxBytes:config.maxBytes, onState:next => render(next), onError:error, onLevel:value => { q('[data-audio-level]').value = value; }, onAudio:(blob,extension,auto) => {
            file = new File([blob], 'consultation.'+extension, {type:blob.type}); setAudio(); render('captured'); if (auto) analyze();
        }});
        function setAudio() {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = URL.createObjectURL(file); q('[data-scribe-audio]').src = objectUrl; q('[data-scribe-filename]').textContent = file.name;
        }
        function clearDraft() {
            q('[data-live-review]').hidden = true; q('[data-live-transcript-panel]').hidden = true; q('[data-live-transcript]').textContent = '';
            planController?.reset();documentsController?.reset();
            root.querySelectorAll('[data-draft-field]').forEach(control => {control.value = '';});
            root.querySelectorAll('[data-scribe-reviewed], [data-scribe-flag]').forEach(control => {control.checked = false;});
            root.dataset.pes='';
            q('[data-scribe-pes]').textContent = labels.no_pes; hidePreviewNotice();
        }
        function clear(resetFileInput = true) {
            ++revision; controller?.abort(); engine.dispose(); file = null; transcript = null;
            if (objectUrl) URL.revokeObjectURL(objectUrl); objectUrl = null; q('[data-scribe-audio]').removeAttribute('src'); q('[data-scribe-audio]').load();
            if (resetFileInput) q('[data-scribe-file]').value = '';
            q('[data-scribe-filename]').textContent = ''; q('[data-scribe-timer]').textContent = '00:00'; clearDraft(); clearError(); render('ready');
        }
        function review() {
            const group = q('[data-scribe-group="'+q('[data-scribe-format]').value+'"]');
            let done=0; const sections=[...group.querySelectorAll('[data-scribe-section]')];
            sections.forEach(section => { const checked=section.querySelector('[data-scribe-reviewed]').checked, flagged=section.querySelector('[data-scribe-flag]').checked; if(checked&&!flagged) done++; section.classList.toggle('is-reviewed', checked&&!flagged); section.classList.toggle('is-flagged',flagged); });
            q('[data-scribe-review-count]').textContent = labels.review_count.replace(':done',done).replace(':total',sections.length);
            if (previewApprove) previewApprove.disabled = done !== sections.length || busy;
            if (saveReviewed) saveReviewed.disabled = done !== sections.length || busy || saving || !transcript;
            planController?.sourceChanged();
        }
        async function analyze() {
            if(busy) return;
            if(!consent()) {error('consent'); return;}
            const invalid=scribeFileError(file,config); if(invalid) {error(invalid);return;}
            busy=true; const version=++revision; clearError(); clearDraft(); render('processing');
            controller=new AbortController(); const timeout=setTimeout(()=>controller.abort(),config.timeoutMs);
            try {
                const body=new FormData(); body.append('_token',document.querySelector('meta[name="csrf-token"]').content);
                body.append('consent','1');body.append('fictional_consent','1');body.append('include_context',q('[data-include-context]').checked?'1':'0');
                const preparation=[q('[data-local-reason]')?.textContent,q('[data-local-notes]')?.textContent,q('[data-scribe-context]').value].filter(Boolean).join('\n').slice(0,3000);
                body.append('context',preparation);
                const historyKeys=historicalRequestKeys(root);if(historyKeys!==null){body.append('history_selection','1');historyKeys.forEach(key=>body.append('history_sections[]',key));}
                if(transcript) body.append('transcript',transcript); else body.append('audio',file);
                const response=await fetch(transcript?root.dataset.documentUrl:root.dataset.analyzeUrl,{method:'POST',body,signal:controller.signal,headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
                const payload=await response.json();
                if(version!==revision || !consent()) return;
                if(typeof payload.transcript==='string' && payload.transcript.trim() && payload.transcript.length<=50000){transcript=payload.transcript;if(persistence)root.dispatchEvent(new Event('clinical-draft-changed'));}
                if(transcript) {q('[data-live-transcript]').textContent=transcript;q('[data-live-transcript-panel]').hidden=false;}
                if(response.status===503 && payload.error_code==='transcription_access') {
                    error('transcription_access');render('error');return;
                }
                if(!response.ok || !validDraft(payload) || payload.patient_id!==root.dataset.patient) throw new Error('analysis');
                root.querySelectorAll('[data-draft-field]').forEach(control=>{ const source=control.dataset.draftFormat==='general'?payload.draft:payload.draft[control.dataset.draftFormat]; const value=source?.[control.dataset.draftField]; if(value!==null&&typeof value!=='string') throw new Error('analysis');control.value=value??''; });
                root.dataset.pes=payload.draft.pes_statement??'';
                q('[data-scribe-pes]').textContent=payload.draft.pes_statement??labels.no_pes;
                q('[data-live-review]').hidden=false; root.dispatchEvent(new Event('clinical-draft-changed')); render('complete'); q('[data-draft-heading]').focus(); review();
            } catch { if(version===revision) {error('analysis');render('error');} }
            finally {clearTimeout(timeout);if(version===revision){busy=false;render();review();}}
        }
        $(root).on('click','[data-scribe-action]',function(){clearError();const action=this.dataset.scribeAction;if(action==='start')engine.start();else if(action==='pause')engine.pause();else if(action==='resume')authorize().then(allowed => { if (allowed) engine.resume(); else { engine.withdraw(); render(); } });else if(action==='stop')engine.stop(true);});
        $(root).on('change','[data-scribe-consent], [data-scribe-fictional]',()=>{
            if(!consent()) {
                if(busy) {++revision;controller?.abort();busy=false;error('withdrawn');render('error');}
                else engine.withdraw();
            }
            else if (q('[data-scribe-error]').textContent === labels.errors.withdrawn) clearError();
            render();
            planController?.sourceChanged();
        });
        $(root).on('click','[data-scribe-mode]',function(){if(busy||file||['recording','paused','requesting','stopping'].includes(state))return;mode=this.dataset.scribeMode;clearError();render('ready');});
        q('[data-scribe-file]').addEventListener('change',function(){const chosen=this.files[0];if(busy)return;clear(false);const invalid=scribeFileError(chosen,config);if(invalid){this.value='';error(invalid);return;}file=chosen;setAudio();render('captured');});
        $(root).on('click','[data-scribe-send], [data-scribe-retry]',analyze);
        $(root).on('click','[data-scribe-discard]',()=>{if(!busy){clear();q('[data-scribe-consent]').checked=false;q('[data-scribe-fictional]').checked=false;render();}});
        $(root).on('change','[data-scribe-format]',()=>{root.querySelectorAll('[data-scribe-group]').forEach(group=>{group.hidden=group.dataset.scribeGroup!==q('[data-scribe-format]').value;});hidePreviewNotice();review();});
        $(root).on('input','[data-draft-field]',function(){this.closest('[data-scribe-section]').querySelector('[data-scribe-reviewed]').checked=false;hidePreviewNotice();review();});
        $(root).on('change','[data-scribe-reviewed], [data-scribe-flag]',function(){if(this.matches('[data-scribe-flag]')&&this.checked)this.closest('[data-scribe-section]').querySelector('[data-scribe-reviewed]').checked=false;hidePreviewNotice();review();});
        previewApprove?.addEventListener('click',()=>{review();if(!previewApprove.disabled)previewNotice.hidden=false;});
        const getReviewedConsultation=()=>{
                if(busy||!consent()||!transcript||q('[data-live-review]').hidden)return null;
                const format=q('[data-scribe-format]').value,group=q('[data-scribe-group="'+format+'"]'),fields={};
                for(const section of group.querySelectorAll('[data-scribe-section]')){
                    if(!section.querySelector('[data-scribe-reviewed]').checked||section.querySelector('[data-scribe-flag]').checked)return null;
                    const control=section.querySelector('[data-draft-field]');fields[control.dataset.draftField]=control.value.trim()||null;
                }
                return {reviewed_consultation:{format,fields},reviewed:true,consent:true,fictional_consent:true,transcript,context:[q('[data-local-reason]')?.textContent,q('[data-local-notes]')?.textContent,q('[data-scribe-context]').value].filter(Boolean).join('\n').slice(0,3000),include_context:q('[data-include-context]').checked};
        };
        planController = initNutritionPlan(root, $, {
            hasDraft:()=>!q('[data-live-review]').hidden,
            getSource:getReviewedConsultation,
        });
        documentsController=initClinicalDocuments(root,$,{getConsultation:getReviewedConsultation,getPlan:()=>planController?.getReviewedPlan()});
        $(root).on('input change','[data-scribe-context], [data-include-context]',()=>planController?.sourceChanged());
        const tick=setInterval(()=>{const seconds=Math.floor(engine.time()/1000);q('[data-scribe-timer]').textContent=String(Math.floor(seconds/60)).padStart(2,'0')+':'+String(seconds%60).padStart(2,'0');engine.sampleLevel();if(seconds>=config.maxSeconds&&['recording','paused'].includes(engine.state)){error('limit');engine.stop(false);}},200);
        window.addEventListener('pagehide',()=>{clearInterval(tick);++revision;controller?.abort();engine.dispose();planController?.dispose();documentsController?.dispose();file=null;transcript=null;if(objectUrl)URL.revokeObjectURL(objectUrl);});
        render(engine.supported()?'ready':'unsupported');review();
        if(persistence){
            const saved=JSON.parse(persistence.dataset.initial),persistLabels=JSON.parse(persistence.dataset.labels),save=persistence.querySelector('[data-clinical-save]');
            const status = message => root.querySelectorAll('[data-clinical-status]').forEach(el => { el.textContent = message; });
            let dirty=false;
            const markDirty=()=>{dirty=true;status(persistLabels.unsaved);};
            const install=(data)=>{
                transcript=data.transcript||null;
                q('[data-live-transcript]').textContent=transcript??'';q('[data-live-transcript-panel]').hidden=!transcript;
                q('[data-live-review]').hidden=!data.draft;
                root.querySelector('[data-pes-reviewed]').checked=data.review?.pes_reviewed??false;
                root.dataset.pes=data.draft?.pes_statement??'';q('[data-scribe-pes]').textContent=data.draft?.pes_statement??labels.no_pes;
                root.querySelectorAll('[data-draft-field]').forEach(control=>{
                    const format=control.dataset.draftFormat,key=control.dataset.draftField;
                    control.value=(format==='general'?data.draft?.[key]:data.draft?.[format]?.[key])??'';
                    const section=control.closest('[data-scribe-section]'),state=data.review?.formats?.[format]?.[key]??(data.review?.format===format?data.review.sections[key]:null);
                    section.querySelector('[data-scribe-reviewed]').checked=state?.reviewed??false;section.querySelector('[data-scribe-flag]').checked=state?.needs_clarification??false;
                });
                q('[data-scribe-format]').value=data.review?.format??'general';
                root.querySelectorAll('[data-scribe-group]').forEach(group=>group.hidden=group.dataset.scribeGroup!==q('[data-scribe-format]').value);
                render(data.draft?'complete':'ready');review();
            };
            install(saved);root.addEventListener('clinical-draft-changed',markDirty);
            const initialKey=()=>JSON.stringify(clinicalPayload(root,transcript));let savedKey=initialKey();
            root.addEventListener('input',event=>{if(event.target.matches('[data-draft-field],[data-scribe-context]'))markDirty();});
            root.addEventListener('change',event=>{if(event.target.matches('[data-scribe-reviewed],[data-scribe-flag],[data-scribe-format],[data-pes-reviewed]'))markDirty();});
            // Saving always posts the current reviewed values. There is no timer or autosave.
            async function saveDraft(){
                if(saving||busy||['recording','paused','requesting','stopping'].includes(state))return;
                saving=true;save.disabled=true;review();
                const payload=clinicalPayload(root,transcript),requestKey=JSON.stringify(payload),abort=new AbortController(),timer=setTimeout(()=>abort.abort(),30000);
                try{const result=await saveClinicalDraft(persistence.dataset.saveUrl,payload,{csrf:document.querySelector('meta[name="csrf-token"]').content,signal:abort.signal});
                    savedKey=requestKey;dirty=initialKey()!==savedKey;status(dirty?persistLabels.unsaved:result.message);
                }catch(error){status(error.validation?error.message:persistLabels.failed);}
                finally{clearTimeout(timer);saving=false;save.disabled=false;review();}
            }
            save.addEventListener('click',saveDraft);
            saveReviewed.addEventListener('click',saveDraft);
            root.querySelector('[data-clinical-fixture]').addEventListener('click',()=>{
                if(busy||saving)return;
                window.bootstrap.Modal.getInstance(root.querySelector('#clinical-fixture-modal'))?.hide();
                const draft={soap:{},adime:{}};root.querySelectorAll('[data-draft-field]').forEach(control=>{if(control.dataset.draftFormat==='general')draft[control.dataset.draftField]=null;else draft[control.dataset.draftFormat][control.dataset.draftField]=null;});
                draft.consultation_summary=persistLabels.fixture_summary;draft.agreed_actions=persistLabels.fixture_action;draft.follow_up=persistLabels.fixture_action;draft.pes_statement=null;
                install({transcript:persistLabels.fixture_transcript,draft});markDirty();
            });
            root.querySelectorAll('[data-workspace-view]').forEach(button=>button.addEventListener('click',()=>{
                const view=button.dataset.workspaceView,target=view==='transcript'?q('[data-live-transcript-panel]'):view==='documentation'?q('[data-live-review]'):q('[data-plan-consultation]');
                root.querySelectorAll('[data-workspace-view]').forEach(item=>{item.setAttribute('aria-selected',String(item===button));item.classList.toggle('is-active',item===button);});
                if(target&&!target.hidden){target.tabIndex=-1;target.focus();target.scrollIntoView({block:'start'});}
            }));
            window.addEventListener('beforeunload',event=>{if(dirty||saving){event.preventDefault();event.returnValue='';}});
        }
    });
}
