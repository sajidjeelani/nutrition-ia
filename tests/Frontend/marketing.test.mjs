import { test } from 'node:test';
import assert from 'node:assert/strict';
import { initMarketing } from '../../resources/js/marketing.js';

function classes(initial = []) {
    const values = new Set(initial);
    return {
        add: (...items) => items.forEach(item => values.add(item)),
        contains: item => values.has(item),
        toggle: (item, enabled) => enabled ? values.add(item) : values.delete(item),
    };
}

function environment({ reduced = false, marketing = true } = {}) {
    const events = {};
    const header = { classList: classes() };
    const target = {
        classList: classes(), dataset: {}, style: { setProperty() {} },
        getBoundingClientRect: () => ({ top: 1400 }),
    };
    target.parentElement = { children: [target] };
    const preference = { matches: reduced, addEventListener: (_, callback) => { events.motion = callback; } };
    globalThis.document = {
        body: { classList: classes(marketing ? ['marketing-site'] : []) },
        documentElement: { classList: classes() },
        querySelector: () => header,
        querySelectorAll: () => [target],
        getElementById: () => null,
        addEventListener: (event, callback) => { events[event] = callback; },
    };
    globalThis.window = {
        matchMedia: () => preference,
        scrollY: 0, innerHeight: 800,
        location: { hash: '', origin: 'http://localhost', pathname: '/fr' },
        addEventListener: (event, callback) => { events[event] = callback; },
        requestAnimationFrame: callback => callback(),
        IntersectionObserver: true,
    };
    let observer;
    globalThis.IntersectionObserver = class {
        constructor(callback) { this.callback = callback; this.observed = new Set(); observer = this; }
        observe(element) { this.observed.add(element); }
        unobserve(element) { this.observed.delete(element); }
        disconnect() { this.observed.clear(); }
    };
    return { events, header, target, preference, observer: () => observer };
}

test('marketing enhancements do not run on application previews', () => {
    const context = environment({ marketing: false });
    initMarketing({});
    assert.equal(context.observer(), undefined);
    assert.equal(document.documentElement.classList.contains('marketing-document'), false);
});

test('reduced motion keeps off-screen content visible without an observer', () => {
    const context = environment({ reduced: true });
    initMarketing({});
    assert.equal(context.observer(), undefined);
    assert.equal(context.target.classList.contains('will-reveal'), false);
    assert.equal(context.target.classList.contains('is-revealed'), true);
});

test('scroll reveals retain transition styling and stop observing revealed content', () => {
    const context = environment();
    initMarketing({});
    const observer = context.observer();
    assert.equal(context.target.classList.contains('will-reveal'), true);
    observer.callback([{ target: context.target, isIntersecting: true }]);
    assert.equal(context.target.classList.contains('is-revealed'), true);
    assert.equal(context.target.classList.contains('will-reveal'), true);
    assert.equal(observer.observed.size, 0);
});

test('changing motion preferences reveals waiting content and header follows scroll state', () => {
    const context = environment();
    initMarketing({});
    context.preference.matches = true;
    context.events.motion();
    assert.equal(context.target.classList.contains('is-revealed'), true);
    assert.equal(context.observer().observed.size, 0);
    window.scrollY = 40;
    context.events.scroll();
    assert.equal(context.header.classList.contains('is-scrolled'), true);
});
