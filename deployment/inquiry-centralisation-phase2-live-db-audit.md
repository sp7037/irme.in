# Inquiry Centralisation — Phase 2: Live Local Database Audit (Read-Only)

**Date:** 14 June 2026
**Type:** READ-ONLY audit. No PHP/JS/CSS/.htaccess/route/form/SEO file changed. No table created/altered/dropped. No record inserted/updated/deleted. No migration run. Production/cPanel not accessed.

> **⚠️ CORRECTION (confirmed via phpMyAdmin):** Statements in this document that the LOCAL database is `irmein_web` are **incorrect**. The LOCAL XAMPP database is **`irmein`** (`127.0.0.1:3310`). `irmein_web` is the **live/cPanel** database (`localhost:3306`) — the `Database_BK/irmein_web_*.sql` files are copies of that live DB, which is why the name was mis-inferred here. `include/config.php` now tries `irmein` first for local hosts. Treat any "local = irmein_web" claim below as "local = irmein".

---

## How this audit obtained "live" data

The audit runs in a network-isolated sandbox that has **only a loopback interface and no route to your host machine**, so a direct TCP socket to the running MySQL at `127.0.0.1:3310` is not possible from here. Two authoritative, non-destructive sources were used instead:

1. **A full database backup generated today** — `Database_BK/irmein_web_14-6-2026.sql` (17.7 MB, dated 14 June 2026 03:37). This is a current structural + data snapshot of the local DB and supersedes the March file used in Phase 1.
2. **The application source itself**, which is the authoritative definition of the runtime-created tables (`seo_leads`, `memberships`, etc.) because the app self-installs/upgrades them via `CREATE TABLE` / `ALTER TABLE` on each request.

Anything that strictly requires the live server (exact current row counts, the literally-connected database name) is marked **"verify on live"** and a ready-to-run read-only SQL script is provided at the end for you to confirm in phpMyAdmin or the mysql CLI.

---

## Step 1 — Actual database connection

Source: `include/config.php` (plus the secondary `admin/include/config.php`, `center/include/config.php`, `admin/marksheets/include/config.php`).

The root `include/config.php` chooses the DB by environment:

- **Localhost branch** (host header is `localhost` / `127.0.0.1` / `::1`):
  - Host `127.0.0.1`, user `root`, password empty.
  - Tries database names **in order: `irme_web`, then `irmein_web`**.
  - Tries ports **in order: `3310`, then `3306`**.
  - Connects to the **first** name+port combination that succeeds (`break 2`).
- **Production branch:** host `localhost`, user `irmein_user`, db `irmein_web` (password present in file — not reproduced here).

Findings:

| Question | Finding |
|----------|---------|
| Which database does local use? | **`irmein_web`** (the today backup header reads ``-- Database: `irmein_web` ``). `irme_web` is not present in the dump, so the fallback resolves to `irmein_web`. |
| Host / port | `127.0.0.1`, port `3310` first (XAMPP custom port), `3306` fallback. |
| Fallback logic present? | **Yes** — two DB names × two ports, first success wins. |
| Is `irmein` connected? | **No.** The code never tries a database literally named `irmein`. The expected name in the request (`irmein`) does **not** match the actual name (`irmein_web`). |
| Different behaviour local vs prod? | **Yes** — different host/user/password/db-selection per branch, decided purely by the HTTP `Host` header. Same code, different DB target. |

> **Action for you (read-only):** confirm with `SHOW DATABASES;` that `irmein_web` exists and `irme_web` does not. If you actually have a DB named `irmein`, the local site is *not* using it — it is using `irmein_web`.

---

## Step 2 — Runtime tables: existence, structure, usage

All 47 tables in the live snapshot were reviewed. The requested target tables:

