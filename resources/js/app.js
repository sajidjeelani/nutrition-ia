import {initAccess} from './access.js';
import {initStoredMaterials} from './stored-materials.js';
import {initStoredPlans} from './stored-plan.js';
import {initStoredScribes} from './stored-scribe.js';
import {initEngagementPreviews} from './patient-engagement.js';
import $ from 'jquery';
import * as bootstrap from 'bootstrap';
import { initMarketing } from './marketing';
import { initLoginPreview } from './login';
import { initPatientPreviews } from './patients';
import { initConsultationPreviews } from './consultations';
import { initAppointmentPreviews } from './appointments';

window.$ = window.jQuery = $;
window.bootstrap = bootstrap;

$.ajaxSetup({
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
    },
});

$('.language-switch a').on('click', function () {
    this.hash = window.location.hash;
});

initStoredPlans($,bootstrap);
initStoredScribes();
initStoredMaterials($,bootstrap);
initEngagementPreviews($);
initMarketing(bootstrap);
initLoginPreview($);
initPatientPreviews($, bootstrap);
initConsultationPreviews($, bootstrap);
initAppointmentPreviews($, bootstrap);

const ciqualResults = document.querySelector('[data-ciqual-results-modal]');
if (ciqualResults) bootstrap.Modal.getOrCreateInstance(ciqualResults).show();

$('[data-patient-delete-modal]').on('show.bs.modal', function () {
    this.querySelector('form').reset();
});

$('[data-toast-trigger]').on('click', function () {
    const toast = document.getElementById(this.dataset.toastTrigger);
    if (toast) bootstrap.Toast.getOrCreateInstance(toast).show();
});

$('[data-confirm-action]').on('click', function () {
    const modal = this.closest('.modal');
    const result = document.querySelector('#modal-result');
    $(modal).one('hidden.bs.modal', () => {
        if (result) result.textContent = modal.dataset.confirmedText;
    });
    bootstrap.Modal.getInstance(modal)?.hide();
});

$('[data-showcase-form]').on('submit', function (event) {
    event.preventDefault();
    const form = this;
    const result = form.querySelector('[data-form-result]');
    const email = form.querySelector('[type="email"]');
    if (form.checkValidity() && email?.validity.valid) {
        result.textContent = result.dataset.success;
    } else {
        form.reportValidity();
        result.textContent = result.dataset.error;
    }
});

function filterTable() {
    const query = ($('#table-search').val() || '').toString().trim().toLocaleLowerCase();
    const status = $('#filter-status').val();
    let visible = 0;
    $('[data-table-row]').each(function () {
        const show = this.textContent.toLocaleLowerCase().includes(query)
            && (!status || this.dataset.status === status);
        $(this).toggle(show);
        if (show) visible += 1;
    });
    const count = document.querySelector('[data-table-count]');
    if (count) count.textContent = count.dataset.count.replace(':count', visible);
}

$('#table-search').on('input', filterTable);
$('[data-table-filter]').on('change', filterTable);

function closeSidebar(shell) {
    const sidebar = shell.querySelector('[data-sidebar]');
    const backdrop = shell.querySelector('[data-sidebar-close]');
    const toggle = shell.querySelector('[data-sidebar-toggle]');
    sidebar?.classList.remove('is-open');
    backdrop?.classList.remove('is-visible');
    toggle?.setAttribute('aria-expanded', 'false');
}

$(document).on('click', '[data-sidebar-toggle]', function () {
    const shell = this.closest('[data-layout-shell]');
    if (!shell) return;

    const sidebar = shell.querySelector('[data-sidebar]');
    const backdrop = shell.querySelector('[data-sidebar-close]');
    if (window.matchMedia('(max-width: 767.98px)').matches) {
        const isOpen = sidebar?.classList.toggle('is-open') ?? false;
        backdrop?.classList.toggle('is-visible', isOpen);
        this.setAttribute('aria-expanded', String(isOpen));
    } else {
        const isCollapsed = shell.classList.toggle('is-sidebar-collapsed');
        this.setAttribute('aria-expanded', String(!isCollapsed));
    }
});

$(document).on('click', '[data-sidebar-close]', function () {
    const shell = this.closest('[data-layout-shell]');
    if (shell) closeSidebar(shell);
});

$(document).on('click', '[data-sidebar] a', function () {
    if (!window.matchMedia('(max-width: 767.98px)').matches) return;
    const shell = this.closest('[data-layout-shell]');
    if (shell) closeSidebar(shell);
});

$(document).on('keydown', function (event) {
    if (event.key === 'Escape') {
        document.querySelectorAll('[data-layout-shell]').forEach(closeSidebar);
    }
});

initAccess($);
