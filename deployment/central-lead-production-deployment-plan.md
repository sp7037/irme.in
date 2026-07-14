# Central Lead Production Deployment Plan

Date: 2026-06-15  
Status: READY FOR CONTROLLED PRODUCTION DEPLOYMENT  
Production/cPanel access during preparation: Not used

## Migration Dependency Table

| Migration filename | Purpose | Required before migration 13 | Safe to rerun | Already likely present on production | How to verify in phpMyAdmin |
| --- | --- | --- | --- | --- | --- |
| `07_seo_leads.sql` | Base `seo_leads` table. | Yes | `CREATE TABLE IF NOT EXISTS` is safe | Unknown | Read-only schema check: `seo_leads` table and base columns/indexes |
| `08_seo_leads_crm_upgrade.sql` | CRM columns and expanded status enum. | Yes | Original not fully idempotent; production bundle is safer | Unknown | Columns `notes`, `followup_date`, `assigned_to`; six-value status enum |
| `09_seo_leads_ip_ua.sql` | IP/user-agent columns. | Yes | Original not fully idempotent; production bundle is safer | Unknown | Columns `ip_address`, `user_agent` |
| `12_central_lead_capture_columns.sql` | Central lead fields, reference/linkage/duplicate columns and indexes. | Yes | Yes on MariaDB 10.4 | Unknown | Read-only check shows all central columns/indexes present |
| `13_central_lead_attribution_columns.sql` | Form/CTA/UTM attribution fields and indexes. | No | Yes on MariaDB 10.4 | Unknown | `form_context`, `cta_location`, `utm_content`, `utm_term` |
| `14_center_id_idempotency.sql` | Fix `center.id`, add repeat-guard index and token table. | Independent blocker fix | Conditional in production bundle | Unknown | `center.id` is `PRI auto_increment`; token table/indexes present |

## Execution Order

1. Export full live DB backup in phpMyAdmin.
2. Select the live production database.
3. Run `database/production_checks/check_central_lead_schema_before_deployment.sql`.
4. Save screenshots/output.
5. Stop if prechecks show invalid center ids, duplicate center ids, CRM links to center id `0`, or missing prerequisites.
6. Run `database/production_migrations/central_lead_production_migration.sql`.
7. Run the read-only schema check again.
8. Upload only required application files from the manifest.
9. Perform controlled production smoke test.

## Files Changed Locally

- `center.php`
- `pay.php`
- `database/seo_updates/14_center_id_idempotency.sql`
- `database/production_checks/check_central_lead_schema_before_deployment.sql`
- `database/production_migrations/central_lead_production_migration.sql`
- `img/header/.htaccess`
- `img/image1/.htaccess`
- `img/image2/.htaccess`
- `img/image3/.htaccess`
- `img/image4/.htaccess`
- deployment reports

## Rollback

Restore the phpMyAdmin database backup and the previous production file backup. Do not manually delete production leads as rollback.
