# Inquiry Centralisation — Phase 3 Production Plan (INSTRUCTIONS ONLY)

**Date:** 14 June 2026
**Status:** NOT EXECUTED. This is a written procedure for a later, separate production rollout. Do **not** run any of it as part of Phase 3. No production system was accessed during this work.

> Pre-condition: complete and pass the full LOCAL test checklist
> (`inquiry-centralisation-phase3-test-results.md`) before considering production.

---

## 1. Production facts to confirm first (read-only)

- Production DB (per `config.php` production branch): host `localhost`, db `irmein_web`, user `irmein_user`.
- Confirm server engine/version: `SELECT VERSION();` (MariaDB vs MySQL 5.7 — affects whether migration 12's `IF NOT EXISTS` clauses are supported; the Feb/Mar backups came from a MySQL 5.7 host, so on production you may need the non-`IF NOT EXISTS` variant with manual `SHOW COLUMNS` checks).
- Confirm `seo_leads` current structure on production with `SHOW CREATE TABLE seo_leads;` before migrating.

## 2. Backups (mandatory, do not skip)

```bash
mysqldump -u irmein_user -p irmein_web > backup_prod_seo_leads_$(date +%Y%m%d_%H%M%S).sql
# plus a full file backup of the changed PHP files.
```

## 3. Deployment order

1. Deploy code first **with the flag OFF** (`CENTRAL_LEAD_CAPTURE_ENABLED = false`). With the flag off the new files and hooks are inert — safe to ship without DB changes.
2. Apply migration 12 (additive, nullable) during a low-traffic window:
   ```bash
   mysql -u irmein_user -p irmein_web < database/seo_updates/12_central_lead_capture_columns.sql
   ```
   InnoDB online DDL handles `ADD COLUMN`/`ADD INDEX` without blocking reads/writes for these additive changes; still prefer off-peak.
3. Verify columns/indexes present (`SHOW COLUMNS`, `SHOW INDEX`).
4. Flip `CENTRAL_LEAD_CAPTURE_ENABLED = true`.
5. Smoke test one submission per connected form; confirm email still arrives AND a `seo_leads` row with `reference_no` is created.

## 4. Post-deploy verification

- `SELECT source, COUNT(*) FROM seo_leads WHERE created_at >= CURDATE() GROUP BY source;`
- Watch `error_log` and `tmp/central_lead_capture.log` for 24–48h.
- Confirm no SEO regression: spot-check canonical/meta/JSON-LD on representative pages, `robots.txt`, sitemap output (should be unchanged — no SEO file was touched).

## 5. Rollback

- Immediate: set `CENTRAL_LEAD_CAPTURE_ENABLED = false` (captures stop; forms/email continue).
- Code: redeploy previous versions of the modified handlers/admin pages.
- Schema: columns are additive/nullable; `ALTER TABLE seo_leads DROP COLUMN ...` if ever required. Existing rows and the live CRM are unaffected by a rollback.

## 6. Duplicate-index promotion (optional, later)

Once data is confirmed clean, `reference_no` may be promoted to UNIQUE:
```sql
-- only after verifying no duplicate non-NULL reference_no values:
-- ALTER TABLE seo_leads DROP INDEX idx_reference_no, ADD UNIQUE KEY uk_reference_no (reference_no);
```

## 7. Explicitly out of scope for this rollout

- `center`, `memberships`, shop orders linking.
- WhatsApp click tracking and the pre-WhatsApp form.
- MBBS child details (`lead_mbbs_details`).
- Credential/security hardening (separate project).
