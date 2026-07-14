# Inquiry Centralisation — Field Mapping

**Date:** 14 June 2026
**Status:** Reference only. No handler changed. Target CRM = extended `seo_leads` (see architecture decision).

Legend for "Missing column": a column that does **not** exist in `seo_leads` today and would be **added as a nullable, additive column** in the implementation phase (never a restructuring of existing columns).

Proposed additive nullable columns referenced below:
`email, district, pin_code, qualification, message, priority, updated_at, utm_source, utm_medium, utm_campaign, referrer_url, consent, whatsapp_status, source_id, related_type`.

---

## 1. `process_enquiry_form.php`  (main course inquiry — `enquiry.php`)

Current destination: **email only** (admin + applicant confirmation). No DB write today.

| Existing form field | Existing destination | Matching `seo_leads` column | Missing column | Recommended mapping |
|---------------------|----------------------|-----------------------------|----------------|---------------------|
| name | email body | `name` | — | `name` |
| mobile | email body | `mobile` | — | `mobile` |
| email | email body | — | `email` | `email` (add) |
| course | email body | `course` | — | `course` |
| study_mode | email + bucket logic | `study_mode` | — | `study_mode` |
| message | email body | — | `message` | `message` (add) |
| state | email body | `state` | — | `state` |
| district | email body | — | `district` | `district` (add) |
| village | email body | `city` | — | map village→`city` |
| pin | email body | — | `pin_code` | `pin_code` (add) |
| (derived) lead_bucket | bucket logic | `lead_bucket` | — | `lead_bucket` |
| (constant) | — | `source` | — | `source='main_inquiry'` |
| (server) page/referer | — | `page_url`, — | `referrer_url` | `page_url`, `referrer_url` (add) |

## 2. `process_contact.php`  (`contact.php`)

Current destination: email + conditional insert into non-existent `enquiries` → effectively **email only**.

| Existing form field | Existing destination | Matching `seo_leads` column | Missing column | Recommended mapping |
|---------------------|----------------------|-----------------------------|----------------|---------------------|
| name | email | `name` | — | `name` |
| email | email | — | `email` | `email` (add) |
| phone | email | `mobile` | — | map phone→`mobile` |
| subject | email | — | (reuse) | prepend into `message` or `notes` |
| message | email | — | `message` | `message` (add) |
| (constant) | — | `source` | — | `source='contact'` |

## 3. `process_telemedicine_aform.php`  (`apply_now.php`)

Current destination: **email only**.

| Existing form field | Existing destination | Matching `seo_leads` column | Missing column | Recommended mapping |
|---------------------|----------------------|-----------------------------|----------------|---------------------|
| name | email | `name` | — | `name` |
| mobile | email | `mobile` | — | `mobile` |
| address | email | — | (reuse) | into `notes` |
| state | email | `state` | — | `state` |
| district | email | — | `district` | `district` (add) |
| village | email | `city` | — | map village→`city` |
| pin | email | — | `pin_code` | `pin_code` (add) |
| qualification | email | — | `qualification` | `qualification` (add) |
| experience | email | — | (reuse) | into `notes` |
| remarks | email | `notes` | — | append to `notes` |
| (constant) | — | `source` | — | `source='telemedicine_application'` |
| (derived) | — | `course` | — | `course='Telemedicine'` |

## 4. `process_telemedicine_certificate.php`  (`apply_now_tcertificate.php`)

Current destination: **email only**.

| Existing form field | Existing destination | Matching `seo_leads` column | Missing column | Recommended mapping |
|---------------------|----------------------|-----------------------------|----------------|---------------------|
| name | email | `name` | — | `name` |
| email | email | — | `email` | `email` (add) |
| mobile | email | `mobile` | — | `mobile` |
| pin | email | — | `pin_code` | `pin_code` (add) |
| state | email | `state` | — | `state` |
| district | email | — | `district` | `district` (add) |
| (constant) | — | `source` | — | `source='telemedicine_certificate'` |
| (derived) | — | `course` | — | `course='Telemedicine Certificate'` |

## 5. `lead-capture.php` → `include/lead_capture.php`  (SEO pages — ALREADY in `seo_leads`)

Current destination: **`seo_leads` + email**. This is the reference implementation; no mapping gap.

