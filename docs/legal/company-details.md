# Company details: single source of truth

Status: verified against official documents supplied on 2026-12-02. Use only these values in legal pages, emails, app-store listings and invoices. If a value changes, update this file first, then every place in [legal-document-inventory.md](legal-document-inventory.md).

| Field | Value | Source |
| --- | --- | --- |
| Legal name (EN) | Pyraven Software Solutions | Commercial Registration extract; Articles of Association |
| Legal name (AR) | بيرافين للحلول البرمجية | Commercial Registration extract; Articles; Tax card |
| Legal form (EN) | One Person Company, limited liability (Egypt) | CR extract |
| Legal form (AR) | شركة شخص واحد محدودة المسئولية | CR extract; Tax card |
| Governing regime | Investment Law No. 72 of 2017; Companies Law No. 159 of 1981 | Articles (preamble) |
| Commercial Registration No. | 271331, Cairo Investment Commercial Registry Office (مكتب سجل تجاري استثمار القاهرة) | CR extract dated 2025-12-25 |
| Tax Registration No. | 773-819-363 | Tax card |
| Tax office | Nasr City Third (مدينة نصر ثالث) | Tax card |
| Registered address (EN) | Building 3B, Dr. Mahmoud Ibrahim Street, Nasr City, Cairo, Egypt | CR extract; Articles art. 6; Tax card |
| Registered address (AR) | عمارة 3 ب، شارع الدكتور محمود إبراهيم، مدينة نصر، القاهرة، جمهورية مصر العربية | Same |
| Issued capital | EGP 10,000 | CR extract; Articles art. 7 |
| Registered activities (summary) | Software design and development, applications and databases, IT consulting, data entry, related IT activities (activity code 6209) | CR extract; Articles art. 3; Tax card |
| Support email | info@gymivida.com | Owner decision 2026-12-02 (config `app.gymivida_email`) |
| Legal notices and privacy email | info@pyraven.com | Owner decision 2026-12-02 (config `app.pyraven_email`) |
| Plans | Starter (الأساس), Professional (المحترف), Enterprise (النخبة); free trial per plan, currently 60 days, no payment needed | `products` table, 2026-12-02 |
| Product / brand | Gymivida (a product operated by Pyraven Software Solutions; not a separate legal entity) | No separate Gymivida registration supplied |

## Not verified (do not publish until confirmed)

| Item | Where it appears today | Note |
| --- | --- | --- |
| Postal code `4441401` | gymivida.com Terms and Privacy footer block | Not in the CR, Articles or Tax card. Confirm or drop. |
| "Smart City Business District, Cairo" | gymivida.pyraven.com footer and privacy page (before 2026-12-02) | Contradicts the registered address. Correction prepared as a patch (see [CHANGELOG.md](CHANGELOG.md)). |
| Trademark registration for "Gymivida" | None claimed | No trademark certificate supplied. Do not use ® or claim registration. |
| Data protection licence / registration (Egypt PDPC, Saudi SDAIA, etc.) | None claimed | None supplied. Do not claim. |
| Payment-services licence or Paymob merchant/aggregator agreement | Not stated | Not supplied. Needed before publishing payout terms. |

## Data intentionally excluded

The supplied documents also contain the manager/founder's national ID number, date of birth and home address. These are personal data. They must not be copied into the repository, legal pages or tickets. The source PDFs are excluded from git by `/*.pdf` in `.gitignore`. Move them out of the web project directory to a secured location.

Note: the supplied "All company documents" PDF is truncated. Only pages 1–3 of 7 of the Articles of Association could be read. Re-export the full file if counsel needs the complete Articles.

`support@gymivida.com` does not exist and must not be used. It still appears on gymivida.com/privacy-policy/account-deletion; the fix is Task 3 in [prompts/gymivida-com-signup-consent.md](prompts/gymivida-com-signup-consent.md).
