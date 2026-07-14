-- Roll back the Uttar Pradesh MBBS Abroad state/city publication to draft.
-- No rows are deleted. No other courses/states are touched.

START TRANSACTION;

SET @course_slug := 'mbbs-abroad';
SET @state_slug := 'uttar-pradesh';

SELECT id INTO @course_id
FROM seo_courses
WHERE course_slug = @course_slug
LIMIT 1;

SELECT id INTO @state_id
FROM seo_states
WHERE state_slug = @state_slug
LIMIT 1;

UPDATE course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
INNER JOIN seo_states ss ON ss.id = ccp.state_id
SET
    ccp.is_active = 0,
    ccp.is_published = 0,
    ccp.is_indexable = 0,
    ccp.published_at = NULL
WHERE sc.course_slug = @course_slug
  AND ss.state_slug = @state_slug;

SET @city_rows_updated := ROW_COUNT();

UPDATE course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
INNER JOIN seo_states ss ON ss.id = csp.state_id
SET
    csp.is_active = 0,
    csp.is_published = 0,
    csp.is_indexable = 0,
    csp.published_at = NULL
WHERE sc.course_slug = @course_slug
  AND ss.state_slug = @state_slug;

SET @state_row_updated := ROW_COUNT();

UPDATE seo_courses
SET
    is_active = 0,
    is_published = 0,
    is_indexable = 0
WHERE course_slug = @course_slug;

SET @course_row_updated := ROW_COUNT();

SELECT
    'rollback_result' AS step,
    @course_row_updated AS course_row_updated,
    @state_row_updated AS state_row_updated,
    @city_rows_updated AS city_rows_updated;

SELECT
    'public_mbbs_up_state_rows' AS check_name,
    COUNT(*) AS rows_count
FROM course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
INNER JOIN seo_states ss ON ss.id = csp.state_id
WHERE sc.course_slug = @course_slug
  AND ss.state_slug = @state_slug
  AND (csp.is_active = 1 OR csp.is_published = 1 OR csp.is_indexable = 1);

SELECT
    'public_mbbs_up_city_rows' AS check_name,
    COUNT(*) AS rows_count
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
INNER JOIN seo_states ss ON ss.id = ccp.state_id
WHERE sc.course_slug = @course_slug
  AND ss.state_slug = @state_slug
  AND (ccp.is_active = 1 OR ccp.is_published = 1 OR ccp.is_indexable = 1);

COMMIT;
