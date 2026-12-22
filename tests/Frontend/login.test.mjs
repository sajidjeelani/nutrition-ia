import { test } from 'node:test';
import assert from 'node:assert/strict';
import { showAuthenticationUnavailable, togglePasswordVisibility } from '../../resources/js/login.js';

test('login submission is cancelled and only the unavailable notice is displayed', () => {
    let cancelled = false;
    let focused = false;
    const feedback = {
        textContent: '',
        hidden: true,
        classList: { remove(name) { assert.equal(name, 'd-none'); feedback.hidden = false; } },
        focus() { focused = true; },
    };
    const form = {
        dataset: { unavailableMessage: 'Authentication is not available yet.' },
        querySelector(selector) { assert.equal(selector, '[data-login-feedback]'); return feedback; },
        get elements() { throw new Error('The preview must never read credentials.'); },
        submit() { throw new Error('The preview must never submit.'); },
    };
    showAuthenticationUnavailable({ preventDefault() { cancelled = true; } }, form);
    assert.equal(cancelled, true);
    assert.equal(feedback.textContent, form.dataset.unavailableMessage);
    assert.equal(feedback.hidden, false);
    assert.equal(focused, true);
});

test('password visibility toggles the input type, translated label and accessible state', () => {
    const attributes = {};
    const input = {
        type: 'password',
        get value() { throw new Error('The visibility toggle must not read the password.'); },
    };
    const button = {
        dataset: { show: 'Afficher', hide: 'Masquer', showLabel: 'Afficher le mot de passe', hideLabel: 'Masquer le mot de passe' },
        setAttribute(name, value) { attributes[name] = value; },
        textContent: 'Afficher',
    };
    togglePasswordVisibility(input, button);
    assert.equal(input.type, 'text');
    assert.equal(attributes['aria-pressed'], 'true');
    assert.equal(attributes['aria-label'], button.dataset.hideLabel);
    assert.equal(button.textContent, button.dataset.hide);
    togglePasswordVisibility(input, button);
    assert.equal(input.type, 'password');
    assert.equal(attributes['aria-pressed'], 'false');
    assert.equal(attributes['aria-label'], button.dataset.showLabel);
    assert.equal(button.textContent, button.dataset.show);
});
