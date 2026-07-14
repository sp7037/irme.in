-- Read-only verification for the counsellor CRM migration.
-- Run manually after migration.

SELECT 'required_table' AS check_type, t.table_name,
       CASE WHEN x.table_name IS NULL THEN 'MISSING' ELSE 'OK' END AS result
FROM (
  SELECT 'counsellors' table_name UNION ALL
  SELECT 'lead_assignments' UNION ALL
  SELECT 'lead_activities' UNION ALL
  SELECT 'counsellor_sessions'
) t
LEFT JOIN information_schema.tables x
  ON x.table_schema = DATABASE()
 AND x.table_name = t.table_name;

SELECT 'seo_leads_column' AS check_type, c.column_name,
       CASE WHEN x.column_name IS NULL THEN 'MISSING' ELSE 'OK' END AS result
FROM (
  SELECT 'assigned_counsellor_id' column_name UNION ALL
  SELECT 'next_follow_up_at' UNION ALL
  SELECT 'contact_method' UNION ALL
  SELECT 'lead_quality' UNION ALL
  SELECT 'closed_at' UNION ALL
  SELECT 'updated_at'
) c
LEFT JOIN information_schema.columns x
  ON x.table_schema = DATABASE()
 AND x.table_name = 'seo_leads'
 AND x.column_name = c.column_name;

SELECT 'seo_leads_index' AS check_type, i.index_name,
       CASE WHEN s.index_name IS NULL THEN 'MISSING' ELSE 'OK' END AS result
FROM (
  SELECT 'idx_assigned_counsellor_id' index_name UNION ALL
  SELECT 'idx_next_follow_up_at' UNION ALL
  SELECT 'idx_status_followup' UNION ALL
  SELECT 'idx_leads_created_status'
) i
LEFT JOIN information_schema.statistics s
  ON s.table_schema = DATABASE()
 AND s.table_name = 'seo_leads'
 AND s.index_name = i.index_name;

SELECT status, COUNT(*) AS leads
FROM seo_leads
GROUP BY status
ORDER BY leads DESC;

SELECT c.id, c.counsellor_code, c.full_name, c.status,
       COUNT(sl.id) AS currently_assigned_leads
FROM counsellors c
LEFT JOIN seo_leads sl ON sl.assigned_counsellor_id = c.id
GROUP BY c.id, c.counsellor_code, c.full_name, c.status
ORDER BY c.full_name;

SELECT lead_id, COUNT(*) AS active_assignment_rows
FROM lead_assignments
WHERE assignment_status = 'active'
GROUP BY lead_id
HAVING COUNT(*) > 1;
