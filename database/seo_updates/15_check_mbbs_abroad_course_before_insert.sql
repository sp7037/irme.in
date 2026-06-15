-- Pre-insertion audit for adding MBBS Abroad to the existing dynamic SEO course model.
-- Read-only script. It does not change data.

SELECT 'database' AS audit_item, DATABASE() AS value;

SELECT
    'authoritative_course_table' AS audit_item,
    'seo_courses' AS table_name,
    'Dynamic SEO router reads seo_courses.course_slug via include/seo_helpers.php::seo_get_service_by_slug().' AS reason;

SELECT
    TABLE_NAME,
    COLUMN_NAME,
    COLUMN_TYPE,
    IS_NULLABLE,
    COLUMN_DEFAULT,
    COLUMN_KEY,
    EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('seo_courses', 'seo_states', 'seo_cities', 'course_state_pages', 'course_city_pages', 'seo_leads')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT
    TABLE_NAME,
    INDEX_NAME,
    NON_UNIQUE,
    GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columns_in_index
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('seo_courses', 'seo_states', 'seo_cities', 'course_state_pages', 'course_city_pages', 'seo_leads')
GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
ORDER BY TABLE_NAME, INDEX_NAME;

SELECT
    TABLE_NAME,
    CONSTRAINT_NAME,
    COLUMN_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('seo_courses', 'seo_states', 'seo_cities', 'course_state_pages', 'course_city_pages', 'seo_leads')
  AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME;

SELECT 'row_count_before' AS audit_item, 'seo_courses' AS table_name, COUNT(*) AS rows_count FROM seo_courses
UNION ALL SELECT 'row_count_before', 'seo_states', COUNT(*) FROM seo_states
UNION ALL SELECT 'row_count_before', 'seo_cities', COUNT(*) FROM seo_cities
UNION ALL SELECT 'row_count_before', 'course_state_pages', COUNT(*) FROM course_state_pages
UNION ALL SELECT 'row_count_before', 'course_city_pages', COUNT(*) FROM course_city_pages
UNION ALL SELECT 'row_count_before', 'seo_leads', COUNT(*) FROM seo_leads;

SELECT
    'required_column_check' AS audit_item,
    required_cols.column_name,
    CASE WHEN actual_cols.COLUMN_NAME IS NULL THEN 'MISSING' ELSE 'OK' END AS status
FROM (
    SELECT 'course_slug' AS column_name
    UNION ALL SELECT 'course_code'
    UNION ALL SELECT 'course_name'
    UNION ALL SELECT 'is_active'
    UNION ALL SELECT 'is_published'
    UNION ALL SELECT 'is_indexable'
    UNION ALL SELECT 'source_page_path'
    UNION ALL SELECT 'canonical_url'
    UNION ALL SELECT 'default_title_tpl'
    UNION ALL SELECT 'default_meta_description_tpl'
    UNION ALL SELECT 'default_h1_tpl'
) AS required_cols
LEFT JOIN information_schema.COLUMNS AS actual_cols
    ON actual_cols.TABLE_SCHEMA = DATABASE()
   AND actual_cols.TABLE_NAME = 'seo_courses'
   AND actual_cols.COLUMN_NAME = required_cols.column_name
ORDER BY required_cols.column_name;

SELECT
    id,
    source_course_id,
    course_slug,
    course_code,
    course_name,
    is_active,
    is_published,
    is_indexable,
    priority_score,
    quality_score,
    source_page_path,
    canonical_url,
    default_title_tpl,
    default_meta_description_tpl,
    default_h1_tpl,
    default_og_image,
    created_at,
    updated_at
FROM seo_courses
WHERE course_slug IN ('bnys', 'cms-ed', 'cmsed', 'bpharma', 'dpharma')
   OR course_name IN ('BNYS', 'CMS ED', 'B.Pharm', 'D.Pharm')
   OR course_name LIKE '%B.Pharm%'
   OR course_name LIKE '%D.Pharm%'
ORDER BY course_slug;

SELECT
    id,
    course_slug,
    course_code,
    course_name,
    is_active,
    is_published,
    is_indexable,
    source_page_path,
    canonical_url,
    created_at,
    updated_at
FROM seo_courses
WHERE course_slug IN ('mbbs', 'mbbs-abroad', 'study-mbbs-abroad', 'mbbs-overseas')
   OR course_name LIKE '%MBBS%'
ORDER BY id;

SELECT
    course_slug,
    COUNT(*) AS slug_count
FROM seo_courses
WHERE course_slug IN ('mbbs', 'mbbs-abroad', 'study-mbbs-abroad', 'mbbs-overseas')
GROUP BY course_slug
HAVING COUNT(*) > 1;

SELECT
    'candidate_state_page_rows' AS audit_item,
    COUNT(*) AS rows_count
FROM course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
WHERE sc.course_slug IN ('mbbs', 'mbbs-abroad', 'study-mbbs-abroad', 'mbbs-overseas');

SELECT
    'candidate_city_page_rows' AS audit_item,
    COUNT(*) AS rows_count
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
WHERE sc.course_slug IN ('mbbs', 'mbbs-abroad', 'study-mbbs-abroad', 'mbbs-overseas');

SELECT
    'publish_gate' AS audit_item,
    'seo_courses requires is_active=1 and is_published=1 to resolve via /courses/{course_slug}; sitemap also requires is_indexable=1.' AS result;
