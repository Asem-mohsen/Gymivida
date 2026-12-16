// Run by tests/Feature/MetaPixelTest.php, which renders real pages and passes their HTML in
// GV_PAGE_PIXEL_ON / GV_PAGE_PIXEL_OFF (META_PIXEL_ENABLED on / off). Standalone runs skip.
//
// Runs the page's inline <head> scripts, cookie-consent.js and demo.js against a fake DOM
// that records every script the page inserts, i.e. every request to connect.facebook.net.
'use strict';

const test = require('node:test');
const assert = require('node:assert');
const path = require('node:path');
const vm = require('node:vm');
const fs = require('node:fs');

const PIXEL_ID = '1685090403358302';
const EVENT_ID = '3f1c2b1e-4a7d-4c3e-9b2a-1d2e3f4a5b6c';
const JS = (f) => fs.readFileSync(path.join(__dirname, '../../public/assets/js', f), 'utf8');
const ON = process.env.GV_PAGE_PIXEL_ON;
const OFF = process.env.GV_PAGE_PIXEL_OFF;
const skip = !ON || !OFF ? 'run from tests/Feature/MetaPixelTest.php' : false;

const CONSENT = {
  essential: 'gv_consent=' + encodeURIComponent('{"v":1,"analytics":false,"marketing":false,"ts":1}'),
  analytics: 'gv_consent=' + encodeURIComponent('{"v":1,"analytics":true,"marketing":false,"ts":1}'),
  marketing: 'gv_consent=' + encodeURIComponent('{"v":1,"analytics":true,"marketing":true,"ts":1}'),
};

/** Inline <script> blocks (no src) of the page's <head>, in order. */
function headScripts(file) {
  const html = fs.readFileSync(file, 'utf8');
  const head = html.slice(0, html.indexOf('</head>'));
  return [...head.matchAll(/<script>([\s\S]*?)<\/script>/g)].map((m) => m[1]);
}

const plain = (v) => JSON.parse(JSON.stringify(v));

/** A browser with the given cookie string after the page's <head> has run. */
function browser(file, cookie) {
  const requests = [];
  const listeners = {};
  const clicks = {};
  const button = (choice) => ({
    getAttribute: () => choice,
    addEventListener: (type, fn) => { clicks[choice] = fn; },
  });
  const banner = {
    hidden: true,
    querySelectorAll: () => ['essential', 'analytics', 'marketing'].map(button),
  };
  const elements = {};
  const document = {
    cookie: cookie || '',
    createElement: (tag) => ({ tagName: tag }),
    getElementsByTagName: () => [{ parentNode: { insertBefore: (el) => requests.push(el.src) } }],
    addEventListener: (type, fn) => { (listeners[type] = listeners[type] || []).push(fn); },
    getElementById: (id) => (id === 'cookie-consent' ? banner : elements[id] || null),
    querySelectorAll: () => [],
  };
  const window = vm.createContext({
    document,
    location: { protocol: 'https:', hostname: 'gymivida.pyraven.com', href: 'https://gymivida.pyraven.com/en' },
    URL,
    Date,
    JSON,
    Promise,
    setTimeout,
    console,
  });
  window.window = window;
  for (const code of headScripts(file)) vm.runInContext(code, window);

  const fbqCalls = () => (window.fbq ? plain(window.fbq.queue.map((args) => Array.from(args))) : []);
  return {
    window,
    document,
    elements,
    requests,
    fbqCalls,
    metaRequests: () => requests.filter((src) => /facebook\.(net|com)/.test(String(src))),
    run: (code) => vm.runInContext(code, window),
    ready: () => (listeners.DOMContentLoaded || []).forEach((fn) => fn()),
    choose: (choice) => clicks[choice](),
  };
}

const FBEVENTS = 'https://connect.facebook.net/en_US/fbevents.js';
const BASE_CALLS = [['set', 'autoConfig', false, PIXEL_ID], ['init', PIXEL_ID], ['track', 'PageView']];

test('stored "Analytics + marketing": the pixel loads at page load with PageView', { skip }, () => {
  const b = browser(ON, CONSENT.marketing + '; _ga=GA1.1.1.2');
  assert.deepStrictEqual(b.metaRequests(), [FBEVENTS]);
  assert.deepStrictEqual(b.fbqCalls(), BASE_CALLS);
});

test('any other stored choice, or none: no request to Meta', { skip }, () => {
  const cookies = {
    none: '',
    essential: CONSENT.essential,
    analytics: CONSENT.analytics,
    'old banner "granted"': 'gv_consent=granted',
    'old banner "denied"': 'gv_consent=denied',
    'marketing without analytics': 'gv_consent=' + encodeURIComponent('{"v":1,"analytics":false,"marketing":true,"ts":1}'),
    garbage: 'gv_consent=%7Bnot-json',
  };
  for (const [why, cookie] of Object.entries(cookies)) {
    const b = browser(ON, cookie);
    assert.deepStrictEqual(b.metaRequests(), [], why);
    assert.strictEqual(b.window.fbq, undefined, why);
    // A direct call can't load it either.
    b.window.gvLoadMetaPixel();
    assert.deepStrictEqual(b.metaRequests(), [], `${why}: gvLoadMetaPixel() checks consent itself`);
  }
});

