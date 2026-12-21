/**
 * GA4 conversion events for the marketing site.
 *
 * Events (all via window.gvTrack, defined in layout/header/head.blade.php):
 *  - select_plan          pricing "Get started" on a plan card / comparison table
 *  - register_click       any other link to the gym registration page
 *  - contact_form_submit  contact form accepted by the server   (fired from index.blade.php)
 *  - registration_submit  registration wizard submitted          (fired from registration.js)
 *  - demo_booked          Calendly demo scheduled (Calendly postMessage)
 *  - documentation_download  demo PDF download
 *  - demo_cta_clicked     Demo CTA (placement: hero | product | book on the home page; pricing on /pricing; register | compare_*)
 *  - book_demo_click      "Book a Demo" link to the Calendly section (placement: compare_*)
 *    (demo page events live in demo.js; registration_viewed_from_demo in registration/form.blade.php)
 *
 * Click events use one delegated listener so nothing is bound twice.
 */
(function () {
  'use strict';

  if (typeof window.gvTrack !== 'function') {
    return;
  }

  function sectionOf(el) {
    var section = el.closest('section[id], header, footer, nav');
    if (!section) return 'page';
    return section.id || section.tagName.toLowerCase();
  }

  document.addEventListener('click', function (e) {
    var link = e.target.closest('a[href]');
    if (!link) return;

    var href = link.getAttribute('href') || '';

    if (link.dataset.demoPlacement) {
      window.gvTrack('demo_cta_clicked', { placement: link.dataset.demoPlacement });
      return;
    }

    if (link.dataset.bookDemoPlacement) {
      window.gvTrack('book_demo_click', { placement: link.dataset.bookDemoPlacement });
      return;
    }

    if (link.dataset.planSlug) {
      var billing = document.getElementById('billingToggle');
      window.gvTrack('select_plan', {
        plan: link.dataset.planSlug,
        billing: billing && billing.dataset.billing === 'monthly' ? 'monthly' : 'yearly',
        link_location: sectionOf(link)
      });
      return;
    }

    if (/\/(en|ar)\/register(\?|#|$)/.test(href)) {
      window.gvTrack('register_click', { link_location: sectionOf(link) });
      return;
    }

    if (link.hasAttribute('download') || href.indexOf('/download/documentation/') !== -1) {
      window.gvTrack('documentation_download', { link_location: sectionOf(link) });
    }
  });

  // Calendly inline widget reports bookings via postMessage
  window.addEventListener('message', function (e) {
    if (!e.origin || e.origin.indexOf('calendly.com') === -1) return;
    if (e.data && e.data.event === 'calendly.event_scheduled') {
      window.gvTrack('demo_booked', { method: 'calendly' });
    }
  });
})();
