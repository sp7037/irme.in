# Final Production Upload Manifest - Homepage + Existing Central Lead Package

Date: 2026-06-15

## Homepage Files To Upload

- `css/gov-theme.css`
- `include/about-section.php`
- `include/home-popular-courses-2026.php`
- `include/telemedicine-section.php`
- `include/approvals-affiliations.php`
- `include/header.php`
- `include/footer.php`
- `include/foot.php`
- `include/irme_courses_catalog.php`
- `include/irme_course_faq_block.php`
- `include/cms_ed_book_seo_cta.php`
- `include/seo_conversion_blocks.php`

## Existing Central Lead / Center Package To Keep Included

- `center.php`
- `pay.php`
- `include/central_lead_capture.php`
- `include/central_lead_config.php`
- `include/lead_capture.php`
- `include/lead_study_mode.php`
- `include/irme_contact.php`
- `include/irme_whatsapp_book.php`
- `database/seo_updates/12_central_lead_capture_columns.sql`
- `database/seo_updates/13_central_lead_attribution_columns.sql`
- `database/seo_updates/14_center_id_idempotency.sql`
- `database/production_checks/check_central_lead_schema_before_deployment.sql`
- `database/production_migrations/central_lead_production_migration.sql`
- `img/header/.htaccess`
- `img/image1/.htaccess`
- `img/image2/.htaccess`
- `img/image3/.htaccess`
- `img/image4/.htaccess`

## Production Order

1. Take full file and database backup on production.
2. Run the read-only production check SQL and review the output.
3. Upload the listed PHP/CSS/include assets.
4. Run the approved production migration only if prechecks pass.
5. Smoke-test homepage rendering, public inquiry forms, WhatsApp pre-form, center registration idempotency and payment failure/cancel paths.
6. Confirm no real Razorpay payment is performed during verification.

## Local Evidence

- Local homepage HTTP 200.
- Local focused hub links HTTP 200.
- `seo_leads` after cleanup: `79`.
- `center.id`: `int(11)`, `PRI`, `auto_increment`.
- Remaining center/lead zero markers: `0`.
- Screenshots saved under `deployment/qa/homepage-final-20260615/`.
