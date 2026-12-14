# Legal consistency audit: Gymivida

> **Update 2026-12-02 (v2.0 release):** the gym-side documents on gymivida.pyraven.com were replaced and the missing documents added (Cookie Policy, Data Processing Agreement, Data Retention, Deletion and Export Policy, Legal Center). See [CHANGELOG.md](CHANGELOG.md). The findings below describe the state before that release. Open items are now on gymivida.com only (consumer terms, Arabic platform pages, sign-up consent, `support@gymivida.com`), plus the facts listed in the change plan.

Prepared: 2026-12-02. Document IDs (D1–D8) refer to [legal-document-inventory.md](legal-document-inventory.md). Company facts are from [company-details.md](company-details.md). Not legal advice.

Evidence levels used below:
- **Code**: verified in this repository or its database.
- **Live**: read from the public page on 2026-12-02.
- **Unverified**: platform behaviour that could not be checked because the gymivida.com codebase was not available.

## 1. Consistency matrix

| Topic | D1 Terms (marketing, EN/AR) | D2 Privacy (marketing, EN/AR) | D4 Terms (platform, EN) | D5 Privacy (platform, EN) | D6 Deletion (platform, EN) | Product reality | Verdict |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Legal entity | "Gymivida" only | "Gymivida" only | "operated by Pyraven Software Solutions" | Pyraven Software Solutions | none | Pyraven Software Solutions, One Person LLC, CR 271331 | **Conflict**. D1/D2 treat the brand as the contracting party. |
| Address | — | "Smart City Business District, Cairo" | "Nasr City, Cairo, 4441401" | same as D4 | — | 3B Dr. Mahmoud Ibrahim St., Nasr City, Cairo | **Conflict**. D2 is wrong; D4/D5 incomplete, with an unverified postal code. |
| Contact email | home `#contact` | `info@gymivida.com` | `info@pyraven.com` | `info@pyraven.com` | `support@gymivida.com` | Three different mailboxes | **Conflict**. Decision needed. |
| Last updated | 24 Nov 2025 | 24 Nov 2025 | 26 Oct 2026 | 17 Apr 2026 | 17 Apr 2026 | — | Inconsistent; D1/D2 predate the marketplace features. |
| Languages | EN + AR | EN + AR | EN only | EN only | EN only | Both sites are bilingual | **Gap**. No Arabic platform legal pages. |
| Audience | Gyms, staff, "partners"; also "guests" | Gyms, staff **and members** | Consumers/members | All users | App users | Two-sided product | **Conflict**. D2 claims to cover member data the marketing site never collects. |
| Plan names | — | — | — | — | — | Starter / **Professional** / Enterprise (Code: `products` table) | Brief says "Premium"; the product says "Professional". Standardise. |
| Free trial | not mentioned | — | not mentioned | — | — | 60 days on all 3 plans; "no payments required upfront" (Code) | **Gap**. Trial terms exist only in marketing copy. |
| Card required for trial | — | — | — | — | — | No (Code copy). But `registration.password_help` said "after approval **and payment**". | Copy conflict (fixed 2026-12-02). |
| Enterprise trial | — | — | — | — | — | DB has a 60-day trial, but registration copy says "Enterprise plans require a sales consultation" | Ambiguous. Decide whether Enterprise has a self-serve trial. |
| Renewal | Not stated (implies "billing period") | "renewal reminders" | — | — | — | Unknown (platform billing unverified) | **Gap**. No auto-renewal disclosure. |
| Cancellation (gym) | Anytime; access to period end (§8) | — | — | — | — | FAQ #12: owner deactivates in-system | Consistent, except the FAQ adds a data-copy promise. |
| Termination notice | "notice stated in your order form" (§9) | — | — | — | — | No order form exists | **Conflict** with §8 "cancel at any time". |
| Refunds (gym) | Non-refundable; duplicate/billing errors only; 7–14 business days | — | — | — | — | — | OK internally. Check against consumer law for Egyptian SMEs. |
| Refunds (member) | — | — | Set by gym + checkout terms; no promise | — | — | Gymivida collects via Paymob (marketplace page) | **Gap**. Responsibility unclear when Gymivida is merchant of record. |
| Data export | "on request" at termination | Right of access to "activity logs" | — | "receiving a copy of certain data" | — | FAQ #12: "we will send you a copy of all your gym data" before deactivation | **Conflict**. The FAQ promises more than the Terms. |
| Deletion | "data deletion does not entitle refund" | Erasure on request | "request deletion from the app or policy" | rights list | In-app + email, up to 30 days | Gym workspace deletion process undocumented | Partial. |
| Membership transfer / resale | — | — | "Refunds, transfers … set by the gym" | — | — | Marketplace: "sell the days they have left … yours until the original end date"; feature "Membership Resale & Transfer" on all plans (Code) | **Gap**. No resale terms (seller payout, price, fees, eligibility, freeze interaction). |
| Freeze | — | — | Freeze only if plan allows; extends end date | — | — | Unverified | Interaction with transfer is undefined. |
| Gifting | — | — | — | — | — | Not found publicly or in plan features | Unverified. Do not document until confirmed. |
| Community | — | — | — | — | — | No "community" feature in the plan matrix (Code). Brief: Premium + Enterprise. | Unverified. No feature-to-plan statement anywhere. |
| AI Assistant | — | — | — | — | — | Enterprise feature (Code) | **Gap**. AI processing and its provider are undisclosed. |
| Commission (gym) | — | — | — | — | — | Not in any document | **Gap**. Needs a written gym agreement. |
| Paymob | — | "payment gateways" (generic) | "payment partner" (generic) | "payment processors" (generic) | — | Named only on the marketplace page | Partial. Name it in privacy and payment terms. |
| Payouts / settlement | — | "payment reconciliation" | — | — | — | Unverified with Paymob | **Gap**. Don't promise schedules until the contract is confirmed. |
| Chargebacks / disputes | — | — | — | — | — | — | **Gap** |
| Taxes / invoices / VAT | — | — | — | — | — | Prices in EGP; tax treatment not stated | **Gap**. State whether prices include VAT; e-invoicing obligations. |
| Liability cap | 12 months' fees | — | Not reviewed in detail | — | — | — | Missing on the consumer side. Check against consumer-law limits. |
| Governing law | Egypt; Cairo courts | — | **None** | — | — | — | **Conflict**. Platform has no governing law. |
| IP owner | "Gymivida or its licensors" | — | — | — | — | Pyraven Software Solutions | Fix the entity reference. |
| Data ownership | "Data you upload remains yours" | "You remain in control" | — | — | — | — | OK. Needs a DPA to define the controller/processor split. |
| Controller / processor | Not stated | Not stated | — | Not stated | — | Gym = controller of its member records; Pyraven = processor. Pyraven = controller for marketplace accounts. | **Gap** |
| Security claims | — | TLS 1.2+, AES-256 at rest with key rotation, "regular penetration testing", MFA, DR drills, isolated networks | — | — | — | Unverified; no evidence in repo | **Risk**. Claims may be untrue. |
| Analytics / cookies | — | Essential, Analytics (13 months), Marketing (6 months) | — | "cookies, pixels, local storage" | — | GA4 on both sites with no consent; Cloudflare Turnstile; Google/Facebook OAuth | Undisclosed vendors; no consent mechanism. |
| International transfers | — | not stated | — | "may process in other countries" | — | Hosting location unknown; Google/Meta/Cloudflare are US-based | **Gap** for Egypt PDPL (licence/permit for cross-border transfer). |
| Breach notification | — | — | — | — | — | — | **Gap** (Egypt PDPL notification obligations). |
| Children | — | — | — | Not directed at under-age users | — | Gyms may enrol minors | **Gap**. Minors' data needs a guardian-consent rule. |
| Change notice | 14 days by email/in-app | email + dashboard | "update the date above" | — | — | — | Inconsistent. |
| Subprocessor list | — | "signed copy of our Subprocessor List" | — | — | — | Does not exist | **False offer**. |

