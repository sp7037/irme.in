-- CRM upgrade for seo_leads (run on live if table already exists without new columns).
-- Idempotent-friendly: run each statement; ignore errors if column already exists.

ALTER TABLE seo_leads
    ADD COLUMN notes TEXT NULL AFTER page_url;

ALTER TABLE seo_leads
    ADD COLUMN last_contacted_at DATETIME NULL AFTER notes;

ALTER TABLE seo_leads
    ADD COLUMN followup_date DATE NULL AFTER last_contacted_at;

ALTER TABLE seo_leads
    ADD COLUMN converted_value DECIMAL(10,2) NULL AFTER followup_date;

ALTER TABLE seo_leads
    ADD COLUMN conversion_type VARCHAR(100) NULL AFTER converted_value;

ALTER TABLE seo_leads
    ADD COLUMN assigned_to VARCHAR(100) NULL AFTER conversion_type;

ALTER TABLE seo_leads
    MODIFY COLUMN status ENUM(
        'new','attempted','contacted','interested','not_interested','converted'
    ) NOT NULL DEFAULT 'new';

-- Optional index (ignore if exists)
-- ALTER TABLE seo_leads ADD KEY idx_followup (followup_date);
