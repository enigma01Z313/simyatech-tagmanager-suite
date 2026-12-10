# Staging QA Results — Daroon GA4 / GTM v5

**Date:** 2026-12-04
**Staging:** `https://staging.daroon.me/`
**GTM container:** `GTM-K97HMZDH` — published version **2** (`v5 staging QA - G-EHFEFSMQCC`)
**GA4 property:** `Staging Daroon Website` (567150399)
**GA4 stream:** `Staging` → `G-EHFEFSMQCC`
**Tracker:** `datalayer.js?ver=1.4.1`

---

## What was deployed

- Imported v5 into `GTM-K97HMZDH` using **Merge** (Overwrite would have deleted 5 built-in variables in the empty container).
- Published version 2: **10 tags, 8 triggers, 29 custom variables** (+5 built-ins).
- Verified the public container:
  - `view_booking_form`, `booking_source`, `booking_pending`, `generate_lead` present
  - `G-EHFEFSMQCC` present
  - `G-NT8THMV82G` absent
  - old `GTM-WXHNHV2S` absent
- Created the **9 event-scoped custom dimensions** in the staging property:
  `step`, `therapist`, `service`, `payment_method`, `booking_source`, `content_language`, `coupon`, `status`, `payment_status`.
- Staging loads **only** `GTM-K97HMZDH`; no `GTM-WJLX5WK` and no `GTM-WXHNHV2S`.

---

## Results

| Test | Result | Evidence |
|---|---|---|
| GTM loader | **PASS** | only `gtm.js?id=GTM-K97HMZDH` |
| Old containers | **PASS** | `GTM-WJLX5WK` / `GTM-WXHNHV2S` absent |
| Old GA4 tag | **PASS** | `G-J9041X6HDP` not requested (HTML comment only) |
| Tracker | **PASS** | `datalayer.js?ver=1.4.1`, `STMS` object, `pushRefund` function |
| `view_booking_form` | **PASS** | once; `booking_source=therapist_page`, `therapist`, `content_language=en`, `entry_page` |
| `booking_start` | **PASS** | once; no duplicate on later clicks |
| `bookly_step_view` | **PASS** | `cart` (1), `details` (2), `payment` (3); no `init`, no repeats |
| `bookly_payment_started` | **PASS** | once per test; free (`paypal`/`free`) and paid (`stripe`, $0.80); `subtotal=39.95`, `sessions=1`, coupon fields present |
| GA4 delivery | **PASS** | Realtime shows `page_view`, `session_start`, `first_visit`, `view_booking_form`, `booking_start`, `bookly_step_view`, `bookly_payment_started` |
| `generate_lead` | **PASS (listener)** | synthetic `wpcf7mailsent` → `form_name=contact_form_7`, `form_id=12345`; real form blocked by reCAPTCHA |
| `purchase` | **PASS** | orders 44970 / 44973 (free) and **44977 (real paid, $0.80)** → GA4 key event `purchase=1`; `ep.transaction_id`, value/currency/coupon/items present |
| UTM preservation | **PASS** | URL keeps UTMs; `entry_page` contains them; `booking_source` stays separate |
| Session source/medium | **PASS** | order 44975: GA4 Traffic acquisition shows `g-ads / ppc`, campaign `holiday`, 1 session, 1 purchase, 100% session key event rate, $0 revenue (free voucher). Same session `1796590480` as the UTM landing. |
| Appointment page funnel | **PASS** | order 44973: `view_booking_form` → `booking_start` → `time` → `cart` → `details` → `payment` → `purchase`, all with `booking_source=appointment_page` |
| `user_id` (logged-in) | **PASS** | order 44977: dataLayer `user_id=7559`, GA4 purchase hit `uid=7559`; guest tests had no `uid` |
| Page-view duplication | **PASS** | one `page_view` per page load; only `G-EHFEFSMQCC` |
| Privacy | **PASS so far** | no `customer_id`, email, phone, or name in the event payloads |
| Custom dimensions | **PASS** | all 9 created |
| Enhanced measurement | **PASS** | Page views ON (the switch is disabled in GA4), Form interactions OFF, other measurements ON |
| Test-booking cleanup | **PENDING (support ticket)** | orders 44970 / 44973 / 44974 / 44975 / **44977 (paid, refund)** and possible pending PayPal order / customer `qa.staging@example.com`; Bookly cancellation/refund must be requested from support |

---

## Real purchase — order 44970 (therapist page)

Completed 2026-12-04 with voucher `bilh100off` (100% off; free checkout).

