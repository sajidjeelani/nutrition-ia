/** Static patient-preview interactions. Nothing is persisted or sent to a server. */
const normalise = value => String(value ?? '').normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase();

export function selectPatientPage(records, { query = '', status = '', sort = 'name_asc', page = 1, pageSize = 5, locale = 'fr' } = {}) {
    const terms = normalise(query.trim()).split(/\s+/).filter(Boolean);
    const filtered = records.filter(record =>
        (!status || record.status === status)
        && terms.every(term => normalise([record.name, record.email, record.phone].join(' ')).includes(term)));
    const collator = new Intl.Collator(locale, { sensitivity: 'base', numeric: true });
    filtered.sort((a, b) => {
        if (sort === 'last_desc' || sort === 'next_asc') {
            const key = sort === 'last_desc' ? 'last' : 'next';
            if (!a[key] && b[key]) return 1;
            if (a[key] && !b[key]) return -1;
            if (a[key] !== b[key]) return sort === 'last_desc'
                ? String(b[key]).localeCompare(String(a[key]))
                : String(a[key]).localeCompare(String(b[key]));
        }
        return collator.compare(a.name, b.name) * (sort === 'name_desc' ? -1 : 1);
    });
    const size = Math.max(1, Math.floor(Number(pageSize)) || 5);
    const pages = Math.max(1, Math.ceil(filtered.length / size));
    const current = Math.min(pages, Math.max(1, Math.floor(Number(page)) || 1));
    return { items: filtered.slice((current - 1) * size, current * size), total: filtered.length, page: current, pages, pageSize: size };
}

export function checkPatientForm(form) {
    const controls = [...form.querySelectorAll('input, select, textarea')];
    let firstInvalid = null;
    controls.forEach(control => {
        control.setCustomValidity?.('');
        if (control.required && control.type === 'text' && !control.value.trim()) {
            control.setCustomValidity(form.querySelector('#' + control.id + '-error')?.textContent.trim() || ' ');
        }
        const invalid = !control.checkValidity();
        control.classList.toggle('is-invalid', invalid);
        control.setAttribute('aria-invalid', String(invalid));
        if (invalid) {
            control.setAttribute('aria-describedby', control.id + '-error');
            firstInvalid ??= control;
        } else {
            control.removeAttribute('aria-describedby');
        }
    });
    return firstInvalid;
}

