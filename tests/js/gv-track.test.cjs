// node --test tests/js/  (also run by tests/Feature/GvTrackScriptTest.php)
'use strict';

const test = require('node:test');
const assert = require('node:assert');
const path = require('node:path');
const vm = require('node:vm');
const fs = require('node:fs');

const SCRIPT = path.join(__dirname, '../../public/assets/js/gv-track.js');
// A plain browser script (package.json is "type": "module", so it can't be require()d):
// with a `module` object in scope it exports its pure functions instead of touching window.
const exported = { exports: null };
vm.runInNewContext(fs.readFileSync(SCRIPT, 'utf8'), { module: exported });
const { gvRoute, eventIdFor, SERVER_SIDE_EVENTS } = exported.exports;

// Arrays from the vm context have another realm's prototype: compare plain copies.
const plain = (v) => JSON.parse(JSON.stringify(v));
const route = (name, cfg) => plain(gvRoute(name, cfg));

const NEW = 'G-X1VS4J5MM1';
const OLD = 'G-PFHL9QBPBY';

test('server-side conversions are never sent to the new property', () => {
  assert.deepStrictEqual(plain(SERVER_SIDE_EVENTS), ['demo_started', 'gym_registration_submitted']);
  for (const name of SERVER_SIDE_EVENTS) {
    assert.deepStrictEqual(route(name, { ga4: NEW, legacy: OLD }), [OLD], `${name} during the overlap: legacy only`);
    assert.deepStrictEqual(route(name, { ga4: NEW, legacy: null }), [], `${name} after the overlap: nowhere`);
    assert.deepStrictEqual(route(name, { ga4: NEW, legacy: NEW }), [], `${name} when legacy is misconfigured as the new ID`);
  }
});

test('other events go once to each property', () => {
  assert.deepStrictEqual(route('demo_cta_clicked', { ga4: NEW, legacy: OLD }), [NEW, OLD]);
  assert.deepStrictEqual(route('demo_cta_clicked', { ga4: NEW, legacy: null }), [NEW]);
  assert.deepStrictEqual(route('demo_cta_clicked', { ga4: NEW, legacy: NEW }), [NEW]);
  assert.deepStrictEqual(route('demo_cta_clicked', {}), []);
});

test('event_id lookup', () => {
  const events = [{ name: 'demo_started', event_id: 'abc-123' }];
  assert.strictEqual(eventIdFor(events, 'demo_started'), 'abc-123');
  assert.strictEqual(eventIdFor(events, 'gym_registration_submitted'), null);
  assert.strictEqual(eventIdFor(undefined, 'demo_started'), null);
});

// The script as the browser runs it: every gtag call names exactly one property.
function runInBrowser(cfg) {
  const calls = [];
  const window = {
    gvTagConfig: cfg,
    gtag: (...args) => calls.push(args),
    location: { href: 'https://gymivida.pyraven.com/en' },
  };
  const document = { cookie: '', addEventListener() {} };
  vm.runInNewContext(fs.readFileSync(SCRIPT, 'utf8'), { window, document, URL });
  return { window, calls };
}

test('gvTrack in the browser: one send_to per call, no server-side events to the new ID', () => {
  const { window, calls } = runInBrowser({ ga4: NEW, legacy: OLD, lang: 'ar' });

  window.gvTrack('demo_started', { a: 1 });
  window.gvTrack('gym_registration_submitted');
  window.gvTrack('demo_launched', { event_callback: () => {} });

  for (const [kind, , params] of calls) {
    assert.strictEqual(kind, 'event');
    assert.strictEqual(typeof params.send_to, 'string');
  }
  const sent = calls.map(([, name, p]) => `${name}->${p.send_to}`);
  assert.deepStrictEqual(sent, [
    `demo_started->${OLD}`,
    `gym_registration_submitted->${OLD}`,
    `demo_launched->${NEW}`,
    `demo_launched->${OLD}`,
  ]);
  assert.strictEqual(calls[0][2].page_language, 'ar');
  assert.ok(calls[2][2].event_callback, 'first call keeps the callback');
  assert.ok(!calls[3][2].event_callback, 'second call does not run it again');
});

test('gvTrack after the overlap sends nothing for server-side events', () => {
  const { window, calls } = runInBrowser({ ga4: NEW, legacy: null, lang: 'en' });
  window.gvTrack('demo_started');
  window.gvTrack('gym_registration_submitted');
  assert.deepStrictEqual(calls, []);
});
