# IRME.in Inquiry Entry-Point Audit

Date: 2026-06-14
Scope: LOCAL XAMPP only (`D:\xampp\htdocs\irme.in`, `http://127.0.0.1/irme.in`)

Production/cPanel/live database were not accessed.

## Inventory

| Public URL / page | Form or CTA | Handler | Source saved | DB table | Email sent | WhatsApp redirect | Central CRM status | Working status |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `/enquiry.php` | Main enquiry form | Same page -> `central_lead_capture()` | `main_inquiry` | `seo_leads` | Existing behavior preserved | No | PASS | Smoke passed |
| `/contact.php` | Contact form | Same page -> `central_lead_capture()` | `contact` | `seo_leads` | Existing behavior preserved | No | PASS | Smoke passed |
| `/apply_now.php?context=telemedicine_center` | Telemedicine application | Same page -> `central_lead_capture()` | `telemedicine_application` | `seo_leads` | Existing behavior preserved | No | PASS | Smoke passed |
| `/apply_now_tcertificate.php` | Telemedicine certificate | Same page -> `central_lead_capture()` | `telemedicine_certificate` | `seo_leads` | Existing behavior preserved | No | PASS | Smoke passed |
| SEO landing pages | Inline callback form from `render_irme_cta()` | `/lead-capture.php` -> `include/lead_capture.php` -> `central_lead_capture()` | `seo_page` or `campus_partner_referral` | `seo_leads` | Existing SEO email preserved | Success flash includes pre-form WhatsApp URL | PASS | Helper smoke passed |
| Course/SEO WhatsApp CTA | `irme_admission_whatsapp_url()` | `/whatsapp-counselling.php` pre-form | `whatsapp` | `seo_leads` after form submit only | No | Final `wa.me` only after submit | PASS | Helper smoke passed |
| Telemedicine center WhatsApp CTA | `irme_tmc_center_whatsapp_url()` | `/whatsapp-counselling.php` pre-form | `whatsapp` | `seo_leads` after form submit only | No | Final `wa.me` only after submit | PASS | Helper smoke passed |
| CMS ED book/membership WhatsApp CTA | `irme_whatsapp_cms_ed_book_membership_url()` | `/whatsapp-counselling.php` pre-form | `whatsapp` | `seo_leads` after form submit only | No | Final `wa.me` only after submit | PASS | Helper smoke passed |
| Header / homepage WhatsApp | `irme_whatsapp_counselling_url()` | `/whatsapp-counselling.php` pre-form | `whatsapp` | `seo_leads` after form submit only | No | Final `wa.me` only after submit | PASS | Existing smoke passed |
| SEO floating/sticky WhatsApp | `render_seo_whatsapp_float()` / `render_seo_sticky_mobile_cta()` | `/whatsapp-counselling.php` pre-form through shared helper | `whatsapp` | `seo_leads` after form submit only | No | Final `wa.me` only after submit | PASS | Static scan confirmed |
| `/center.php` | Public center registration | Legacy center save, then CRM dual-write | `center_registration` | `center`, then `seo_leads` | Existing center email preserved | No | IMPLEMENTED | Needs manual local multipart/payment-flow test |
| Admin manual lead | `/admin/lead_add.php` | `central_lead_capture()` | `manual_whatsapp` / `manual_phone` | `seo_leads` | No | Admin action only | PASS | Existing tested path |
| Membership/payment/shop checkout | Operational/payment forms | Existing handlers | Not centralised intentionally | Existing operational tables | Existing behavior | Admin/shop only as applicable | INTENTIONAL NON-CRM | Preserved |
| Admin lead WhatsApp actions | Admin operator links | Direct `wa.me` in admin UI | Not a public lead entry | N/A | N/A | Direct operator action | INTENTIONAL ADMIN | Preserved |

## Findings

- Forms already saving into `seo_leads`: enquiry, contact, telemedicine application, telemedicine certificate, SEO callback forms, WhatsApp pre-form, admin manual lead.
- Forms migrated this phase: SEO `lead-capture.php` path now uses `central_lead_capture()` and generates references consistently.
- Forms saving elsewhere intentionally: membership/payment/shop/student/admin operational forms; these are not public inquiry leads.
- WhatsApp buttons using the pre-form: header, hero, SEO ATF, SEO CTA, SEO float/sticky, MBBS include, telemedicine center, CMS ED book/membership.
- Direct WhatsApp links still present: only final redirect/fallback helpers (`irme_main_whatsapp_url()` and unreachable fallback branches in shared URL helpers) plus admin/operator links.
- Broken or obsolete inquiry forms found in this phase: none confirmed.
- Duplicate form purpose: SEO callback and main enquiry both serve admission callback needs, but both now centralise and retain source/context.
- Forms not linked visibly: admin-only forms were classified separately.
- Inconsistent field names: SEO still posts `course_name/state_name/city_name`; handler normalises these into central `course/state/city`.
- Silent failure risks: `/center.php` CRM sync logs safely if central write fails after the center save; legacy center SQL/file-upload path remains high risk and should be modernised separately.

Unresolved public bypass count: 0 public counselling CTA bypasses identified after helper changes. Admin/operator direct WhatsApp actions intentionally remain.
