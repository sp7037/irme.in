# Central Lead Production File Manifest

Status: READY FOR CONTROLLED PRODUCTION DEPLOYMENT

## Required Application Files

| File | Classification | Notes |
| --- | --- | --- |
| `include/irme_contact.php` | Required application file | WhatsApp pre-form helper |
| `include/lead_study_mode.php` | Required application file | Admission CTA routing |
| `include/telemedicine_brand.php` | Required application file | Telemedicine CTA routing |
| `include/irme_whatsapp_book.php` | Required application file | CMS ED/book CTA routing |
| `whatsapp-counselling.php` | Required application file | WhatsApp pre-form |
| `include/central_lead_config.php` | Required application file | Central lead feature flag/config |
| `include/central_lead_capture.php` | Required application file | Central CRM helper |
| `include/lead_capture.php` | Required application file | SEO callback integration |
| `include/seo_conversion_blocks.php` | Required application file | SEO form context fields |
| `include/seo_leads_schema.php` | Required application file | Schema helper |
| `center.php` | Required application file | Fixed center idempotency and CRM linkage |
| `pay.php` | Required application file | Same-center session order reuse |
| `process_enquiry_form.php` | Required application file | Main inquiry central write |
| `process_contact.php` | Required application file | Contact central write |
| `process_telemedicine_aform.php` | Required application file | Telemedicine application central write |
| `process_telemedicine_certificate.php` | Required application file | Telemedicine certificate central write |
| `img/header/.htaccess` | Required upload hardening file | Blocks PHP execution in center upload dir |
| `img/image1/.htaccess` | Required upload hardening file | Blocks PHP execution in center upload dir |
| `img/image2/.htaccess` | Required upload hardening file | Blocks PHP execution in center upload dir |
| `img/image3/.htaccess` | Required upload hardening file | Blocks PHP execution in center upload dir |
| `img/image4/.htaccess` | Required upload hardening file | Blocks PHP execution in center upload dir |

## Required SQL To Run In phpMyAdmin, Not Upload To Web

| File | Classification |
| --- | --- |
| `database/production_checks/check_central_lead_schema_before_deployment.sql` | Required read-only production check |
| `database/production_migrations/central_lead_production_migration.sql` | Required production migration bundle |

## Historical Migration Dependencies

Do not run these individually unless manually instructed; the production bundle covers them:

- `database/seo_updates/07_seo_leads.sql`
- `database/seo_updates/08_seo_leads_crm_upgrade.sql`
- `database/seo_updates/09_seo_leads_ip_ua.sql`
- `database/seo_updates/12_central_lead_capture_columns.sql`
- `database/seo_updates/13_central_lead_attribution_columns.sql`
- `database/seo_updates/14_center_id_idempotency.sql`

## Do Not Upload

- `tests/cleanup_centralisation_test_leads.php`
- `tests/smoke_duplicate_cases.php`
- `tests/smoke_central_lead_phase_next.php`
- `tests/smoke_inquiry_forms.php`
- `tests/smoke_central_lead_capture.php`
- `deployment/qa/`
- `deployment/backups/`
- `Database_BK/`
- local browser profile folders

Deployment reports are optional documentation, not application files.
