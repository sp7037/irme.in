-- =============================================================================
-- IRME.in — Priority courses: course_state_pages title, meta_description, h1
-- Suggested run order: 04 (this file) → 05_priority_seo_courses_default_templates.sql
--   → optional 06_priority_course_city_pages_title_meta_h1.sql
-- =============================================================================
-- Matches include/seo_course_state_templates.php (2026 patterns):
--   title: {course_name} Admission 2026 in {state_name} | Fees, Eligibility, Scope | IRME
--   meta:  Explore {course_name} admission 2026 in {state_name}. Check eligibility, fees,
--         admission guidance and career scope with IRME.
--   h1:    {course_name} Admission 2026 in {state_name}
--
-- Priority slugs: bnys, bpt, cms-ed, emt, dpt, dnys, telemedicine-support, telemedicine
-- (include both telemedicine variants if your DB uses one or the other)
--
-- BEFORE LIVE: backup DB; run PREVIEW SELECT first; then UPDATE.
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- PREVIEW — review row counts and sample generated strings (no writes)
-- -----------------------------------------------------------------------------
SELECT
  csp.id,
  sc.course_slug,
  TRIM(sc.course_name) AS course_name,
  TRIM(ss.state_name) AS state_name,
  csp.title AS current_title,
  TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026 in ',
    TRIM(ss.state_name),
    ' | Fees, Eligibility, Scope | IRME'
  )) AS new_title,
  TRIM(CONCAT(
    'Explore ',
    TRIM(sc.course_name),
    ' admission 2026 in ',
    TRIM(ss.state_name),
    '. Check eligibility, fees, admission guidance and career scope with IRME.'
  )) AS new_meta_description,
  TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026 in ',
    TRIM(ss.state_name)
  )) AS new_h1
FROM course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
INNER JOIN seo_states ss ON ss.id = csp.state_id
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
  AND csp.is_active = 1
  AND csp.is_published = 1
  AND sc.is_active = 1
  AND sc.is_published = 1
  AND ss.is_active = 1
  AND IFNULL(ss.is_excluded, 0) = 0
ORDER BY sc.course_slug, ss.state_name;

-- -----------------------------------------------------------------------------
-- UPDATE — run after preview approval
-- -----------------------------------------------------------------------------
UPDATE course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
INNER JOIN seo_states ss ON ss.id = csp.state_id
SET
  csp.title = TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026 in ',
    TRIM(ss.state_name),
    ' | Fees, Eligibility, Scope | IRME'
  )),
  csp.meta_description = TRIM(CONCAT(
    'Explore ',
    TRIM(sc.course_name),
    ' admission 2026 in ',
    TRIM(ss.state_name),
    '. Check eligibility, fees, admission guidance and career scope with IRME.'
  )),
  csp.h1 = TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026 in ',
    TRIM(ss.state_name)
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
  AND csp.is_active = 1
  AND csp.is_published = 1
  AND sc.is_active = 1
  AND sc.is_published = 1
  AND ss.is_active = 1
  AND IFNULL(ss.is_excluded, 0) = 0;

-- Very long course_name values may need manual title trim after preview.