test('the pixel loads the moment the visitor picks "Analytics + marketing" in the banner', { skip }, () => {
  const b = browser(ON, '');
  b.run(JS('cookie-consent.js'));
  b.ready();

  b.choose('essential');
  b.choose('analytics');
  assert.deepStrictEqual(b.metaRequests(), [], 'other choices load nothing');

  b.choose('marketing');
  assert.deepStrictEqual(b.metaRequests(), [FBEVENTS]);
  assert.deepStrictEqual(b.fbqCalls(), BASE_CALLS);

  b.choose('marketing');
  assert.deepStrictEqual(b.metaRequests(), [FBEVENTS], 'loaded once');
});

test('after a downgrade nothing loads on the next page, and nothing more is sent on this one', { skip }, () => {
  const b = browser(ON, CONSENT.marketing);
  b.run(JS('cookie-consent.js'));
  b.ready();
  b.choose('essential');
  b.window.gvMetaTrack('Lead', [{ name: 'demo_started', event_id: EVENT_ID }], 'demo_started');
  assert.deepStrictEqual(b.fbqCalls(), BASE_CALLS, 'no Lead after withdrawing on this page');

  const next = browser(ON, b.document.cookie);
  assert.deepStrictEqual(next.metaRequests(), []);
});

test('with META_PIXEL_ENABLED off, even "Analytics + marketing" sends nothing to Meta', { skip }, () => {
  const b = browser(OFF, CONSENT.marketing);
  b.run(JS('cookie-consent.js'));
  b.ready();
  b.choose('marketing');
  assert.deepStrictEqual(b.metaRequests(), []);
  assert.strictEqual(b.window.fbq, undefined);
  assert.strictEqual(b.window.gvLoadMetaPixel, undefined);
});

test('gvMetaTrack sends the event with the API event_id, and nothing without one', { skip }, () => {
  const b = browser(ON, CONSENT.marketing);
  const events = [{ name: 'gym_registration_submitted', event_id: EVENT_ID }];

  b.window.gvMetaTrack('CompleteRegistration', events, 'gym_registration_submitted');
  b.window.gvMetaTrack('Lead', events, 'demo_started');
  b.window.gvMetaTrack('Lead', undefined, 'demo_started');

  assert.deepStrictEqual(b.fbqCalls().slice(BASE_CALLS.length), [
    ['track', 'CompleteRegistration', {}, { eventID: EVENT_ID }],
  ]);
});

// ---- demo.js: Lead only after the API answered success ----

function demoPage(b, fetchImpl) {
  const field = (value) => ({ value, classList: { toggle() {} }, setAttribute() {}, removeAttribute() {} });
  const handlers = {};
  b.elements['demo-form'] = {
    action: '/en/demo',
    elements: { gym_name: field('Iron Temple'), visitor_name: field('Rania Haddad'), country: field('EG') },
    querySelector: () => null,
    addEventListener: (type, fn) => { handlers[type] = fn; },
  };
  const navigations = [];
  b.window.GymDemo = { formAvailable: true, i18n: {} };
  b.window.fetch = fetchImpl;
  b.window.FormData = function () {};
  b.window.addEventListener = () => {};
  b.window.location.assign = (url) => navigations.push(url);
  b.run(JS('demo.js'));
  return {
    submit: () => handlers.submit({ preventDefault() {} }),
    navigations,
  };
}

const json = (status, body) => Promise.resolve({ ok: status >= 200 && status < 300, status, json: () => Promise.resolve(body) });
const settle = () => new Promise((resolve) => setTimeout(resolve, 20));
const lead = (b) => b.fbqCalls().filter((c) => c[1] === 'Lead');

test('demo: Lead with the event_id after a successful start, never on the attempt', { skip }, async () => {
  const b = browser(ON, CONSENT.marketing);
  let resolveFetch;
  const page = demoPage(b, () => new Promise((r) => { resolveFetch = r; }));

  page.submit();
  assert.deepStrictEqual(lead(b), [], 'not on the attempt');

  resolveFetch({ ok: true, status: 200, json: () => Promise.resolve({ success: true, redirect: '/en/demo/launch', analytics: { events: [{ name: 'demo_started', event_id: EVENT_ID }] } }) });
  await settle();
  assert.deepStrictEqual(lead(b), [['track', 'Lead', {}, { eventID: EVENT_ID }]]);
});

test('demo: no Lead when the API fails or the request errors', { skip }, async () => {
  const responses = {
    'validation error': () => json(422, { success: false, errors: { gym_name: 'x' } }),
    'server error': () => json(502, { success: false, message: 'x' }),
    '200 without success': () => json(200, { success: false }),
    'network error': () => Promise.reject(new Error('offline')),
  };
  for (const [why, fetchImpl] of Object.entries(responses)) {
    const b = browser(ON, CONSENT.marketing);
    demoPage(b, fetchImpl).submit();
    await settle();
    assert.deepStrictEqual(lead(b), [], why);
  }
});

test('registration: CompleteRegistration is sent only after the submit call succeeded', { skip }, () => {
  // registration.js needs the whole form; check the order of the final-submit branch instead.
  const src = JS('registration.js');
  const submitCall = src.indexOf('await api(cfg.routes.submit');
  const guard = src.indexOf('if (!response.ok || !json.success)', submitCall);
  const track = src.indexOf("window.gvMetaTrack('CompleteRegistration', json.analytics && json.analytics.events, 'gym_registration_submitted')", submitCall);
  assert.ok(submitCall > 0 && guard > submitCall, 'success guard follows the submit call');
  assert.ok(track > guard, 'the event comes after the guard returned on failure');
  assert.strictEqual(src.split("gvMetaTrack('CompleteRegistration'").length - 1, 1, 'sent from one place only');
});
