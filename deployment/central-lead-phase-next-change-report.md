# Central Lead Phase Next Change Report

Date: 2026-06-14
Environment: LOCAL XAMPP only

## Executive Summary

This phase moved public counselling WhatsApp CTAs through `/whatsapp-counselling.php`, migrated the SEO lead-capture handler to `central_lead_capture()`, added central attribution fields, and implemented a controlled CRM dual-write after successful public center registration.

Production, cPanel, live credentials, and the production database were not accessed.

## Files Changed

- `include/irme_contact.php`: extended pre-form URL helper to carry context and UTM fields.
- `include/lead_study_mode.php`: public admission WhatsApp CTAs now route to the pre-form.
- `include/telemedicine_brand.php`: telemedicine center WhatsApp CTAs now route to the pre-form.
- `include/irme_whatsapp_book.php`: CMS ED book/membership WhatsApp CTA now routes to the pre-form.
- `whatsapp-counselling.php`: removed anonymous direct WhatsApp button; saves CTA/form/UTM context and preserves intended message before final redirect.
- `include/central_lead_capture.php`: added attribution fields, notes support, and 10-minute exact-repeat idempotency.
- `include/lead_capture.php`: SEO callback form now uses `central_lead_capture()` with legacy fallback only if the central flag is disabled.
- `include/seo_conversion_blocks.php`: SEO forms now post form context, CTA location, and UTM values.
- `include/seo_leads_schema.php`: schema helper knows the new attribution columns.
- `center.php`: added safe center-registration duplicate guard and post-save CRM dual-write.
- `tests/cleanup_centralisation_test_leads.php`: cleanup allow-list includes the new strict phase marker and `center_registration` test source.
- `tests/smoke_duplicate_cases.php`: updated for exact-repeat idempotency and genuine repeat duplicate linking.
- `tests/smoke_central_lead_phase_next.php`: new focused phase smoke test.
- `database/seo_updates/13_central_lead_attribution_columns.sql`: new additive local migration.

## Database / Schema Changes

Migration added locally to `irmein.seo_leads`:

- `form_context VARCHAR(100) NULL`
- `cta_location VARCHAR(100) NULL`
- `utm_content VARCHAR(150) NULL`
- `utm_term VARCHAR(150) NULL`
- `idx_source_context_created (source, form_context, created_at)`
- `idx_cta_location (cta_location)`

No rows were deleted except marked smoke rows after test verification.

DB backup: `D:\xampp\htdocs\irme.in\Database_BK\irmein_pre_central_lead_next_20260614_150242.sql`

File backups: `D:\xampp\htdocs\irme.in\deployment\backups\central_lead_next_20260614_150242\`

## Before / After Routing

- Before: several public CTAs generated direct `https://wa.me/...` links.
- After: public CTAs route to `/whatsapp-counselling.php` with intended message, course/service, CTA location, page URL, and UTM context.
- Final `wa.me` redirect occurs only after a valid pre-form submission with name/mobile/course/consent.

## Duplicate Handling

- Exact accidental repeat: same mobile + source + form context + course within 10 minutes returns the existing lead/reference.
- Genuine repeat inquiry: stored as its own lead and linked with `duplicate_of_lead_id`.
- No genuine duplicate-looking lead is deleted automatically.

## Center Registration

Implemented controlled dual-write:

1. Existing center validation and save remain.
2. A 10-minute same mobile/email guard prevents quick duplicate center rows.
3. After successful center save, a `seo_leads` row is created with `source=center_registration`, `related_module=center`, and `related_record_id=<center id>`.
4. If CRM sync fails after center save, the center registration remains and the failure is logged.

Manual local multipart/payment-flow test is still required before production.

## Production Status

NOT DEPLOYED - LOCAL XAMPP TESTING ONLY
