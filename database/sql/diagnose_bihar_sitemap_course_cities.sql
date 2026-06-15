-- =============================================================================
-- IRME.in — Diagnose Bihar + course_city_pages vs sitemap-course-cities.xml
-- =============================================================================
-- Mirrors include/seo_helpers.php → seo_fetch_published_course_city_pages_for_sitemap()
--
-- Run in phpMyAdmin or: mysql -u USER -p DBNAME < diagnose_bihar_sitemap_course_cities.sql
-- Paste all result grids back for diagnosis.
--
-- Default script matches a typical schema: course_city_pages has city_id + city_slug
-- but NOT seo_city_id. (PHP builds the sitemap OR-clause from SHOW COLUMNS.)
-- =============================================================================

SET NAMES utf8mb4;

SET @bihar_id := (SELECT id FROM seo_states WHERE state_slug = 'bihar' LIMIT 1);

-- -----------------------------------------------------------------------------
-- 1) Bihar state row (sitemap requires is_active=1 and is_excluded=0)
-- -----------------------------------------------------------------------------
SELECT '1_STATE_BIHAR' AS section,
       id,
       state_slug,
       state_name,
       is_active,
       is_excluded,
       CASE
           WHEN id IS NULL THEN 'MISSING: no seo_states row with state_slug=bihar'
           WHEN is_active <> 1 THEN 'BLOCKS_SITEMAP: state is_active is not 1'
           WHEN is_excluded <> 0 THEN 'NOTE: is_excluded=1 (course-city sitemap still lists if state is_active=1)'
           ELSE 'OK'
       END AS sitemap_state_gate
FROM seo_states
WHERE state_slug = 'bihar';

-- -----------------------------------------------------------------------------
-- 2) Cities in Bihar (seo_cities must be is_active=1 for join; optional is_excluded)
-- -----------------------------------------------------------------------------
SELECT '2_CITIES_SUMMARY' AS section,
       COUNT(*) AS total_cities,
       SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_1,
       SUM(CASE WHEN is_active <> 1 OR is_active IS NULL THEN 1 ELSE 0 END) AS inactive
FROM seo_cities
WHERE state_id = @bihar_id;

SELECT '2_CITIES_LIST_SAMPLE' AS section,
       id,
       city_name,
       city_slug,
       is_active
FROM seo_cities
WHERE state_id = @bihar_id
ORDER BY city_name ASC
LIMIT 50;

-- -----------------------------------------------------------------------------
-- 3) course_city_pages count for Bihar (all rows, any flags)
-- -----------------------------------------------------------------------------
SELECT '3_CCP_COUNT_BIHAR' AS section,
       COUNT(*) AS ccp_rows_for_bihar
FROM course_city_pages ccp
WHERE ccp.state_id = @bihar_id;

-- -----------------------------------------------------------------------------
-- 4) Same SQL the PHP sitemap uses (course_city_pages.city_id → seo_cities.id)
-- -----------------------------------------------------------------------------
SELECT '4_PHP_SITEMAP_QUERY' AS section,
       ccp.id AS ccp_id,
       sc.course_slug,
       city.city_slug AS resolved_city_slug,
       ccp.canonical_url
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
INNER JOIN seo_states ss ON ss.id = ccp.state_id
INNER JOIN seo_cities city ON city.id = ccp.city_id
    AND city.state_id = ccp.state_id
WHERE ss.state_slug = 'bihar'
  AND ccp.is_active = 1
  AND ccp.is_published = 1
  AND ccp.is_indexable = 1
  AND sc.is_active = 1
  AND ss.is_active = 1
  AND city.is_active = 1
  AND ccp.city_id IS NOT NULL
  AND CAST(ccp.city_id AS UNSIGNED) <> 0
ORDER BY ss.state_slug ASC, sc.course_slug ASC, city.city_slug ASC
LIMIT 200;

/*
 OPTIONAL: installs without course_city_pages.city_id cannot use course-city sitemap (fix data / schema).
*/

