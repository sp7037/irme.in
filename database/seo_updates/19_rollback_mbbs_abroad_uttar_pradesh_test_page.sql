-- Roll back the controlled MBBS Abroad Uttar Pradesh QA publication.
-- Scope: seo_courses.course_slug = 'mbbs-abroad' and seo_states.state_slug = 'uttar-pradesh' only.
-- No rows are deleted. No city rows are touched.

START TRANSACTION;

SET @course_slug := 'mbbs-abroad';
SET @state_slug := 'uttar-pradesh';

SELECT COUNT(*) INTO @target_course_rows
FROM seo_courses
WHERE course_slug = @course_slug;

SELECT COUNT(*) INTO @target_state_page_rows
FROM course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
INNER JOIN seo_states ss ON ss.id = csp.state_id
WHERE sc.course_slug = @course_slug
  AND ss.state_slug = @state_slug;

SELECT
    'precondition' AS step,
    @target_course_rows AS target_course_rows,
    @target_state_page_rows AS target_state_page_rows,
    CASE
        WHEN @target_course_rows = 1 AND @target_state_page_rows = 1 THEN 'OK'
        ELSE 'STOP: expected exactly one MBBS Abroad course and one Uttar Pradesh state page row.'
    END AS decision;

UPDATE course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
INNER JOIN seo_states ss ON ss.id = csp.state_id
SET
    csp.is_active = 0,
    csp.is_published = 0,
    csp.is_indexable = 0,
    csp.published_at = NULL
WHERE @target_course_rows = 1
  AND @target_state_page_rows = 1
  AND sc.course_slug = @course_slug
  AND ss.state_slug = @state_slug;

SET @state_page_updated_rows := ROW_COUNT();

UPDATE seo_courses
SET
    is_active = 0,
    is_published = 0,
    is_indexable = 0
WHERE @target_course_rows = 1
  AND @target_state_page_rows = 1
  AND course_slug = @course_slug;

SET @course_updated_rows := ROW_COUNT();

SELECT
    'rollback_result' AS step,
    @course_updated_rows AS course_updated_rows,
    @state_page_updated_rows AS state_page_updated_rows;

SELECT
    sc.id AS course_id,
    sc.course_slug,
    sc.is_active AS course_is_active,
    sc.is_published AS course_is_published,
    sc.is_indexable AS course_is_indexable,
    csp.id AS state_page_id,
    ss.state_slug,
    csp.is_active AS state_page_is_active,
    csp.is_published AS state_page_is_published,
    csp.is_indexable AS state_page_is_indexable,
    csp.published_at
FROM course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
INNER JOIN seo_states ss ON ss.id = csp.state_id
WHERE sc.course_slug = @course_slug
  AND ss.state_slug = @state_slug;

SELECT
    'mbbs_public_state_rows_after_rollback' AS check_name,
    COUNT(*) AS rows_count
FROM course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
WHERE sc.course_slug = @course_slug
  AND (csp.is_active <> 0 OR csp.is_published <> 0 OR csp.is_indexable <> 0);

SELECT
    'mbbs_city_rows' AS check_name,
    COUNT(*) AS rows_count
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
WHERE sc.course_slug = @course_slug;

COMMIT;
