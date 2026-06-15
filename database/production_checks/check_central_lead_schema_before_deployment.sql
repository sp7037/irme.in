-- Read-only production schema check for central lead deployment.
-- Select the live production database in phpMyAdmin before running.
-- This script only reads INFORMATION_SCHEMA and current table counts.

SELECT
  'environment' AS check_group,
  DATABASE() AS selected_database,
  VERSION() AS database_version;

SELECT
  'required_table' AS check_group,
  required_tables.table_name,
  CASE WHEN t.table_name IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS status,
  t.engine,
  t.table_collation
FROM (
  SELECT 'seo_leads' AS table_name
  UNION ALL SELECT 'center'
  UNION ALL SELECT 'center_registration_submissions'
) AS required_tables
LEFT JOIN information_schema.tables AS t
  ON t.table_schema = DATABASE()
 AND t.table_name = required_tables.table_name
ORDER BY required_tables.table_name;

SELECT
  'seo_leads_required_column' AS check_group,
  required_columns.column_name,
  required_columns.purpose,
  CASE WHEN c.column_name IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS status,
  c.column_type,
  c.is_nullable,
  c.column_default,
  c.extra
FROM (
  SELECT 'id' AS column_name, 'primary lead id' AS purpose
  UNION ALL SELECT 'name', 'lead name'
  UNION ALL SELECT 'mobile', 'lead mobile and duplicate matching'
  UNION ALL SELECT 'email', 'lead email'
  UNION ALL SELECT 'source', 'source/channel routing'
  UNION ALL SELECT 'form_context', 'exact-repeat and form attribution'
  UNION ALL SELECT 'cta_location', 'CTA attribution'
  UNION ALL SELECT 'course', 'course/service interest'
  UNION ALL SELECT 'state', 'lead state'
  UNION ALL SELECT 'city', 'lead city'
  UNION ALL SELECT 'district', 'lead district'
  UNION ALL SELECT 'pin_code', 'lead PIN code'
  UNION ALL SELECT 'qualification', 'qualification capture'
  UNION ALL SELECT 'page_url', 'source page URL'
  UNION ALL SELECT 'referrer_url', 'HTTP referrer URL'
  UNION ALL SELECT 'notes', 'CRM notes'
  UNION ALL SELECT 'inquiry_message', 'message/body capture'
  UNION ALL SELECT 'last_contacted_at', 'CRM contact tracking'
  UNION ALL SELECT 'first_contacted_at', 'CRM contact tracking'
  UNION ALL SELECT 'followup_date', 'CRM follow-up'
  UNION ALL SELECT 'contact_attempts', 'CRM contact attempts'
  UNION ALL SELECT 'converted_value', 'conversion value'
  UNION ALL SELECT 'conversion_type', 'conversion type'
  UNION ALL SELECT 'assigned_to', 'CRM assignment'
  UNION ALL SELECT 'status', 'CRM status'
  UNION ALL SELECT 'lead_temperature', 'CRM temperature'
  UNION ALL SELECT 'closure_reason', 'CRM closure reason'
  UNION ALL SELECT 'priority', 'lead priority'
  UNION ALL SELECT 'ip_address', 'abuse/security review'
  UNION ALL SELECT 'user_agent', 'abuse/security review'
  UNION ALL SELECT 'study_mode', 'study mode'
  UNION ALL SELECT 'lead_bucket', 'lead grouping'
  UNION ALL SELECT 'whatsapp_status', 'WhatsApp pre-form status'
  UNION ALL SELECT 'utm_source', 'UTM attribution'
  UNION ALL SELECT 'utm_medium', 'UTM attribution'
  UNION ALL SELECT 'utm_campaign', 'UTM attribution'
  UNION ALL SELECT 'utm_content', 'UTM attribution'
  UNION ALL SELECT 'utm_term', 'UTM attribution'
  UNION ALL SELECT 'consent', 'form consent'
  UNION ALL SELECT 'reference_no', 'generated lead reference'
  UNION ALL SELECT 'related_module', 'module linkage'
  UNION ALL SELECT 'related_record_id', 'module record linkage'
  UNION ALL SELECT 'is_possible_duplicate', 'duplicate review flag'
  UNION ALL SELECT 'duplicate_of_lead_id', 'duplicate parent lead id'
  UNION ALL SELECT 'duplicate_reason', 'duplicate reason'
  UNION ALL SELECT 'partner_institute_id', 'partner/referral metadata'
  UNION ALL SELECT 'admission_status', 'admission workflow status'
  UNION ALL SELECT 'created_at', 'lead creation timestamp'
  UNION ALL SELECT 'updated_at', 'lead update timestamp'
) AS required_columns
LEFT JOIN information_schema.columns AS c
  ON c.table_schema = DATABASE()
 AND c.table_name = 'seo_leads'
 AND c.column_name = required_columns.column_name