| Table | Exists | Engine | Rows (local snapshot) | PK | Stores | Active? | Verdict |
|-------|:-----:|--------|:--:|----|--------|:-----:|--------|
| `seo_leads` | ✅ | InnoDB | 2 (test) | `id` | **Leads** (SEO + referral) | ✅ active CRM | **Primary lead store** |
| `enquiries` | ❌ | — | — | — | — | referenced only conditionally | Never created; `process_contact.php` skips it |
| `enquiry` | ✅ | InnoDB | 0 | `id` | Leads (legacy) | ❌ | Legacy, empty, obsolete |
| `contact` | ✅ | InnoDB | 0 | `id` | Leads (legacy) | ❌ | Legacy, empty, obsolete |
| `center` | ✅ | InnoDB | 1 | `id` | **Applications** (franchise/training partner) | ✅ | Keep separate (application+login+payment) |
| `memberships` | ✅ | InnoDB | 2 | `id` | **Applications** (paid CMS-ED membership) | ✅ | Keep separate (rich domain table) |
| `membership_payments` | ✅ | InnoDB | 1 | `id` | **Transactions** | ✅ | Keep separate |
| `membership_renewals` | ✅ | InnoDB | 0 | `id` | Transactions | ✅ (renewal flow) | Keep separate |
| `shop_orders` | ✅ | InnoDB | 1 | `id` | **Transactions** (book store) | ✅ | Keep separate |
| `shop_order_items` | ✅ | InnoDB | 1 | `id` | Transactions (line items) | ✅ | Keep separate |
| `students` | ✅ | InnoDB | 2 | `id` | **Enrolled students** | ✅ | Keep separate |
| `students_online` | ✅ | InnoDB | 1 | `id` | Enrolled students | ✅ | Keep separate |
| `payment` | ✅ | InnoDB | 1 | `id` | Transactions | ✅ | Keep separate |
| `registration` | ❌ | — | — | — | — | referenced by `admin/support.php` | **Missing** — support.php join would fail |
| `support` | ❌ | — | — | — | — | referenced by `admin/support.php` | **Missing** — feature appears inactive |

