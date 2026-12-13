/*
 * Cookie consent for Google Analytics (Consent Mode).
 * head.blade.php sets the default from the gv_consent cookie before gtag config;
 * this file shows the banner, saves the visitor's choice and updates consent.
 * Documented in resources/legal/cookies.*.md: keep the cookie name and lifetime in sync.
 */
(function () {
  'use strict';

  var COOKIE = 'gv_consent';
  var MAX_AGE = 60 * 60 * 24 * 182; // about 6 months

  function saved() {
    var m = document.cookie.match(/(?:^|; )gv_consent=(granted|denied)/);
    return m ? m[1] : null;
  }

  function save(choice) {
    var secure = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = COOKIE + '=' + choice + '; Max-Age=' + MAX_AGE + '; Path=/; SameSite=Lax' + secure;
  }

  // Remove Google Analytics cookies on this host and its parent domains.
  function clearAnalyticsCookies() {
    var names = document.cookie.split('; ').map(function (c) { return c.split('=')[0]; })
      .filter(function (n) { return n === '_ga' || n.indexOf('_ga_') === 0; });
    var parts = location.hostname.split('.');
    var domains = [''];
    for (var i = 0; i < parts.length - 1; i++) domains.push('; Domain=.' + parts.slice(i).join('.'));
    names.forEach(function (n) {
      domains.forEach(function (d) { document.cookie = n + '=; Max-Age=0; Path=/' + d; });
    });
  }

  function apply(choice) {
    try {
      if (typeof window.gtag === 'function') window.gtag('consent', 'update', { analytics_storage: choice });
    } catch (e) {}
    if (choice === 'denied') clearAnalyticsCookies();
  }

  document.addEventListener('DOMContentLoaded', function () {
    var banner = document.getElementById('cookie-consent');
    if (!banner) return;

    function show() { banner.hidden = false; }
    function hide() { banner.hidden = true; }

    banner.querySelectorAll('[data-cookie-choice]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var choice = btn.getAttribute('data-cookie-choice') === 'granted' ? 'granted' : 'denied';
        save(choice);
        apply(choice);
        hide();
      });
    });

    document.querySelectorAll('[data-cookie-settings]').forEach(function (btn) {
      btn.addEventListener('click', function (e) { e.preventDefault(); show(); });
    });

    if (!saved()) show();
  });
})();
