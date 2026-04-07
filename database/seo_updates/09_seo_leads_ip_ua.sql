-- Optional: IP / user-agent on seo_leads (abuse review; not shown publicly).
-- The app also applies this via include/seo_leads_schema.php on upgrade.
-- Idempotent: ignore errors if columns/index already exist.

ALTER TABLE seo_leads
    ADD COLUMN ip_address VARCHAR(45) NULL AFTER assigned_to;

ALTER TABLE seo_leads
    ADD COLUMN user_agent TEXT NULL AFTER ip_address;

-- ALTER TABLE seo_leads ADD KEY idx_lead_mobile_time (mobile, created_at);