Notes:
- Row counts are from the **local development** database and are tiny/test-only. They are **not** indicative of production volume. Use the verification script on the live server for real counts.
- `seo_leads` rows present are internal test entries (the owner's own number), confirming the local DB is a dev copy.
- Legacy `contact` / `enquiry` share an identical 6-column shape (`id, name, email, subject, phone, messege, created`) and are both empty — clearly superseded.
- Timestamp columns: `seo_leads` has `created_at` only (**no `updated_at`**); `memberships`, `membership_payments` have both `created_at` + `updated_at ON UPDATE`; `shop_orders` has `created_at` only; legacy tables use `created`.
- Declared foreign keys: none enforced at DB level on the lead/application tables (relationships like `memberships.linked_order_id → shop_orders.id`, `membership_payments.membership_id` are by convention/comment only, not FK constraints).

---

## Step 3 — Deep audit of `seo_leads` (live structure)

Authoritative live columns (from the today snapshot and `include/seo_leads_schema.php`, which match):

```
id, name, mobile, source, course, state, city, page_url, notes,
last_contacted_at, followup_date, converted_value, conversion_type,
assigned_to, ip_address, user_agent, status, created_at, study_mode, lead_bucket
```

Indexes: PK(`id`); KEY on `created_at`, `source`, `course(64)`, `state`, `status` (the schema file additionally defines `idx_followup` and `idx_lead_mobile_time`, applied on fresh installs).

`status` ENUM: `new, attempted, contacted, interested, not_interested, converted`.

### Capability matrix vs the Phase-2 wishlist

| Field wanted | In `seo_leads`? | Column / note |
|--------------|:--:|----|
| Full name | ✅ | `name` |
| Mobile | ✅ | `mobile` |
| WhatsApp number (separate) | ❌ | none (mobile reused) |
| Email | ❌ | **missing** |
| State | ✅ | `state` |
| City / district | ⚠️ | `city` only (no separate district) |
| PIN code | ❌ | **missing** |
| Qualification | ❌ | **missing** |
| Course interest | ✅ | `course` |
| Study mode | ✅ | `study_mode` |
| Lead source | ✅ | `source` |
| Source page / landing URL | ✅ | `page_url` |
| Lead bucket | ✅ | `lead_bucket` |
| Assigned counsellor | ✅ | `assigned_to` (free-text) |
| Status | ✅ | `status` ENUM |
| Priority | ❌ | **missing** |
| Follow-up date | ✅ | `followup_date` (date only, no time) |
| Last contacted | ✅ | `last_contacted_at` |
| Counsellor notes | ✅ | `notes` |
| Conversion type | ✅ | `conversion_type` |
| Converted value | ✅ | `converted_value` |
| Admission status | ⚠️ | only via `status=converted`; no dedicated column |
| Partner institute | ❌ | **missing** |
| Duplicate detection | ⚠️ | code-level (mobile+course+state+city, 24h), no DB column/constraint |
| Created timestamp | ✅ | `created_at` |
| Updated timestamp | ❌ | **missing** (`updated_at`) |
| UTM attribution | ❌ | **missing** |
| Referrer | ⚠️ | not stored as a column (referer only used for redirect) |
| Consent | ❌ | **missing** |
| WhatsApp interaction tracking | ❌ | **missing** |

Summary: `seo_leads` is already a **real CRM** (status pipeline, assignment, follow-up, notes, conversion value). It is missing mostly *capture-side* fields (email, pin, district, qualification, UTM, consent, priority, updated_at, whatsapp-tracking) — all of which are **additive nullable columns**, not restructuring.

### Lead lifecycle (as coded today)

1. **Created** — `include/lead_capture.php :: lead_capture_handle_post()` (entry `/lead-capture.php`). Collects `name, mobile, source, course_name, state_name, city_name, page_url, study_mode`; inserts via `lead_capture_insert()` and also sends an email backup to `s7037444888@gmail.com`.
2. **Validated** — CSRF token (`lead_csrf_token`), honeypot field `website`, time-trap (min 3s since render), Indian mobile regex `^[6-9]\d{9}$`, name length ≤120, study-mode validity.
3. **De-duplicated** — `lead_capture_recent_duplicate_exists()`: same `mobile + course + state + city` within 24h → not inserted; user shown a "already received" message + WhatsApp link; attempt logged to `tmp/seo_lead_duplicate.log`.
4. **Displayed** — `admin/seo_leads.php` (list + filters + KPI counts: new / followups-due-today / interested / converted), detail in `admin/seo_lead_view.php`.
5. **Assigned** — `assigned_to` free-text, set via the CRM update form (`include/seo_leads_admin_actions.php`).
6. **Updated** — `UPDATE seo_leads SET status, notes, followup_date, assigned_to, conversion_type, converted_value, last_contacted_at = NOW()` on save.
7. **Followed up** — `followup_date` + the "followups due today" KPI.
8. **Converted** — `status='converted'` + `conversion_type` + `converted_value`.

Lead-bucket logic (`include/lead_study_mode.php`): a "regular/on-campus" study mode is reclassified as a **campus-partner referral** (`source=campus_partner_referral`) and routed to `referral-thankyou.php`; otherwise it is a core internal enrolment lead.

---

## Step 4 — Public inquiry handlers (current persistence)

| Handler / entry | Fields captured | Current destination | DB-persisted? |
|-----------------|-----------------|---------------------|:--:|
| `process_enquiry_form.php` (`enquiry.php`) | name, mobile, email, course, study_mode, message, state, district, village, pin | Email to admin + applicant confirmation | ❌ email only |
| `process_contact.php` (`contact.php`) | name, email, phone, subject, message | Email + insert to `enquiries` **only if that table exists** (it does not) | ❌ effectively email only |
| `process_telemedicine_aform.php` (`apply_now.php`) | name, mobile, address, state, district, village, pin, qualification, experience, remarks | Email only | ❌ |
| `process_telemedicine_certificate.php` (`apply_now_tcertificate.php`) | name, email, mobile, pin, state, district | Email only | ❌ |
| `lead-capture.php` → `include/lead_capture.php` | name, mobile, source, course, state, city, page_url, study_mode | `seo_leads` + email | ✅ `seo_leads` |
| `center.php` | username, traningpartner, pan, mobile, email, age, gender, qualification, experience, photos, addresses | `center` | ✅ `center` |
| `membership/create-order.php` | full_name, father_name, mobile, email, address, state, district, pin, course, fee/amount, Razorpay order | `memberships` + `membership_payments` | ✅ |
| Shop checkout (`shop/`) | customer_name, email, phone, shipping addr/pin/city/state, items, coupon, Razorpay | `shop_orders` + `shop_order_items` | ✅ |

Detailed field→column mapping is in `inquiry-centralisation-field-mapping.md`.

**Can the email-only handlers safely call `lead_capture_insert()`?** Yes, with one small caveat. `lead_capture_insert($conn, $row)` already accepts an arbitrary `source` and the context fields, self-ensures the table, and returns a bool. The email-only handlers can append a guarded call **after** their existing email logic, wrapped in `try/catch` / bool-check, so a capture failure can never block the existing email or change the user-facing flow. The only gap is that `lead_capture_insert()` does not currently persist `email`, `pin`, `district`, `qualification`, `message` — so either (a) add those as nullable columns first, or (b) introduce a thin wrapper `central_lead_capture($conn, $payload)` that maps the richer payload onto the (extended) `seo_leads` columns. Recommended approach is in the blueprint.

---

## Main confirmed leakage points (live code + live DB)

1. **Main course inquiry** (`process_enquiry_form.php`) — highest-intent form, **email only**, never written to any table.
2. **Contact form** (`process_contact.php`) — targets a non-existent `enquiries` table → **email only** in practice.
3. **Telemedicine application** (`process_telemedicine_aform.php`) — **email only**.
4. **Telemedicine certificate** (`process_telemedicine_certificate.php`) — **email only**.
5. **WhatsApp deep links** (`wa.me/917037444888` across SEO pages, thank-you pages, shop, telemedicine, membership) — **no server-side capture** on click; described as the largest inquiry channel yet entirely untracked.

Captured streams (for completeness): `seo_leads` (SEO + referral forms), `center`, `memberships`/`membership_payments`, `shop_orders`/`shop_order_items`.

---

## Read-only verification script (run on the live server yourself)

Paste into phpMyAdmin (SQL tab) or `mysql`. **All statements are read-only.**

```sql
-- 1. Which DB / version / host
SELECT DATABASE() AS connected_db, VERSION() AS mysql_version, @@hostname AS host, @@port AS port;
SHOW DATABASES LIKE 'irme%';

-- 2. Target tables existence + engine + approx rows (from metadata)
SELECT TABLE_NAME, ENGINE, TABLE_ROWS, CREATE_TIME, UPDATE_TIME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('seo_leads','enquiries','enquiry','contact','center',
      'memberships','membership_payments','membership_renewals',
      'shop_orders','shop_order_items','students','students_online',
      'payment','registration','support')
ORDER BY TABLE_NAME;

-- 3. Exact (not estimated) row counts for the lead/application tables
SELECT 'seo_leads' t, COUNT(*) n FROM seo_leads
UNION ALL SELECT 'center', COUNT(*) FROM center
UNION ALL SELECT 'memberships', COUNT(*) FROM memberships
UNION ALL SELECT 'shop_orders', COUNT(*) FROM shop_orders;

-- 4. seo_leads live structure + indexes
SHOW CREATE TABLE seo_leads\G
SHOW INDEX FROM seo_leads;
DESCRIBE seo_leads;

-- 5. seo_leads source distribution (how fragmented are real leads?)
SELECT source, status, COUNT(*) FROM seo_leads GROUP BY source, status ORDER BY 3 DESC;

-- 6. Confirm legacy tables really are empty
SELECT 'contact' t, COUNT(*) n FROM contact UNION ALL SELECT 'enquiry', COUNT(*) FROM enquiry;
```

---

*End of Phase 2 live-DB audit. No write operations were performed.*
