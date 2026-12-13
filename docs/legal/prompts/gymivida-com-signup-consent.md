# Prompt for the gymivida.com platform (dev.gymivida.com)

Paste the block below into a Claude Code session opened on the gymivida.com platform codebase. Work on the development branch and test on dev.gymivida.com before release.

---

```text
Small legal fix on the gymivida.com platform. Work on the development branch only and test on dev.gymivida.com. Do not deploy to production.

Context: the sign-up pages show no link to our Terms or Privacy Policy, so we have no record that users accepted them. The legal pages already exist:
- Terms of Service: https://gymivida.com/terms
- Privacy Policy: https://gymivida.com/privacy-policy
- Account deletion policy: https://gymivida.com/privacy-policy/account-deletion

Task 1: consent line on sign-up
On /auth/register and /auth/affiliate/register (and their /ar versions if they exist), add one small line directly under the "Create account" button. It must cover email sign-up and the "Continue with Google / Facebook" buttons:
  EN: By creating an account, you agree to the Terms of Service and acknowledge the Privacy Policy.
  AR: بإنشاء حساب، فإنك توافق على الشروط والأحكام وتُقر بالاطلاع على سياسة الخصوصية.
"Terms of Service" / "الشروط والأحكام" links to /terms and "Privacy Policy" / "سياسة الخصوصية" links to /privacy-policy. Open both in a new tab (target="_blank" rel="noopener") so a half-filled form is kept. Use small, muted text that matches the existing form style, works in RTL, and fits at 360px width. Put the strings in the existing translation files, not hard-coded.

Task 2: record acceptance
When an account is created (email or social), store when the user accepted and which version. Add nullable columns to the users table, for example terms_accepted_at (timestamp) and terms_version (string, set to the "Last updated" date shown on /terms, e.g. "2026-10-26"). Keep the version in one config value so it can be bumped when the Terms change. Do not backfill existing users.

Task 3: fix the support email
https://gymivida.com/privacy-policy/account-deletion lists support@gymivida.com. That mailbox does not exist. Replace it with info@gymivida.com everywhere it appears in the platform (grep the codebase, views, translations and emails for "support@gymivida.com"). Our only mailboxes are info@gymivida.com (support) and info@pyraven.com (company, legal and privacy).

Done when:
- Both sign-up pages show the line, with working links, in English and Arabic, on dev.gymivida.com.
- A new test user created by email and one created with Google each have terms_accepted_at and terms_version set.
- grep finds no "support@gymivida.com" anywhere in the codebase.
- Existing sign-up, login and social-login tests still pass, and there is a test for the consent line and the stored acceptance.
Report the files changed and the test output.
```
