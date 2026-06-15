-- =============================================================================
-- IRME.in — Focused admission courses: REVIEW / PREVIEW ONLY (Apr 2026 rollout)
-- =============================================================================
-- Before live data changes: mysqldump backup of irmein_web (or your DB name).
-- Primary seed path: run `php tools/seo_seed_focused_admission_courses.php --dry-run`
-- then `--run` on localhost or an authorized environment.
--
-- This file is safe to run as-is (SELECT only) to inspect pharmacy slug variants
-- and row counts.
-- =============================================================================

SET NAMES utf8mb4;

-- Pharmacy / similar slugs (reuse existing row — do NOT create duplicates)
SELECT id, course_slug, course_name, is_active, is_published, is_indexable
FROM seo_courses
WHERE course_slug IN (
    'dpharma', 'd-pharma', 'diploma-in-pharmacy', 'd-pharm',
    'bpharma', 'b-pharma', 'bachelor-of-pharmacy', 'b-pharm'
)
   OR course_slug LIKE '%pharma%'
ORDER BY course_slug;

-- New / target certificate slugs
SELECT id, course_slug, course_name, is_active, is_published, is_indexable
FROM seo_courses
WHERE course_slug IN (
    'community-health',
    'maternal-child-health-nursing',
    'child-health-care',
    'pediatric-health-care'
)
ORDER BY course_slug;

-- Optional: how many course_state_pages exist today for reference courses
SELECT sc.course_slug, COUNT(*) AS csp_rows
FROM course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
WHERE sc.course_slug IN ('cms-ed', 'bnys', 'community-health', 'dpharma', 'bpharma')
GROUP BY sc.course_slug
ORDER BY sc.course_slug;

-- Optional: city page template size (cms-ed / bnys)
SELECT sc.course_slug, COUNT(*) AS ccp_rows
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
WHERE sc.course_slug IN ('cms-ed', 'bnys')
GROUP BY sc.course_slug
ORDER BY sc.course_slug;
