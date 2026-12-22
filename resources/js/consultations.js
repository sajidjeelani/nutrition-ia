import {applyPreVisitSelection} from './previsit.js';
import { initConsultationScribes } from './consultation-scribe.js';
import { checkPatientForm } from './patients.js';

const normalise = value => String(value ?? '').normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase();
export function filterConsultations(records, { query = '', status = '', type = '', from = '', to = '', page = 1, pageSize = 6 } = {}) {
    const terms = normalise(query.trim()).split(/\s+/).filter(Boolean);
    const filtered = records.filter(row => terms.every(term => normalise(row.name).includes(term))
        && (!status || row.status === status) && (!type || row.type === type)
        && (!from || row.date >= from) && (!to || row.date <= to))
        .sort((a, b) => b.date.localeCompare(a.date));
    const size = Math.max(1, Math.floor(Number(pageSize)) || 6);
    const pages = Math.max(1, Math.ceil(filtered.length / size));
    const current = Math.max(1, Math.min(pages, Math.floor(Number(page)) || 1));
    return { items: filtered.slice((current - 1) * size, current * size), total: filtered.length, pages, page: current };
}

export function transcriptMatches(text, query) {
    return normalise(text).includes(normalise(query.trim()));
}
export function reviewCompletion(sections) {
    const done = sections.filter(section => section.reviewed && !section.flagged && section.text.trim()).length;
    return { done, total: sections.length, canApprove: sections.length > 0 && done === sections.length };
}

