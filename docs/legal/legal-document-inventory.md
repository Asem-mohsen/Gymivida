# Legal document inventory: Gymivida

> **Update 2026-12-02 (v2.0 release):** the gym-side documents on gymivida.pyraven.com were replaced and the missing documents added (Cookie Policy, Data Processing Agreement, Data Retention, Deletion and Export Policy, Legal Center). See [CHANGELOG.md](CHANGELOG.md). The findings below describe the state before that release. Open items are now on gymivida.com only (consumer terms, Arabic platform pages, sign-up consent, `support@gymivida.com`), plus the facts listed in the change plan.

Prepared: 2026-12-02. Scope: `gymivida.pyraven.com` (this repository, the gym-owner marketing and registration site) and `gymivida.com` (the gym platform and consumer marketplace, separate codebase not available to this audit; its pages were read over HTTPS on 2026-12-02).

This is an operational inventory, not legal advice. All findings need review by qualified counsel.

## How the two sites relate

| Site | Audience | What it does | Code available? |
| --- | --- | --- | --- |
| gymivida.pyraven.com | Gym owners (B2B prospects) | Marketing, pricing, 5-step gym registration, contact form, demo, comparison pages. Registration is submitted to the platform API. | Yes (this repo) |
| gymivida.com | Gym members/consumers, gym owners and staff (dashboard), affiliates | Gym discovery, memberships, marketplace (membership resale), bookings, accounts, dashboard, affiliate sign-up. `gymivida.com/register` redirects to `gymivida.pyraven.com/en/register`. | **No.** Feature claims about the platform could not be verified against code. |

## 1. Existing documents

| # | Document | URL / file | Languages | Last updated (as shown) | Entity named | Contact shown |
| --- | --- | --- | --- | --- | --- | --- |
| D1 | Terms (B2B, gym owners), includes §8 Refund Policy | gymivida.pyraven.com/en/terms, /ar/terms. Source: [lang/en/terms.php](../../lang/en/terms.php), [lang/ar/terms.php](../../lang/ar/terms.php), [resources/views/terms.blade.php](../../resources/views/terms.blade.php) | EN + AR (content matches) | November 24, 2025 | "Gymivida" only (no legal entity) | Link to home `#contact` |
| D2 | Privacy notice | gymivida.pyraven.com/en/privacy, /ar/privacy. Source: [lang/en/privacy.php](../../lang/en/privacy.php), [lang/ar/privacy.php](../../lang/ar/privacy.php), [resources/views/privacy.blade.php](../../resources/views/privacy.blade.php) | EN + AR (content matches) | November 24, 2025 | "Gymivida" only | `info@gymivida.com` (config), +201027885933, "Smart City Business District, Cairo" (incorrect) |
| D3 | Refund Policy (footer link) | gymivida.pyraven.com/{locale}/terms#refund-policy. Section 8 of D1, not a standalone page. | EN + AR | Same as D1 | — | — |
| D4 | Terms of Service (platform/consumer) | gymivida.com/terms | **EN only**. /en/terms and /ar/terms return 404; the Arabic site links to the English page. | October 26, 2026 | "Gymivida is operated by Pyraven Software Solutions." | `info@pyraven.com`; "Nasr City, Cairo, 4441401, Egypt" |
| D5 | Privacy Policy (platform) | gymivida.com/privacy-policy (duplicate at /privacy) | **EN only** | April 17, 2026 | Pyraven Software Solutions | `info@pyraven.com`; same postal block |
| D6 | Account and Data Deletion Policy | gymivida.com/privacy-policy/account-deletion | **EN only** | April 17, 2026 | — | `support@gymivida.com` |
| D7 | Affiliate programme page (marketing, no terms) | gymivida.com/en/affiliate, /ar/affiliate | EN + AR | — | — | Mentions "a commission on qualified sign-ups", with no rates or terms |
| D8 | Marketplace explainer (marketing, no terms) | gymivida.com/en/marketplace (+ /ar/marketplace) | EN + AR (AR not read) | — | — | Names Paymob: "Pay securely with Paymob" |

## 2. Consent points, disclosures and touchpoints

