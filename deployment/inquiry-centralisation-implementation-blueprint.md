# Inquiry Centralisation — Implementation Blueprint (NO-CHANGE / DRAFT ONLY)

**Date:** 14 June 2026
**Status:** Blueprint only. Nothing here has been executed. All SQL is a **draft** — do not run it as part of this audit. Decision (from the architecture doc): **reuse and extend `seo_leads`**; keep the table name, relabel the admin UI to "Lead Management".

> Safety principle for the later phase: every database change is **additive and nullable**; every code change is a **guarded hook placed after** the existing email/DB logic, wrapped in `try/catch` so capture can never break an inquiry, payment, or SEO page. No `.htaccess`, route, canonical, schema, sitemap, robots, or public-form structure is modified.

---

## 1. Proposed final schema (DRAFT — do not execute)

### 1a. Extend `seo_leads` with additive nullable columns

```sql
-- DRAFT ONLY. Each column is nullable/defaulted and additive; existing rows/queries unaffected.
ALTER TABLE seo_leads
  ADD COLUMN email          VARCHAR(190) NULL          AFTER mobile,
  ADD COLUMN district       VARCHAR(100) NULL          AFTER city,
  ADD COLUMN pin_code       VARCHAR(10)  NULL          AFTER district,
  ADD COLUMN qualification  VARCHAR(150) NULL          AFTER pin_code,
  ADD COLUMN message        TEXT         NULL          AFTER notes,
  ADD COLUMN priority       ENUM('low','normal','high') NOT NULL DEFAULT 'normal' AFTER status,
  ADD COLUMN whatsapp_status ENUM('none','clicked','form_redirect','messaged') NOT NULL DEFAULT 'none' AFTER priority,
  ADD COLUMN utm_source     VARCHAR(100) NULL,
  ADD COLUMN utm_medium     VARCHAR(100) NULL,
  ADD COLUMN utm_campaign   VARCHAR(150) NULL,
  ADD COLUMN referrer_url   VARCHAR(2000) NULL,
  ADD COLUMN consent        TINYINT(1)   NOT NULL DEFAULT 0,
  ADD COLUMN reference_no   VARCHAR(32)  NULL,
  ADD COLUMN source_id      INT NULL,
  ADD COLUMN related_type   VARCHAR(40)  NULL,
  ADD COLUMN updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
```

### 1b. MBBS child table (created only when MBBS goes live)

