-- Roll back the MBBS Abroad Uttar Pradesh city/town expansion.
-- Scope:
--   - Unpublishes only MBBS Abroad city pages for the target UP town/tehsil list.
--   - Does not delete seo_cities master rows.
--   - Does not touch existing non-MBBS SEO records.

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

CREATE TEMPORARY TABLE tmp_mbbs_up_city_targets (
    city_slug VARCHAR(160) NOT NULL,
    PRIMARY KEY (city_slug)
) ENGINE=Memory;

INSERT INTO tmp_mbbs_up_city_targets (city_slug) VALUES
('deoband'),
('behat'),
('nakur'),
('gangoh'),
('rampur-maniharan'),
('bijnor'),
('najibabad'),
('dhampur'),
('nagina'),
('chandpur'),
('jansath'),
('khatauli'),
('budhana'),
('shamli'),
('kairana'),
('baraut'),
('baghpat'),
('hapur'),
('modinagar'),
('muradnagar'),
('loni'),
('greater-noida'),
('bulandshahr'),
('sikandrabad'),
('amroha'),
('rampur');

UPDATE course_city_pages ccp
INNER JOIN seo_cities city ON city.id = ccp.city_id
INNER JOIN tmp_mbbs_up_city_targets t ON t.city_slug = city.city_slug
SET
    ccp.is_active = 0,
    ccp.is_published = 0,
    ccp.is_indexable = 0,
    ccp.published_at = NULL
WHERE ccp.course_id = @course_id
  AND ccp.state_id = @state_id;

SET @rolled_back_city_pages := ROW_COUNT();

SELECT
    'rollback_result' AS step,
    @rolled_back_city_pages AS target_mbbs_city_pages_unpublished;

SELECT
    'remaining_mbbs_up_public_city_rows' AS check_name,
    COUNT(*) AS rows_count
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
INNER JOIN seo_states ss ON ss.id = ccp.state_id
WHERE sc.course_slug = @course_slug
  AND ss.state_slug = @state_slug
  AND ccp.is_active = 1
  AND ccp.is_published = 1
  AND ccp.is_indexable = 1;

COMMIT;
