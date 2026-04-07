-- =============================================================================
-- IRME.in — seo_courses: default_title_tpl, default_meta_description_tpl, default_h1_tpl
-- =============================================================================
-- Purpose: Align main course URL templates (/courses/{slug}) with:
--   Title: {Course} Admission 2026 | Fees, Eligibility, Career Scope | IRME
--   Meta:  Explore {Course} admission 2026, fees, eligibility...
--   H1:    {Course} Admission 2026
--
-- WARNING: This overwrites existing default_*_tpl values for matching rows.
-- Add a WHERE clause on course_slug to limit scope if you use custom templates.
-- =============================================================================

SET NAMES utf8mb4;

UPDATE seo_courses sc
SET
  default_title_tpl = TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026 | Fees, Eligibility, Career Scope | IRME'
  )),
  default_meta_description_tpl = TRIM(CONCAT(
    'Explore ',
    TRIM(sc.course_name),
    ' admission 2026, fees, eligibility, syllabus overview, and career scope. Get trusted admission guidance with IRME.'
  )),
  default_h1_tpl = TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026'
  ))
WHERE
  sc.is_active = 1
  AND sc.is_published = 1
  -- Optional: priority slugs only (uncomment to use):
  -- AND sc.course_slug IN ('bnys', 'bpt', 'cms-ed', 'emt', 'dpt', 'dnys', 'telemedicine-support', 'gnm', 'cms-ed')
;
