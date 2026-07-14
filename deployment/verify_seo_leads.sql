-- =====================================================================
-- Post-form verification queries (LOCAL database = irmein). Read-only.
-- LOCAL: 127.0.0.1:3310 / irmein   |   LIVE (never used here): localhost:3306 / irmein_web
-- Run after submitting test inquiries with the flag enabled:
--   D:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3310 -u root irmein < deployment\verify_seo_leads.sql
-- =====================================================================

-- 1. The 10 most recent leads with the Phase-3 fields (verify mapping + reference_no + source)
SELECT id, source, reference_no, name, mobile, email, course, study_mode,
       state, city, district, pin_code, qualification,
       is_possible_duplicate, duplicate_of_lead_id, priority, created_at
FROM seo_leads
ORDER BY id DESC
LIMIT 10;

-- 2. Count by source today (confirm exactly one row per test submission, correct source)
SELECT source, COUNT(*) AS n
FROM seo_leads
WHERE DATE(created_at) = CURDATE()
GROUP BY source
ORDER BY n DESC;

-- 3. Possible-duplicate rows (duplicate scenarios) - should be flagged, not discarded
SELECT id, source, reference_no, mobile, course, state, city,
       is_possible_duplicate, duplicate_of_lead_id, duplicate_reason, created_at
FROM seo_leads
WHERE is_possible_duplicate = 1
ORDER BY id DESC
LIMIT 20;

-- 4. Inquiry message storage (contact / telemedicine remarks)
SELECT id, source, reference_no, LEFT(inquiry_message, 120) AS inquiry_message_preview, created_at
FROM seo_leads
WHERE inquiry_message IS NOT NULL AND inquiry_message <> ''
ORDER BY id DESC
LIMIT 10;

-- 5. Manual leads (admin Lead Management -> Add Lead)
SELECT id, source, reference_no, name, mobile, assigned_to, followup_date, priority, created_at
FROM seo_leads
WHERE source IN ('manual_whatsapp','manual_phone')
ORDER BY id DESC
LIMIT 10;

-- 6. Sanity: no NULL reference_no among newly captured rows (flag should be on)
SELECT COUNT(*) AS captured_without_reference
FROM seo_leads
WHERE source IN ('main_inquiry','contact','telemedicine_application','telemedicine_certificate',
                 'manual_whatsapp','manual_phone')
  AND (reference_no IS NULL OR reference_no = '');
