-- Expand MBBS Abroad Uttar Pradesh city/town SEO pages.
-- Scope:
--   - seo_courses.course_slug = 'mbbs-abroad'
--   - seo_states.state_slug = 'uttar-pradesh'
--   - existing active UP cities plus the target UP town/tehsil list below
-- Safety:
--   - No DROP/TRUNCATE/DELETE
--   - Does not touch non-MBBS courses
--   - Does not touch non-UP states
--   - Idempotent on rerun

START TRANSACTION;

SET @course_slug := 'mbbs-abroad';
SET @state_slug := 'uttar-pradesh';
SET @state_path := '/uttar-pradesh/mbbs-abroad-admission';
SET @state_canonical := 'https://irme.in/uttar-pradesh/mbbs-abroad-admission';
SET @notes := 'MBBS Abroad UP expansion 2026';

SELECT id INTO @course_id
FROM seo_courses
WHERE course_slug = @course_slug
LIMIT 1;

SELECT id INTO @state_id
FROM seo_states
WHERE state_slug = @state_slug
LIMIT 1;

SELECT id INTO @state_page_id
FROM course_state_pages
WHERE course_id = @course_id
  AND state_id = @state_id
LIMIT 1;

CREATE TEMPORARY TABLE tmp_mbbs_up_city_targets (
    city_name VARCHAR(160) NOT NULL,
    city_slug VARCHAR(160) NOT NULL,
    priority_score INT NOT NULL DEFAULT 70,
    quality_score INT NOT NULL DEFAULT 70,
    PRIMARY KEY (city_slug)
) ENGINE=Memory;

INSERT INTO tmp_mbbs_up_city_targets (city_name, city_slug, priority_score, quality_score) VALUES
('Deoband', 'deoband', 76, 72),
('Behat', 'behat', 72, 70),
('Nakur', 'nakur', 72, 70),
('Gangoh', 'gangoh', 72, 70),
('Rampur Maniharan', 'rampur-maniharan', 72, 70),
('Bijnor', 'bijnor', 76, 72),
('Najibabad', 'najibabad', 74, 70),
('Dhampur', 'dhampur', 72, 70),
('Nagina', 'nagina', 72, 70),
('Chandpur', 'chandpur', 72, 70),
('Jansath', 'jansath', 72, 70),
('Khatauli', 'khatauli', 74, 70),
('Budhana', 'budhana', 72, 70),
('Shamli', 'shamli', 76, 72),
('Kairana', 'kairana', 72, 70),
('Baraut', 'baraut', 74, 70),
('Baghpat', 'baghpat', 74, 70),
('Hapur', 'hapur', 76, 72),
('Modinagar', 'modinagar', 74, 70),
('Muradnagar', 'muradnagar', 74, 70),
('Loni', 'loni', 72, 70),
('Greater Noida', 'greater-noida', 76, 72),
('Bulandshahr', 'bulandshahr', 74, 70),
('Sikandrabad', 'sikandrabad', 72, 70),
('Amroha', 'amroha', 74, 70),
('Rampur', 'rampur', 74, 70);

SELECT
    'precondition' AS step,
    @course_id AS course_id,
    @state_id AS state_id,
    @state_page_id AS state_page_id,
    (SELECT COUNT(*) FROM tmp_mbbs_up_city_targets) AS target_new_or_existing_cities,
    (SELECT COUNT(*) FROM seo_cities WHERE state_id = @state_id AND is_active = 1) AS active_up_cities_before,
    CASE
        WHEN @course_id IS NOT NULL
         AND @state_id IS NOT NULL
         AND @state_page_id IS NOT NULL
        THEN 'OK'
        ELSE 'STOP: missing MBBS Abroad course, Uttar Pradesh state, or UP state page row.'
    END AS decision;

UPDATE seo_courses
SET
    is_active = 1,
    is_published = 1,
    is_indexable = 0,
    source_page_path = COALESCE(NULLIF(source_page_path, ''), '/mbbs-abroad/'),
    canonical_url = COALESCE(NULLIF(canonical_url, ''), 'https://irme.in/mbbs-abroad/')
WHERE id = @course_id
  AND @state_page_id IS NOT NULL;

SET @course_updated_rows := ROW_COUNT();

INSERT INTO seo_cities
    (
        state_id,
        city_name,
        city_slug,
        is_active,
        is_preferred,
        priority_score,
        quality_score,
        canonical_url,
        notes
    )
SELECT
    @state_id,
    t.city_name,
    t.city_slug,
    1,
    0,
    t.priority_score,
    t.quality_score,
    CONCAT('https://irme.in/', @state_slug, '?city=', t.city_slug),
    @notes
FROM tmp_mbbs_up_city_targets t
WHERE @state_id IS NOT NULL
ON DUPLICATE KEY UPDATE
    city_name = VALUES(city_name),
    is_active = 1,
    priority_score = GREATEST(seo_cities.priority_score, VALUES(priority_score)),
    quality_score = GREATEST(seo_cities.quality_score, VALUES(quality_score)),
    canonical_url = COALESCE(NULLIF(seo_cities.canonical_url, ''), VALUES(canonical_url)),
    notes = COALESCE(NULLIF(seo_cities.notes, ''), VALUES(notes));

SET @seo_cities_inserted_or_updated := ROW_COUNT();

INSERT INTO course_city_pages
    (
        course_id,
        state_id,
        city_id,
        is_active,
        is_published,
        is_indexable,
        priority_score,
        quality_score,
        source_page_path,
        canonical_url,
        title,
        meta_description,
        h1,
        content_html,
        faq_json,
        published_at
    )
