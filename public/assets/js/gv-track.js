/*
 * GA4 event routing, Meta Pixel events and the cross-domain linker for /out/ links.
 * Inlined by layout/header/head.blade.php after gtag is set up (window.gvTagConfig).
 * Tested by tests/js/gv-track.test.cjs (run from tests/Feature/GvTrackScriptTest.php).
 *
 * Rules:
 * - Every browser event names exactly one property in send_to, so no property counts an
 *   event twice. During the 30-day overlap an event is sent once to each property.
 * - demo_started and gym_registration_submitted are sent to GA4 by gymivida.com's server.
 *   The browser never sends them to the new property; during the overlap they may go to
 *   the legacy property only (to keep its trend), and after it nowhere.
 */
(function (root) {
  'use strict';

  var SERVER_SIDE_EVENTS = ['demo_started', 'gym_registration_submitted'];

  /** The GA4 Measurement IDs a browser event goes to, one gtag call each. */
  function gvRoute(name, cfg) {
    var ga4 = cfg && cfg.ga4 ? cfg.ga4 : null;
    var legacy = cfg && cfg.legacy && cfg.legacy !== ga4 ? cfg.legacy : null;
    var targets = [];
    if (ga4 && SERVER_SIDE_EVENTS.indexOf(name) === -1) targets.push(ga4);
    if (legacy) targets.push(legacy);
    return targets;
  }

  /** event_id of an API analytics event ({name, event_id}), or null. */
  function eventIdFor(events, apiName) {
    if (!events || typeof events.length !== 'number') return null;
    for (var i = 0; i < events.length; i++) {
      var e = events[i];
      if (e && e.name === apiName && typeof e.event_id === 'string') return e.event_id;
    }
    return null;
  }

  if (typeof module === 'object' && module) {
    module.exports = { gvRoute: gvRoute, eventIdFor: eventIdFor, SERVER_SIDE_EVENTS: SERVER_SIDE_EVENTS };
    return;
  }

  var cfg = root.gvTagConfig || {};

  root.gvTrack = function (name, params) {
    try {
      if (typeof root.gtag !== 'function') return;
      var targets = gvRoute(name, cfg);
      var callback = params && params.event_callback;
      targets.forEach(function (id, i) {
        var p = Object.assign({ page_language: cfg.lang }, params || {}, { send_to: id });
        // Only the first call keeps event_callback so it runs once.
        if (i > 0) delete p.event_callback;
        root.gtag('event', name, p);
      });
      if (!targets.length && typeof callback === 'function') callback();
    } catch (e) {}
  };

  /**
   * Meta Pixel standard event (Lead, CompleteRegistration). Call it only after the API
   * answered success. Sent only if the pixel is loaded (flag on + marketing consent), the
   * visitor still has marketing consent (they may have changed it on this page), and the API
   * returned an event_id for apiName: the eventID lets Meta de-duplicate it against
   * gymivida.com's server event (CAPI). No event_id, no event.
   */
  root.gvMetaTrack = function (metaEvent, apiEvents, apiName) {
    try {
      if (typeof root.fbq !== 'function') return;
      var consent = root.gvConsent && typeof root.gvConsent.read === 'function' ? root.gvConsent.read() : null;
      if (!consent || !consent.marketing) return;
      var id = eventIdFor(apiEvents, apiName);
      if (!id) return;
      root.fbq('track', metaEvent, {}, { eventID: id });
    } catch (e) {}
  };

  // Links to gymivida.com go through /out/gymivida on this site, which the GA linker skips
  // (same host). Add its _gl parameter at click time; /out/ passes it on to gymivida.com.
  function cookie(name) {
    var m = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/[.$?*|{}()[\]\\/+^]/g, '\\$&') + '=([^;]*)'));
    return m ? decodeURIComponent(m[1]) : null;
  }

  function linkerParam() {
    var bridge = root.google_tag_data && root.google_tag_data.glBridge;
    var ga = cookie('_ga');
    if (!bridge || typeof bridge.generate !== 'function' || !ga || !cfg.ga4) return null;
    var values = { _ga: ga.replace(/^GA\d\.\d+\./, '') };
    var sessionCookie = '_ga_' + cfg.ga4.replace(/^G-/, '');
    var session = cookie(sessionCookie);
    if (session) values[sessionCookie] = session.replace(/^GS\d\.\d+\./, '');
    try { return bridge.generate(values); } catch (e) { return null; }
  }

  function decorate(e) {
    var link = e.target && e.target.closest ? e.target.closest('a[data-gv-out]') : null;
    if (!link) return;
    try {
      var url = new URL(link.href, root.location.href);
      var gl = linkerParam();
      if (gl) url.searchParams.set('_gl', gl); else url.searchParams.delete('_gl');
      link.href = url.toString();
    } catch (err) {}
  }

  ['mousedown', 'keydown', 'touchstart'].forEach(function (type) {
    document.addEventListener(type, decorate, { capture: true, passive: true });
  });
})(typeof window !== 'undefined' ? window : this);
