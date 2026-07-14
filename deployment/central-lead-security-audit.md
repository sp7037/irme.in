# Central Lead Security Audit

Date: 2026-06-15  
Scope: public inquiry/counselling paths and center-registration remediation  
Production/cPanel access: Not used

## Findings

| Severity | File / path | Evidence | Status |
| --- | --- | --- | --- |
| High | `center.id` schema | Was not primary/auto-increment; caused `id=0`. | Fixed locally via migration 14 |
| High | Center repeat submit | Previously created duplicate operational center rows. | Fixed with token table plus secondary repeat guard |
| High | Center CRM linkage | Previously stored `related_record_id=0`. | Fixed; retest stored `related_record_id=4` |
| Medium | `center.php` SQL insert | Legacy interpolated insert. | Fixed for center insert/file update path with prepared statements |
| Medium | `center.php` upload handling | Legacy deterministic names and MIME-only checks. | Improved: extension + MIME + image check where applicable, randomized filenames tied to center id |
| Medium | Upload execution | Upload folders had no local execution-deny file. | Fixed with `.htaccess` in five center upload dirs |
| Medium | `pay.php` order creation | Opening `pay.php` creates Razorpay order. | Improved: session reuse prevents duplicate order creation for same center id; real payment not tested |
| Medium | Public WhatsApp CTAs | Direct anonymous CRM bypass risk. | Fixed in prior phase; unresolved bypass count `0` |

## Controls Confirmed

- Server-generated center form token is required.
- Token is stored in `center_registration_submissions`.
- Exact repeat token redirects to existing `pay.php` handoff.
- Secondary immediate repeat guard uses mobile + email + center name + short time window.
- CRM dual-write only runs after positive center id.
- Bad `.php` upload was rejected before DB/token insert.
- Cleanup returned local data to baseline.

## Remaining Risks

- `pay.php` still necessarily calls Razorpay when opened for a new center id; this was not executed during local tests to avoid live credentials/payment.
- The center payment order idempotency is session-scoped, not persisted to a payment-order table before checkout.
- Existing credentials remain in legacy config files; reports avoid exposing them.

Security decision: READY FOR CONTROLLED PRODUCTION DEPLOYMENT after phpMyAdmin backup, schema check, and migration.