```sql
-- DRAFT ONLY.
CREATE TABLE lead_mbbs_details (
  lead_id          INT NOT NULL,
  neet_status      ENUM('not_appeared','appeared','qualified','not_qualified') NULL,
  neet_score       INT NULL,
  pcb_percentage   DECIMAL(5,2) NULL,
  passing_year     SMALLINT NULL,
  preferred_country VARCHAR(100) NULL,
  budget_inr       DECIMAL(12,2) NULL,
  passport_status  ENUM('none','applied','issued') NULL,
  parent_contact   VARCHAR(20) NULL,
  preferred_intake VARCHAR(40) NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (lead_id),
  CONSTRAINT fk_mbbs_lead FOREIGN KEY (lead_id) REFERENCES seo_leads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 1c. Optional WhatsApp click log (separate from leads)

```sql
-- DRAFT ONLY. Raw click telemetry — never counted as a lead.
CREATE TABLE whatsapp_click_log (
  id         INT NOT NULL AUTO_INCREMENT,
  page_url   VARCHAR(2000) NULL,
  course     VARCHAR(255) NULL,
  state      VARCHAR(100) NULL,
  ip_address VARCHAR(45) NULL,
  user_agent TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_click_time (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## 2. Proposed indexes (DRAFT)

```sql
-- DRAFT ONLY.
ALTER TABLE seo_leads
  ADD KEY idx_email (email),
  ADD KEY idx_mobile_time (mobile, created_at),
  ADD KEY idx_priority (priority),
  ADD KEY idx_related (related_type, source_id),
  ADD KEY idx_reference (reference_no);
-- (idx_followup on followup_date already defined in seo_leads_schema.php for fresh installs;
--  add it on the live table only if SHOW INDEX shows it missing.)
```

---

## 3. Proposed field mappings

Authoritative mapping per handler is in `inquiry-centralisation-field-mapping.md`. Summary of `source` values to standardise:

`seo_page`, `main_inquiry`, `contact`, `telemedicine_application`, `telemedicine_certificate`, `whatsapp`, `campus_partner_referral`, `manual_admin`, `membership` (shadow), `shop` (shadow), `center` (shadow), and future `mbbs`.

---

## 4. Proposed new helper files

- `include/central_leads.php` — `central_lead_capture($conn, array $payload): bool`. A thin wrapper that maps a rich payload onto the extended `seo_leads` columns, reuses the existing prepared-statement insert and the existing 24h dedup, generates `reference_no` from the new `id`, and returns a bool. Models its structure on the proven `include/lead_capture.php`.
- `include/central_leads_schema.php` — idempotent column-presence checks + additive `ALTER` (mirrors `include/seo_leads_schema.php` so the new columns self-install safely, exactly like the existing `seo_leads` upgrade path).
- `admin/lead_management.php` (or relabel within `admin/seo_leads.php`) — unified list with a **source filter**; reuses the existing filter/KPI/update UI.

No existing helper is rewritten — these are new files plus small guarded calls.

---

## 5. Existing files that would later receive a GUARDED ADDITIVE HOOK

Each gets **one** `try/catch`-wrapped call to `central_lead_capture()` **after** the existing email/DB logic; existing behaviour is untouched:

- `process_enquiry_form.php`
- `process_contact.php`
- `process_telemedicine_aform.php`
- `process_telemedicine_certificate.php`
- `center.php` (shadow lead, optional)
- `membership/create-order.php` (shadow lead, optional)
- shop checkout handler in `shop/` (shadow lead, optional)
- WhatsApp button partials (`include/irme_whatsapp_book.php`, templates using `irme_admission_whatsapp_url`) — optional click beacon / form-first redirect, additive only.

`include/lead_capture.php` already writes to `seo_leads`; it needs **no** hook, only the optional richer columns.

---

## 6. Proposed admin-page changes

- Relabel UI strings to **"Lead Management"** (titles/menu/headings) — **no table rename**.
- Add a **source dropdown filter** to `admin/seo_leads.php`.
- Surface new columns (email, district, pin, priority, reference_no, related order/membership link) in `admin/seo_lead_view.php`.
- Add an **"Add lead manually"** form (`source='manual_admin'`) for WhatsApp/phone conversations.
- All additive; existing queries and the `seo_leads_admin_actions.php` update path keep working.

---

## 7. Duplicate-detection rules

- **Keep** the existing rule: same `mobile + course + state + city` within 24h is a duplicate (already implemented in `lead_capture_recent_duplicate_exists()`).
- **Extend** consistently: the wrapper applies the same rule for all new sources. Cross-source policy: treat the **same mobile within 24h** as a likely duplicate but still store it (different `source`) and flag, rather than silently dropping — so a buyer who also enquired is visible, not lost.
- Manual admin entries bypass the time-trap/honeypot (trusted), but still get a dup warning.

---

## 8. Historical import / backfill approach

One-time, **idempotent**, run off-peak; read-only against source tables, insert-only into `seo_leads`:

1. Backfill **only the captured streams** that aren't yet leads: `center`, `memberships`, `shop_orders` → insert shadow `seo_leads` rows with `source` + `source_id`, keyed so re-runs skip existing (`WHERE NOT EXISTS (... source, source_id ...)`).
2. Legacy `contact` / `enquiry` are **empty** — nothing to import.
3. Email-only history (main inquiry / telemedicine) is **not in any table** and cannot be backfilled from the DB; it remains only in the Gmail inbox. Going forward it is captured live via the hooks.
4. Validate counts before/after with `SELECT source, COUNT(*) FROM seo_leads GROUP BY source`.

---

## 9. Rollback procedure

- **Code:** hooks are isolated, guarded calls — comment out / feature-flag (`define('CENTRAL_LEADS_ENABLED', false)`) to disable instantly; no existing logic depends on them.
- **Schema:** all additions are nullable/defaulted → `ALTER TABLE seo_leads DROP COLUMN ...` reverses cleanly; `DROP TABLE lead_mbbs_details`, `whatsapp_click_log` if unused. Existing `seo_leads` data and the live CRM are unaffected by a rollback.
- **No destructive change** is ever made to existing columns, so rollback risk is minimal.

---

## 10. Local testing checklist (XAMPP, local DB `irmein`)

- [ ] Take a fresh local DB backup before any change (you already have `irmein_web_14-6-2026.sql`).
- [ ] Apply draft `ALTER`/`CREATE` on **local only**; confirm with `SHOW CREATE TABLE seo_leads`.
- [ ] Submit each form on local; confirm a row appears with correct `source` **and** the existing email still sends.
- [ ] Confirm dedup: submit twice within 24h → second is flagged, not duplicated.
- [ ] Confirm SEO pages, sitemaps, robots, canonical output unchanged (diff before/after).
- [ ] Confirm payments (membership/shop) still complete end-to-end.
- [ ] Confirm admin "Lead Management" lists all sources and the update/assign/convert actions work.
- [ ] Run the read-only verification queries from the Phase-2 audit doc.

## 11. Production deployment checklist

- [ ] Full production DB backup (mysqldump) + file backup.
- [ ] Deploy during low-traffic window.
- [ ] Run additive `ALTER`/`CREATE` (nullable only) — verify no errors, no table locks of concern (InnoDB online DDL for adds).
- [ ] Deploy new helper files + guarded hooks behind `CENTRAL_LEADS_ENABLED`.
- [ ] Smoke test one of each form on production; confirm email + DB capture; confirm no SEO regression (spot-check canonical/sitemap/robots).
- [ ] Monitor `error_log` and lead inflow for 24–48h.
- [ ] Keep rollback (drop columns / disable flag) ready.

---

## Step 10 — Security concerns (separate later phase — do NOT mix with centralisation)

Reported as **locations + type only**; no secret values reproduced. These are pre-existing and out of scope for inquiry centralisation.

| File path | Secret type | Recommended future storage | Could moving it affect production? |
|-----------|-------------|----------------------------|-----------------------------------|
| `include/config.php` | Production DB password; Razorpay **live** key id + secret | Environment variables / non-public `config.local.php` outside web root, git-ignored | **Yes** — DB + payments depend on these; change behind a config loader, test on staging first |
| `admin/include/config.php`, `center/include/config.php`, `admin/marksheets/include/config.php` | DB credentials (duplicated) | Single shared env-based config | Yes — multiple modules read these |
| `include/lead_capture.php` | Gmail SMTP app password | Env var / secrets file | Medium — email sending only; no payment impact |
| `process_enquiry_form.php` | Gmail SMTP app password | Env var / secrets file | Medium |
| `process_telemedicine_aform.php` | Gmail SMTP app password (different account) | Env var / secrets file | Medium |
| `process_telemedicine_certificate.php` | Gmail SMTP app password | Env var / secrets file | Medium |
| `test_course_list.php` | Razorpay live key reference (test/diagnostic file) | Remove file from production | Low — but a live key in a stray test file is a real exposure; verify it is not web-reachable |

Recommendations (later phase): centralise all credentials in one environment-based loader, rotate any key that has been committed to git history, ensure `.sql` backups and `tmp/*.log` are not web-accessible, and remove diagnostic/test PHP files (`test_*.php`, `*_test.php`) from production. Treat this as its own hardening project **after** centralisation, with its own staging validation, because moving DB/Razorpay credentials incorrectly can take payments or the site offline.

---

*End of blueprint. No SQL was executed; no application or database object was modified.*