## 2. Critical inconsistencies (summary)

1. **Two Terms, two Privacy Policies, no hierarchy.** D1/D2 (marketing site) and D4/D5 (platform) both claim to govern Gymivida, with different entities, dates, contacts and governing-law positions. A gym owner signs up on the marketing site but uses the platform. Which terms bind them is unclear.
2. **No consent captured at sign-up on either site.** The terms rely on "by creating a workspace you agree". The platform sign-up page shows no Terms or Privacy link at all.
3. **Brand used as the contracting party.** D1/D2 name "Gymivida", which isn't a legal entity. The registered entity is Pyraven Software Solutions.
4. **Wrong registered address** on the marketing site ("Smart City Business District").
5. **Marketplace resale advertised without any resale, payout or commission terms**, while payments are taken via Paymob.
6. **No Arabic legal text on gymivida.com**, which is the consumer-facing side.
7. **GA4 loads without consent** on both sites; privacy notices don't name GA4, Cloudflare, Google/Facebook login or Paymob.
8. **Unverifiable security claims** (penetration testing, AES-256, DR drills).
9. **FAQ promises (full data copy before deactivation) exceed the Terms.**

## 3. Missing clauses by document

- **B2B terms (D1):** legal entity identification; plan/trial/renewal/price-change mechanics; who charges the gym and how (processor, currency, VAT); marketplace participation, commission and payouts; the gym's responsibility for its own services, pricing, health and safety and member communications; DPA incorporation; data export and deletion timeline after termination; suspension process; force majeure; assignment; notices; entire agreement; Arabic/English precedence clause.
- **Consumer terms (D4):** governing law and disputes; Arabic version; resale/transfer mechanics (eligibility, freeze, price, fees, payout to seller, gym approval, original end date unchanged); class-booking cancellation; payment by Paymob and Gymivida's role (agent vs. merchant of record); chargebacks; age/minors; liability cap compatible with consumer law; account deletion cross-reference (present).
- **Privacy (D2, D5):** controller/processor roles; legal bases (incl. explicit consent for sensitive/health data under Egypt PDPL); named vendors/categories (Paymob, Google Analytics, Cloudflare Turnstile, Google/Facebook sign-in, email delivery, hosting, AI provider); retention periods; international transfers; breach notification; DPO/contact; country-specific rights (EU/UAE/KSA); complaint authority (Egypt Personal Data Protection Center).
