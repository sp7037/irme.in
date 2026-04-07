-- =============================================================================
-- IRME.in — Priority courses: seo_courses default_title_tpl, default_meta_description_tpl, default_h1_tpl
-- =============================================================================
-- Matches main course URL templates (include/seo_course_state_templates.php):
--   default_title_tpl: {course_name} Admission 2026 | Fees, Eligibility, Career Scope | IRME
--   default_meta_description_tpl: Explore {course_name} admission 2026, fees, eligibility,
--     syllabus overview, and career scope. Get trusted admission guidance with IRME.
--   default_h1_tpl: {course_name} Admission 2026
--
-- Only updates rows for the listed course_slug values.
--
-- BEFORE LIVE: backup DB; run PREVIEW SELECT; then UPDATE.
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- PREVIEW
-- -----------------------------------------------------------------------------
SELECT
  sc.id,
  sc.course_slug,
  TRIM(sc.course_name) AS course_name,
  sc.default_title_tpl AS current_default_title_tpl,
  TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026 | Fees, Eligibility, Career Scope | IRME'
  )) AS new_default_title_tpl,
  TRIM(CONCAT(
    'Explore ',
    TRIM(sc.course_name),
    ' admission 2026, fees, eligibility, syllabus overview, and career scope. Get trusted admission guidance with IRME.'
  )) AS new_default_meta_description_tpl,
  TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026'
  )) AS new_default_h1_tpl
FROM seo_courses sc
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
  AND sc.is_active = 1
  AND sc.is_published = 1
ORDER BY sc.course_slug;

-- -----------------------------------------------------------------------------
-- UPDATE
-- -----------------------------------------------------------------------------
UPDATE seo_courses sc
SET
  sc.default_title_tpl = TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026 | Fees, Eligibility, Career Scope | IRME'
  )),
  sc.default_meta_description_tpl = TRIM(CONCAT(
    'Explore ',
    TRIM(sc.course_name),
    ' admission 2026, fees, eligibility, syllabus overview, and career scope. Get trusted admission guidance with IRME.'
  )),
  sc.default_h1_tpl = TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026'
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
  AND sc.is_active = 1
  AND sc.is_published = 1;