| Existing form field | Existing destination | Matching `seo_leads` column | Missing column | Recommended mapping |
|---------------------|----------------------|-----------------------------|----------------|---------------------|
| name | `seo_leads.name` | `name` | — | unchanged |
| mobile | `seo_leads.mobile` | `mobile` | — | unchanged |
| source | `seo_leads.source` | `source` | — | unchanged |
| course_name | `seo_leads.course` | `course` | — | unchanged |
| state_name | `seo_leads.state` | `state` | — | unchanged |
| city_name | `seo_leads.city` | `city` | — | unchanged |
| page_url | `seo_leads.page_url` | `page_url` | — | unchanged |
| study_mode | `seo_leads.study_mode` | `study_mode` | — | unchanged |
| (server) IP / UA | `ip_address`, `user_agent` | both | — | unchanged |
| (derived) lead_bucket | `lead_bucket` | `lead_bucket` | — | unchanged |

## 6. `center.php`  (franchise / training-partner application — KEEP IN `center`)

Current destination: **`center`** table. This is an application + login + payment record, **not** a pure lead → it stays in `center`. Optionally, drop a thin lead "shadow" row into `seo_leads` for unified follow-up.

| Existing form field | Existing destination (`center`) | Matching `seo_leads` column (shadow) | Missing column | Recommended mapping |
|---------------------|---------------------------------|--------------------------------------|----------------|---------------------|
| username | `center.username` | `name` | — | shadow `name` |
| mobile | `center.mobile` | `mobile` | — | shadow `mobile` |
| email | `center.email` | — | `email` | shadow `email` (add) |
| qualification | `center.qualification` | — | `qualification` | shadow `qualification` (add) |
| (whole record) | `center.id` | — | `source_id` | shadow `source='center'`, `source_id=center.id` |

## 7. `membership/create-order.php`  (paid membership — KEEP IN `memberships`)

Current destination: **`memberships` + `membership_payments`**. Transaction/application record — stays put. Optional shadow lead for CRM continuity.

| Existing field | Existing destination (`memberships`) | Matching `seo_leads` column (shadow) | Missing column | Recommended mapping |
|----------------|--------------------------------------|--------------------------------------|----------------|---------------------|
| full_name | `full_name` | `name` | — | shadow `name` |
| mobile | `mobile` | `mobile` | — | shadow `mobile` |
| email | `email` | — | `email` | shadow `email` (add) |
| state | `state` | `state` | — | shadow `state` |
| district | `district` | — | `district` | shadow `district` (add) |
| pin_code | `pin_code` | — | `pin_code` | shadow `pin_code` (add) |
| course_name | `course_name` | `course` | — | shadow `course` |
| (record) | `id` | — | `source_id` | shadow `source='membership'`, `source_id=memberships.id` |

## 8. Shop checkout (`shop/`)  (book orders — KEEP IN `shop_orders`)

Current destination: **`shop_orders` + `shop_order_items`**. Transaction record — stays put. Optional shadow lead.

| Existing field | Existing destination (`shop_orders`) | Matching `seo_leads` column (shadow) | Missing column | Recommended mapping |
|----------------|--------------------------------------|--------------------------------------|----------------|---------------------|
| customer_name | `customer_name` | `name` | — | shadow `name` |
| customer_phone | `customer_phone` | `mobile` | — | shadow `mobile` |
| customer_email | `customer_email` | — | `email` | shadow `email` (add) |
| shipping_state | `shipping_state` | `state` | — | shadow `state` |
| shipping_city | `shipping_city` | `city` | — | shadow `city` |
| shipping_pincode | `shipping_pincode` | — | `pin_code` | shadow `pin_code` (add) |
| (record) | `id` | — | `source_id` | shadow `source='shop'`, `source_id=shop_orders.id` |

---

## Reuse of the existing capture function

For handlers 1–4, the safest path is a **thin wrapper** that maps the richer payload onto the (extended) `seo_leads` columns and calls the existing storage primitive, e.g.:

- `lead_capture_insert($conn, $row)` already stores `name, mobile, source, course, state, city, page_url, study_mode, lead_bucket, ip_address, user_agent`.
- A new `central_lead_capture($conn, $payload)` wrapper would additionally set the new nullable columns (`email, district, pin_code, qualification, message, utm_*, referrer_url, consent`) when present, then delegate to the same prepared-statement insert.

This keeps a **single insert path** and a **single dedup rule**, and lets each email-only handler add **one guarded call after its existing email send** — preserving current behaviour exactly.
