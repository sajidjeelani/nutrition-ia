import { test } from 'node:test';
import assert from 'node:assert/strict';
import { selectPatientPage, checkPatientForm } from '../../resources/js/patients.js';

const records = [
    { id: 'lea', name: 'Martin Léa', email: 'lea@example.test', phone: '00 00 00 00 01', status: 'active', last: '2026-10-28', next: '2026-11-18' },
    { id: 'nora', name: 'Petit Nora', email: 'nora@example.test', phone: '00 00 00 00 02', status: 'followup', last: '2026-10-22', next: '' },
    { id: 'alex', name: 'Moreau Alex', email: 'alex@example.test', phone: '00 00 00 00 03', status: 'active', last: '2026-10-30', next: '2026-11-17' },
    { id: 'hugo', name: 'Marchand Hugo', email: 'hugo@example.test', phone: '00 00 00 00 04', status: 'archived', last: '2026-08-24', next: '' },
];

test('search matches accents, first/last name order, contact details and status together', () => {
    assert.deepEqual(selectPatientPage(records, { query: 'LEA martin', status: 'active' }).items.map(p => p.id), ['lea']);
    assert.deepEqual(selectPatientPage(records, { query: 'nora@example.test' }).items.map(p => p.id), ['nora']);
    assert.equal(selectPatientPage(records, { query: 'Nora', status: 'active' }).total, 0);
});

test('sorts dates correctly and always leaves missing appointments last', () => {
    assert.deepEqual(selectPatientPage(records, { sort: 'last_desc' }).items.map(p => p.id), ['alex', 'lea', 'nora', 'hugo']);
    assert.deepEqual(selectPatientPage(records, { sort: 'next_asc' }).items.map(p => p.id), ['alex', 'lea', 'hugo', 'nora']);
    assert.deepEqual(selectPatientPage(records, { sort: 'name_desc' }).items.map(p => p.id), ['nora', 'alex', 'lea', 'hugo']);
});

test('pagination clamps out-of-range pages and handles empty results without mutating fixtures', () => {
    const snapshot = JSON.stringify(records);
    const result = selectPatientPage(records, { page: 99, pageSize: 2 });
    assert.equal(result.page, 2);
    assert.equal(result.pages, 2);
    assert.equal(result.items.length, 2);
    const empty = selectPatientPage(records, { query: 'missing', page: 5 });
    assert.equal(empty.total, 0);
    assert.equal(empty.page, 1);
    assert.deepEqual(empty.items, []);
    assert.equal(JSON.stringify(records), snapshot);
});

test('validation returns the first invalid control and connects its error for assistive technology', () => {
    function field(id, valid) {
        const attributes = {};
        return { id, attributes, valid,
            checkValidity() { return this.valid; },
            classList: { toggle() {} },
            setAttribute(name, value) { attributes[name] = value; },
            removeAttribute(name) { delete attributes[name]; },
        };
    }
    const first = field('patient-first-name', true);
    const email = field('patient-email', false);
    const form = { querySelectorAll: () => [first, email] };
    assert.equal(checkPatientForm(form), email);
    assert.equal(email.attributes['aria-invalid'], 'true');
    assert.equal(email.attributes['aria-describedby'], 'patient-email-error');
    email.valid = true;
    assert.equal(checkPatientForm(form), null);
    assert.equal(email.attributes['aria-invalid'], 'false');
    assert.equal(email.attributes['aria-describedby'], undefined);
});

test('required names containing only whitespace are rejected with the localized field message', () => {
    let message = '';
    const field = {
        id: 'patient-first-name', type: 'text', value: '   ', required: true,
        setCustomValidity(value) { message = value; },
        checkValidity() { return message === ''; },
        classList: { toggle() {} }, setAttribute() {}, removeAttribute() {},
    };
    const form = {
        querySelectorAll: () => [field],
        querySelector: () => ({ textContent: 'Veuillez renseigner ce champ.' }),
    };
    assert.equal(checkPatientForm(form), field);
    assert.equal(message, 'Veuillez renseigner ce champ.');
    field.value = 'Léa';
    assert.equal(checkPatientForm(form), null);
    assert.equal(message, '');
});