-- -----------------------------------------------------------------------------
-- 5) Per-row diagnosis: why a row might be excluded (paste full output)
-- -----------------------------------------------------------------------------
SELECT '5_ROW_DIAGNOSIS' AS section,
       ccp.id AS ccp_id,
       sc.course_slug,
       sc.is_active AS course_active,
       ccp.city_id,
       ccp.city_slug AS ccp_city_slug,
       ccp.is_active AS ccp_active,
       ccp.is_published AS ccp_pub,
       ccp.is_indexable AS ccp_ix,
       ss.is_active AS st_active,
       ss.is_excluded AS st_excluded,
       '(sitemap ignores is_excluded on state)' AS note,
       /* URL shape the sitemap / frontend use */
       CONCAT(
           'https://irme.in/', ss.state_slug, '/', sc.course_slug,
           '-admission?city=',
           COALESCE(
               (SELECT city_slug FROM seo_cities ci
                WHERE ci.state_id = ccp.state_id AND ci.id = ccp.city_id
                  AND ccp.city_id IS NOT NULL AND CAST(ccp.city_id AS UNSIGNED) <> 0
                LIMIT 1),
               ''
           )
       ) AS expected_loc,
       EXISTS (
           SELECT 1
           FROM seo_cities ci
           WHERE ci.id = ccp.city_id
             AND ci.state_id = ccp.state_id
             AND ci.is_active = 1
             AND ccp.city_id IS NOT NULL
             AND CAST(ccp.city_id AS UNSIGNED) <> 0
       ) AS join_seo_cities_ok,
       TRIM(CONCAT(
           CASE WHEN ss.is_active <> 1 THEN '[state_not_active] ' ELSE '' END,
           CASE WHEN sc.is_active <> 1 THEN '[course_not_active] ' ELSE '' END,
           CASE WHEN ccp.is_active <> 1 THEN '[ccp_not_active] ' ELSE '' END,
           CASE WHEN ccp.is_published <> 1 THEN '[ccp_not_published] ' ELSE '' END,
           CASE WHEN ccp.is_indexable <> 1 THEN '[ccp_not_indexable] ' ELSE '' END,
           CASE WHEN ccp.city_id IS NULL OR CAST(ccp.city_id AS UNSIGNED) = 0 THEN '[city_id_missing] ' ELSE '' END,
           CASE
               WHEN NOT EXISTS (
                   SELECT 1 FROM seo_cities ci
                   WHERE ci.id = ccp.city_id AND ci.state_id = ccp.state_id AND ci.is_active = 1
               ) THEN '[no_matching_seo_cities_via_city_id] '
               ELSE ''
           END
       )) AS block_hints
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
INNER JOIN seo_states ss ON ss.id = ccp.state_id
WHERE ss.state_slug = 'bihar'
ORDER BY sc.course_slug, ccp.id
LIMIT 300;

-- -----------------------------------------------------------------------------
-- 6) Patna + cms-ed only (quick check for your example URL)
-- -----------------------------------------------------------------------------
SELECT '6_PATNA_CMS_ED' AS section,
       ccp.id,
       ccp.city_id,
       ccp.city_slug,
       ccp.is_active,
       ccp.is_published,
       ccp.is_indexable,
       sc.course_slug,
       (SELECT city_slug FROM seo_cities WHERE state_id = @bihar_id AND LOWER(city_slug) = 'patna' LIMIT 1
       ) AS seo_cities_patna_slug
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
WHERE ccp.state_id = @bihar_id
  AND sc.course_slug = 'cms-ed'
  AND (
      LOWER(TRIM(IFNULL(ccp.city_slug, ''))) = 'patna'
      OR EXISTS (
          SELECT 1 FROM seo_cities pc
          WHERE pc.state_id = @bihar_id AND LOWER(pc.city_slug) = 'patna' AND pc.id = ccp.city_id
      )
  );

-- End. Course-city sitemap uses only course_city_pages.city_id → seo_cities.id (+ same state_id).
