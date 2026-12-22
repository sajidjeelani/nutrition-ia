import $ from 'jquery';

export const patientFields = ['first_name', 'last_name', 'age', 'height_cm', 'weight_kg', 'chief_complaint', 'symptom_duration'];
export function fileError(file, maxBytes, extensions) {
    if (!file || !file.size) return 'upload';
    if (file.size > maxBytes) return 'size';
    return extensions.includes(file.name.split('.').pop().toLowerCase()) ? null : 'format';
}
export function reportData(payload) {
    if (!payload || typeof payload.transcript !== 'string' || !payload.transcript.trim() || !payload.fields || patientFields.some(key => !(key in payload.fields))) throw new Error('analysis');
    const fields = Object.fromEntries(patientFields.map(key => {
        const value = payload.fields[key];
        if (value !== null && (['age','height_cm','weight_kg'].includes(key) ? typeof value !== 'number' || !Number.isFinite(value) : typeof value !== 'string')) throw new Error('analysis');
        return [key, value];
    }));
    return { transcript: payload.transcript, fields, missing: patientFields.some(key => fields[key] === null || fields[key] === ''), review: payload.needs_review === true };
}

function init() {
    const root = document.querySelector('[data-practitioner-voice]');
    if (!root) return;
    const config = JSON.parse(document.getElementById('voice-note-config').textContent);
    const labels = config.labels;
    const q = selector => root.querySelector(selector);
    const form = q('[data-voice-upload]');
    const input = q('#voice-audio');
    let selected = null;
    let busy = false;
    q('[data-voice-fields]').disabled = false;
    const showError = message => { q('[data-error]').textContent = message; q('[data-error]').hidden = false; q('[data-error]').focus(); };
    const clearReport = () => {
        q('[data-report]').hidden = true;
        q('[data-transcript]').textContent = '';
        q('[data-missing]').hidden = true;
        root.querySelectorAll('[data-field]').forEach(field => { field.value = ''; field.classList.remove('is-missing'); });
        q('[data-error]').textContent = ''; q('[data-error]').hidden = true;
    };
    const choose = file => {
        if (busy) return;
        clearReport();
        selected = null;
        q('[data-selected]').hidden = true;
        q('[data-file-name]').textContent = ''; q('[data-file-size]').textContent = '';
        if (!file) { input.value = ''; return; }
        const error = fileError(file, config.maxBytes, config.extensions);
        if (error) { input.value = ''; showError(labels.errors[error]); return; }
        selected = file;
        q('[data-file-name]').textContent = file.name;
        q('[data-file-size]').textContent = new Intl.NumberFormat(config.locale, { style: 'unit', unit: 'kilobyte', maximumFractionDigits: 1 }).format(file.size / 1024);
        q('[data-selected]').hidden = false;
    };
    $(input).on('change', () => choose(input.files[0]));
    $(q('[data-remove]')).on('click', () => { choose(null); input.focus(); });
    $(q('[data-drop]')).on('dragover', event => { event.preventDefault(); if (!busy) q('[data-drop]').classList.add('is-dragging'); })
        .on('dragleave', () => q('[data-drop]').classList.remove('is-dragging'))
        .on('drop', event => { event.preventDefault(); q('[data-drop]').classList.remove('is-dragging'); if (!busy) choose(event.originalEvent.dataTransfer.files[0]); });
    $(root).on('input', '[data-field]', function () { this.classList.toggle('is-missing', !this.value.trim()); });
    $(q('[data-another]')).on('click', () => {
        if (busy) return;
        form.reset(); selected = null; choose(null); clearReport();
        q('[data-upload-section]').hidden = false; input.focus();
    });
    $(form).on('submit', async event => {
        event.preventDefault();
        if (busy) return;
        const invalid = fileError(selected, config.maxBytes, config.extensions);
        if (invalid) { showError(labels.errors[invalid]); return; }
        if (!q('#voice-consent').checked) { showError(labels.errors.consent); return; }
        clearReport(); busy = true;
        q('[data-voice-fields]').disabled = true;
        q('[data-spinner]').hidden = false;
        q('[data-button-text]').textContent = labels.waiting;
        q('[data-analyze]').setAttribute('aria-label', labels.waiting);
        root.setAttribute('aria-busy', 'true');
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), config.timeoutMs);
        try {
            const body = new FormData();
            body.append('_token', form.querySelector('[name="_token"]').value);
            body.append('audio', selected); body.append('fictional_consent', '1');
            const response = await fetch(form.action, { method: 'POST', body, signal: controller.signal, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            // Never echo an upstream/server body or diagnostic in the practitioner UI.
            if (!response.ok) throw new Error(response.status === 422 ? 'upload' : 'unavailable');
            const result = reportData(await response.json());
            q('[data-transcript]').textContent = result.transcript;
            root.querySelectorAll('[data-field]').forEach(field => {
                field.value = result.fields[field.dataset.field] ?? '';
                field.classList.toggle('is-missing', !field.value.trim());
            });
            q('[data-missing]').hidden = !result.missing;
            q('[data-report]').hidden = false; q('[data-upload-section]').hidden = true;
            q('#voice-complete').focus();
        } catch (error) {
            showError(labels.errors[['upload', 'unavailable'].includes(error.message) ? error.message : 'analysis']);
        } finally {
            clearTimeout(timer); busy = false;
            q('[data-voice-fields]').disabled = false;
            q('[data-spinner]').hidden = true;
            q('[data-button-text]').textContent = labels.analyze;
            q('[data-analyze]').removeAttribute('aria-label'); root.removeAttribute('aria-busy');
        }
    });
}
if (typeof document !== 'undefined') init();
