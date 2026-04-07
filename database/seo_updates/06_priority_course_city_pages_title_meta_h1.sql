-- =============================================================================
-- IRME.in — Optional: course_city_pages title, meta_description, h1 (priority courses)
-- =============================================================================
-- Run ONLY if table `course_city_pages` exists and uses city_id → seo_cities
-- (or adjust JOINs to match your schema — see include/seo_static_course_links.php).
--
-- City template pattern:
--   title: {course_name} Admission 2026 in {city_name} | Fees, Eligibility | IRME
--   meta:  Explore {course_name} admission 2026 in {city_name}, {state_name}.
--          Check eligibility, fees, admission guidance and career scope with IRME.
--   h1:    {course_name} Admission 2026 in {city_name}
--
-- BEFORE LIVE: backup; run PREVIEW; confirm seo_cities join returns city names.
-- If your table has no h1 column, remove csp.h1 from UPDATE.
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- PREVIEW (requires seo_cities + course_city_pages.city_id)
-- -----------------------------------------------------------------------------
SELECT
  ccp.id,
  sc.course_slug,
  TRIM(ss.state_name) AS state_name,
  TRIM(IFNULL(ci.city_name, '')) AS city_name,
  ccp.title AS current_title,
  TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026 in ',
    TRIM(IFNULL(ci.city_name, '')),
    ' | Fees, Eligibility | IRME'
  )) AS new_title,
  TRIM(CONCAT(
    'Explore ',
    TRIM(sc.course_name),
    ' admission 2026 in ',
    TRIM(IFNULL(ci.city_name, '')),
    ', ',
    TRIM(ss.state_name),
    '. Check eligibility, fees, admission guidance and career scope with IRME.'
  )) AS new_meta_description,
  TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026 in ',
    TRIM(IFNULL(ci.city_name, ''))
  )) AS new_h1
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
INNER JOIN seo_states ss ON ss.id = ccp.state_id
INNER JOIN seo_cities ci ON ci.id = ccp.city_id
WHERE
  sc.course_slug IN (
    'bnys',
    'bpt',
    'cms-ed',
    'emt',
    'dpt',
    'dnys',
    'telemedicine-support',
    'telemedicine'
  )
  AND ccp.is_active = 1
  AND ccp.is_published = 1
  AND sc.is_active = 1
  AND sc.is_published = 1
  AND ss.is_active = 1
  AND IFNULL(ss.is_excluded, 0) = 0
  AND ccp.city_id IS NOT NULL
  AND TRIM(IFNULL(ci.city_name, '')) <> ''
ORDER BY sc.course_slug, ss.state_name, city_name;

-- -----------------------------------------------------------------------------
-- UPDATE — uncomment and run only after preview looks correct
-- -----------------------------------------------------------------------------
/*
UPDATE course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
INNER JOIN seo_states ss ON ss.id = ccp.state_id
INNER JOIN seo_cities ci ON ci.id = ccp.city_id
SET
  ccp.title = TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026 in ',
    TRIM(IFNULL(ci.city_name, '')),
    ' | Fees, Eligibility | IRME'
  )),
  ccp.meta_description = TRIM(CONCAT(
    'Explore ',
    TRIM(sc.course_name),
    ' admission 2026 in ',
    TRIM(IFNULL(ci.city_name, '')),
    ', ',
    TRIM(ss.state_name),
    '. Check eligibility, fees, admission guidance and career scope with IRME.'
  )),
  ccp.h1 = TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026 in ',
    TRIM(IFNULL(ci.city_name, ''))
  ))
WHERE
  sc.course_slug IN (
    'bnys',
    'bpt',
    'cms-ed',
    'emt',
    'dpt',
    'dnys',
    'telemedicine-support',
    'telemedicine'
  )
  AND ccp.is_active = 1
  AND ccp.is_published = 1
  AND sc.is_active = 1
  AND sc.is_published = 1
  AND ss.is_active = 1
  AND IFNULL(ss.is_excluded, 0) = 0
  AND ccp.city_id IS NOT NULL
  AND TRIM(IFNULL(ci.city_name, '')) <> '';
*/