| Touchpoint | Location | Legal link / consent present? |
| --- | --- | --- |
| Gym registration (account + password + plan) | gymivida.pyraven.com/{locale}/register, [resources/views/registration/form.blade.php](../../resources/views/registration/form.blade.php) | Before 2026-12-02 the only checkbox said "I confirm this information is accurate…", with **no Terms/Privacy reference**. Fix prepared as a patch, not yet applied (see CHANGELOG). |
| Social sign-up (Google/Facebook) on registration | Same page; [app/Services/SocialRegistrationService.php](../../app/Services/SocialRegistrationService.php) | No privacy notice at the button. |
| Contact form (name, email, phone, message, plan) | Home page `#contact` | No privacy notice or link. Cloudflare Turnstile is used and not disclosed. |
| Interactive demo / demo booking | /{locale}/demo | No privacy link. |
| Consumer sign-up | gymivida.com/auth/register | **No Terms/Privacy link or checkbox in the page HTML.** |
| Affiliate sign-up | gymivida.com/auth/affiliate/register | No consent text; no affiliate terms exist. |
| Marketplace checkout / Paymob payment | gymivida.com (checkout not publicly reachable) | Not verified. |
| Subscription renewal disclosures | — | None found on either site. Pricing says "Payments start only after your trial period ends". |
| Booking / payment confirmation emails | gymivida.com (platform) | Not available to audit. |
| Emails from this repo | [resources/views/emails/](../../resources/views/emails/): complete-registration, new-contact-submission | No legal entity, address or privacy link in the email footer. |
| Footer legal links | gymivida.pyraven.com: Terms, Privacy, Refund Policy (anchor), FAQ. gymivida.com: Terms of service, Privacy policy, Account deletion policy (all English URLs). | Present. Neither footer names the legal entity. |
| Cookie banner | Neither site | **None.** Google Analytics 4 loads unconditionally on both (marketing `G-PFHL9QBPBY`; platform `G-X1VS4J5MM1`). |
| Account deletion | gymivida.com app: Profile → Settings → Delete Account (as stated by D6); email `support@gymivida.com` | Documented (EN only); in-app flow not verified. |
| Gym-owner subscription cancellation | FAQ #12 (marketing site DB): "deactivate your subscription from the system… we will send you a copy of all your gym data" | Promise not reflected in D1. |
| Mobile apps | No Gymivida listing found on Google Play (EN/AR search, 2026-12-02). App Store check was rate-limited. D6 refers to "the Gymivida app". | **Unverified.** Confirm package IDs, store privacy URLs and Data safety forms. |
| Sitemap | [public/sitemap.xml](../../public/sitemap.xml) | /en and /ar privacy and terms included. |

## 3. Missing documents

| Requested document | Status | Needed? |
| --- | --- | --- |
| Terms of Service | Two different versions exist (D1 B2B, D4 consumer), with no cross-reference | Restructure (see change plan) |
| Terms and Conditions | Same as above | — |
| Privacy Policy | Two inconsistent versions exist (D2, D5) | Consolidate |
| Cookie Policy | **Missing**. D2 has a short table; D5 has one generic sentence. | Yes |
| Refund Policy | B2B only (D1 §8). Consumer refunds are deferred to "the gym and payment terms shown at checkout" (D4). | Yes, consumer side |
| Cancellation Policy | B2B partly in D1 §8/§9; class-booking cancellation **missing** | Yes |
| Subscription Terms (gym plans, trial, renewal) | **Missing**. No trial length, plan names, renewal or price-change terms in any legal text. | Yes |
| Membership Purchase Terms | Partly in D4 | Expand |
| Membership Transfer / Resale Terms | **Missing**. The marketplace page advertises resale; D4 only says transfers are "set by the gym". | Yes, before scaling the marketplace |
| Membership Gift Terms | **Missing**. Gifting is not mentioned publicly, and it's unverified whether the feature exists. | Only if the feature is live |
| Community Guidelines | **Missing**. No public community features or plan entry found. | Only if the feature is live |
| Acceptable Use Policy | Partly in D1 §4 (B2B only) | Yes, cover consumers and UGC |
| Data Processing Agreement (gyms) | **Missing**. D2 offers a "signed copy of our Subprocessor List", which doesn't exist. | Yes |
| Enterprise Agreement / Order Form | **Missing**. D1 §9 relies on "the notice stated in your order form". | Yes |
| Service Level Agreement | **Missing** | Only if offered (Enterprise "Priority Support") |
| Payment and Payout Terms (gyms) | **Missing** | Yes, before any payouts |
| Affiliate Programme Terms | **Missing**. A commission is advertised. | Yes |
| Data Retention Policy | **Missing**. D6 gives "up to 30 days" for deletion only. | Yes |
| Account Deletion Policy | D6 (EN only, platform). Nothing for gym-owner workspaces. | Translate; add B2B |
| Data Export Policy | **Missing**. D1 says "export upon request"; FAQ promises a copy of all gym data. | Yes |
| Legal entity / imprint disclosure | Missing on the marketing site; partial on the platform | Yes (fixed on the marketing site 2026-12-02) |