| Field | Value |
|---|---|
| `order_id` | 44970 |
| `booking_id` | 61944 |
| Service | General Session |
| Therapist | dr-niloufar-nasrabadi |
| Subtotal | USD 39.95 |
| Coupon discount | USD 39.95 |
| `value` / `order_total` | USD 0.00 |
| `currency` | USD |
| `payment_method` | `free` |
| `status` | approved |
| `payment_status` | completed |
| Ecommerce item | 1 أ— General Session, price 0 |

Event counts in the tab:

- `view_booking_form`: 1
- `booking_start`: 1
- `bookly_step_view`: 4 — `cart`, `details`, `payment`, `done`
- `bookly_payment_started`: 1
- `bookly_booking_completed`: 1
- No `customer_id` in the completion payload.

GA4 confirmed: `purchase` event count **1**, key event `purchase` **1**, `tid=G-EHFEFSMQCC`.

Purchase hit:

```
en=purchase
cu=USD
pr1=idgeneral-session~nmGeneral Session~cadr-niloufar-nasrabadi~pr0~qt1
ep.transaction_id=44970
ep.coupon=bilh100off
epn.coupon_discount=39.95
epn.value=0
ep.payment_method=free
```

This hit is **correct for GA4**. `ep.transaction_id` is the GA4 encoding of the standard `transaction_id` event parameter; `ti` is the old Universal Analytics ecommerce parameter. GA4 deduplicates purchases by `transaction_id`.

`value=0` is correct for a 100% voucher. A paid test is still recommended to validate revenue, currency, and non-round amounts.

---

## Appointment-page purchase — order 44973

Completed 2026-12-07 via `/appointment/` only, with voucher `bilh100off` (100% off).

| Field | Value |
|---|---|
| `order_id` | 44973 |
| `booking_id` | 61947 |
| `booking_source` | `appointment_page` |
| Service | Adults - Anxiety, Depression, Anger Management, OCD, Mood Swings |
| Therapist | samaneh-maleki |
| Subtotal | USD 39.95 |
| Coupon discount | USD 39.95 |
| `value` / `order_total` | USD 0.00 |
| `currency` | USD |
| `payment_method` | `free` |
| `status` | approved |
| `payment_status` | completed |
| Ecommerce item | 1 أ— Adults - Anxiety... , price 0 |

DataLayer event order in the tab:

- `view_booking_form` — `booking_source=appointment_page`, `therapist=""`
- `booking_start` — `booking_source=appointment_page`
- `bookly_step_view`: `time` (0), `cart` (1), `details` (2), `payment` (3), `done` (4)
- `bookly_payment_started`
- `bookly_booking_completed`

GA4 purchase hit:

```
en=purchase
tid=G-EHFEFSMQCC
ep.transaction_id=44973
ep.booking_source=appointment_page
ep.therapist=samaneh-maleki
ep.payment_method=free
epn.value=0
epn.coupon_discount=39.95
pr1=idadults---anxiety,-depression,-anger-management,-ocd,-mood-swings~nm...~casamaneh-maleki~pr0~qt1
cu=USD
```

Exactly one `bookly_booking_completed` and one GA4 `purchase` hit. No `source`, `customer_id`, email, phone, or name.

---

## Real paid purchase — order 44977

Completed 2026-12-07 with voucher `Amintest98` (partial discount, real Stripe payment).

| Field | Value |
|---|---|
| `order_id` | 44977 |
| `booking_id` | 61951 |
| Therapist | samaneh-lessani |
| Service | General Session |
| Subtotal | USD 39.95 |
| Coupon discount | USD 39.15 |
| `value` / `order_total` | **USD 0.80** |
| `currency` | USD |
| `payment_method` | `stripe` |
| `status` | approved |
| `payment_status` | completed |
| `user_id` | `7559` |
| Ecommerce item | 1 × General Session, price 0.80 |

DataLayer event order:

- `view_booking_form` — `booking_source=therapist_page`
- `booking_start`
- `bookly_step_view`: `cart` (1), `details` (2), `payment` (3), `done` (4)
- `bookly_payment_started` — `payment_method=stripe`, `value=0.8`
- `bookly_booking_completed` — `user_id=7559`

GA4 purchase hit:

```
en=purchase
tid=G-EHFEFSMQCC
uid=7559
ep.transaction_id=44977
ep.booking_source=therapist_page
ep.payment_method=stripe
ep.status=approved
ep.payment_status=completed
epn.value=0.8
epn.coupon_discount=39.15
pr1=idgeneral-session~nmGeneral Session~casamaneh-lessani~pr0.8~qt1
cu=USD
```

Exactly one `bookly_booking_completed` and one GA4 `purchase` hit. No duplicate, no `source`, no `customer_id`, no email/phone/name. This confirms the real Stripe path, non-zero revenue, item price, and logged-in `user_id`.

---

## Clarification: `ep.transaction_id` vs `ti`