export function initPatientPreviews($, bootstrap) {
    if (!document.body.classList.contains('patient-management')) return;

    const $toast = $('#patient-ui-toast');
    function showToast(message) {
        if (message) $toast.find('[data-patient-toast-copy]').text(message);
        if ($toast[0]) bootstrap.Toast.getOrCreateInstance($toast[0]).show();
    }
    function openModal(modal) {
        const previousFocus = document.activeElement;
        modal.addEventListener('hidden.bs.modal', () => {
            if (previousFocus?.isConnected) previousFocus.focus();
        }, { once: true });
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }

    $('[data-patient-list]').each(function () {
        const root = this;
        const $root = $(root);
        const rows = [...root.querySelectorAll('[data-patient-row]')].map(element => ({
            element, id: element.dataset.id, name: element.dataset.name, email: element.dataset.email,
            phone: element.dataset.phone, status: element.dataset.status, last: element.dataset.last, next: element.dataset.next,
        }));
        let page = 1;
        let loading = false;
        const $pagination = $root.find('[data-patient-pagination]');
        const $count = $root.find('[data-patient-count]');
        const options = () => ({
            query: $root.find('#patient-search').val() ?? '',
            status: $root.find('#patient-status').val() ?? '',
            sort: $root.find('#patient-sort').val() ?? 'name_asc',
            locale: root.dataset.locale, page,
        });
        function pageButton(label, target, disabled = false, current = false, accessibleLabel = label) {
            const $button = $('<button>', { type: 'button', class: 'page-link', text: label })
                .attr('data-patient-page', target).attr('aria-label', accessibleLabel).prop('disabled', disabled);
            if (current) $button.attr('aria-current', 'page');
            return $('<li>', { class: 'page-item' + (disabled ? ' disabled' : '') + (current ? ' active' : '') }).append($button);
        }
        function render() {
            $root.find('[data-patient-loading-state]').toggleClass('d-none', !loading);
            if (loading) {
                $root.find('[data-patient-results], [data-patient-empty], .patient-list-footer').addClass('d-none');
                $root.attr('aria-busy', 'true');
                return;
            }
            const result = selectPatientPage(rows, options());
            page = result.page;
            rows.forEach(row => { row.element.hidden = true; });
            const body = root.querySelector('tbody');
            result.items.forEach(row => { row.element.hidden = false; body.append(row.element); });
            $root.attr('aria-busy', 'false');
            $root.find('[data-patient-results]').toggleClass('d-none', result.total === 0);
            $root.find('[data-patient-empty]').toggleClass('d-none', result.total !== 0);
            $root.find('.patient-list-footer').removeClass('d-none');
            const from = result.total ? (page - 1) * result.pageSize + 1 : 0;
            const to = result.total ? from + result.items.length - 1 : 0;
            const range = result.total === 1 ? root.dataset.rangeOne : root.dataset.range;
            $count.text(range.replace(':from', from).replace(':to', to).replace(':total', result.total));
            $pagination.empty();
            if (!result.total) return;
            $pagination.append(pageButton('‹', page - 1, page === 1, false, root.dataset.previous));
            for (let n = 1; n <= result.pages; n += 1) {
                $pagination.append(pageButton(String(n), n, false, page === n, root.dataset.pageLabel.replace(':page', n)));
            }
            $pagination.append(pageButton('›', page + 1, page === result.pages, false, root.dataset.next));
        }
        $root.find('#patient-search').on('input', () => { page = 1; render(); });
        $root.find('#patient-status, #patient-sort').on('change', () => { page = 1; render(); });
        $root.find('[data-patient-reset]').on('click', () => {
            $root.find('#patient-search, #patient-status').val('');
            $root.find('#patient-sort').val('name_asc');
            page = 1; render();
            $root.find('#patient-search').trigger('focus');
        });
        $pagination.on('click', '[data-patient-page]', function () {
            page = Number(this.dataset.patientPage);
            render();
            $pagination.find('[aria-current="page"]').trigger('focus');
        });
        $root.find('[data-patient-loading]').prop('disabled', false).on('click', function () {
            if (loading) return;
            loading = true; this.disabled = true; render();
            window.setTimeout(() => {
                loading = false; this.disabled = false; render();
                showToast(root.dataset.loadingDone);
            }, 700);
        });
        $root.find('[data-patient-toast]').prop('disabled', false).on('click', () => showToast(root.dataset.toastCopy));
        render();
    });

    $('[data-patient-preview]').prop('disabled', false).on('click', function () {
        const modal = document.getElementById('patient-preview-modal');
        if (!modal) return;
        const type = ['action', 'note', 'document'].includes(this.dataset.patientPreview) ? this.dataset.patientPreview : 'action';
        modal.querySelector('.modal-title').textContent = modal.dataset[type + 'Title'];
        modal.querySelector('[data-patient-modal-copy]').textContent = modal.dataset[type + 'Copy'];
        openModal(modal);
    });

    $('[data-patient-form]').each(function () {
        const form = this;
        const $form = $(form);
        $form.on('submit', event => {
            event.preventDefault();
            const invalid = checkPatientForm(form);
            $form.find('[data-patient-form-errors]').toggleClass('d-none', !invalid);
            form.dataset.checked = 'true';
            if (invalid) {
                invalid.focus();
                return;
            }
            const modal = document.getElementById('patient-form-preview');
            if (modal) openModal(modal);
            showToast();
        });
        $form.on('input change', 'input, select, textarea', () => {
            if (form.dataset.checked === 'true') {
                const invalid = checkPatientForm(form);
                $form.find('[data-patient-form-errors]').toggleClass('d-none', !invalid);
            }
        });
        $form.find('[data-patient-fields], [data-patient-validate]').prop('disabled', false);
    });

    const tabs = document.querySelectorAll('.patient-profile-tabs [data-bs-toggle="tab"]');
    function selectHashTab() {
        tabs.forEach(tab => {
            if (tab.dataset.bsTarget === window.location.hash) bootstrap.Tab.getOrCreateInstance(tab).show();
        });
    }
    tabs.forEach(tab => tab.addEventListener('shown.bs.tab', () => {
        window.history.replaceState(null, '', window.location.pathname + window.location.search + tab.dataset.bsTarget);
    }));
    window.addEventListener('hashchange', selectHashTab);
    selectHashTab();

    const toggle = document.querySelector('[data-sidebar-toggle]');
    const shell = document.querySelector('[data-layout-shell]');
    const desktop = window.matchMedia('(min-width: 768px)');
    function syncSidebar() {
        if (!toggle || !shell) return;
        const sidebar = shell.querySelector('[data-sidebar]');
        if (desktop.matches) {
            sidebar?.classList.remove('is-open');
            shell.querySelector('[data-sidebar-close]')?.classList.remove('is-visible');
        }
        toggle.setAttribute('aria-expanded', String(desktop.matches
            ? !shell.classList.contains('is-sidebar-collapsed')
            : sidebar?.classList.contains('is-open') ?? false));
    }
    desktop.addEventListener('change', syncSidebar);
    syncSidebar();
}

