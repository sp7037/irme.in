-- Post-insertion verification for MBBS Abroad base SEO course row.
-- Read-only script. It does not change data.

SELECT 'database' AS verify_item, DATABASE() AS value;

SELECT
    'mbbs_abroad_exact_row_count' AS verify_item,
    COUNT(*) AS rows_count
FROM seo_courses
WHERE course_slug = 'mbbs-abroad';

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
WHERE course_slug = 'mbbs-abroad';

SELECT
    course_slug,
    COUNT(*) AS slug_count
FROM seo_courses
WHERE course_slug = 'mbbs-abroad'
GROUP BY course_slug
HAVING COUNT(*) <> 1;

SELECT
    'state_rows_for_mbbs_abroad' AS verify_item,
    COUNT(*) AS rows_count
FROM course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
WHERE sc.course_slug = 'mbbs-abroad';

SELECT
    'city_rows_for_mbbs_abroad' AS verify_item,
    COUNT(*) AS rows_count
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
WHERE sc.course_slug = 'mbbs-abroad';

SELECT
    'published_course_sitemap_candidates_for_mbbs_abroad' AS verify_item,
    COUNT(*) AS rows_count
FROM seo_courses
WHERE course_slug = 'mbbs-abroad'
  AND is_active = 1
  AND is_published = 1
  AND is_indexable = 1;

SELECT
    'published_state_sitemap_candidates_for_mbbs_abroad' AS verify_item,
    COUNT(*) AS rows_count
FROM course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
INNER JOIN seo_states ss ON ss.id = csp.state_id
WHERE sc.course_slug = 'mbbs-abroad'
  AND csp.is_active = 1
  AND csp.is_published = 1
  AND csp.is_indexable = 1
  AND sc.is_active = 1
  AND sc.is_published = 1
  AND sc.is_indexable = 1
  AND ss.is_active = 1
  AND ss.is_excluded = 0;

SELECT
    'published_city_sitemap_candidates_for_mbbs_abroad' AS verify_item,
    COUNT(*) AS rows_count
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
INNER JOIN seo_states ss ON ss.id = ccp.state_id
INNER JOIN seo_cities city ON city.id = ccp.city_id
WHERE sc.course_slug = 'mbbs-abroad'
  AND ccp.is_active = 1
  AND ccp.is_published = 1
  AND ccp.is_indexable = 1
  AND sc.is_active = 1
  AND sc.is_published = 1
  AND sc.is_indexable = 1
  AND ss.is_active = 1
  AND ss.is_excluded = 0
  AND city.is_active = 1;

SELECT 'row_count_after' AS verify_item, 'seo_courses' AS table_name, COUNT(*) AS rows_count FROM seo_courses
UNION ALL SELECT 'row_count_after', 'seo_states', COUNT(*) FROM seo_states
UNION ALL SELECT 'row_count_after', 'seo_cities', COUNT(*) FROM seo_cities
UNION ALL SELECT 'row_count_after', 'course_state_pages', COUNT(*) FROM course_state_pages
UNION ALL SELECT 'row_count_after', 'course_city_pages', COUNT(*) FROM course_city_pages
UNION ALL SELECT 'row_count_after', 'seo_leads', COUNT(*) FROM seo_leads;

SELECT
    id,
    course_slug,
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
    updated_at
FROM seo_courses
WHERE course_slug IN ('bnys', 'cms-ed', 'bpharma', 'dpharma')
ORDER BY course_slug;

SELECT
    'central_lead_mapping_string_check' AS verify_item,
    COUNT(*) AS existing_mbbs_abroad_leads
FROM seo_leads
WHERE course = 'MBBS Abroad';
