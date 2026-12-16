# Attribution recheck: a UTM-tagged visit reaches the registration row

The automated half lives in `tests/Feature/MarketingAttributionTest.php`
(`test_recheck_utm_visit_reaches_every_registration_call`,
`test_recheck_without_marketing_consent_sends_utms_but_no_click_ids`). Those tests show that
`POST gym-registrations`, `save-draft` and `submit-step` all carry `attribution` and `consent`
(`submit` too when `ATTRIBUTION_ON_SUBMIT=true`). Touches handed over from gymivida.com in
`?gv_at=` are merged into `gv_attr` and sent the same way (`test_gv_at_*`).
The steps below check the other half on staging: that the Gymivida admin stores and shows them.

## Before you start

- This site's staging build points at staging gymivida.com (`GYM_PLATFORM_URL`, `GIMIVIDA_WEBSITE`).
- `ATTRIBUTION_LINK_SECRET` is the same on both sites (it signs `gv_at`).
- Use a private window, so you start with no `gv_attr` or `gv_consent` cookie.

## Steps

1. Open `https://<staging-site>/en?utm_source=test&utm_campaign=recheck`.
2. In the cookie banner, choose **Analytics + marketing**.
3. DevTools → Application → Cookies: `gv_attr` exists, and its `first_touch` has
   `"source":"test"`, `"campaign":"recheck"` and `"landing_page":"/en"`.
4. Go to **Pricing** (`/en/pricing`), then click **Start free trial** on any plan.
5. Step 1 (Owner): fill it in using a test email such as `recheck+<date>@example.com`. Pick an
   answer under "How did you hear about Gymivida?". Click **Save draft**, then **Next**.
   - DevTools → Network: `POST /api/v1/registration/draft` and `/step` both return 200.
6. Finish steps 2 and 3 and submit.
7. In the staging Gymivida admin, open **Acquisition** and find the registration by the test email:
   - source `test`, campaign `recheck`, landing page `/en`;
   - "heard about" shows the answer from step 5;
   - consent shows analytics and ads granted.
8. Repeat in a new private window on `/ar?utm_source=test&utm_campaign=recheck`, this time choosing
   **Essential only**. The row should still show `test` / `recheck`, with no click IDs and with
   consent denied.

## Hand-off to gymivida.com (`gv_at`)

9. In the same window as step 1, click a footer link to gymivida.com (for example the affiliate link).
   The browser goes through `/out/gymivida?to=…` and lands on gymivida.com with `?gv_at=…` in the URL.
   Signing up there should be attributed to `test` / `recheck` as well.

Delete the test registrations afterwards.
