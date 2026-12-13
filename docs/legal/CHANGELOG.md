# Legal documents changelog: gymivida.pyraven.com

Every change to published legal text on this site is recorded here. Previous texts are kept in `docs/legal/archive/<date>/`. The live text is in `resources/legal/{slug}.{en,ar}.md`; versions and dates are in `app/Support/LegalDocuments.php`.

How to change a legal document:
1. Copy the current `resources/legal/<slug>.*.md` into `docs/legal/archive/<today>/`.
2. Edit both languages, keeping the same `## … {#id}` sections (a test checks they match).
3. Bump `version` and `updated` in `LegalDocuments::DOCUMENTS`.
4. Add an entry below, run `php artisan test` and `php artisan sitemap:generate`.
5. For a material change to the Terms, email existing gym owners at least 14 days before it applies (Terms §17).

## 2026-12-13: Privacy Policy v2.1, Cookie Policy v1.1 (DRAFT: pending legal review, staging only)

Branch `attribution-consent-ga4`. Must be reviewed before it reaches production; set the effective date in both languages when it is published. Previous text: [archive/2026-12-02/](archive/2026-12-02/).

**Why:** marketing attribution and ad measurement. The cookie banner now offers Essential only / Analytics / Analytics + marketing (was Essential only / Accept analytics), and the site no longer says it has no advertising cookies.

**Cookie Policy v1.1:**
- `gv_consent` now stores analytics and marketing choices, 12 months (was 6 months).
- New `gv_attr` (first-party, 90 days): the campaign / website that first and last brought the visitor here; ad click IDs only with marketing consent. Classified as "Site measurement": reviewer to confirm that classification.
- New property cookie `_ga_X1VS4J5MM1`; `_ga_PFHL9QBPBY` stays listed until the old GA4 property is removed (30-day overlap).
- Marketing cookies listed: `_gcl_au` (Google Ads) and `_fbp` / `_fbc` (Meta; the Meta Pixel is built but switched off until this policy is approved).
- New paragraph: links to gymivida.com carry the campaign information and, with analytics consent, a GA identifier (cross-domain measurement).

**Privacy Policy v2.1:**
- Legal basis table: new row for measuring ads and campaigns (consent for marketing cookies and click IDs; legitimate interest for campaign tags).
- "We do not use it for advertising" replaced with: ads are measured with consent; names, emails and phone numbers are never sent to advertising platforms.
- Service providers: Google Ads measurement, and Meta ad measurement with consent.
- Section 9 (Cookies) describes the attribution cookie and the marketing category.

## 2026-12-02: v2.0 (Terms, Privacy), v1.0 (Cookie Policy, Data Processing Agreement, Data Retention, Deletion and Export Policy)

Applied to the live site on 2026-12-02 at the owner's request. Previous text: [archive/2025-11-24/](archive/2025-11-24/).

**New documents** (`/{en,ar}/legal/...`): Cookie Policy, Data Processing Agreement (with subprocessor list), and the Data Retention, Deletion and Export Policy. There's also a Legal Center index at `/{en,ar}/legal`.

**Terms of Service v2.0** (same URL `/terms`; the refund section keeps the `#refund-policy` anchor):
- Names Pyraven Software Solutions (CR 271331, Tax No. 773-819-363, registered office in Nasr City) as the contracting party.
- New section "Which terms apply": these Terms are for gyms; members are covered by the gymivida.com member terms. Defines the order of precedence of the documents.
- Gyms are independent businesses; plans named as they exist (Starter, Professional, Enterprise); free trial as shown per plan with no payment needed; Enterprise may need a consultation.
- Billing and renewal, 14-day notice of price changes (matches the existing 14-day change clause), failed payments.
- Refund rules unchanged from v1 (non-refundable; duplicate charges and billing errors in 7–14 business days); adds how to request one and that member refunds are the gym's responsibility.
- Marketplace payments via Paymob, with no payout or commission promises (those follow the written agreement with each gym). Transfers never extend a membership.
- **Data export:** before cancellation or deactivation, the gym owner receives a complete export of all gym data in Excel (matches current practice and FAQ #12).
- Arabic version prevails if the two conflict.
- Effective for new customers 2 Dec 2026; for existing customers 16 Dec 2026 (14-day notice).

**Privacy Policy v2.0:** controller/processor roles; every data category collected by the site and platform; legal basis per purpose; named providers (Paymob, Google, Meta, Cloudflare, Hostinger, hosting, AI provider); international transfers; rights; country sections for Egypt (Law 151/2020), Saudi Arabia, UAE, EU/UK; breach notification; children. **Removed unverified claims** (penetration testing, AES-256 with key rotation, MFA, disaster-recovery drills, a "signed Subprocessor List") and kept only measures that can be shown.

**Site changes:**
- Cookie consent banner (Google Consent Mode: analytics off until accepted; no ad storage) and a "Cookie settings" button in the footer. Files: `components/cookie-consent.blade.php`, `public/assets/js/cookie-consent.js`, `layout/header/head.blade.php`.
- Registered address replaces "Smart City Business District" in the footer. An operator line was added to the footer and to all emails.
- Registration checkbox now accepts the Terms and acknowledges the Privacy Policy, with links.
- Privacy notice added under the contact form and the demo form.
- Password help no longer says "after approval and payment".
- Footer: Terms, Refund Policy, Privacy, Cookie Policy, Legal Center, Cookie settings.
- Email addresses: support `info@gymivida.com`, legal and privacy `info@pyraven.com` (config `app.pyraven_email`). `support@gymivida.com` isn't used (that mailbox doesn't exist).
- FAQ #12 (database): stray Arabic word removed from the English answer.
- Sitemap: 28 URLs, including the new legal pages.
- Tests: `tests/Feature/LegalPagesTest.php`; legal pages added to `SeoTest`.

The earlier patch `patches/2026-12-02-legal-factual-corrections.patch` is included in this release and no longer needs applying.

**Still recommended:** review by Egyptian counsel of the Terms, Privacy Policy and DPA; Arabic proofreading by a legal translator.
