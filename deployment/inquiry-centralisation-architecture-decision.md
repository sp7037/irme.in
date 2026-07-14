# Inquiry Centralisation — Architecture Decision

**Date:** 14 June 2026
**Status:** Recommendation only. No code or database changed.

---

## The problem restated

A single business event — "a prospective student raised their hand" — is currently captured in up to five places: `seo_leads` (only the SEO/referral forms), `center`, `memberships`, `shop_orders`, and **email-only** for the main inquiry, contact, and both telemedicine forms, plus **untracked** WhatsApp taps. We need one trustworthy CRM record per lead, without disturbing the live inquiry flow or SEO.

The decision is explicitly **one of two options** — never both, because two competing lead tables is exactly the technical debt we must avoid.

---

## Option A — Extend and reuse `seo_leads`

Make `seo_leads` the single lead CRM. Every inquiry channel (main inquiry, contact, telemedicine ×2, WhatsApp-form, referral, manual/admin, future MBBS) writes one row, distinguished by the existing `source` (and `lead_bucket`) columns. Add a handful of **nullable** columns for fields it doesn't yet hold.

- **All general inquiries → `seo_leads`?** Yes. The table already carries name/mobile/course/state/city/source/study_mode/status/assignment/follow-up/notes/conversion. The capture helper (`lead_capture_insert`) is already generic over `source`.
- **Additional columns required (all nullable, additive):** `email`, `district`, `pin_code`, `qualification`, `message`, `priority`, `updated_at`, `utm_source/medium/campaign`, `referrer_url`, `consent`, `whatsapp_status`, plus optional link columns `source_id` / `related_type` to point at `memberships`/`shop_orders`/`center` when a lead later transacts.
- **Admin CRM extension:** `admin/seo_leads.php` already has list, filters, KPI counts, assignment, status pipeline and conversion capture. Adding a **source filter** and showing the new columns is incremental — no rebuild.
- **Old SEO leads stay compatible?** Yes — only additive nullable columns and (optionally) new ENUM values for `source`; existing rows and queries are untouched.
- **Source filtering distinguishes:** `seo_page`, `main_inquiry`, `contact`, `telemedicine_application`, `telemedicine_certificate`, `whatsapp`, `campus_partner_referral`, `manual_admin`, and future `mbbs` — all via the `source` column (free-text today, can be a documented controlled vocabulary).
- **Avoids duplicate storage?** Yes — one row per lead; the existing 24h dedup already prevents repeats and extends naturally to the new sources.

## Option B — Create a separate `central_leads` table

Build a new unified table beside `seo_leads`.

- **Why it might be needed:** only if `seo_leads` had to stay frozen for a compliance/contractual reason, or if a fundamentally different schema were required. Neither applies here.
- **Synchronisation burden:** SEO leads would live in `seo_leads`, everything else in `central_leads` → two tables to keep in sync, or a copy job duplicating SEO leads into `central_leads`.
- **Counsellor workflow:** risk of **two CRM screens**; a status changed in one table is stale in the other. This is precisely the "two competing CRMs" failure mode.
- **Duplication / reporting:** the same lead can exist in both; reports must UNION and de-duplicate across tables.
- **Technical debt:** high and avoidable.

---

## Comparison

| Dimension | Option A — Extend `seo_leads` | Option B — New `central_leads` |
|-----------|-------------------------------|--------------------------------|
| Development risk | **Low** — additive nullable columns + guarded hooks | Medium–High — new table, new admin, sync job |
| SEO risk | **None** — no public/SEO file structural change either way | None |
| Inquiry interruption risk | **Very low** — capture is append-only, after existing email | Low–Medium — more new code paths |
| Data duplication | **None** — one row per lead | High — same lead can land in two tables |
| CRM usability | **One screen**, proven UI | Two screens or migration of the working one |
| Reporting simplicity | **Single table** | UNION + dedupe across tables |
| Future scalability | Good — child tables link by `lead_id` | Good but with sync overhead |
| MBBS integration | Clean — child table `lead_mbbs_details(lead_id)` | Same, but onto a brand-new base |
| Counsellor workflow | **Unchanged, unified** | Risk of double data entry |
| Maintenance cost | **Low** | High (two schemas, sync logic) |
| Rollback difficulty | **Easy** — drop added nullable columns / disable hooks | Harder — drop table + remove sync + admin |