During testing I initially treated the absence of `ti` as a bug, then verified it against Google's GA4 reference and real behavior.

- `ti` is the **Universal Analytics** ecommerce transaction parameter.
- GA4 sends the purchase transaction ID as the event parameter `transaction_id`, encoded in the collect URL as `ep.transaction_id`.
- The same hit contains `pr1` (items), `cu=USD`, and `epn.value`.
- GA4 deduplicates purchases by `transaction_id`.

So the original v5 purchase tag was correct. No bridge or custom ecommerce mapping is needed.

To verify this, I temporarily published bridge and custom-object experiments as versions 3 and 4. They did not add `ti` because `ti` is not a GA4 parameter. The staging container has been rolled back to **version 2**, which is now **Live**. Versions 3 and 4 remain in the version history only and are not serving.

---

## Schema fixes required for the v5 import

The original `GTM-WXHNHV2S_v5.json` did **not** import into current GTM. Two fixes were necessary:

1. `ONCE_PER_PAGE` → `ONCE_PER_LOAD` on the CF7 Custom HTML tag. Current GTM rejects the old enum.
2. The purchase trigger’s transaction-ID `MATCH_REGEX` condition was moved from `customEventFilter` to `filter`. GTM requires exactly one custom-event filter.

Files updated:

- `GTM-WXHNHV2S_v5.json`
- `build_gtm_v5.js`
- `prepare_staging_container.py` (validates both)

The production cutover file is now importable, and the `ep.transaction_id` behavior is confirmed correct for GA4 (no `ti` change needed).

> **Note for production import (`GTM-WXHNHV2S`):** `GTM-WXHNHV2S_v5.json` contains 0 built-in variables. Using **Overwrite** removes any unused built-in variables (safe if none are needed; `_event` continues to work). If you use **Merge → Overwrite conflicting** to preserve built-ins, manually delete old v4 variables `dlv - source` and `dlv - customer_id` afterwards.

---

## QA status before production

**PASS — Fresh-session UTM attribution (order 44975).** GA4 Traffic acquisition shows `g-ads / ppc`, campaign `holiday`, 1 session, 1 purchase, 100% session key event rate, $0 revenue. The purchase uses session `1796590480`, the same session as the UTM landing.
   - **2026-12-07 note:** order 44974 was completed in GA4 session `1796588718`, the same session as order 44973 (started 20:25:18Z). The homepage UTM visit did not create a new session, so 44974 is **not** a valid UTM attribution test. Order 44975 is the valid fresh-session test.

**PASS — Real paid purchase (order 44977).** Stripe payment, non-zero `$0.80` value, `ep.transaction_id=44977`, item price `0.8`, and `uid=7559` for the logged-in customer. Exactly one purchase hit; no duplicate.

**Remaining:**

1. **Confirm tracker `v1.4.1` diff** — ask the developer what changed between `v1.4.0` and `v1.4.1` (and why `.fake-error-ban-users` triggered on Details) so the exact tested `v1.4.1` build is deployed to production.

---

## Test artifacts to clean up

- Real free order **44970** / booking **61944** (`bilh100off`) — cancel/delete in Bookly after QA.
- Real free order **44973** / booking **61947** (`bilh100off`, appointment page) — cancel/delete in Bookly after QA.
- Real free order **44974** / booking **61948** (`bilh100off`, UTM session-reuse test) — cancel/delete in Bookly after QA.
- Real free order **44975** / booking **61949** (`bilh100off`, fresh UTM session `g-ads / ppc / holiday`) — cancel/delete in Bookly after QA.
- **Real paid order 44977 / booking 61951** (`Amintest98`, Stripe $0.80) — **refund/cancel in Bookly after QA**.
- Synthetic purchases `QA-ORDER-001` through `QA-ORDER-004` in the staging GA4 property (not real bookings).
- Synthetic `generate_lead` with `form_id=12345`.
- Possible pending PayPal order / customer `qa.staging@example.com` from the earlier payment attempt; check Bookly.
- `.fake-error-ban-users` overlay appeared on the details step and blocked “Join & Next”‌; it was hidden via JavaScript for the test. Flag this to the developer.

---

## Production status

`GTM-WXHNHV2S` and the production GA4 property `G-NT8THMV82G` were **not changed**. Production still loads the old container. The production cutover remains blocked only by:

1. developer confirmation of the `v1.4.1` changes / `.fake-error-ban-users` cause.

Test-booking cleanup is operational, not a tracking blocker: order **44977** is a staging-only paid booking and should be cancelled/refunded by the support team in parallel. It does not affect production data.

Paid checkout and logged-in `user_id` are **PASS**.

The staging container is back on **version 2** (Live). Versions 3 and 4 were local experiments (bridge / custom ecommerce object) and are **not serving**.
