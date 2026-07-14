# Inquiry Centralisation — Phase 3.1 Local Verification

**Date:** 14 June 2026
**Status:** LOCAL only. No production/cPanel/upload/deploy. SEO files untouched.

---

## 0. Honest environment statement (read first)

This assistant runs in an isolated Linux sandbox that **only mounts the project folder**. It was confirmed this session that the environment:

- has **no PHP runtime** (`php`/`php.exe` absent; cannot be installed — no package network);
- has **no MySQL client/server**, and your host MySQL on `127.0.0.1:3310` is **unreachable** (connection refused — loopback-only sandbox);
- has **no access to `C:\xampp`** (only the `irme.in` folder is mounted);
- exposes a **stale/sync-delayed copy** of the project files to its shell — shell reads did **not** reliably reflect edits made through the file tools, so even shell-side static linting was unreliable.

**Therefore the live steps (php -l, mysqldump, migration execution, HTTP form/admin/SEO tests) could NOT be executed here and must be run by you locally.** No live result has been invented. The authoritative file edits below were made and confirmed through the file tools (which write the real Windows files); the runbook in section 5 lets you produce every live result.

---

## 1. Bug found and fixed (real)

**`include/central_lead_capture.php` — mysqli bind by reference.**
The bind used `call_user_func_array('mysqli_stmt_bind_param', array_merge([$stmt], $bindArgs))`. `array_merge()` **copies** array elements and drops the references that `mysqli_stmt_bind_param()` requires; on PHP 7+ this triggers “expected to be a reference, value given” and binding fails — meaning that, once the flag was enabled, **no lead would ever be inserted** (the form/email still worked due to the guarded try/catch, so it would have failed silently).

**Fix applied:** switched to the reference-preserving object-method form, without `array_merge`:
```php
$bindArgs = [];
$bindArgs[] = $types;
foreach ($values as $k => $v) { $bindArgs[] = &$values[$k]; }
if (!call_user_func_array([$stmt, 'bind_param'], $bindArgs)) { ... }
```
This is the canonical pattern for dynamic-column mysqli inserts. The file was re-read end-to-end through the file tool and confirmed structurally complete and balanced (function closes correctly; reference-number update + return array intact).

No other code bug was identified in the static review of the helper, handlers, admin pages, or migration. (Shell-based brace scans reported phantom imbalances; those were traced to the **stale shell mount**, not the real files.)

## 2. Migration safety review (against the real `seo_leads`)

Compared `database/seo_updates/12_central_lead_capture_columns.sql` to the actual structure (from today's full dump `Database_BK/irmein_web_14-6-2026.sql`, columns 1–20):

- All `AFTER` references are valid (`AFTER mobile`, `AFTER city`, `AFTER district`, `AFTER pin_code`, `AFTER notes`; `pin_code AFTER district` is valid because `district` is added earlier in the same statement).
- No column already present is re-added; `last_contacted_at` (exists) and `next_followup_at` (equivalent to existing `followup_date`) are intentionally **not** added.
- New index names don’t collide with existing ones (`idx_created/idx_source/idx_course/idx_state/idx_status`). `idx_followup` is added on the existing `followup_date` (the live table had no follow-up index).
- Additive only — no drop/rename/retype/truncate/delete.
- The `.sql` uses MariaDB `IF NOT EXISTS`. **If your local server is MySQL 5.7 that syntax fails**, so a version-agnostic runner is provided (next section).

## 3. New: guarded, version-agnostic migration runner

`database/seo_updates/run_migration_12.php` — **CLI-only** (refuses to run via web), connects to the confirmed local DB, checks `SHOW COLUMNS`/`SHOW INDEX` and adds **only missing** columns/indexes (no reliance on `IF NOT EXISTS`), prints `DATABASE()/@@port/VERSION()`, records row count **before and after** (flags any change), and writes an execution log. Supports `--dry-run`.

```bat
C:\xampp\php\php.exe database\seo_updates\run_migration_12.php --dry-run   :: preview
C:\xampp\php\php.exe database\seo_updates\run_migration_12.php             :: apply (LOCAL)
```

## 4. Files changed in this verification phase

| File | Change |
|------|--------|
| `include/central_lead_capture.php` | Fixed bind-by-reference bug (no array_merge). |
| `database/seo_updates/run_migration_12.php` | **New** CLI-only idempotent, version-agnostic migration runner. |
| `deployment/inquiry-centralisation-phase3-1-local-verification.md` | **New** (this file). |

No SEO file, public form markup, route, `.htaccess`, sitemap, robots, canonical/meta/schema was touched. Feature flag remains **false** by default.

---

## 5. Local execution runbook (you run; produces the real A–N results)

Run from the project root in a Windows shell. Adjust `C:\xampp` if your install differs.

```bat
:: Step 1 — runtime
C:\xampp\php\php.exe -v
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3310 -u root -e "SELECT VERSION(); SELECT @@port;"

:: Step 2 — PHP lint (must all say "No syntax errors detected")
for %F in (include\central_lead_config.php include\central_lead_capture.php admin\lead_add.php ^
 admin\seo_leads.php admin\seo_lead_view.php process_enquiry_form.php process_contact.php ^
 process_telemedicine_aform.php process_telemedicine_certificate.php ^
 database\seo_updates\run_migration_12.php) do C:\xampp\php\php.exe -l %F

:: Step 3 — fresh backup (verify size > 0 and contains seo_leads)
C:\xampp\mysql\bin\mysqldump.exe -h 127.0.0.1 -P 3310 -u root --default-character-set=utf8mb4 ^
  --routines --triggers --single-transaction irmein > Database_BK\irmein_pre_centralisation_20260614.sql

:: Step 4 — inspect before
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3310 -u root irmein -e ^
  "SELECT DATABASE(); SHOW COLUMNS FROM seo_leads; SHOW INDEX FROM seo_leads; SELECT COUNT(*) FROM seo_leads; SELECT source,COUNT(*) FROM seo_leads GROUP BY source;"

:: Step 6 — apply migration (prefer the guarded runner)
C:\xampp\php\php.exe database\seo_updates\run_migration_12.php

:: Step 6b — verify after (row count must equal the 'before' count)
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3310 -u root irmein -e ^
  "SHOW COLUMNS FROM seo_leads; SHOW INDEX FROM seo_leads; SELECT COUNT(*) FROM seo_leads;"
```

Then: keep flag **OFF**, smoke-test the 4 forms + SEO form + admin (expect no new CRM rows). Enable `CENTRAL_LEAD_CAPTURE_ENABLED=true` in `include/central_lead_config.php` (local only). Re-test each form and verify with:
```sql
SELECT id, source, reference_no, name, mobile, email, course, state, district, pin_code,
       is_possible_duplicate, duplicate_of_lead_id, created_at
FROM seo_leads ORDER BY id DESC LIMIT 5;
```
Full functional, duplicate, admin and SEO-regression checklists are in `inquiry-centralisation-phase3-test-results.md`.

---

## 6. Production status

**NOT DEPLOYED — LOCAL XAMPP TESTING ONLY.** Production deployment should not be recommended until every functional and SEO test in the runbook passes on your machine.
