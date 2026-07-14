# Lead Counsellor CRM Deployment

## Sequence

1. Take a fresh cPanel/phpMyAdmin database backup of `irmein_web`.
2. Upload the changed PHP files and new folders.
3. Run `deployment/lead-counsellor-crm-migration-mysql-compatible.sql` manually in phpMyAdmin on live hosting. Use `deployment/lead-counsellor-crm-migration.sql` only on MariaDB versions that support `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`.
4. Run `deployment/lead-counsellor-crm-verification.sql` and confirm all required rows return `OK`.
5. Log in to `/admin/` as the existing main admin.
6. Open `/admin/counsellors.php`, create one active counsellor, and assign a temporary password.
7. Open `/admin/seo_leads.php`, assign one test lead, and verify it appears in `/counsellor/login.php`.
8. Test enquiry submission through `/enquiry.php`; confirm email, redirect, and central `seo_leads` insert still work.

## Rollback

Do not drop production columns or tables after leads are assigned. If rollback is required immediately after deployment and before new CRM activity is recorded:

1. Replace modified PHP files with the backup set from `deployment/backups/lead_counsellor_module_20260615_1`.
2. Keep the additive database tables/columns in place; they are ignored by the previous code.
3. If a full DB rollback is absolutely required, restore the fresh pre-deployment cPanel backup through phpMyAdmin.

## Manual Test Counsellor

Create this account locally or in staging only:

- Code: `TEST-COUN-001`
- Name: `Local Test Counsellor`
- Email: `test.counsellor@irme.local`
- Mobile: `9999999999`
- Temporary password: `Test@12345`

Change or delete this account before production use.
