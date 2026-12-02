# Staging Findings — Daroon GA4 / GTM

**Environment:** `https://staging.daroon.me/` (HTTP Basic Auth, logged in)
**Checked:** 2026-12-01
**Tracker:** `datalayer.js?ver=1.4.0` from `simyatech-tagmanager-suite-1`

## Verdict

**The tracker is implemented correctly. The GTM deployment is not.**

Staging is still loading the old container `GTM-WJLX5WK`, and the container `GTM-WXHNHV2S` still serves an old published version. So the new events are pushed to the dataLayer but **not sent to GA4**.

> Production `daroon.me` loads `GTM-WXHNHV2S`. Staging loads `GTM-WJLX5WK`. Publishing v5 into `GTM-WXHNHV2S` now would affect production before staging QA. Use a separate staging container or GTM Preview first.

---

## What works (verified live)

### Therapist page — `/team/vida-yousefi-asl/`

- `view_booking_form` fires once:
  - `booking_source = therapist_page`
  - `therapist = vida-yousefi-asl`
  - `content_language = en`
  - `entry_page = /team/vida-yousefi-asl/`
  - `flow_id` present
- No `booking_start` on page load.
- Clicking a time slot fires `booking_start` exactly once.
- `bookly_step_view` fires for `cart` → `details` → `payment`.
- No `source` parameter.
- No `customer_id` parameter.
- Guest has no `user_id`.
- No `init` step.

### Appointment page — `/appointment/`

- `view_booking_form` fires on the service-selection screen:
  - `booking_source = appointment_page`
  - `therapist = ""`
- No `init` step.
- Selecting a service + Next fires `booking_start`.
- Then `bookly_step_view` fires with `step = time`.

The `init` removal is working exactly as intended. The service screen is covered by `view_booking_form`, and the first real choice is `booking_start`.

---

## What is broken

### 1. Staging loads the wrong GTM container

Loaded on every page:

```
https://www.googletagmanager.com/gtm.js?id=GTM-WJLX5WK
```

Expected for staging QA:

```
https://www.googletagmanager.com/gtm.js?id=GTM-STAGING
```

A separate staging container ID — **not** `GTM-WXHNHV2S`, because production already loads that container.

`GTM-WXHNHV2S` is not in the staging page source at all.

### 2. The published `GTM-WXHNHV2S` container is still the old version

Fetching the published container directly shows:

- Tags: `booking_start`, `bookly_payment_started`, `bookly_step_view`, `purchase`
- Uses `source`, `customer_id`, `flow_id`
- No `view_booking_form`
- No `booking_pending`
- No `refund`
- No `generate_lead`
- Purchase ecommerce is disabled

The v5 JSON in this folder is **not published** to `GTM-WXHNHV2S`.

### 3. GA4 receives only old events

After loading the therapist page and moving through the funnel, the GA4 requests contained:

- `page_view`
- `scroll`
- `step-cart-next`
- `step-detail-next`

These requests went to **production GA4** `G-NT8THMV82G`. There is no separate staging GA4 property right now.

They did **not** contain:

- `view_booking_form`
- `booking_start`
- `bookly_step_view`
- `bookly_payment_started`
- `purchase`

So GA4 currently cannot measure the new funnel.

### 4. Plugin admin has V5 selected but no container ID

From the developer’s screenshot:

- Active version: **V5**
- V5 Container ID: **empty**
- Plugin warning: “No GTM code is loaded: the active version has no container id.”

The old `GTM-WJLX5WK` snippet is coming from somewhere else (theme, header plugin, Site Kit, or a V4 fallback). The plugin warning says only the plugin should print GTM.

---

## Minor observations

- The tracker is served from `simyatech-tagmanager-suite-1` (with `-1`). Make sure the developer edits/deploys that folder, not a duplicate without `-1`.
- `STMSData.measurementId` is empty. The tracker falls back to the `_ga` cookie for `ga_client_id`. That works in a normal browser, but setting the measurement ID would make the `gtag('get')` path available and improve server-side reconciliation. — Code half done in 1.4.1: Tools → Tag Manager Suite now has a GA4 measurement ID field. Still to do: enter the ID there on staging and production.
- Staging console logging is active because the URL contains “staging”. It is noisy but harmless; remove or gate it before production. ✅ Removed in 1.4.1; logging is now only on with `?stms_debug=1`.
- The old `G-J9041X6HDP` snippet is **commented out** in the page source. It is not firing.
- `purchase` was not tested end-to-end because that requires a real test booking. The dataLayer path looks correct, but it cannot reach GA4 until a v5 container is loaded on staging.

---

## What to fix

> **Important:** production `daroon.me` already loads `GTM-WXHNHV2S`, while staging loads `GTM-WJLX5WK`. Publishing v5 into `GTM-WXHNHV2S` would push it to **production**, not staging. Do not do that until staging QA is complete.

### Safe staging path

1. **Create a staging GTM container**
   - For example `GTM-STAGING`.
   - Import `GTM-WXHNHV2S_v5.json` into it.
   - Replace the GA4 measurement ID `G-NT8THMV82G` with a staging GA4 stream ID.
   - Publish it.

2. **If a staging GA4 property is not available**
   - Use the production GA4 property `G-NT8THMV82G` for the staging test, but filter reports by hostname `staging.daroon.me`.
   - Keep the staging GTM container separate so production tags are not changed.
   - Alternatively use GTM Preview on staging and do not publish anything to production.

3. **Point staging to the staging container**
   - WP Admin → Tools → Tag Manager Suite
   - Active version: V5
   - V5 Container ID: the staging container ID
   - Remove the old `GTM-WJLX5WK` snippet from theme/header/Site Kit/WPCode.
   - Confirm only one `gtm.js` script exists on the page. — Helper added in 1.4.1: open the page with `?stms_debug=1` and the console warns about a second or a wrong container. Removing the old snippet is still a manual step.

4. **Purge caches**
   - LiteSpeed + Cloudflare.

5. **Re-test**
   - Page source: only the staging container ID.
   - GTM Preview: `view_booking_form`, `booking_start`, `bookly_step_view`, `bookly_payment_started` fire.
   - GA4 DebugView/Realtime: the same events appear.
   - Test booking: `purchase` contains `transaction_id`, `value`, `currency`, and `items`.

### Production cutover (only after staging passes)

1. Deploy the new tracker to production.
2. Import and publish `GTM-WXHNHV2S_v5.json` into `GTM-WXHNHV2S`.
3. Keep the previous `GTM-WXHNHV2S` version as rollback, and keep `GTM-WJLX5WK` until the old setup is no longer needed.

---

## Quick checks

```js
// What container is loaded?
[...document.querySelectorAll('script[src*="googletagmanager.com/gtm.js"]')].map(s => s.src)
```

Expected: one result with the staging container ID — not `GTM-WJLX5WK` and not production `GTM-WXHNHV2S`.

```js
// What events are in the dataLayer?
window.dataLayer.filter(e => e.event).map(e => e.event)
```

```js
// Did GA4 receive the new events?
performance.getEntriesByType('resource')
  .map(r => r.name)
  .filter(n => n.includes('/g/collect'))
  .map(n => new URL(n).searchParams.get('en'))
```

Expected after the fix: `view_booking_form`, `booking_start`, `bookly_step_view`, `purchase` — not `step-cart-next` / `step-detail-next`.
