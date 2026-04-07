-- =============================================================================
-- IRME.in — Bulk refresh: course_state_pages title, meta_description, h1
-- =============================================================================
-- Purpose: Align DB-stored SEO with the 2026 CTR-focused patterns used in code
--          (see include/seo_course_state_templates.php).
--
-- BEFORE YOU RUN (live):
-- 1) Back up the database (Export in cPanel or mysqldump).
-- 2) Review this script; optionally add WHERE filters (see bottom).
-- 3) Run on staging/local first if available.
--
-- This script does NOT touch faq_json or content_html. Use Phase 4 seed / admin
-- for thin-content enrichment, or run a separate FAQ update after QA.
-- =============================================================================

SET NAMES utf8mb4;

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
    '. Check fees, eligibility, career scope, admission guidance, and course details with IRME.'
  )),
  csp.h1 = TRIM(CONCAT(
    TRIM(sc.course_name),
    ' Admission 2026 in ',
    TRIM(ss.state_name)
  ))
WHERE
  csp.is_active = 1
  AND csp.is_published = 1
  AND sc.is_active = 1
  AND sc.is_published = 1
  AND ss.is_active = 1
  AND IFNULL(ss.is_excluded, 0) = 0
  -- Optional: restrict to priority courses only (uncomment and edit list):
  -- AND sc.course_slug IN ('bnys', 'bpt', 'cms-ed', 'emt', 'dpt', 'dnys', 'telemedicine-support', 'gnm')
;

-- Note: If any title exceeds ~72 characters, shorten course_name in seo_courses
-- or edit those rows manually after previewing SELECT results.
