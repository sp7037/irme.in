# IRME.in — Inquiry Centralisation Audit (Read-Only)

**Date:** 14 June 2026
**Scope:** Discovery and documentation only. No application files, routes, database records, schema, SEO configuration, or production systems were modified. No migrations or write queries were run.

---

## 0. Important constraints encountered

- **Live DB not reachable from this environment.** The audit sandbox is network-isolated from your host, so the running local MySQL at `127.0.0.1:3310` (database `irmein`) could not be queried directly. All database findings below come from the most recent full backup dump in `Database_BK/irmein_web_19-3-2026.sql` (19 March 2026), read non-destructively.
- **The backup lags the live code.** Several tables the current code now uses (`seo_leads`, `memberships`, `membership_payments`, `enquiries`) are **created at runtime by the application** and do **not** appear in the March backup. Anything below tagged *"runtime-created"* should be re-confirmed against the live `irmein` DB with `SHOW TABLES` / `DESCRIBE` before implementation.
- **The "IRME Inquiry Centralisation and Counselling Execution Plan" referenced in the request was not attached.** This audit was produced against the seven explicit requirements in the request. If Section 12 has additional sub-items, share the document and they can be folded in.
- **Database name mismatch to note:** `include/config.php` looks for local DB names `irme_web` / `irmein_web` on ports `3310`/`3306`. You stated the live local DB is `irmein`. These differ — worth confirming which DB the running site actually binds to before any later work.

---

## 1. Every inquiry form and WhatsApp entry point

### Public inquiry / lead forms

| # | Page (form) | Method | Handler | Persistence |
|---|-------------|--------|---------|-------------|
| 1 | `enquiry.php` (main course inquiry) | POST | `process_enquiry_form.php` | **Email only — NOT saved to any DB table** |
| 2 | `contact.php` | POST | `process_contact.php` | Email + conditional insert to `enquiries` (only if table exists) |
| 3 | `apply_now.php` (telemedicine application) | POST | `process_telemedicine_aform.php` | **Email only — no DB** |
| 4 | `apply_now_tcertificate.php` (telemedicine certificate) | POST | `process_telemedicine_certificate.php` | **Email only — no DB** |
| 5 | SEO landing pages (programmatic) | POST | `lead-capture.php` → `include/lead_capture.php` | **`seo_leads`** table (full CRM) |
| 6 | `center.php` (franchise / training-partner application) | POST | inline in `center.php` | **`center`** table |
| 7 | `membership/apply.php` → `membership/create-order.php` | POST | membership module | **`memberships`**, **`membership_payments`** |
| 8 | `shop/checkout.php` (store purchases) | POST | shop module | **`shop_orders`**, **`shop_order_items`** |

