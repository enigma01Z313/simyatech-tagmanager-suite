# Production Handoff — Developer

**Goal:** deploy the staging-verified tracker (`datalayer.js` v1.4.1) to production.  
**Do not change GTM:** the marketer handles the GTM v5 import/publish and GA4 Admin settings.

---

## Files to use

Send/use these:

- `03_DEVELOPER_HANDOFF.md` — deployment, cache purge, old tag
- `11_CODE_CHANGES.md` — code review and `confirmed` behavior
- `12_SCOPE_CONFIRMATION.md` — agreed Phase 1 scope
- `16_STAGING_QA_RESULTS.md` — proof that v1.4.1 passed on staging
- `17_PRODUCTION_HANDOFF.md` — this checklist

**Do not use the local `datalayer.js` in this folder (v1.3.1).** Deploy the same **v1.4.1** file that is already on staging.

---

## Production facts

- Production GTM container: **`GTM-WXHNHV2S`** (currently the old published version).
- Staging GTM container: **`GTM-K97HMZDH`** v2 → GA4 `G-EHFEFSMQCC`.
- Staging tracker: **`datalayer.js?ver=1.4.1`**.
- Production GA4 property: **`G-NT8THMV82G`**.
- Production must load **only one** GTM container: `GTM-WXHNHV2S`.
- Remove the old `GTM-WJLX5WK` snippet from the theme/header/Site Kit/WPCode.
- Verify `G-J9041X6HDP` is still commented out or removed on production.
- GTM v5 must be published by the marketer; the developer should not import/publish it.

---

## Deployment steps

1. **Back up** the current production `datalayer.js`.
2. **Deploy the exact staging-verified v1.4.1 file.** Do not use the local v1.3.1 copy.
3. **Bump the enqueued version to `1.4.1`** (or use `filemtime()`), then purge:
   - LiteSpeed Cache → Toolbox → Purge All
   - Cloudflare → Caching → Purge Everything
   - Purge/exclude the JS combine/minify cache.
4. In WP Admin → **Tools → Tag Manager Suite**:
   - Active version: **V5**
   - V5 Container ID: **`GTM-WXHNHV2S`**
   - Remove the old `GTM-WJLX5WK` snippet.
   - Confirm the page loads exactly one `gtm.js`.
5. Confirm production `stms_order_data` returns the server-side `confirmed` flag and paid/pending statuses. The v1.4.1 tracker has a status/payment-status fallback, but report if production differs from staging.
6. Confirm the cause of `.fake-error-ban-users` on the staging Details step and report what changed between `v1.4.0` and `v1.4.1`.
7. Coordinate the release with the marketer:
   - Deploy the tracker first.
   - Then the marketer publishes GTM v5 and creates the GA4 custom dimensions.
   - Do not publish GTM v5 before the new tracker is live.

---

## Post-deploy verification

```js
// Exactly one result, with GTM-WXHNHV2S
[...document.querySelectorAll('script[src*="googletagmanager.com/gtm.js"]')].map(s => s.src)
```

```js
// Event order on a therapist page
window.dataLayer.filter(e => e.event).map(e => e.event)
```

Expected:

- `view_booking_form` once
- `booking_start` on the first real interaction
- `bookly_step_view` for real steps only
- `bookly_payment_started`
- `bookly_booking_completed` with `ecommerce`
- No `source`
- No `customer_id`

Purchase payload must contain:

- `transaction_id`
- `value` > 0 for a paid booking
- `currency: USD`
- `ecommerce.items`
- `payment_method` (`stripe` / `paypal`)
- `user_id` only for a logged-in customer

GA4 purchase hit should contain:

- `en=purchase`
- `tid=G-NT8THMV82G`
- `ep.transaction_id`
- `epn.value` matching the amount paid
- `pr1` with the item price
- `uid` only for a logged-in customer

---

## Do not

- Do not deploy the local v1.3.1 `datalayer.js`.
- Do not import/publish `GTM-WXHNHV2S_v5.json`; the marketer handles GTM.
- Do not leave `GTM-WJLX5WK` or any second GTM loader on production.
- Do not delete the old GTM container; keep it for rollback.
- Do not change refund/offline/CMP scope; those are deferred.
- Do not run the production cutover without a rollback copy of the old tracker and the previous GTM version.
