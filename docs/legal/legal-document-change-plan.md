# Legal document change plan: Gymivida

> **Update 2026-12-02 (v2.0 release):** the gym-side documents on gymivida.pyraven.com were replaced and the missing documents added (Cookie Policy, Data Processing Agreement, Data Retention, Deletion and Export Policy, Legal Center). See [CHANGELOG.md](CHANGELOG.md). The findings below describe the state before that release. Open items are now on gymivida.com only (consumer terms, Arabic platform pages, sign-up consent, `support@gymivida.com`), plus the facts listed in the change plan.

Prepared: 2026-12-02. Not legal advice. Every change marked **Counsel** must be approved by qualified legal counsel before publication. Risk IDs refer to [legal-risk-register.md](legal-risk-register.md).

## Target document structure

| Document | Audience | Canonical location (proposal) | Draft |
| --- | --- | --- | --- |
| Gym Subscription Terms (B2B) | Gym owners | gymivida.com/{en,ar}/legal/gym-terms, mirrored or linked from gymivida.pyraven.com/{en,ar}/terms | [proposed-document-updates/gym-subscription-terms.en.md](proposed-document-updates/gym-subscription-terms.en.md), [.ar.md](proposed-document-updates/gym-subscription-terms.ar.md) |
| Member & Marketplace Terms (B2C) | Members, buyers, sellers | gymivida.com/{en,ar}/terms | [member-marketplace-terms.en.md](proposed-document-updates/member-marketplace-terms.en.md), [.ar.md](proposed-document-updates/member-marketplace-terms.ar.md) |
| Privacy Policy (one for both sites), incl. Cookie Notice | Everyone | gymivida.com/{en,ar}/privacy-policy; marketing site links or mirrors | [privacy-policy.en.md](proposed-document-updates/privacy-policy.en.md), [.ar.md](proposed-document-updates/privacy-policy.ar.md) |
| Data Processing Agreement | Gym owners | Incorporated by reference in the Gym Terms | [data-processing-agreement-outline.en.md](proposed-document-updates/data-processing-agreement-outline.en.md) |
| Account & Data Deletion Policy | Everyone | Existing gymivida.com page + Arabic version + B2B section | Covered in the privacy draft §9; existing D6 kept |
| Payment & Payout Terms, Affiliate Terms, SLA, Enterprise Order Form | Gyms / affiliates | — | **Not drafted.** Blocked on facts (Paymob contract, commission model, SLA scope). Drafting them now would invent commitments. |
| Community Guidelines, Gift Terms | Members | — | **Not drafted.** Features unverified. Draft once the platform team confirms they're live. |

## Changes and reasons

| # | Change | Why | Risk | Who | Status |
| --- | --- | --- | --- | --- | --- |
| C-01 | Identify Pyraven Software Solutions (legal form, CR 271331, registered address) as operator on both sites' Terms, Privacy and footers | The brand isn't a legal entity; the address was wrong | R-05 | Dev | **Patch ready** (marketing); platform open |
| C-02 | Registration checkbox references Terms + Privacy with links | No acceptance captured | R-01 | Dev | **Patch ready** (marketing); platform needs a checkbox plus acceptance logging |
| C-03 | Fix "after approval and payment" in password help (trial requires no payment) | Contradicted the 60-day no-payment trial | R-13 | Dev | **Patch ready** |
| C-04 | Record accepted document versions (platform DB: `user_id`, doc, version, locale, accepted_at, IP) | Proof of acceptance | R-01 | Dev (platform) | Open |
| C-05 | Choose one support email and one privacy email; apply on both sites, emails, app stores | Three conflicting mailboxes | R-04 | **Owner decision** | Open |
| C-06 | Replace D1 with Gym Subscription Terms (trial, renewal, price changes, failed payments, VAT, cancellation, export window, DPA, marketplace participation) | Missing and conflicting clauses | R-03, R-13 | **Counsel** | Draft ready |
| C-07 | Replace D4 with Member & Marketplace Terms incl. resale/transfer rules and Arabic version | Resale advertised without terms; no governing law | R-10, R-11, R-17 | **Counsel** + platform confirmation of [CONFIRM] items | Draft ready |
| C-08 | Merge D2 and D5 into one Privacy Policy with roles, vendors, retention, transfers, breach, rights | Two inconsistent policies; undisclosed vendors | R-06, R-07, R-08, R-12 | **Counsel** | Draft ready |
| C-09 | Remove unverified security claims (pen-testing, AES-256 key rotation, DR drills) unless evidenced | Misrepresentation risk | R-07 | Owner | Draft ready (in C-08) |
| C-10 | Cookie consent banner + Consent Mode; cookie table of actual cookies | GA4 loads without consent | R-06 | Dev + Counsel | Open |
| C-11 | Get the Paymob contract model and payout capability in writing; counsel opinion on payment licensing; then draft Payment & Payout Terms | Unverified money flow | R-02 | Owner + Counsel | Open (blocker) |
| C-12 | Fix FAQ #12 (data-copy promise, stray Arabic word) via Filament | Overpromise | R-14 | Content | Open. DB content; deliberately not edited by this audit. |
| C-13 | Arabic versions of all platform legal pages; precedence clause | Arabic audience | R-10 | Dev + translator | Drafts provided |
| C-14 | Confirm mobile app listings, privacy URLs and Data safety forms | Store compliance | R-19 | Owner | Open |
| C-15 | Decide plan names (Professional vs Premium) and the Enterprise trial | Naming drift | R-18 | Owner | Decision |
| C-16 | Company-details single source of truth | Prevent future drift | R-05 | — | **Done**: [company-details.md](company-details.md) |

## Facts the platform team must confirm before publishing the drafts

Each draft marks these as `[CONFIRM: …]`.

1. Who charges gym owners for subscriptions (Paymob recurring? manual invoice?), currency, VAT treatment, and whether renewal is automatic.
2. What happens when a trial ends without payment: suspension, read-only, or deletion? After how many days?
3. Marketplace: is Pyraven the merchant of record for member payments, or does Paymob settle directly to gyms? Commission rate and when it's deducted. Payout frequency, and whether it's offered by Paymob or by Pyraven.
4. Resale/transfer: who sets the price; does the gym approve; is a membership with an active or used freeze eligible; does remaining freeze allowance transfer; minimum remaining days; fees; when the seller is paid; whether the buyer can get a refund.
5. Gifting: does it exist?
6. Community: does it exist? Which plans include it? (The brief says Professional/"Premium" + Enterprise; the plan matrix has no community feature.)
7. Class-booking cancellation window and no-show rules: set by the gym?
8. Hosting provider and region; email provider; AI Assistant provider; SMS/WhatsApp provider; push provider (e.g. Firebase).
9. Retention periods actually implemented (deleted accounts, logs, backups, payment records).
10. Gym workspace deletion and export process (format, timeline).