ORDER BY required_columns.column_name;

SELECT
  'seo_leads_required_index' AS check_group,
  required_indexes.index_name,
  required_indexes.required_columns,
  CASE WHEN actual.index_name IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS status,
  actual.non_unique,
  actual.actual_columns
FROM (
  SELECT 'PRIMARY' AS index_name, 'id' AS required_columns
  UNION ALL SELECT 'idx_created', 'created_at'
  UNION ALL SELECT 'idx_source', 'source'
  UNION ALL SELECT 'idx_course', 'course'
  UNION ALL SELECT 'idx_state', 'state'
  UNION ALL SELECT 'idx_status', 'status'
  UNION ALL SELECT 'idx_email', 'email'
  UNION ALL SELECT 'idx_mobile_created', 'mobile,created_at'
  UNION ALL SELECT 'idx_priority', 'priority'
  UNION ALL SELECT 'idx_followup', 'followup_date'
  UNION ALL SELECT 'idx_related', 'related_module,related_record_id'
  UNION ALL SELECT 'idx_reference_no', 'reference_no'
  UNION ALL SELECT 'idx_source_context_created', 'source,form_context,created_at'
  UNION ALL SELECT 'idx_cta_location', 'cta_location'
) AS required_indexes
LEFT JOIN (
  SELECT
    table_name,
    index_name,
    non_unique,
    GROUP_CONCAT(column_name ORDER BY seq_in_index SEPARATOR ',') AS actual_columns
  FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'seo_leads'
  GROUP BY table_name, index_name, non_unique
) AS actual
  ON actual.index_name = required_indexes.index_name
ORDER BY required_indexes.index_name;

SELECT
  'reference_unique_constraint_status' AS check_group,
  CASE
    WHEN COUNT(*) = 0 THEN 'NO_UNIQUE_REFERENCE_CONSTRAINT_PRESENT'
    ELSE 'UNIQUE_REFERENCE_CONSTRAINT_PRESENT'
  END AS status,
  GROUP_CONCAT(s.index_name ORDER BY s.index_name SEPARATOR ', ') AS unique_reference_indexes
FROM information_schema.statistics AS s
WHERE s.table_schema = DATABASE()
  AND s.table_name = 'seo_leads'
  AND s.column_name = 'reference_no'
  AND s.non_unique = 0;

SELECT
  'center_registration_precondition' AS check_group,
  'center.id must be PRIMARY KEY AUTO_INCREMENT for related_record_id linkage and refresh guard' AS requirement,
  CASE
    WHEN c.column_name IS NULL THEN 'MISSING'
    WHEN c.column_key = 'PRI' AND c.extra LIKE '%auto_increment%' THEN 'PASS'
    ELSE 'FAIL'
  END AS status,
  c.column_type,
  c.column_key,
  c.extra
FROM information_schema.columns AS c
WHERE c.table_schema = DATABASE()
  AND c.table_name = 'center'
  AND c.column_name = 'id';

SELECT
  'center_required_index' AS check_group,
  'PRIMARY' AS index_name,
  CASE WHEN s.index_name IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS status,
  s.non_unique,
  s.column_name
FROM (SELECT 'PRIMARY' AS index_name) AS required_index
LEFT JOIN information_schema.statistics AS s
  ON s.table_schema = DATABASE()
 AND s.table_name = 'center'
 AND s.index_name = required_index.index_name
 AND s.column_name = 'id';

SELECT
  'center_repeat_guard_index' AS check_group,
  'idx_center_repeat_guard' AS index_name,
  CASE WHEN actual.index_name IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS status,
  actual.actual_columns
