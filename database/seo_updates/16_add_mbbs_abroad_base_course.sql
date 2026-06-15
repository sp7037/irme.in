-- Idempotently add the base MBBS Abroad course/service row for the existing SEO architecture.
-- This script intentionally creates no state pages and no city pages.
-- Safety status: draft/non-public/non-indexable, because active + published rows are routable.

START TRANSACTION;

SET @mbbs_slug := 'mbbs-abroad';
SET @mbbs_code := 'MBBSABROAD';
SET @mbbs_name := 'MBBS Abroad';
SET @mbbs_landing_path := '/mbbs-abroad/';
SET @mbbs_canonical := 'https://irme.in/mbbs-abroad/';
SET @mbbs_title := 'MBBS Abroad Admission Guidance 2026 | University Comparison & Verified Consultants | IRME';
SET @mbbs_meta := 'Explore MBBS Abroad admission guidance, university comparison, fees and eligibility support, verified consultant discovery, and transparent information with IRME.';
SET @mbbs_h1 := 'MBBS Abroad Admission Guidance';

SELECT COUNT(*) INTO @conflicting_mbbs_rows
FROM seo_courses
WHERE course_slug <> @mbbs_slug
  AND (
      course_slug IN ('mbbs', 'study-mbbs-abroad', 'mbbs-overseas')
      OR LOWER(course_name) = LOWER(@mbbs_name)
      OR LOWER(course_name) LIKE '%mbbs%'
  );

SELECT COUNT(*) INTO @existing_target_rows
FROM seo_courses
WHERE course_slug = @mbbs_slug;

SELECT
    'precondition' AS step,
    @conflicting_mbbs_rows AS conflicting_mbbs_rows_outside_target_slug,
    @existing_target_rows AS existing_target_rows,
    CASE
        WHEN @conflicting_mbbs_rows = 0 THEN 'OK'
        ELSE 'STOP: review existing MBBS-like course rows before inserting.'
    END AS decision;

INSERT INTO seo_courses
    (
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
        default_h1_tpl
    )
SELECT
    @mbbs_slug,
    @mbbs_code,
    @mbbs_name,
    0,
    0,
    0,
    70,
    0,
    @mbbs_landing_path,
    @mbbs_canonical,
    @mbbs_title,
    @mbbs_meta,
    @mbbs_h1
WHERE @conflicting_mbbs_rows = 0
  AND NOT EXISTS (
      SELECT 1
      FROM seo_courses
      WHERE course_slug = @mbbs_slug
      LIMIT 1
  );

SET @inserted_rows := ROW_COUNT();

UPDATE seo_courses
SET
    course_code = COALESCE(NULLIF(course_code, ''), @mbbs_code),
    source_page_path = COALESCE(NULLIF(source_page_path, ''), @mbbs_landing_path),
    canonical_url = COALESCE(NULLIF(canonical_url, ''), @mbbs_canonical),
    default_title_tpl = COALESCE(NULLIF(default_title_tpl, ''), @mbbs_title),
    default_meta_description_tpl = COALESCE(NULLIF(default_meta_description_tpl, ''), @mbbs_meta),
    default_h1_tpl = COALESCE(NULLIF(default_h1_tpl, ''), @mbbs_h1),
    is_active = 0,
    is_published = 0,
    is_indexable = 0
WHERE @conflicting_mbbs_rows = 0
  AND @inserted_rows = 0
  AND course_slug = @mbbs_slug;

SET @updated_rows := ROW_COUNT();

SELECT
    'write_result' AS step,
    @inserted_rows AS inserted_rows,
    @updated_rows AS updated_rows,
    'No course_state_pages or course_city_pages are inserted by this script.' AS scope_note;

SELECT
    id,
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
    created_at,
    updated_at
FROM seo_courses
WHERE course_slug = @mbbs_slug;

SELECT
    'state_rows_for_mbbs_abroad' AS check_name,
    COUNT(*) AS rows_count
FROM course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
WHERE sc.course_slug = @mbbs_slug;

SELECT
    'city_rows_for_mbbs_abroad' AS check_name,
    COUNT(*) AS rows_count
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
WHERE sc.course_slug = @mbbs_slug;

COMMIT;
