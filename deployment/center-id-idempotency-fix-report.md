# Center ID and Idempotency Fix Report

Date: 2026-06-15  
Environment: LOCAL XAMPP only  
Production/cPanel access: Not used

## 1. Root Cause

`center.id` was `INT NOT NULL` without primary key or `AUTO_INCREMENT`. The insert did not specify `id`, so MariaDB inserted `0`; `$conn->insert_id` correctly returned `0` because no generated id existed.

## 2. Original Center Table Definition

Observed before fix:

- `id int(11) NOT NULL`
- no primary key
- no indexes on `center`
- no `AUTO_INCREMENT`
- `@@sql_mode`: `NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION`

## 3. Corrected Table Definition

After migration 14:

- `center.id int(11) NOT NULL AUTO_INCREMENT`
- `PRIMARY KEY (id)`
- `idx_center_repeat_guard (mobile, email, traningpartner, created)`

## 4. Code-Level Insert-ID Correction

`center.php` now:

- uses prepared insert for the center row
- retrieves `mysqli_insert_id($conn)` from the same connection
- requires `center_id > 0`
- stops safely and rolls back if a valid id is not generated
- writes CRM only after a valid positive center id exists

## 5. Idempotency Design

- GET issues a cryptographically secure token.
- POST validates token before moving files.
- `center_registration_submissions.token_hash` stores the token hash.
- Exact repeat token redirects to the existing center/payment handoff.
- Secondary immediate repeat guard checks mobile + email + center name in a short time window.
- Token is marked consumed only after center row and uploads are safely created.

## 6. Files Changed

- `center.php`
- `pay.php`
- `database/seo_updates/14_center_id_idempotency.sql`
- `database/production_checks/check_central_lead_schema_before_deployment.sql`
- `database/production_migrations/central_lead_production_migration.sql`
- `img/header/.htaccess`
- `img/image1/.htaccess`
- `img/image2/.htaccess`
- `img/image3/.htaccess`
- `img/image4/.htaccess`
- deployment reports

## 7. Migration Created

`database/seo_updates/14_center_id_idempotency.sql`

It includes precondition queries, center primary-key/auto-increment fix, repeat-guard index, idempotency token table, and post-checks.

## 8-12. Retest Evidence

| Item | Result |
| --- | --- |
| Test center ID generated | `4` |
| CRM `related_record_id` | `4` |
| CRM reference | `IRME-20260615-000141` |
| Exact repeat same token | PASS: no second center row, no second CRM row |
| Upload duplication | PASS: exactly 5 uploads for center id `4` |
| Secondary same-app fresh token | PASS: reused center id `4` |
| Fresh different app | PASS: created center id `5` |
| Payment/order duplication | `pay.php` now reuses session order for same center id; no payment table rows generated in tests |

## 13. Cleanup Result

- Deleted center ids `4`, `5`.
- Deleted CRM lead ids `141`, `142`.
- Deleted 3 controlled token rows.
- Deleted 10 controlled uploads.
- `seo_leads` returned to `79`.
- remaining lead/center/payment markers: `0`.
- orphan center CRM links: `0`.

## 14. PHP Lint

PASS:

- `center.php`
- `pay.php`

## 15. Remaining Risks

- Real Razorpay payment execution was not performed locally.
- Payment order idempotency is session-scoped.
- Legacy config files still contain credentials; reports mask them and production was not accessed.

## 16. Decision

READY FOR CONTROLLED PRODUCTION DEPLOYMENT

## 17. Production Confirmation

Production, cPanel, and live database were not accessed. No deployment was performed.
