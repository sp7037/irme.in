# Inquiry Centralisation — Phase 3 Local Implementation

**Date:** 14 June 2026
**Scope:** LOCAL XAMPP project only. No production, cPanel, upload or deploy. SEO-sensitive files untouched.
**Architecture:** REUSE AND EXTEND `seo_leads` (table name unchanged; admin UI relabelled "Lead Management").

---

## 0. Environment constraint (important)

This implementation was authored through file tooling that has **no network route to the running MySQL** (`127.0.0.1:3310`). Therefore the steps that require a live server — creating a `mysqldump` backup, executing migration 12, and running the browser/form tests — **must be run by you locally**. Every code change has been written to be **inert until you enable it**:

- New capture is behind the feature flag `CENTRAL_LEAD_CAPTURE_ENABLED`, which **defaults to `false`**.
- While the flag is `false`, all four form hooks are complete no-ops; existing form, email, redirect, spam-control and SEO behaviour is byte-for-byte unchanged.

Exact local commands for the DB backup, migration and tests are in this document and in `inquiry-centralisation-phase3-test-results.md`.

---

## 1. Local database actually used

**CORRECTION (confirmed via phpMyAdmin):** the LOCAL XAMPP database is **`irmein`**, not `irmein_web`. The earlier inference was wrong because it was based on the *live* dump file `Database_BK/irmein_web_14-6-2026.sql` (which is a copy of the cPanel/live DB). `include/config.php` has been updated so local hosts try `irmein` first.

- **LOCAL:** `127.0.0.1:3310` · database **`irmein`** · user `root` · no password (XAMPP).
- **LIVE (cPanel, never used here):** `localhost:3306` · database **`irmein_web`** · user `irmein_user`.
- `config.php` localhost branch now tries DB names `irmein` → `irme_web` → `irmein_web` (first success wins); production branch is unchanged (`irmein_web`).

Confirm on your machine (read-only):

```sql
SELECT DATABASE();           -- expect: irmein
SELECT @@port;               -- expect: 3310
SELECT VERSION();            -- confirm MariaDB
```

---

## 2. `seo_leads` structure recorded (pre-change)

From the today snapshot (authoritative; matches `include/seo_leads_schema.php`). Existing columns:

```
id, name, mobile, source, course, state, city, page_url, notes,
last_contacted_at, followup_date, converted_value, conversion_type,
assigned_to, ip_address, user_agent, status, created_at, study_mode, lead_bucket
```

Existing indexes: `PRIMARY(id), idx_created, idx_source, idx_course(64), idx_state, idx_status`.
`status` ENUM: `new, attempted, contacted, interested, not_interested, converted`.

Run these on the live DB to record exact current state before migrating:

```sql
SHOW CREATE TABLE seo_leads;
SHOW COLUMNS FROM seo_leads;
SHOW INDEX FROM seo_leads;
SELECT COUNT(*) FROM seo_leads;
SELECT source, COUNT(*) FROM seo_leads GROUP BY source;
```

---

## 3. Database changes (migration 12 — additive, NOT yet executed)

File: `database/seo_updates/12_central_lead_capture_columns.sql` (created; **not run** here).

**Columns added** (all nullable or safely defaulted):
`email, district, pin_code, qualification, inquiry_message, priority (VARCHAR), whatsapp_status (VARCHAR), utm_source, utm_medium, utm_campaign, referrer_url, consent, reference_no, related_module, related_record_id, is_possible_duplicate, duplicate_of_lead_id, duplicate_reason, first_contacted_at, contact_attempts, lead_temperature (VARCHAR), closure_reason, partner_institute_id, admission_status (VARCHAR), updated_at`.

**Deliberately NOT added** (already exist / equivalent):
`last_contacted_at` (already present) and `next_followup_at` (the existing `followup_date` is reused as the equivalent).

**Indexes added** (only those not already present):
`idx_email, idx_mobile_created, idx_priority, idx_followup (on followup_date), idx_related (related_module+related_record_id), idx_reference_no`.
`reference_no` uses a **normal** index (not UNIQUE) so existing NULL rows / future backfill cannot fail a uniqueness check.

VARCHAR (not ENUM) used for `priority, whatsapp_status, lead_temperature, admission_status` as required. `related_record_id` is `VARCHAR(100)` (alphanumeric-safe).

The migration uses MariaDB `IF NOT EXISTS` (idempotent). If your local server is MySQL 5.7, remove those clauses (see notes in the .sql).

To apply locally (you run this):

