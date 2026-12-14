/*
 * Cookie banner: Essential only / Analytics / Analytics + marketing.
 * head.blade.php sets Consent Mode v2 (all denied), applies a saved choice before any gtag
 * config and defines window.gvConsent (read / signals). This file shows the banner, saves
 * the choice and updates consent.
 *
 * gv_consent = {"v":1,"analytics":bool,"marketing":bool,"ts":<ms>}, 12 months. Visitors
 * with the old "granted" / "denied" value see the banner again.
 * Documented in resources/legal/cookies.*.md: keep cookie names and lifetimes in sync.
 */
(function () {
  'use strict';

  var COOKIE = 'gv_consent';
  var MAX_AGE = 60 * 60 * 24 * 365; // 12 months

  var CHOICES = {
    essential: { analytics: false, marketing: false },
    analytics: { analytics: true, marketing: false },
    marketing: { analytics: true, marketing: true }
  };

  function saved() {
    return window.gvConsent && typeof window.gvConsent.read === 'function' ? window.gvConsent.read() : null;
  }

  function save(choice) {
    var value = JSON.stringify({ v: 1, analytics: choice.analytics, marketing: choice.marketing, ts: Date.now() });
    var secure = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = COOKIE + '=' + encodeURIComponent(value) + '; Max-Age=' + MAX_AGE + '; Path=/; SameSite=Lax' + secure;
  }

  // Remove cookies on this host and its parent domains.
  function clearCookies(test) {
    var names = document.cookie.split('; ').map(function (c) { return c.split('=')[0]; }).filter(test);
    var parts = location.hostname.split('.');
    var domains = [''];
    for (var i = 0; i < parts.length - 1; i++) domains.push('; Domain=.' + parts.slice(i).join('.'));
    names.forEach(function (n) {
      domains.forEach(function (d) { document.cookie = n + '=; Max-Age=0; Path=/' + d; });
    });
  }

  function apply(choice) {
    try {
      if (typeof window.gtag === 'function' && window.gvConsent) {
        window.gtag('consent', 'update', window.gvConsent.signals(choice));
      }
    } catch (e) {}

    if (!choice.analytics) {
      clearCookies(function (n) { return n === '_ga' || n.indexOf('_ga_') === 0; });
    }
    if (!choice.marketing) {
      // Google Ads (_gcl_*) and Meta (_fbp, _fbc) cookies.
      clearCookies(function (n) { return n.indexOf('_gcl_') === 0 || n === '_fbp' || n === '_fbc'; });
    } else if (typeof window.gvLoadMetaPixel === 'function') {
      window.gvLoadMetaPixel();
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    var banner = document.getElementById('cookie-consent');
    if (!banner) return;

    function show() { banner.hidden = false; }
    function hide() { banner.hidden = true; }

    banner.querySelectorAll('[data-cookie-choice]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var choice = CHOICES[btn.getAttribute('data-cookie-choice')] || CHOICES.essential;
        save(choice);
        apply(choice);
        hide();
      });
    });

    document.querySelectorAll('[data-cookie-settings]').forEach(function (btn) {
      btn.addEventListener('click', function (e) { e.preventDefault(); show(); });
    });

    var current = saved();
    if (!current || current.legacy) show();
  });
})();
