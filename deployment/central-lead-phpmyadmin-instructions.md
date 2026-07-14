# Central Lead phpMyAdmin Instructions

Status: READY FOR CONTROLLED PRODUCTION DEPLOYMENT

## Steps

1. Back up the live database in phpMyAdmin.
   - Export all tables.
   - Save the `.sql` backup before changing anything.

2. Select the live production database.
   - Do not import the local XAMPP database.

3. Run the read-only check:
   - `database/production_checks/check_central_lead_schema_before_deployment.sql`

4. Interpret the output:
   - `center_registration_precondition` must be `PASS`.
   - `center.id` must be `PRI auto_increment`.
   - center id zero/negative/duplicate checks must return no rows or zero counts.
   - CRM center zero/missing link count must be `0`.
   - required `seo_leads` and `center_registration_submissions` columns/indexes must be present after migration.

5. Migration 13 alone is not enough.
   - Run the bundled production migration, not only migration 13.

6. Run:
   - `database/production_migrations/central_lead_production_migration.sql`

7. Re-run the read-only schema check and save results.

8. Queries that must be zero before any future unique `reference_no` constraint:
   - duplicate non-empty `reference_no`
   - unique reference indexes should remain `0` because this bundle intentionally does not add a unique constraint.

9. Save screenshots/results:
   - backup completion
   - pre-check output
   - migration output
   - post-check output

10. If duplicate-column/index errors appear:
   - stop and save the error.
   - run the read-only check again.
   - do not drop columns or indexes.

11. Do not run:
   - local DB imports
   - `Database_BK/` SQL files
   - test scripts under `tests/`
   - deployment screenshots/backups
   - destructive SQL with `DROP`, `TRUNCATE`, or lead deletion

12. Rollback:
   - restore the full database backup.
   - restore previous production files.