export function initConsultationPreviews($, bootstrap) {
    const studio = document.querySelector('[data-consultation-studio]');
    if (!studio) return;
    // Back/forward cache must not restore edited demonstration content after leaving.
    window.addEventListener('pageshow', event => { if (event.persisted) window.location.reload(); });
    const toast = () => bootstrap.Toast.getOrCreateInstance(document.getElementById('consultation-toast')).show();
    function modal(id) {
        const element = document.getElementById(id);
        const focus = document.activeElement;
        element.addEventListener('hidden.bs.modal', () => focus?.isConnected && focus.focus(), { once: true });
        bootstrap.Modal.getOrCreateInstance(element).show();
    }

    studio.querySelectorAll('[data-consultation-list]').forEach(root => {
        const rows = [...root.querySelectorAll('[data-consultation-row]')].map(element => ({ element, ...element.dataset }));
        let page = 1;
        const pagination = root.querySelector('[data-consultation-pagination]');
        function render() {
            const options = { page };
            root.querySelectorAll('[data-filter]').forEach(control => { options[control.dataset.filter] = control.value; });
            const result = filterConsultations(rows, options);
            page = result.page;
            rows.forEach(row => { row.element.hidden = true; });
            const body = root.querySelector('tbody');
            result.items.forEach(row => { row.element.hidden = false; body.append(row.element); });
            root.querySelector('[data-consultation-results]').hidden = !result.total;
            root.querySelector('[data-consultation-empty]').classList.toggle('d-none', Boolean(result.total));
            root.querySelector('[data-consultation-count]').textContent = root.dataset.count.replace(':count', result.total);
            pagination.replaceChildren();
            if (!result.total) return;
            const add = (label, target, disabled, current, ariaLabel) => {
                const item = document.createElement('li');
                item.className = 'page-item' + (current ? ' active' : '');
                const button = document.createElement('button');
                button.type = 'button'; button.className = 'page-link'; button.textContent = label;
                button.dataset.consultationPage = String(target); button.disabled = disabled;
                button.setAttribute('aria-label', ariaLabel);
                if (current) button.setAttribute('aria-current', 'page');
                item.append(button); pagination.append(item);
            };
            add('\u2039', page - 1, page === 1, false, root.dataset.previous);
            for (let i = 1; i <= result.pages; i++) add(String(i), i, false, i === page, root.dataset.page.replace(':page', i));
            add('\u203a', page + 1, page === result.pages, false, root.dataset.next);
        }
        $(root).on('input change', '[data-filter]', () => { page = 1; render(); });
        $(root).on('click', '[data-consultation-reset]', () => {
            root.querySelectorAll('[data-filter]').forEach(control => { control.value = ''; });
            page = 1; render(); root.querySelector('input').focus();
        });
        $(pagination).on('click', 'button', function () {
            page = Number(this.dataset.consultationPage); render();
            pagination.querySelector('[aria-current]')?.focus();
        });
        render();
    });

    function mountTranscript(scope) {
        scope.querySelectorAll('[data-transcript]').forEach(root => {
            const search = root.querySelector('[data-transcript-search]');
            const state = root.querySelector('[data-transcript-state]');
            const segments = [...root.querySelectorAll('[data-segment]')];
            const originals = segments.map(segment => segment.querySelector('[data-segment-original]').textContent);
            const reset = root.querySelector('[data-transcript-reset]');
            function render() {
                const mode = state?.value ?? 'populated';
                let visible = 0;
                segments.forEach(segment => {
                    const edit = segment.querySelector('[data-segment-edit]');
                    const text = edit?.value ?? segment.querySelector('[data-segment-original]').textContent;
                    segment.hidden = !transcriptMatches(text + ' ' + segment.querySelector('mark').textContent, search.value);
                    if (!segment.hidden) visible++;
                });
                root.querySelector('[data-transcript-segments]').hidden = mode !== 'populated';
                root.querySelector('[data-transcript-processing]').classList.toggle('d-none', mode !== 'processing');
                root.querySelector('[data-transcript-empty]').classList.toggle('d-none', !(mode === 'empty' || (mode === 'populated' && !visible)));
            }
            search.addEventListener('input', render);
            state?.addEventListener('change', render);
            segments.forEach((segment, index) => {
                const edit = segment.querySelector('[data-segment-edit]');
                edit?.addEventListener('input', () => {
                    const changed = edit.value !== originals[index];
                    segment.classList.toggle('is-edited', changed);
                    segment.querySelector('[data-segment-status]').textContent = changed ? root.dataset.edited : root.dataset.original;
                    render();
                });
            });
            if (reset) {
                reset.disabled = false;
                reset.addEventListener('click', () => {
                    segments.forEach((segment, index) => {
                        segment.querySelector('[data-segment-edit]').value = originals[index];
                        segment.classList.remove('is-edited');
                        segment.querySelector('[data-segment-status]').textContent = root.dataset.original;
                    });
                    render(); toast();
                });
            }
            render();
        });
    }
    mountTranscript(studio); initConsultationScribes(studio, $);

    const form = studio.querySelector('[data-consultation-setup]');
    if (form) {
        const select = form.querySelector('#setup-patient');
        const search = form.querySelector('#setup-search');
        function renderContext() {
            form.querySelectorAll('[data-previsit-brief]').forEach(brief=>{brief.hidden=brief.dataset.previsitPatient!==select.value;});
            studio.querySelectorAll('[data-setup-context]').forEach(context => { context.hidden = context.dataset.setupContext !== select.value; });
            studio.querySelector('[data-setup-no-patient]').hidden = Boolean(select.value);
        }
        select.addEventListener('change', renderContext);
        search.addEventListener('input', () => {
            [...select.options].forEach(option => { option.hidden = Boolean(option.value) && !transcriptMatches(option.textContent, search.value); });
            if (select.selectedOptions[0]?.hidden) { select.value = ''; renderContext(); }
        });
        form.addEventListener('submit', event => {
            event.preventDefault();
            const invalid = checkPatientForm(form);
            form.querySelector('[data-setup-errors]').classList.toggle('d-none', !invalid);
            if (invalid) { invalid.focus(); return; }
            const template = [...studio.querySelectorAll('[data-setup-template]')].find(item => item.dataset.setupTemplate === select.value);
            const target = studio.querySelector('[data-setup-workspace-target]');
            target.replaceChildren(template.content.cloneNode(true));
            const type = form.querySelector('#setup-type');
            const mode = form.querySelector('#setup-mode');
            target.querySelector('[data-context-type]').textContent = type.selectedOptions[0].textContent;
            target.querySelector('[data-context-mode]').textContent = mode.selectedOptions[0].textContent;
            const date = form.querySelector('#setup-date').value;
            const parts = date.split('-').map(Number);
            target.querySelector('[data-context-date]').textContent = new Intl.DateTimeFormat(form.dataset.locale, { dateStyle: 'medium' }).format(new Date(parts[0], parts[1] - 1, parts[2]));
            target.querySelector('[data-local-preparation]').hidden = false;
            target.querySelector('[data-local-reason]').textContent = form.querySelector('#setup-reason').value;
            target.querySelector('[data-local-notes]').textContent = form.querySelector('#setup-preparation').value;
            form.closest('.consultation-setup-grid').hidden = true;
            studio.querySelector('h1').textContent = form.dataset.workspaceTitle;
            const crumb = studio.querySelector('.breadcrumb li:last-child');
            if (crumb) crumb.textContent = form.dataset.workspaceTitle;
            studio.querySelector('.workspace-page-heading p:last-child').textContent = form.dataset.workspaceCopy;
            // The transition stays in this document. No form values enter URLs or storage.
            const locales = JSON.parse(template.dataset.locales);
            window.history.pushState(null, '', select.selectedOptions[0].dataset.url);
            document.querySelectorAll('.language-switch a').forEach(link => { link.href = locales[link.lang]; });
            window.addEventListener('popstate', () => window.location.reload(), { once: true });
            applyPreVisitSelection(form,target.querySelector('[data-scribe]'),select.value);
            mountTranscript(target); initConsultationScribes(target, $);
            window.scrollTo({ top: 0, behavior: 'instant' });
            const heading = studio.querySelector('h1'); heading.tabIndex = -1; heading.focus();
        });
        form.querySelector('[data-setup-fields]').disabled = false;
        renderContext();
    }

    const review = studio.querySelector('[data-note-review]');
    if (review) {
        const format = review.querySelector('[data-note-format]');
        const groups = [...review.querySelectorAll('[data-note-group]')];
        let active = groups[0];
        const sections = () => [...active.querySelectorAll('[data-note-section]')];
        const read = () => sections().map(section => ({
            reviewed: section.querySelector('[data-note-reviewed]').checked,
            flagged: section.querySelector('[data-note-flag]').checked,
            text: section.querySelector('[data-note-text]').value,
        }));
        function render() {
            const result = reviewCompletion(read());
            review.querySelector('progress').value = result.done;
            review.querySelector('[data-review-count]').textContent = review.dataset.count.replace(':done', result.done).replace(':total', result.total);
            review.querySelector('[data-review-status]').textContent = result.canApprove ? review.dataset.reviewed : review.dataset.draft;
            review.querySelector('[data-preview-approval]').disabled = !result.canApprove;
            review.querySelector('[data-approval-blocked]').hidden = result.canApprove;
            sections().forEach(section => {
                const flag = section.querySelector('[data-note-flag]').checked;
                section.classList.toggle('is-flagged', flag);
                section.classList.toggle('is-reviewed', section.querySelector('[data-note-reviewed]').checked && !flag);
            });
        }
        format.addEventListener('change', () => {
            active = groups.find(group => group.dataset.noteGroup === format.value);
            groups.forEach(group => { group.hidden = group !== active; }); render();
        });
        review.querySelectorAll('[data-note-reviewed], [data-note-flag]').forEach(control => { control.disabled = false; });
        $(review).on('change', '[data-note-reviewed], [data-note-flag]', function () {
            if (this.matches('[data-note-flag]') && this.checked) this.closest('[data-note-section]').querySelector('[data-note-reviewed]').checked = false;
            render();
        });
        $(review).on('input', '[data-note-text]', function () {
            this.closest('[data-note-section]').querySelector('[data-note-reviewed]').checked = false; render();
        });
        review.querySelector('[data-preview-approval]').addEventListener('click', () => {
            if (reviewCompletion(read()).canApprove) modal('consultation-notice');
        });
        const draft = review.querySelector('[data-return-draft]'); draft.disabled = false;
        draft.addEventListener('click', () => modal('consultation-return-draft'));
        document.querySelector('[data-confirm-draft]').addEventListener('click', () => {
            review.querySelectorAll('[data-note-reviewed], [data-note-flag]').forEach(control => { control.checked = false; });
            bootstrap.Modal.getInstance(document.getElementById('consultation-return-draft')).hide(); render(); toast();
        });
        render();
    }
}
