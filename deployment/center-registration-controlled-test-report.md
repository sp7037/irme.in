# Center Registration Controlled Test Report

Date: 2026-06-15  
Environment: LOCAL XAMPP only (`http://127.0.0.1/irme.in/center.php`)  
Production/cPanel access: Not used

## Result

PASS after remediation.

## Root Cause Recovered

Before the fix, `center.id` was `INT NOT NULL` with no primary key and no `AUTO_INCREMENT`. The insert did not explicitly provide `id`, so MariaDB accepted an implicit `0`; `$conn->insert_id` was then `0`. The application used the same mysqli connection correctly, but no generated id existed.

## Fix Applied

- Created/applied `database/seo_updates/14_center_id_idempotency.sql`.
- Changed `center.id` to primary key `AUTO_INCREMENT`.
- Added `center_registration_submissions` token table.
- Added server-side token idempotency to `center.php`.
- Switched center insert/file update to prepared statements.
- Generated randomized upload filenames tied to the positive center id.
- Added upload execution-deny `.htaccess` files under `img/header`, `img/image1`, `img/image2`, `img/image3`, `img/image4`.
- Updated `pay.php` to reuse a session-scoped Razorpay order id for the same center id instead of creating a new order on every refresh.

## Controlled Retest Evidence

| Check | Result |
| --- | --- |
| First multipart submit | HTTP `302 Location: pay.php` |
| Generated center id | `4` |
| Center row count for marker | `1` |
| CRM lead id | `141` |
| CRM source | `center_registration` |
| CRM reference | `IRME-20260615-000141` |
| CRM `related_record_id` | `4` |
| Upload count for center id 4 | `5` |
| Exact repeat with same token | HTTP `302 Location: pay.php`; no second center row, no second CRM row, no duplicate uploads |
| Fresh token, different application | Created separate center id `5` and CRM lead `142` |
| Fresh token, same application secondary guard | Reused center id `4`; no second center row, no second CRM row |
| Bad script-extension upload | Rejected before DB/token insert; center rows `0`, CRM rows `0`, token rows `0` |
| Real Razorpay payment | Not performed |

## Cleanup

Precise cleanup removed only controlled test artifacts:

- Deleted `seo_leads` ids `141`, `142`.
- Deleted `center` ids `4`, `5`.
- Deleted `3` idempotency token rows for controlled tests.
- Deleted `10` controlled upload files.
- No payment rows were generated.

Final cleanup checks:

| Check | Result |
| --- | ---: |
| `seo_leads` count | 79 |
| Remaining lead test markers | 0 |
| Remaining center test markers | 0 |
| Remaining payment test markers | 0 |
| Remaining token markers for test ids | 0 |
| Orphan center CRM links | 0 |
| Remaining controlled uploads | 0 |

## Decision

READY FOR CONTROLLED PRODUCTION DEPLOYMENT, subject to running the production backup, read-only schema check, and migration instructions exactly. Production was not accessed.
