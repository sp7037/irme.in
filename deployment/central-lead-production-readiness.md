# Central Lead Production Readiness

Date: 2026-06-15  
Decision: READY FOR CONTROLLED PRODUCTION DEPLOYMENT  
Production/cPanel access during preparation: Not used

## Passed Locally

- Public WhatsApp bypasses: `0`.
- SEO central capture: PASS.
- CRM duplicate linking and idempotency: PASS.
- `seo_leads` cleanup baseline: `79`.
- Remaining test markers after cleanup: `0`.
- `center.id` is now positive primary `AUTO_INCREMENT`.
- Center multipart upload: PASS.
- Center CRM dual-write: PASS.
- CRM `related_record_id` matched actual generated center id.
- Exact repeat same token created no second center row, no second CRM row, no duplicate uploads.
- Secondary immediate repeat guard reused existing center id.
- Fresh token with different application created separate center id.
- Bad script-extension upload was rejected before DB/token insert.
- PHP lint on touched PHP files: PASS.

## Production SQL Required

Migration 13 alone is not enough.

Required production SQL flow:

1. `database/production_checks/check_central_lead_schema_before_deployment.sql`
2. `database/production_migrations/central_lead_production_migration.sql`

The production migration bundle covers the equivalent of migrations `07`, `08`, `09`, `12`, `13`, plus center migration `14`.

## Deployment Conditions

- Back up the live database first.
- Run the read-only schema check first.
- Stop if `center.id` has `0`, duplicate, missing primary key, or missing `AUTO_INCREMENT`.
- Stop if CRM center links point to `0` or missing center ids.
- Do not import the local database.
- Do not upload test scripts, local backups, or deployment screenshots.

## Remaining Manual Production Test

After controlled deployment, perform one real business-approved center registration/payment validation. Do not use local test records or local credentials.
