/**
 * Home page behaviour (resources/views/index.blade.php, resources/views/home/*).
 *  - Product tabs: WAI-ARIA tabs (arrow keys follow the reading direction, Home / End).
 *  - FAQ: accordion, one answer open at a time.
 *  - Pricing feature tooltips: open on hover and on keyboard focus, stay open while the pointer is
 *    on them, close on Escape. Placed with position: fixed, so the table's scroll box can't clip them.
 *  - Escape closes the mobile menu.
 * The billing switch and the dashboard's upgrade mode are partials/pricing-scripts.blade.php.
 */
(function () {
  'use strict';

  var rtl = document.documentElement.getAttribute('dir') === 'rtl';

  // ---- Product tabs ----
  document.querySelectorAll('[data-hp-tabs]').forEach(function (root) {
    var tabs = Array.prototype.slice.call(root.querySelectorAll('[role="tab"]'));

    function select(tab, focus) {
      tabs.forEach(function (t) {
        var on = t === tab;
        t.setAttribute('aria-selected', String(on));
        t.tabIndex = on ? 0 : -1;
        var panel = document.getElementById(t.getAttribute('aria-controls'));
        if (panel) panel.hidden = !on;
      });
      if (focus) tab.focus();
    }

    tabs.forEach(function (tab, i) {
      tab.addEventListener('click', function () { select(tab, false); });
      tab.addEventListener('keydown', function (e) {
        var next = null;
        var forward = rtl ? 'ArrowLeft' : 'ArrowRight';
        var back = rtl ? 'ArrowRight' : 'ArrowLeft';
        if (e.key === forward) next = tabs[(i + 1) % tabs.length];
        else if (e.key === back) next = tabs[(i - 1 + tabs.length) % tabs.length];
        else if (e.key === 'Home') next = tabs[0];
        else if (e.key === 'End') next = tabs[tabs.length - 1];
        if (next) {
          e.preventDefault();
          select(next, true);
        }
      });
    });
  });

  // ---- FAQ accordion (one open at a time) ----
  document.querySelectorAll('[data-hp-accordion]').forEach(function (root) {
    var buttons = Array.prototype.slice.call(root.querySelectorAll('button[aria-controls]'));

    function setOpen(btn, open) {
      btn.setAttribute('aria-expanded', String(open));
      var panel = document.getElementById(btn.getAttribute('aria-controls'));
      if (panel) panel.hidden = !open;
    }

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var open = btn.getAttribute('aria-expanded') !== 'true';
        buttons.forEach(function (other) { setOpen(other, other === btn ? open : false); });
      });
    });
  });

  // ---- Feature tooltips ----
  var openTip = null;
  var hideTimer = null;
  var GAP = 8;
  var EDGE = 8;

  function place(tip) {
    var btn = tip.btn;
    var text = tip.text;
    var r = btn.getBoundingClientRect();
    var vw = document.documentElement.clientWidth;
    var vh = window.innerHeight;

    text.style.maxWidth = Math.min(300, vw - EDGE * 2) + 'px';
    var w = text.offsetWidth;
    var h = text.offsetHeight;

    // Above the button, or below it when there is no room above (the sticky header counts as no room).
    var header = document.querySelector('.hp-header');
    var minTop = Math.max(EDGE, header ? header.getBoundingClientRect().bottom + EDGE : EDGE);
    var top = r.top - h - GAP;
    if (top < minTop) top = Math.min(r.bottom + GAP, vh - h - EDGE);

    // Start-aligned with the button (left in English, right in Arabic), kept inside the viewport.
    var left = rtl ? r.right - w + EDGE : r.left - EDGE;
    left = Math.max(EDGE, Math.min(left, vw - w - EDGE));

    text.style.top = Math.round(top) + 'px';
    text.style.left = Math.round(left) + 'px';
  }

  function show(tip) {
    clearTimeout(hideTimer);
    if (openTip && openTip !== tip) hide(openTip);
    openTip = tip;
    tip.text.classList.add('is-open');
    place(tip);
  }

  function hide(tip) {
    clearTimeout(hideTimer);
    tip.text.classList.remove('is-open');
    if (openTip === tip) openTip = null;
  }

  function hideSoon(tip) {
    clearTimeout(hideTimer);
    hideTimer = setTimeout(function () {
      // Keep it while the button still has keyboard focus
      if (document.activeElement !== tip.btn) hide(tip);
    }, 120);
  }

  document.querySelectorAll('.hp-tip').forEach(function (wrap) {
    var tip = { btn: wrap.querySelector('.hp-tip__btn'), text: wrap.querySelector('.hp-tip__text') };
    if (!tip.btn || !tip.text) return;

    tip.btn.addEventListener('mouseenter', function () { show(tip); });
    tip.btn.addEventListener('mouseleave', function () { hideSoon(tip); });
    tip.text.addEventListener('mouseenter', function () { clearTimeout(hideTimer); });
    tip.text.addEventListener('mouseleave', function () { hideSoon(tip); });
    tip.btn.addEventListener('focus', function () { show(tip); });
    tip.btn.addEventListener('blur', function () { hide(tip); });
    // Touch: a tap opens it; tapping anywhere else, Escape or moving focus closes it.
    tip.btn.addEventListener('click', function (e) {
      e.preventDefault();
      show(tip);
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    if (openTip) {
      hide(openTip);
      return;
    }
    // Escape also closes the mobile menu (main.js opens it)
    var toggle = document.querySelector('.hp-header .mobile-nav-toggle');
    if (toggle && document.body.classList.contains('mobile-nav-active')) {
      toggle.click();
      toggle.focus();
    }
  });

  // Tap outside closes; scrolling (page or table) and resizing keep it next to its button.
  document.addEventListener('pointerdown', function (e) {
    if (openTip && !openTip.btn.contains(e.target) && !openTip.text.contains(e.target)) hide(openTip);
  });
  function reposition() { if (openTip) place(openTip); }
  window.addEventListener('scroll', reposition, { passive: true, capture: true });
  window.addEventListener('resize', reposition, { passive: true });
})();