FROM (SELECT 'idx_center_repeat_guard' AS index_name) AS required_index
LEFT JOIN (
  SELECT index_name, GROUP_CONCAT(column_name ORDER BY seq_in_index SEPARATOR ',') AS actual_columns
  FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'center'
    AND index_name = 'idx_center_repeat_guard'
  GROUP BY index_name
) AS actual
  ON actual.index_name = required_index.index_name;

SELECT
  'center_registration_submissions_required_column' AS check_group,
  required_columns.column_name,
  CASE WHEN c.column_name IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS status,
  c.column_type,
  c.is_nullable,
  c.column_default,
  c.extra
FROM (
  SELECT 'id' AS column_name
  UNION ALL SELECT 'token_hash'
  UNION ALL SELECT 'session_id'
  UNION ALL SELECT 'center_id'
  UNION ALL SELECT 'status'
  UNION ALL SELECT 'created_at'
  UNION ALL SELECT 'consumed_at'
  UNION ALL SELECT 'updated_at'
) AS required_columns
LEFT JOIN information_schema.columns AS c
  ON c.table_schema = DATABASE()
 AND c.table_name = 'center_registration_submissions'
 AND c.column_name = required_columns.column_name
ORDER BY required_columns.column_name;

SELECT
  'center_registration_submissions_required_index' AS check_group,
  required_indexes.index_name,
  required_indexes.required_columns,
  CASE WHEN actual.index_name IS NULL THEN 'MISSING' ELSE 'PRESENT' END AS status,
  actual.non_unique,
  actual.actual_columns
FROM (
  SELECT 'PRIMARY' AS index_name, 'id' AS required_columns
  UNION ALL SELECT 'uq_center_registration_token_hash', 'token_hash'
  UNION ALL SELECT 'idx_center_registration_center_id', 'center_id'
  UNION ALL SELECT 'idx_center_registration_status_created', 'status,created_at'
) AS required_indexes
LEFT JOIN (
  SELECT
    index_name,
    non_unique,
    GROUP_CONCAT(column_name ORDER BY seq_in_index SEPARATOR ',') AS actual_columns
  FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'center_registration_submissions'
  GROUP BY index_name, non_unique
) AS actual
  ON actual.index_name = required_indexes.index_name
ORDER BY required_indexes.index_name;

SELECT
  'data_precheck_reference_duplicates' AS check_group,
  reference_no,
  COUNT(*) AS duplicate_count
FROM seo_leads
WHERE reference_no IS NOT NULL
  AND TRIM(reference_no) <> ''
GROUP BY reference_no
HAVING COUNT(*) > 1;

SELECT
  'data_precheck_center_id_zero' AS check_group,
  COUNT(*) AS center_rows_with_id_zero
FROM center
WHERE id = 0;

SELECT
  'data_precheck_center_id_negative' AS check_group,
  COUNT(*) AS center_rows_with_negative_id
FROM center
WHERE id < 0;

SELECT
  'data_precheck_center_duplicate_ids' AS check_group,
  id,
  COUNT(*) AS duplicate_count
FROM center
GROUP BY id
HAVING COUNT(*) > 1;

SELECT
  'data_precheck_crm_center_zero_or_missing' AS check_group,
  COUNT(*) AS crm_center_links_to_zero_or_missing
FROM seo_leads AS l
LEFT JOIN center AS c
  ON c.id = CAST(l.related_record_id AS UNSIGNED)
WHERE l.related_module = 'center'
  AND (
    l.related_record_id IS NULL
    OR TRIM(l.related_record_id) = ''
    OR l.related_record_id = '0'
    OR c.id IS NULL
  );

SELECT
  'data_precheck_payment_userid_zero' AS check_group,
  COUNT(*) AS payment_rows_with_userid_zero
FROM payment
WHERE userid = 0;

SELECT
  'data_precheck_center_duplicate_orderid' AS check_group,
  orderid,
  COUNT(*) AS duplicate_count
FROM center
WHERE orderid IS NOT NULL
  AND TRIM(orderid) <> ''
  AND orderid <> 'admin'
GROUP BY orderid
HAVING COUNT(*) > 1;

SELECT
  'data_precheck_center_duplicate_transactionid' AS check_group,
  transactionid,
  COUNT(*) AS duplicate_count
FROM center
WHERE transactionid IS NOT NULL
  AND TRIM(transactionid) <> ''
  AND transactionid <> 'admin'
GROUP BY transactionid
HAVING COUNT(*) > 1;
