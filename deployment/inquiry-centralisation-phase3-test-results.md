# Inquiry Centralisation — Phase 3 Test Results

**Date:** 14 June 2026

## Status summary

| Category | Status |
|----------|--------|
| Static code verification (balance, structure, boundaries) | ✅ Done (this environment) |
| Live DB migration applied | ⛔ NOT run here (no DB route) — **you run locally** |
| Live form / admin / SEO browser tests | ⛔ NOT run here (no PHP/browser) — **you run locally** |

This environment cannot reach the local MySQL or execute PHP, so the live functional tests below are written as a precise checklist for you to run on XAMPP. Nothing is enabled until you flip the flag.

---

## A. What was verified statically here

- ✅ `include/central_lead_config.php`, `include/central_lead_capture.php`, `admin/lead_add.php` balance to `(0,0,0)` (braces/parens/brackets) via a character-level lexer.
- ✅ Each of the 4 handler hook blocks balances in isolation and the per-line depth trace returns to 0 immediately after each insertion (no structural drift).
- ✅ Each handler contains exactly one `central_lead_capture(` call; edit boundaries (PHPMailer load / `sendEmail()`) confirmed intact.
- ✅ Feature flag defaults to `false`; hooks are guarded by `central_lead_capture_enabled()` so they are no-ops until enabled.
- ✅ Admin pages use column-existence guards + `SELECT *`, so they render before and after the migration.

> A live `php -l` on all 9 files is still recommended as your first local step.

---

## B. Local pre-test setup (you run these, in order)

1. **Backup the live local DB** (do not proceed if this fails):
   ```bash
   mysqldump -h 127.0.0.1 -P 3310 -u root irmein > Database_BK/pre_phase3_$(date +%Y%m%d_%H%M%S).sql
   ```
2. **Lint** the changed files:
   ```bash
   for f in include/central_lead_config.php include/central_lead_capture.php admin/lead_add.php \
            admin/seo_leads.php admin/seo_lead_view.php process_enquiry_form.php process_contact.php \
            process_telemedicine_aform.php process_telemedicine_certificate.php; do php -l "$f"; done
   ```
3. **Apply migration 12** (LOCAL only):
   ```bash
   mysql -h 127.0.0.1 -P 3310 -u root irmein < database/seo_updates/12_central_lead_capture_columns.sql
   :: (ALREADY APPLIED to local irmein via phpMyAdmin — shown for reference only, do not re-run)
   ```
   Verify: `SHOW COLUMNS FROM seo_leads;` and `SHOW INDEX FROM seo_leads;`.
4. **Enable the flag** for testing — in `include/central_lead_config.php` set `CENTRAL_LEAD_CAPTURE_ENABLED` to `true` (local copy only).

---

## C. Functional test checklist (mark PASS/FAIL locally)

For each connected form, submit a test entry and verify:

| # | Check | enquiry | contact | telemed app | telemed cert | SEO form |
|---|-------|:--:|:--:|:--:|:--:|:--:|
| 1 | Existing submission still succeeds | ☐ | ☐ | ☐ | ☐ | ☐ |
| 2 | Admin email still sent | ☐ | ☐ | ☐ | ☐ | ☐ |
| 3 | Applicant confirmation unchanged | ☐ | ☐ | n/a | ☐ | n/a |
| 4 | Exactly ONE seo_leads row created | ☐ | ☐ | ☐ | ☐ | ☐ |
| 5 | Correct `source` stored | ☐ | ☐ | ☐ | ☐ | ☐ |
| 6 | `reference_no` generated | ☐ | ☐ | ☐ | ☐ | ☐ |
| 7 | Fields mapped correctly | ☐ | ☐ | ☐ | ☐ | ☐ |
| 8 | No PHP warning/notice | ☐ | ☐ | ☐ | ☐ | ☐ |

Verification query after each submit:
```sql
SELECT id, source, reference_no, name, mobile, email, course, state, district, pin_code,
       is_possible_duplicate, duplicate_of_lead_id, created_at
FROM seo_leads ORDER BY id DESC LIMIT 5;
```

Duplicate rule: submit the **same mobile + course + state + city twice within 24h** →
- SEO form: existing behaviour (shown "already received", WhatsApp link) — unchanged.
- Connected new sources: **second row is still saved** with `is_possible_duplicate=1`, `duplicate_of_lead_id` set, and a reason. Public visitor sees no duplicate warning.

Admin "Lead Management" (`admin/seo_leads.php`):
- ☐ Page loads, titled "Lead Management".
- ☐ Source / Priority / Follow-up-due filters work.
- ☐ Reference no, email, possible-duplicate badge, linked-record display appear.
- ☐ Existing Status / Follow-up / Notes / Assigned / Conversion update still saves.
- ☐ CSV export still works.
- ☐ "+ Add Lead" → `admin/lead_add.php` creates a `manual_phone`/`manual_whatsapp` lead, returns reference, shows duplicate warning when applicable.

---

## D. SEO safety regression (before/after comparison — you run)

Capture each, before and after, and diff:

| Page / output | Check |
|---------------|-------|
| Homepage | renders identically |
| Main inquiry page (`enquiry.php`) | form unchanged, submit works |
| Contact page | form unchanged |
| Telemedicine application page | form unchanged |
| ≥3 programmatic SEO landing pages | canonical, title, meta, JSON-LD identical |
| `robots.txt` | byte-identical |
| `sitemap.xml` + generators output | identical |
| Canonical tag on representative pages | identical |
| Admin login + Lead Management | works |

```bash
# example before/after canonical/meta diff (run on local URLs):
curl -s "http://localhost:3310/<seo-page>" | grep -iE "canonical|og:|application/ld" > after.txt
diff before.txt after.txt   # expect no differences
```

Because no SEO file was modified and capture is server-side only, no SEO output is expected to change.

---

## E. Rollback during testing

- Set `CENTRAL_LEAD_CAPTURE_ENABLED` back to `false` → captures stop instantly; forms/email continue.
- Restore any handler from `deployment/backups/phase3_<timestamp>/`.
- Columns are additive/nullable; if needed, `ALTER TABLE seo_leads DROP COLUMN ...` (local) — existing data and the live CRM are unaffected.
