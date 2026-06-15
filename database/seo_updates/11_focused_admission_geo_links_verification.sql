-- =============================================================================
-- IRME.in — Focused admission courses: state & city SEO links (verification)
-- =============================================================================
-- National hubs like /courses/community-health show “Browse This Course By State”
-- only when course_state_pages rows exist for that seo_courses.slug and joins pass
-- (published + indexable on csp and sc, active non-excluded seo_states).
--
-- City URLs (?city=) need course_city_pages rows — the seed clones geometry from
-- cms-ed or bnys.
--
-- **Primary way to create rows (idempotent):**
--   php tools/seo_seed_focused_admission_courses.php --dry-run
--   php tools/seo_seed_focused_admission_courses.php --run
--
-- This file is mostly SELECTs. Optional UPDATE blocks are commented; uncomment
-- only if courses/state pages exist but flags block rendering.
-- =============================================================================

SET NAMES utf8mb4;

-- Slugs managed by tools/seo_seed_focused_admission_courses.php
-- (certificate pathways + D.Pharm / B.Pharm)
SELECT 'seo_courses row' AS chk, id, course_slug, course_name, is_active, is_published, is_indexable
FROM seo_courses
WHERE course_slug IN (
    'community-health',
    'maternal-child-health-nursing',
    'child-health-care',
    'dpharma',
    'bpharma'
)
ORDER BY course_slug;

-- Expect one row per (course × active state) after a successful --run
SELECT sc.course_slug, COUNT(*) AS course_state_pages_rows
FROM course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
WHERE sc.course_slug IN (
    'community-health',
    'maternal-child-health-nursing',
    'child-health-care',
    'dpharma',
    'bpharma'
)
GROUP BY sc.course_slug
ORDER BY sc.course_slug;

-- Compare to how many states you actually publish
SELECT COUNT(*) AS active_non_excluded_states
FROM seo_states
WHERE is_active = 1 AND is_excluded = 0;

-- City pages (may be 0 if cms-ed/bnys had no course_city_pages to clone)
SELECT sc.course_slug, COUNT(*) AS course_city_pages_rows
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
WHERE sc.course_slug IN (
    'community-health',
    'maternal-child-health-nursing',
    'child-health-care',
    'dpharma',
    'bpharma'
)
GROUP BY sc.course_slug
ORDER BY sc.course_slug;

-- Reference template courses used for city cloning
SELECT sc.course_slug, COUNT(*) AS course_city_pages_rows
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
WHERE sc.course_slug IN ('cms-ed', 'bnys')
GROUP BY sc.course_slug
ORDER BY sc.course_slug;

-- -----------------------------------------------------------------------------
-- OPTIONAL (uncomment only after backup): force-publish focused courses + pages
-- -----------------------------------------------------------------------------
/*
UPDATE seo_courses
SET is_active = 1, is_published = 1, is_indexable = 1
WHERE course_slug IN (
    'community-health',
    'maternal-child-health-nursing',
    'child-health-care',
    'dpharma',
    'bpharma'
);

UPDATE course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
SET csp.is_active = 1, csp.is_published = 1, csp.is_indexable = 1
WHERE sc.course_slug IN (
    'community-health',
    'maternal-child-health-nursing',
    'child-health-care',
    'dpharma',
    'bpharma'
);

UPDATE course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
SET ccp.is_active = 1, ccp.is_published = 1, ccp.is_indexable = 1
WHERE sc.course_slug IN (
    'community-health',
    'maternal-child-health-nursing',
    'child-health-care',
    'dpharma',
    'bpharma'
);
*/