> The single most important finding: the **highest-intent forms (main course inquiry #1, contact #2, telemedicine #3/#4) are delivered by email only** to `s7037444888@gmail.com` and are **not centrally stored**. Only the SEO-page leads (#5), franchise applications (#6), paid memberships (#7) and shop orders (#8) land in the database — and each in a *separate* table.

### WhatsApp entry points

- Primary number: **+91 70374 44888** (`wa.me/917037444888`).
- Builders / helpers:
  - `include/lead_study_mode.php` → `irme_admission_whatsapp_url()` (course/state/city/study-mode aware deep links) — used across SEO pages and `include/seo_leads_schema.php`.
  - `include/irme_whatsapp_book.php` → CMS-ED handbook / membership funnel deep links.
  - `membership/includes/membership_whatsapp_stubs.php` → membership WhatsApp messaging stubs.
- WhatsApp links also appear on: `telemedicine_center.php`, `thankyou.php`, `shop/index.php`, `shop/checkout.php`, `center/include/footer.php`, and several admin/membership/shop notification scripts.
- **WhatsApp clicks are fire-and-forget deep links — no inquiry is captured server-side when a user taps WhatsApp.** This is a second major leakage point for lead data.

---

## 2. Form handlers, controllers and database tables

| Handler / controller | Writes to | Notes |
|----------------------|-----------|-------|
| `process_enquiry_form.php` (+ `include/enquiry_form_helpers.php`, `include/lead_study_mode.php`) | *(none — email)* | Sends admin + applicant confirmation email via PHPMailer/Gmail SMTP. Has lead-bucket logic (internal vs campus-referral) but no DB write. |
| `process_contact.php` | `enquiries` *(runtime, conditional)* | `SHOW TABLES LIKE 'enquiries'` first; skips silently if absent. Also emails. |
| `process_telemedicine_aform.php` | *(none — email)* | |
| `process_telemedicine_certificate.php` | *(none — email)* | |
| `include/lead_capture.php` (`lead_capture_handle_post`, `lead_capture_insert`) | `seo_leads` *(runtime-created)* | Has duplicate-suppression, mobile validation, study-mode/lead-bucket columns. |
| `include/seo_leads_schema.php` (`seo_leads_install_or_upgrade`) | `seo_leads` (DDL) | Idempotent create/upgrade run on request; full CRM columns (status, notes, followup_date, assigned_to, converted_value, conversion_type, last_contacted_at). |
| `center.php` (inline) | `center` | Raw `mysqli_query` insert (training-partner application with file uploads). |
| `membership/create-order.php` + `membership/includes/*` | `memberships`, `membership_payments`, `membership_renewals`, `membership_notifications_log`, `membership_broadcast_batches`, `membership_coupon_config`, `membership_fee_config`, `membership_certificate_log` | Razorpay-backed paid membership module. |
| `shop/` checkout | `shop_orders`, `shop_order_items`, `shop_order_dispatch`, `shop_coupons`, `shop_products` | Razorpay store. |

DB connection is centralised in **`include/config.php`** (`$conn`, mysqli). Razorpay **live** keys and SMTP credentials are currently hard-coded in source (`config.php`, `process_enquiry_form.php`, `process_telemedicine_aform.php`) — noted for a later security hardening phase, out of scope here.

---

## 3. Admin pages where inquiries currently appear

| Admin page | Reads / acts on | Status |
|------------|-----------------|--------|
| `admin/seo_leads.php` | `seo_leads` (list, filters, status counts: new / followups-due / interested / converted) | **Active CRM dashboard** |
| `admin/seo_lead_view.php` | `seo_leads` (single lead, CRM update form) | Active |
| `admin/seo_leads_test.php` | `seo_leads` | Test/diagnostic page |
| `admin/contact.php` | `contact` (legacy) | Legacy viewer — table empty in backup |
| `admin/enquiry.php` | `enquiry` (legacy) | Legacy viewer — table empty in backup |
| `admin/center.php` | `center` (approve/block/delete franchise applications) | Active |
| `admin/support.php` | `support` ⋈ `registration` | Student support tickets |
| `admin/students*.php`, `admin/payments.php`, `admin/center_payments.php` | `students`, `students_online`, `payment` | Enrollment / payments |

There is **no single admin screen that shows all inquiries**. SEO leads have a proper CRM; email-only inquiries (course/contact/telemedicine) have **no admin view at all** — they live only in the Gmail inbox.

---

## 4. Are inquiries divided among multiple tables / modules?

**Yes — heavily fragmented across at least four storage destinations plus email:**

1. **`seo_leads`** — SEO landing-page leads (only DB-backed inquiry stream with CRM).
2. **`center`** — franchise / training-partner applications.
3. **`memberships` / `membership_payments`** — paid membership applicants.
4. **`shop_orders` / `shop_order_items`** — store purchases.
5. **Email only (no table):** main course inquiry, contact form, telemedicine application, telemedicine certificate, plus every WhatsApp tap.
6. **Legacy, empty:** `contact`, `enquiry` (singular) tables exist in schema but hold no data in the March backup; superseded by the email flow and `seo_leads`.

So the same business event ("a prospective student raised their hand") is captured in 4 different schemas, 2 different admin UIs, and an email inbox — with the largest stream not captured in the DB at all.

---

## 5. How a future central lead-management system can safely collect ALL inquiries

The safest pattern is **additive capture**, never altering the existing flows:

1. **Add one new table** (e.g. `central_leads`) as the unified store. Do not repurpose `seo_leads` — leave the working CRM untouched. `seo_leads` already has a strong CRM column set that the new table can mirror, so reporting stays consistent.
2. **Tap each existing handler with a non-blocking insert.** In `process_enquiry_form.php`, `process_contact.php`, `process_telemedicine_aform.php`, `process_telemedicine_certificate.php`, `center.php`, membership and shop handlers, add a single "also insert into `central_leads`" call **after** the existing email/DB logic succeeds, wrapped in try/catch so a capture failure can never break the live inquiry or payment flow. Existing behaviour (emails, `seo_leads`, payments) is preserved exactly.
3. **Capture WhatsApp intent** by logging a lightweight `central_leads` row (source = `whatsapp_click`) via a tiny async beacon on WhatsApp button click — additive, no change to the deep links themselves.
4. **Backfill `seo_leads`, `center`, `memberships`, `shop_orders`** into `central_leads` with a one-time read-only SELECT + insert script (idempotent, keyed on source + source_id) so historical leads appear in the unified view.
5. **New admin screen** `admin/central_leads.php` that reads the unified table — modeled on the existing `admin/seo_leads.php` so it inherits the proven filter/status UI.
6. **Source tagging** on every row (`source`, `source_id`, `course`, `state`, `study_mode`, `lead_bucket`) so the central system can attribute and de-duplicate across streams.

This design keeps the public inquiry flow, all email delivery, the `seo_leads` CRM, Razorpay payments and SEO pages **completely undisturbed** — the central system is a read/append layer beside them, not a replacement.

---

## 6. SEO-sensitive files that MUST NOT be changed

Confirmed present and to be treated as do-not-touch:

- `.htaccess` (100 lines — routing/rewrites/redirects) and the `.htaccess.phpupgrader.*` variants.
- `robots.txt` (disallows `/admin/`, points to sitemap).
- `sitemap.xml` and the generators: `sitemap_index.php`, `sitemap_pages.php`, `sitemap_courses.php`, `sitemap_states.php`, `sitemap_course_states.php`, `sitemap_course_cities.php`, plus `include/sitemap_helpers.php`.
- Programmatic-SEO engine: `seo_dispatcher.php`, `include/seo_router.php`, `include/seo_render.php`, `include/seo_helpers.php`, `include/seo_conversion_blocks.php`, `include/seo_course_state_templates.php`, `include/seo_focused_admission_courses.php`, `include/seo_static_course_links.php`, `include/seo_state_static_course_links.php`, `include/seo_audit_service.php`, and the `database/seo_updates/` content.
- Canonical / Open Graph / JSON-LD schema output: `include/head.php`, `include/head_assets.php`, `include/seo_render.php`.
- Verification / well-known assets: `BingSiteAuth.xml`, `.well-known/` (acme-challenge).
- Any analytics/tracking tags embedded in `include/head.php` / `include/foot.php` / `include/footer.php`.

None of the above should be edited by the centralisation work. The new lead capture is server-side and does not require any markup, canonical, schema, sitemap, robots, or rewrite change.

---

## 7. Files and database changes likely required in the LATER implementation phase

**Database (additive only — to be done in implementation, not now):**

- `CREATE TABLE central_leads` (unified schema; mirror of `seo_leads` CRM columns + `source`, `source_id`).
- Optional indexes on `central_leads (source, source_id)`, `(mobile, created_at)`, `(status)`, `(followup_date)`.
- No `ALTER`/`DROP` on any existing table. No change to `seo_leads`, `center`, `memberships`, `shop_orders`.

**Application files likely to receive a small additive hook:**

- `process_enquiry_form.php`, `process_contact.php`, `process_telemedicine_aform.php`, `process_telemedicine_certificate.php` — add guarded central-capture insert.
- `center.php`, `membership/create-order.php`, shop checkout — add guarded central-capture insert.
- WhatsApp buttons (`include/irme_whatsapp_book.php`, templates rendering `irme_admission_whatsapp_url`) — add optional click beacon.

**New files to create (implementation phase):**

- `include/central_leads.php` (capture + de-dupe helpers, mirroring `lead_capture.php` patterns).
- `include/central_leads_schema.php` (idempotent install, mirroring `seo_leads_schema.php`).
- `admin/central_leads.php` and `admin/central_lead_view.php` (unified CRM UI, modeled on `admin/seo_leads.php`).
- One-time backfill script (read-only SELECT from the four sources → insert into `central_leads`).

**Pre-implementation verification (still read-only) recommended:**

- Run `SHOW TABLES;` and `DESCRIBE seo_leads; DESCRIBE memberships;` etc. against the live `irmein` DB to confirm the runtime-created tables and their current columns (the March backup cannot show these).
- Confirm which DB the live site binds to, given the `irmein` vs `irme_web`/`irmein_web` naming mismatch in `config.php`.

---

*End of read-only audit. No changes were made to any application file, database, route, SEO asset, or production system.*
