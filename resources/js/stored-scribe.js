import {ConsultationRecorder, scribeFileError} from './consultation-scribe.js';
import {saveClinicalDraft} from './clinical-persistence.js';

export function initStoredScribes() {
    document.querySelectorAll('[data-stored-scribe]').forEach(mount);
}

function mount(root) {
    const config = JSON.parse(root.dataset.config);
    const {labels, states, errors} = config;
    const q = selector => root.querySelector(selector);
    const editor = q('[data-stored-transcript]');
    const status = q('[data-clinical-status]');
    const recordingStatus = q('[data-recording-status]');
    const progress = q('[data-transcription-progress]');
    const error = q('[data-recording-error]');
    const input = q('[data-recording-file]');
    const player = q('[data-recording-audio]');
    const save = q('[data-clinical-save]');
    const planForm = q('[data-generate-plan]');
    const transcriptRevision = planForm?.elements.namedItem('transcript_revision');
    const generateNote = q('[data-generate-note]');
    const notePanel = q('[data-note-panel]');
    const noteEditor = q('[data-note-editor]');
    const noteStatus = q('[data-note-status]');
    const saveNote = q('[data-save-note]');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const headers = {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf};
    let authorized = root.dataset.recordingAuthorized === '1';
    let changing = false, saving = false, state = 'ready', file = null, objectUrl = null;
    let savedText = editor.value, audioPending = false, needsRetry = false, request = null;
    let noteRequest = false, noteRevision = null, planSubmitting = false;
    const dirty = () => editor.value !== savedText;
    const capturing = () => ['requesting', 'recording', 'paused', 'stopping'].includes(state);
    const busy = () => Boolean(request) || saving || changing || noteRequest || planSubmitting;
    const noteOpen = () => notePanel && !notePanel.hidden;
    const canDraft = () => Boolean(savedText.trim()) && !dirty() && !audioPending && !capturing() && !busy() && !noteOpen();

    function showError(code = null) {
        error.textContent = code ? labels[code] ?? errors[code] ?? labels.transcription_failed : '';
        error.hidden = !code;
    }

    function render(next = state) {
        state = next;
        const active = capturing();
        const canCapture = authorized && !active && !busy() && !dirty() && !audioPending && !noteOpen();
        const labelsByState = {processing: labels.transcribing, complete: labels.ready, error: labels.needs_attention};
        const nextStatus = labelsByState[state] ?? states[state] ?? states.ready;
        if (recordingStatus.textContent !== nextStatus) recordingStatus.textContent = nextStatus;
        progress.hidden = !['stopping', 'processing'].includes(state);
        progress.querySelector('[data-transcription-progress-label]').textContent = state === 'stopping' ? states.stopping : labels.transcribing;
        q('[data-clinical-persistence]').setAttribute('aria-busy', String(state === 'processing'));
        const allowedActions = {start: !active, pause: state === 'recording', resume: state === 'paused', stop: ['recording', 'paused'].includes(state)};
        root.querySelectorAll('[data-recording-action]').forEach(button => {
            const action = button.dataset.recordingAction;
            button.hidden = !allowedActions[action];
            button.disabled = action === 'start' ? !canCapture || !engine.supported() : action === 'resume' && (!authorized || changing);
        });
        q('[data-recording-upload]').disabled = !canCapture;
        input.disabled = !canCapture;
        editor.readOnly = active || Boolean(request) || saving || noteRequest || planSubmitting || Boolean(noteOpen());
        save.disabled = editor.readOnly || !editor.value.trim() || (!dirty() && !audioPending);
        if (planForm) planForm.querySelector('button').disabled = !canDraft();
        if (generateNote) {
            generateNote.disabled = !canDraft();
            saveNote.disabled = noteRequest || !noteRevision || !noteEditor.value.trim();
            noteEditor.readOnly = noteRequest;
            q('[data-discard-note]').disabled = noteRequest;
        }
        q('[data-recording-playback]').hidden = !file;
        const retry = q('[data-recording-retry]');
        retry.hidden = !file || !needsRetry;
        retry.disabled = !authorized || busy() || dirty();
        q('[data-recording-discard]').disabled = active || busy();
        root.querySelectorAll('[data-recording-authorization]').forEach(form => {
            form.hidden = (form.dataset.recordingAuthorization === 'withdraw') !== authorized;
            form.querySelector('button').disabled = changing;
        });
    }

    async function checkAuthorization() {
        try {
            const response = await fetch(root.dataset.checkUrl, {headers, cache: 'no-store'});
            authorized = response.ok && (await response.json()).allowed === true;
        } catch {
            authorized = false;
        }
        return authorized;
    }

    function discardAudio() {
        file = null;
        audioPending = false;
        needsRetry = false;
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
        player.removeAttribute('src');
        player.load();
        input.value = '';
    }

    function setAudio(audio) {
        discardAudio();
        file = audio;
        audioPending = true;
        needsRetry = true;
        objectUrl = URL.createObjectURL(audio);
        player.src = objectUrl;
    }

    const engine = new ConsultationRecorder({
        consent: () => authorized,
        authorize: checkAuthorization,
        maxBytes: config.maxBytes,
        onState: render,
        onError: showError,
        onLevel: value => { q('[data-recording-level]').value = value; },
        onAudio(blob, extension, auto) {
            setAudio(new File([blob], 'consultation.' + extension, {type: blob.type}));
            if (auto) transcribe();
            else render('captured');
        },
    });

    async function transcribe() {
        if (!authorized || busy() || dirty()) return;
        const invalid = scribeFileError(file, config);
        if (invalid) { showError(invalid); render('error'); return; }

        showError();
        const controller = new AbortController();
        request = controller;
        render('processing');
        const timeout = setTimeout(() => controller.abort(), config.timeoutMs);
        try {
            const body = new FormData();
            body.append('audio', file);
            const response = await fetch(root.dataset.transcribeUrl, {method: 'POST', headers, body, signal: controller.signal});
            const data = await response.json();
            if (request !== controller || !authorized) return;
            if (!response.ok || typeof data.transcript !== 'string' || !data.transcript.trim()) {
                if (response.status === 409 && data.error_code === 'consent') authorized = false;
                showError(data.error_code ?? 'transcription_failed');
                state = 'error';
                return;
            }
            editor.value = data.transcript;
            needsRetry = false;
            status.textContent = labels.unsaved;
            state = 'complete';
        } catch {
            if (request === controller) { showError('transcription_failed'); state = 'error'; }
        } finally {
            clearTimeout(timeout);
            if (request === controller) {
                request = null;
                render();
                if (state === 'complete') editor.focus();
            }
        }
    }

    root.querySelectorAll('[data-recording-authorization]').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (changing) return;
            const body = new FormData(form, event.submitter);
            changing = true;
            showError();
            render();
            const withdrawing = form.dataset.recordingAuthorization === 'withdraw';
            if (withdrawing) {
                // Stop capture and cancel a pending upload before waiting for the server.
                authorized = false;
                request?.abort();
                request = null;
                engine.dispose();
                discardAudio();
            }
            try {
                const response = await fetch(form.getAttribute('action'), {method: 'POST', headers, body});
                if (!response.ok) throw new Error();
                authorized = (await response.json()).allowed === true;
            } catch {
                showError('permission_failed');
                // Reconcile with the saved permission before allowing the recorder to run again.
                await checkAuthorization();
            } finally {
                changing = false;
                render();
            }
        });
    });

    q('[data-recording-action="start"]').addEventListener('click', () => {
        showError();
        discardAudio();
        engine.dispose();
        engine.start();
    });
    q('[data-recording-action="pause"]').addEventListener('click', () => engine.pause());
    q('[data-recording-action="resume"]').addEventListener('click', async () => {
        if (await checkAuthorization()) engine.resume();
        else { engine.withdraw(); render(); showError('consent'); }
    });
    q('[data-recording-action="stop"]').addEventListener('click', () => engine.stop());
    q('[data-recording-upload]').addEventListener('click', () => input.click());
    input.addEventListener('change', () => {
        const audio = input.files[0];
        if (!audio || !authorized || dirty() || busy() || capturing()) return;
        const invalid = scribeFileError(audio, config);
        if (invalid) { input.value = ''; showError(invalid); return; }
        engine.dispose();
        setAudio(audio);
        transcribe();
    });
    q('[data-recording-retry]').addEventListener('click', transcribe);
    q('[data-recording-discard]').addEventListener('click', () => { discardAudio(); showError(); engine.dispose(); });

    editor.addEventListener('input', () => { status.textContent = dirty() ? labels.unsaved : ''; render(); });
    save.addEventListener('click', async () => {
        if (save.disabled) return;
        const value = editor.value;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 30000);
        saving = true;
        status.textContent = labels.saving;
        render();
        try {
            const result = await saveClinicalDraft(root.dataset.saveUrl, {transcript: value}, {csrf, signal: controller.signal});
            if (transcriptRevision) transcriptRevision.value = result.transcript_revision;
            if (noteStatus) noteStatus.textContent = '';
            savedText = value;
            audioPending = false;
            status.textContent = labels.saved;
        } catch (failure) {
            status.textContent = failure.validation ? failure.message : labels.save_failed;
        } finally {
            clearTimeout(timeout);
            saving = false;
            render();
        }
    });

    planForm?.addEventListener('submit', event => {
        if (!canDraft()) { event.preventDefault(); return; }
        planSubmitting = true;
        planForm.querySelector('button').textContent = labels.plan_generating;
        render();
    });

    async function submitNote(url, payload) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {...headers, 'Content-Type': 'application/json'},
            body: JSON.stringify({source: transcriptRevision.value, ...payload}),
            signal: AbortSignal.timeout(config.timeoutMs),
        });
        if (response.status === 409) throw new Error(labels.source_changed);
        if (!response.ok) throw new Error();
        return response.json();
    }

    generateNote?.addEventListener('click', async () => {
        if (!canDraft()) return;
        noteRequest = true;
        noteStatus.textContent = labels.note_generating;
        render();
        try {
            const result = await submitNote(root.dataset.noteUrl, {});
            if (typeof result.note !== 'string' || !result.note.trim()) {
                noteStatus.textContent = labels.note_empty;
                return;
            }
            noteRevision = result.revision;
            noteEditor.value = result.note;
            notePanel.hidden = false;
            noteStatus.textContent = labels.note_review;
            noteEditor.focus();
        } catch (failure) {
            noteStatus.textContent = failure.message === labels.source_changed ? failure.message : labels.note_failed;
        } finally {
            noteRequest = false;
            render();
        }
    });

    function closeNote(message) {
        notePanel.hidden = true;
        noteEditor.value = '';
        noteRevision = null;
        noteStatus.textContent = message;
        render();
        generateNote.focus();
    }

    noteEditor?.addEventListener('input', () => render());
    q('[data-discard-note]')?.addEventListener('click', () => closeNote(''));
    saveNote?.addEventListener('click', async () => {
        if (saveNote.disabled) return;
        noteRequest = true;
        render();
        try {
            await submitNote(root.dataset.noteSaveUrl, {note: noteEditor.value, revision: noteRevision});
            noteRequest = false;
            closeNote(labels.note_saved);
        } catch (failure) {
            noteStatus.textContent = failure.message === labels.source_changed ? failure.message : labels.note_save_failed;
        } finally {
            noteRequest = false;
            render();
        }
    });

    const tick = setInterval(() => {
        const seconds = Math.floor(engine.time() / 1000);
        q('[data-recording-time]').textContent = String(Math.floor(seconds / 60)).padStart(2, '0') + ':' + String(seconds % 60).padStart(2, '0');
        engine.sampleLevel();
        if (seconds >= config.maxSeconds && ['recording', 'paused'].includes(engine.state)) engine.stop();
    }, 200);
    window.addEventListener('beforeunload', event => {
        if (dirty() || audioPending || capturing() || saving || noteOpen()) { event.preventDefault(); event.returnValue = ''; }
    });
    window.addEventListener('pagehide', () => {
        clearInterval(tick);
        request?.abort();
        request = null;
        engine.dispose();
        if (objectUrl) URL.revokeObjectURL(objectUrl);
    });
    window.addEventListener('pageshow', event => { if (event.persisted) window.location.reload(); });
    render();
}