```bash
# from a shell with the mysql client, against LOCAL only:
mysql -h 127.0.0.1 -P 3310 -u root irmein < database/seo_updates/12_central_lead_capture_columns.sql
# (ALREADY APPLIED to local irmein via phpMyAdmin — reference only, do not re-run)
# or paste the file contents into phpMyAdmin (SQL tab) on the local server.
```

---

## 4. Files created

| File | Purpose |
|------|---------|
| `database/seo_updates/12_central_lead_capture_columns.sql` | Additive migration (idempotent, local). |
| `include/central_lead_config.php` | Feature flag `CENTRAL_LEAD_CAPTURE_ENABLED` (default **false**) + reference prefix + dup window. Non-SEO config. |
| `include/central_lead_capture.php` | `central_lead_capture(mysqli $conn, array $payload): array` — single, additive, prepared-statement capture into `seo_leads` with validation, duplicate flagging, reference-number generation, safe (PII-free) error logging. Reuses helpers from `include/lead_capture.php` without modifying it. |
| `admin/lead_add.php` | Manual lead creation (WhatsApp/phone) reusing admin auth, CSRF and the shared helper. |
| `deployment/inquiry-centralisation-phase3-*.md` (×4) | This documentation set. |
| `deployment/backups/phase3_<timestamp>/` | Pre-change `.bak` copies of every modified PHP file + a copy of the current DB dump. |

## 5. Files modified (and why)

| File | Change | Safety |
|------|--------|--------|
| `process_enquiry_form.php` | Added one flag-gated `central_lead_capture()` hook after validation, before the email block (`source=main_inquiry`). | No existing line changed; hook is inert while flag off; never blocks email. |
| `process_contact.php` | Same hook, `source=contact`, after the legacy `enquiries` block, before PHPMailer. | As above. |
| `process_telemedicine_aform.php` | Same hook inside the existing validity `if`, before `sendEmail()`, `source=telemedicine_application`. | As above. |
| `process_telemedicine_certificate.php` | Same hook after validation, before PHPMailer, `source=telemedicine_certificate`. | As above. |
| `admin/seo_leads.php` | Relabelled to "Lead Management"; added Source + Priority + Follow-up-due filters; list switched to `SELECT *`; displays reference no, email, priority, district, qualification, linked record, inquiry snippet, **possible-duplicate** badge; added "+ Add Lead" button. Column-existence guards so it works pre- and post-migration. | Additive display + filters; existing CRM update/delete/export untouched. |
| `admin/seo_lead_view.php` | Added possible-duplicate alert and display of reference/email/district/pin/qualification/inquiry message/linked record/admission status (all guarded). | Additive; existing update form untouched. |

**Not modified (by design):** `include/lead_capture.php`, `lead-capture.php`, `include/seo_leads_schema.php`, `seo_dispatcher.php`, SEO router/render/helpers, sitemaps, `robots.txt`, `.htaccess`, canonical/meta/schema, public form markup, `center.php`, membership/shop handlers.

---

## 6. How the capture behaves

1. Each connected handler runs **its existing validation first** (unchanged).
2. If `CENTRAL_LEAD_CAPTURE_ENABLED` is true, it calls `central_lead_capture()`:
   - validates name + 10-digit mobile (skips capture silently if unusable — never blocks the form);
   - flags (does not discard) a recent same-mobile duplicate within 24h, recording `is_possible_duplicate`, `duplicate_of_lead_id`, `duplicate_reason`;
   - inserts via a prepared statement, including only columns that exist (safe pre-migration);
   - generates `reference_no` = `IRME-YYYYMMDD-NNNNNN` after insert.
3. The **existing email flow then runs exactly as before**. A capture failure never stops email; an email failure never rolls back a saved lead (independent code paths).
4. All capture errors are logged to `tmp/central_lead_capture.log` as a short code + file location only — **no name, mobile, email, or payload is ever logged**.

---

## 7. Static verification performed here

PHP could not be executed in this environment, so a live `php -l` was not possible. Instead:

- Brace/paren/bracket balance verified with a character-level lexer (handles comments, single/double quotes, heredoc) — the three new files balance to `(0,0,0)`; each inserted hook block balances in isolation (e.g. contact hook = 6/6 braces, 22/22 parens) and the per-line trace returns to depth 0 immediately after each block.
- Each handler confirmed to contain exactly one `central_lead_capture(` call; file boundaries around each edit confirmed intact (PHPMailer load, `sendEmail()`).
- **You must still run `php -l` and the live tests locally** (checklist in the test-results doc) before enabling the flag in earnest.
