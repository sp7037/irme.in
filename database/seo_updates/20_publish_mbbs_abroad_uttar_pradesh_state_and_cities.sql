-- Publish/index MBBS Abroad only for Uttar Pradesh state page and existing active Uttar Pradesh city pages.
-- Scope:
--   - seo_courses.course_slug = 'mbbs-abroad'
--   - seo_states.state_slug = 'uttar-pradesh'
--   - existing active seo_cities rows under Uttar Pradesh
-- Does not create city master rows. Does not touch other courses or states.

START TRANSACTION;

SET @course_slug := 'mbbs-abroad';
SET @state_slug := 'uttar-pradesh';
SET @state_name := 'Uttar Pradesh';
SET @course_name := 'MBBS Abroad';
SET @state_path := '/uttar-pradesh/mbbs-abroad-admission';
SET @state_canonical := 'https://irme.in/uttar-pradesh/mbbs-abroad-admission';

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

SELECT
    'precondition' AS step,
    @course_id AS course_id,
    @state_id AS state_id,
    @state_page_id AS state_page_id,
    (SELECT COUNT(*) FROM seo_cities WHERE state_id = @state_id AND is_active = 1) AS active_up_cities,
    CASE
        WHEN @course_id IS NOT NULL
         AND @state_id IS NOT NULL
         AND @state_page_id IS NOT NULL
         AND (SELECT COUNT(*) FROM seo_cities WHERE state_id = @state_id AND is_active = 1) > 0
        THEN 'OK'
        ELSE 'STOP: missing MBBS Abroad course, Uttar Pradesh state row, state page row, or active UP cities.'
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

UPDATE course_state_pages
SET
    is_active = 1,
    is_published = 1,
    is_indexable = 1,
    source_page_path = @state_path,
    canonical_url = @state_canonical,
    title = 'MBBS Abroad Admission Guidance in Uttar Pradesh 2026 | IRME',
    meta_description = 'Get MBBS Abroad admission guidance in Uttar Pradesh for Indian students and parents. Compare countries, universities, budget, eligibility, documents and counselling support with IRME.',
    h1 = 'MBBS Abroad Admission Guidance in Uttar Pradesh',
    content_html = CONCAT(
        '<h2>MBBS Abroad Guidance for Students from Uttar Pradesh</h2>',
        '<p>Students and parents from Uttar Pradesh often compare MBBS Abroad options across countries, universities, budget ranges and admission timelines before making a decision. IRME helps families understand the process with clear counselling and practical shortlisting support.</p>',
        '<p>Our guidance focuses on country and university comparison, eligibility review, document checklist planning, admission process awareness, parent counselling and visa-stage support coordination. The aim is to help students make informed choices before paying fees or confirming an admission pathway.</p>',
        '<h2>What IRME helps you compare</h2>',
        '<ul>',
        '<li>Country options, university profile and medium of instruction</li>',
        '<li>Budget planning, tuition fee range, hostel and living-cost awareness</li>',
        '<li>Eligibility, academic documents and application-stage requirements</li>',
        '<li>Parent counselling before final university or consultant selection</li>',
        '<li>Admission process guidance and visa-stage coordination support</li>',
        '</ul>',
        '<p><strong>Important disclaimer:</strong> IRME provides guidance and counselling support. Final admission, visa outcome, university recognition, eligibility and licensing requirements depend on respective universities, embassies, regulators and official authorities. Students and parents should verify current information from official sources before making payments or admission decisions.</p>'
    ),
    faq_json = JSON_ARRAY(
        JSON_OBJECT(
            'question', 'Can students from Uttar Pradesh apply for MBBS Abroad through IRME guidance?',
            'answer', 'Yes. Students and parents from Uttar Pradesh can use IRME guidance to compare countries, universities, budget, eligibility, documents and admission process steps before choosing an MBBS Abroad option.'
        ),
        JSON_OBJECT(
            'question', 'Which countries are commonly considered for MBBS Abroad?',
            'answer', 'Students commonly compare options across countries based on university recognition, medium of instruction, fee range, living cost, climate, safety, eligibility and licensing pathway. The right shortlist should be verified for the current admission year.'
        ),
        JSON_OBJECT(
            'question', 'Does IRME help compare university budget and eligibility?',
            'answer', 'Yes. IRME can help students and parents review budget range, eligibility, documents and admission-stage requirements so they can make a clearer shortlist.'
        ),
        JSON_OBJECT(
            'question', 'Can parents speak to a counsellor before deciding?',
            'answer', 'Yes. Parent counselling is recommended before finalising an MBBS Abroad plan, especially for fee planning, documents, safety, university selection and visa-stage coordination.'
        ),
        JSON_OBJECT(
            'question', 'Does IRME guarantee admission or visa?',
            'answer', 'No. IRME does not guarantee admission, visa approval, exam result, recognition or licensing. IRME provides counselling and process guidance; final decisions depend on universities, embassies, regulators and official authorities.'
        )
    ),
    published_at = COALESCE(published_at, NOW()),
    priority_score = GREATEST(priority_score, 80),
    quality_score = GREATEST(quality_score, 70)
WHERE id = @state_page_id
  AND course_id = @course_id
  AND state_id = @state_id;

SET @state_page_updated_rows := ROW_COUNT();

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
    70,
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
    @state_page_updated_rows AS state_page_updated_rows,
    @city_pages_inserted_or_updated AS city_pages_inserted_or_updated_note_mysql_rowcount;

SELECT
    sc.course_slug,
    sc.is_active AS course_is_active,
    sc.is_published AS course_is_published,
    sc.is_indexable AS course_is_indexable,
    ss.state_slug,
    csp.is_active AS state_is_active,
    csp.is_published AS state_is_published,
    csp.is_indexable AS state_is_indexable,
    csp.canonical_url,
    csp.title,
    csp.h1
FROM course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
INNER JOIN seo_states ss ON ss.id = csp.state_id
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
    'non_up_public_mbbs_state_rows' AS check_name,
    COUNT(*) AS rows_count
FROM course_state_pages csp
INNER JOIN seo_courses sc ON sc.id = csp.course_id
INNER JOIN seo_states ss ON ss.id = csp.state_id
WHERE sc.course_slug = @course_slug
  AND ss.state_slug <> @state_slug
  AND (csp.is_active = 1 OR csp.is_published = 1 OR csp.is_indexable = 1);

COMMIT;
