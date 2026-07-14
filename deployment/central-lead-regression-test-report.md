# Central Lead Regression Test Report

Date: 2026-06-15  
Environment: LOCAL XAMPP only  
Production/cPanel access: Not used

## Regression Result

READY FOR CONTROLLED PRODUCTION DEPLOYMENT

## Tests Run

| Test | Result |
| --- | --- |
| Public WhatsApp bypass scan | PASS, unresolved bypass count `0` |
| SEO central capture | PASS from prior local smoke |
| CRM duplicate linking/idempotency | PASS |
| Center primary key migration | PASS, `center.id` is now `PRI auto_increment` |
| Center multipart upload | PASS |
| Center CRM dual-write | PASS, `related_record_id` matched generated center id |
| Exact repeat same token | PASS, no second center row, no second CRM row, no duplicate uploads |
| Fresh token different application | PASS, created separate positive center id |
| Fresh token same application secondary guard | PASS, reused existing immediate center id |
| Bad script-extension upload | PASS, no DB/token rows |
| Payment handoff | PASS up to safe boundary: `302 Location: pay.php`; no real payment made |
| Payment/order duplicate protection | Code updated to reuse same session order for same center id; payment table rows remained `0` for tests |
| Cleanup | PASS, baseline counts restored |

## Counts

| Point | `seo_leads` | Center test rows | CRM test rows | Payment test rows |
| --- | ---: | ---: | ---: | ---: |
| Baseline before retest | 79 | 0 | 0 | 0 |
| During first fixed submit | 80 | 1 | 1 | 0 |
| During repeat same token | 80 | 1 | 1 | 0 |
| During second different application | 81 | 2 | 2 | 0 |
| After cleanup | 79 | 0 | 0 | 0 |

## PHP Lint

PASS:

- `center.php`
- `pay.php`
- central lead files from the previous phase remain lint-clean.

Known unrelated note: broad lint previously found `db_connection_test.php` parse error; that file is not part of this deployment manifest.

## Remaining Manual Boundary

No real Razorpay payment was made. Production payment execution should be checked only as a controlled live/sandbox business test after file and SQL deployment.