SELECT
    @course_id,
    @state_id,
    city.id,
    1,
    1,
    1,
    GREATEST(city.priority_score, 70),
    GREATEST(city.quality_score, 70),
    CONCAT(@state_path, '?city=', city.city_slug),
    CONCAT(@state_canonical, '?city=', city.city_slug),
    CONCAT('MBBS Abroad Admission Guidance in ', city.city_name, ', Uttar Pradesh 2026 | IRME'),
    CONCAT('Get MBBS Abroad admission guidance in ', city.city_name, ', Uttar Pradesh. Compare countries, universities, fees, eligibility, documents and parent counselling support with IRME.'),
    CONCAT('MBBS Abroad Admission Guidance in ', city.city_name),
    CONCAT(
        '<h2>MBBS Abroad Guidance in ', city.city_name, '</h2>',
        '<p>Students and parents from ', city.city_name, ' who are planning MBBS Abroad can use IRME guidance to compare country options, university choices, budget range and admission steps before making a decision.</p>',
        '<p>For families in ', city.city_name, ', counselling usually starts with understanding eligibility, academic documents, expected fee range, hostel and living cost, university profile and the support needed during admission and visa-stage coordination.</p>',
        '<ul>',
        '<li>Country and university shortlisting for MBBS Abroad</li>',
        '<li>Budget, fee range and eligibility discussion</li>',
        '<li>Document checklist and admission process guidance</li>',
        '<li>Parent counselling before final selection</li>',
        '<li>Visa-stage coordination support guidance</li>',
        '</ul>',
        '<p><strong>Important disclaimer:</strong> IRME provides guidance and counselling support. Final admission, visa outcome, recognition, eligibility and licensing requirements depend on respective universities, embassies, regulators and official authorities. Students and parents should verify current information from official sources before making payments or admission decisions.</p>'
    ),
    JSON_ARRAY(
        JSON_OBJECT(
            'question', CONCAT('Can students from ', city.city_name, ' get MBBS Abroad counselling through IRME?'),
            'answer', CONCAT('Yes. Students and parents from ', city.city_name, ' can request guidance for country comparison, university shortlisting, budget planning, eligibility, documents and admission process support.')
        ),
        JSON_OBJECT(
            'question', CONCAT('Does IRME help parents in ', city.city_name, ' compare MBBS Abroad budget and eligibility?'),
            'answer', 'Yes. IRME helps families discuss fee range, eligibility, required documents and admission-stage planning before choosing an MBBS Abroad option.'
        ),
        JSON_OBJECT(
            'question', 'Does IRME guarantee MBBS Abroad admission or visa approval?',
            'answer', 'No. IRME does not guarantee admission, visa approval, exam result, recognition or licensing. IRME provides counselling and process guidance; final decisions depend on universities, embassies, regulators and official authorities.'
        )
    ),
    NOW()
FROM seo_cities city
WHERE city.state_id = @state_id
  AND city.is_active = 1
  AND @course_id IS NOT NULL
  AND @state_id IS NOT NULL
  AND @state_page_id IS NOT NULL
ON DUPLICATE KEY UPDATE
    is_active = VALUES(is_active),
    is_published = VALUES(is_published),
    is_indexable = VALUES(is_indexable),
    priority_score = VALUES(priority_score),
    quality_score = VALUES(quality_score),
    source_page_path = VALUES(source_page_path),
    canonical_url = VALUES(canonical_url),
    title = VALUES(title),
    meta_description = VALUES(meta_description),
    h1 = VALUES(h1),
    content_html = VALUES(content_html),
    faq_json = VALUES(faq_json),
    published_at = COALESCE(course_city_pages.published_at, VALUES(published_at));

SET @city_pages_inserted_or_updated := ROW_COUNT();

SELECT
    'write_result' AS step,
    @course_updated_rows AS course_updated_rows,
    @seo_cities_inserted_or_updated AS seo_cities_inserted_or_updated_note_mysql_rowcount,
    @city_pages_inserted_or_updated AS city_pages_inserted_or_updated_note_mysql_rowcount;

SELECT
    'mbbs_up_city_totals' AS check_name,
    (SELECT COUNT(*) FROM seo_cities WHERE state_id = @state_id AND is_active = 1) AS active_up_city_master_rows,
    COUNT(*) AS mbbs_up_course_city_pages,
    SUM(ccp.is_active = 1 AND ccp.is_published = 1 AND ccp.is_indexable = 1) AS public_indexable_mbbs_up_city_pages
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
INNER JOIN seo_states ss ON ss.id = ccp.state_id
WHERE sc.course_slug = @course_slug
  AND ss.state_slug = @state_slug;

SELECT
    city.city_name,
    city.city_slug,
    ccp.is_active,
    ccp.is_published,
    ccp.is_indexable,
    ccp.canonical_url,
    ccp.title,
    ccp.h1
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
INNER JOIN seo_states ss ON ss.id = ccp.state_id
INNER JOIN seo_cities city ON city.id = ccp.city_id
WHERE sc.course_slug = @course_slug
  AND ss.state_slug = @state_slug
ORDER BY city.city_name ASC;

SELECT
    'non_up_public_mbbs_city_rows' AS check_name,
    COUNT(*) AS rows_count
FROM course_city_pages ccp
INNER JOIN seo_courses sc ON sc.id = ccp.course_id
INNER JOIN seo_states ss ON ss.id = ccp.state_id
WHERE sc.course_slug = @course_slug
  AND ss.state_slug <> @state_slug
  AND (ccp.is_active = 1 OR ccp.is_published = 1 OR ccp.is_indexable = 1);

COMMIT;