---

## FINAL DECISION

### ✅ REUSE AND EXTEND `seo_leads`

**Main reason:** `seo_leads` is already a working, indexed CRM that counsellors use today; every gap is a set of *additive, nullable* columns rather than a restructuring. This delivers one lead → one record with the least risk, no duplication, a single admin screen, and trivial rollback — while a second `central_leads` table would create exactly the dual-CRM, dual-data-entry, sync-drift problem we are trying to eliminate.

### Keep the table name `seo_leads`; rename only the UI

Do **not** rename the database table (renaming is a risky, app-wide breaking change touching `lead_capture.php`, `seo_leads_schema.php`, `seo_leads_admin_actions.php`, both admin pages, and dedup SQL). Keep `seo_leads` as the internal name and **relabel the admin UI to "Lead Management"** (page titles, menu text, headings only). Users see a unified CRM; the schema name stays stable.

### Boundary: leads vs transactions

- One **lead** = one row in `seo_leads`.
- **Payment / order / application** tables (`memberships`, `membership_payments`, `shop_orders`, `shop_order_items`, `center`, `payment`) **stay separate** — they are domain/transaction records, not leads.
- They **link back** to the lead via `source` + a nullable `source_id` (or a `related_type`/`related_id` pair) so the CRM can show "this lead later bought the book / applied for membership" without merging schemas.

---

## WhatsApp centralisation design (Step 7)

WhatsApp is described as the largest inquiry channel, but a tap is not a lead. Distinguish five states:

1. **Click** a WhatsApp button — intent signal only.
2. **Opens** WhatsApp — cannot be reliably confirmed server-side.
3. **Sends** a message — happens on WhatsApp; the website cannot see it.
4. **Counsellor manually** creates a lead from a WhatsApp chat.
5. **Form-first redirect** — store a minimal inquiry, then open WhatsApp prefilled.

**Do not treat every click as a confirmed lead.** Recommended low-risk model for IRME.in (it matches what `lead_capture.php` already half-does on its success/duplicate paths, which generate a `wa_url`):

- **Primary: minimal pre-WhatsApp form.** A tiny name + mobile + course capture stores a `seo_leads` row (`source='whatsapp'`, `status='new'`), generates a short **reference number** (e.g. `IRME-L-000123` derived from the new `id`), then redirects to `wa.me/917037444888` with that reference prefilled in the message. Result: a real, de-duplicated lead **before** the chat, and the counsellor can match the incoming WhatsApp message by reference.
- **Secondary: manual admin lead creation** — an "Add lead" button on the Lead Management screen for chats that arrive cold, `source='manual_admin'`.
- **Separate, optional: click tracking** — log raw button clicks to a lightweight `whatsapp_click_log` (or analytics event) **distinct from** `seo_leads`, so click volume never inflates the lead count.

This keeps existing `wa.me` deep links working unchanged (the form-first pattern is offered as an enhanced path, not a replacement) and never fabricates leads from taps.

---

## Future `mbbs.irme.in` compatibility (Step 8)

MBBS leads need: NEET status, NEET score, PCB %, passing year, preferred country, budget, passport status, parent contact, preferred intake, state, city.

Options weighed:

- **Nullable columns on `seo_leads`** — pollutes the core lead table with ~10 domain-specific fields that are null for 95% of rows.
- **JSON metadata column** — flexible but unindexed, hard to query/report, weak validation.
- **Child table `lead_mbbs_details` linked by `lead_id`** — clean separation, indexable, validated, only created for MBBS leads.

**Recommended: a child table `lead_mbbs_details(lead_id PK/FK → seo_leads.id, ...)`.** Most maintainable: the base lead stays generic, MBBS specifics live in their own typed/indexed table, reporting joins on `lead_id`, and the same pattern scales to any future vertical (e.g. `lead_studyabroad_details`). State/city already exist on the base lead and are not duplicated.

A draft DDL for this child table is in `inquiry-centralisation-implementation-blueprint.md`.
