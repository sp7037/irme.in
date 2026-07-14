# Inquiry Centralisation — Phase 3 Field Mapping (as implemented)

**Date:** 14 June 2026
**Target:** `seo_leads` (extended). Each connected handler now passes the payload below to `central_lead_capture()` (flag-gated, after its existing validation, without changing its email behaviour).

`central_lead_capture()` writes only columns that exist, so these maps are safe pre- and post-migration. `reference_no` is generated after insert. `source` distinguishes every channel.

---

## 1. `process_enquiry_form.php` — `source = main_inquiry`

| Form field | Payload key | `seo_leads` column |
|------------|-------------|--------------------|
| name | name | name |
| mobile | mobile | mobile |
| email | email | email |
| course | course | course |
| study_mode | study_mode | study_mode |
| state | state | state |
| district | district | district |
| village | city | city |
| pin | pin_code | pin_code |
| message | inquiry_message | inquiry_message |
| (derived) lead bucket | lead_bucket | lead_bucket |
| HTTP_REFERER | page_url / referrer_url | page_url / referrer_url |

## 2. `process_contact.php` — `source = contact`

| Form field | Payload key | `seo_leads` column |
|------------|-------------|--------------------|
| name | name | name |
| phone | mobile | mobile |
| email | email | email |
| subject + message | inquiry_message | inquiry_message (`[subject] message`) |
| redirect_to / referer | page_url / referrer_url | page_url / referrer_url |

## 3. `process_telemedicine_aform.php` — `source = telemedicine_application`

| Form field | Payload key | `seo_leads` column |
|------------|-------------|--------------------|
| name | name | name |
| mobile (digits) | mobile | mobile |
| (constant) | course = "Telemedicine" | course |
| state | state | state |
| district | district | district |
| village | city | city |
| pin | pin_code | pin_code |
| qualification | qualification | qualification |
| address + experience + remarks | inquiry_message | inquiry_message |
| referer | page_url / referrer_url | page_url / referrer_url |

## 4. `process_telemedicine_certificate.php` — `source = telemedicine_certificate`

| Form field | Payload key | `seo_leads` column |
|------------|-------------|--------------------|
| name | name | name |
| mobile | mobile | mobile |
| email | email | email |
| (constant) | course = "Telemedicine Certificate" | course |
| state | state | state |
| district | district | district |
| pin | pin_code | pin_code |
| qualification | qualification | qualification |
| remarks | inquiry_message | inquiry_message |
| referer | page_url / referrer_url | page_url / referrer_url |

## 5. SEO landing forms — UNCHANGED (`source = seo_page` / `campus_partner_referral`)

`lead-capture.php` → `include/lead_capture.php` continues on its existing proven path into `seo_leads`. **Not modified.** The new nullable columns do not affect its INSERT (it lists its own columns explicitly).

## 6. Manual admin entry — `admin/lead_add.php` (`source = manual_whatsapp` / `manual_phone`)

Captures name, mobile, email, state, city, district, course, qualification, study_mode, inquiry_message, priority, consent → `central_lead_capture()`; then optionally writes `followup_date` and `assigned_to` (existing columns) for the new lead. Possible-duplicate is shown to the admin (saved anyway).

---

## Not connected in this phase (later phases)

`center.php`, `membership/create-order.php`, shop checkout, WhatsApp click tracking, and MBBS forms are intentionally **not** wired here. They remain exactly as they are and will be linked via `related_module` / `related_record_id` in a later phase.
