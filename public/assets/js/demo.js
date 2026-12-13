/**
 * "Try Interactive Demo" entry page (/{locale}/demo).
 *
 * Validates on the client (the API has the final say), then posts the form with fetch.
 * The server answers with a same-site link (demo.launch) that 302s to the platform's
 * one-time launch URL, so the launch URL itself never reaches this script.
 * Without JS (or if this file fails) the form posts normally and the server redirects.
 *
 * Analytics (no personal data): demo_form_viewed, demo_form_submitted,
 * demo_form_error (error_type only), demo_launched.
 */
(function () {
  'use strict';

  var cfg = window.GymDemo || {};
  var i18n = cfg.i18n || {};
  var form = document.getElementById('demo-form');
  var alertBox = document.getElementById('demo-alert');
  var submitBtn = document.getElementById('demo-submit');
  var NAME_RE = /^[\p{L}\p{M}\s\-'.]+$/u;

  function track(name, params) {
    if (typeof window.gvTrack === 'function') window.gvTrack(name, params || {});
  }

  if (cfg.formAvailable) track('demo_form_viewed');
  if (cfg.errorType) track('demo_form_error', { error_type: cfg.errorType });

  if (!form || !window.fetch || !window.FormData) return;

  function errorEl(field) {
    return form.querySelector('[data-error-for="' + field + '"]');
  }

  function setFieldError(field, message) {
    var input = form.elements[field];
    var el = errorEl(field);
    if (input) {
      input.classList.toggle('is-invalid', !!message);
      if (message) input.setAttribute('aria-invalid', 'true');
      else input.removeAttribute('aria-invalid');
    }
    if (el) el.textContent = message || '';
  }

  function clearErrors() {
    ['gym_name', 'visitor_name', 'country'].forEach(function (f) { setFieldError(f, ''); });
    showAlert('');
  }

  function showAlert(message) {
    if (!alertBox) return;
    alertBox.textContent = message || '';
    alertBox.hidden = !message;
  }

  function messageFor(field) {
    var el = errorEl(field);
    return (el && el.dataset.message) || i18n.checkFields;
  }

  function validate() {
    var invalid = [];
    var gym = (form.elements.gym_name.value || '').trim();
    var name = (form.elements.visitor_name.value || '').trim();
    var country = form.elements.country.value;

    if (gym.length < 2 || gym.length > 80) invalid.push('gym_name');
    if (name.length < 2 || name.length > 80 || !NAME_RE.test(name)) invalid.push('visitor_name');
    if (!country) invalid.push('country');

    invalid.forEach(function (f) { setFieldError(f, messageFor(f)); });
    return invalid;
  }

  function setBusy(busy) {
    if (!submitBtn) return;
    var label = submitBtn.querySelector('.demo-submit-label');
    submitBtn.disabled = busy;
    submitBtn.classList.toggle('is-loading', busy);
    submitBtn.setAttribute('aria-busy', busy ? 'true' : 'false');
    if (label) label.textContent = busy ? label.dataset.busy : label.dataset.idle;
  }

  // Clear a field's error as soon as it's edited.
  form.addEventListener('input', function (e) {
    if (e.target && e.target.name) setFieldError(e.target.name, '');
  });
  form.addEventListener('change', function (e) {
    if (e.target && e.target.name) setFieldError(e.target.name, '');
  });

  // Back button from the dashboard restores the page from bfcache with the spinner on.
  window.addEventListener('pageshow', function () { setBusy(false); });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors();

    var invalid = validate();
    if (invalid.length) {
      showAlert(i18n.checkFields);
      track('demo_form_error', { error_type: 'validation' });
      var first = form.elements[invalid[0]];
      if (first && first.focus) first.focus();
      return;
    }

    track('demo_form_submitted');
    setBusy(true);

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      cache: 'no-store'
    }).then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (json) {
        return { response: response, json: json };
      });
    }).then(function (res) {
      var json = res.json || {};
      if (res.response.ok && json.success && json.redirect) {
        var go = function () { window.location.assign(json.redirect); };
        var done = false;
        var once = function () { if (!done) { done = true; go(); } };
        // Meta Pixel "Lead" (only if enabled and the visitor chose marketing cookies), with the
        // API's event_id. demo_started goes to GA4 from gymivida.com's server, not from here.
        if (typeof window.gvMetaTrack === 'function') {
          window.gvMetaTrack('Lead', json.analytics && json.analytics.events, 'demo_started');
        }
        // Give gtag a moment to send, but never hold the visitor up for long.
        track('demo_launched', { transport_type: 'beacon', event_callback: once });
        setTimeout(once, 400);
        return;
      }

      var errors = json.errors || {};
      Object.keys(errors).forEach(function (field) { setFieldError(field, errors[field]); });
      showAlert(json.message || i18n.generic);
      track('demo_form_error', { error_type: json.error || (res.response.status === 419 ? 'session_expired' : 'failed') });
      setBusy(false);
      var firstField = Object.keys(errors)[0];
      if (firstField && form.elements[firstField]) form.elements[firstField].focus();
    }).catch(function () {
      showAlert(i18n.network);
      track('demo_form_error', { error_type: 'network' });
      setBusy(false);
    });
  });
})();
