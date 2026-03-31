<?php
declare(strict_types=1);

if (!function_exists('state_seo_columns')) {
    function state_seo_columns(mysqli $conn): array
    {
        $cols = [];
        $res = mysqli_query($conn, "SHOW COLUMNS FROM seo_states");
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $cols[(string) $row['Field']] = true;
        }
        return $cols;
    }
}

if (!function_exists('state_seo_pick_column')) {
    function state_seo_pick_column(array $cols, array $candidates): ?string
    {
        foreach ($candidates as $name) {
            if (!empty($cols[$name])) {
                return $name;
            }
        }
        return null;
    }
}

if (!function_exists('state_seo_fit_title')) {
    function state_seo_fit_title(string $stateName): string
    {
        $long = $stateName . ' Paramedical, Nursing and Allied Health Courses Admission 2026 | IRME';
        if (mb_strlen($long) <= 65) {
            return $long;
        }
        return $stateName . ' Paramedical Courses Admission 2026 | IRME';
    }
}

if (!function_exists('state_seo_fit_meta')) {
    function state_seo_fit_meta(string $stateName): string
    {
        $meta = 'Explore paramedical, nursing and allied health courses admission in ' . $stateName . '. Get details on eligibility, fees, colleges, admission process and career scope with IRME.';
        if (mb_strlen($meta) <= 160) {
            return $meta;
        }
        return 'Explore paramedical, nursing and allied health courses admission in ' . $stateName . '. Get details on eligibility, fees, colleges and career scope with IRME.';
    }
}

if (!function_exists('state_seo_content_html')) {
    function state_seo_content_html(string $stateName): string
    {
        $safe = htmlspecialchars($stateName, ENT_QUOTES, 'UTF-8');
        return '<h2>Study Paramedical and Allied Health Courses in ' . $safe . '</h2>'
            . '<p>' . $safe . ' has growing demand for skilled healthcare professionals across hospitals, diagnostics, rehabilitation and community care. Students today are actively exploring paramedical, nursing and allied health courses that connect education with real clinical roles and stable career opportunities.</p>'
            . '<p>When planning admission, students usually compare eligibility, duration, fees, practical training exposure and institute quality. A clear understanding of these points helps in selecting the right course path, whether the interest is in nursing, laboratory technology, operation theatre, imaging, dialysis, emergency care or other allied health domains.</p>'
            . '<ul>'
            . '<li>Course information and role-wise options</li>'
            . '<li>Admission guidance and application planning</li>'
            . '<li>Eligibility and fee overview</li>'
            . '<li>Career-oriented pathways in healthcare</li>'
            . '</ul>'
            . '<p>IRME helps students explore structured course information and admission guidance so they can make practical, career-focused decisions with confidence. Use this state page to compare options and plan your next step in paramedical and allied health education.</p>';
    }
}

if (!function_exists('state_seo_faq_json')) {
    function state_seo_faq_json(string $stateName): string
    {
        $faqs = [
            [
                'question' => 'Which paramedical courses are popular in ' . $stateName . '?',
                'answer' => 'Common choices include nursing, DMLT/BMLT, operation theatre technology, radiology, dialysis and emergency care programs, depending on institute availability and eligibility.',
            ],
            [
                'question' => 'What is the eligibility for paramedical admission in ' . $stateName . '?',
                'answer' => 'Eligibility varies by course and level, but many diploma and degree programs require 10+2 with relevant subjects and minimum qualifying marks set by institutes.',
            ],
            [
                'question' => 'What are the fees of paramedical courses in ' . $stateName . '?',
                'answer' => 'Fees differ by institute type, course duration and facilities. Students should compare tuition, practical training costs and other charges before finalizing admission.',
            ],
            [
                'question' => 'How can students choose the right healthcare course in ' . $stateName . '?',
                'answer' => 'Students should match course curriculum, eligibility, internship exposure and long-term career goals. Shortlisting by role interest and institute quality gives better outcomes.',
            ],
        ];
        return json_encode($faqs, JSON_UNESCAPED_SLASHES);
    }
}

if (!function_exists('state_seo_generate_values')) {
    function state_seo_generate_values(array $stateRow, array $cols): array
    {
        $stateName = trim((string) ($stateRow['state_name'] ?? ''));
        $stateSlug = trim((string) ($stateRow['state_slug'] ?? ''));
        $mapped = [];

        $titleCol = state_seo_pick_column($cols, ['meta_title', 'seo_title', 'title']);
        if ($titleCol !== null) {
            $mapped[$titleCol] = state_seo_fit_title($stateName);
        }
        $metaCol = state_seo_pick_column($cols, ['meta_description', 'seo_description', 'description']);
        if ($metaCol !== null) {
            $mapped[$metaCol] = state_seo_fit_meta($stateName);
        }
        $h1Col = state_seo_pick_column($cols, ['h1', 'h1_title']);
        if ($h1Col !== null) {
            $mapped[$h1Col] = 'Paramedical, Nursing and Allied Health Courses in ' . $stateName;
        }
        $contentCol = state_seo_pick_column($cols, ['content_html', 'intro_html', 'description_html']);
        if ($contentCol !== null) {
            $mapped[$contentCol] = state_seo_content_html($stateName);
        }
        $faqCol = state_seo_pick_column($cols, ['faq_json']);
        if ($faqCol !== null) {
            $mapped[$faqCol] = state_seo_faq_json($stateName);
        }
        $keywordsCol = state_seo_pick_column($cols, ['meta_keywords', 'keywords']);
        if ($keywordsCol !== null) {
            $mapped[$keywordsCol] = strtolower($stateName) . ', paramedical courses, nursing courses, allied health, admission guidance';
        }
        $summaryCol = state_seo_pick_column($cols, ['summary', 'notes']);
        if ($summaryCol !== null) {
            $mapped[$summaryCol] = 'Auto-generated SEO content for ' . $stateSlug . ' (' . date('Y-m-d H:i') . ')';
        }

        return $mapped;
    }
}

if (!function_exists('state_seo_generate_for_ids')) {
    /**
     * @return array{processed:int,updated:int,skipped:int,rows:array}
     */
    function state_seo_generate_for_ids(mysqli $conn, array $stateIds, bool $forceOverwrite, bool $previewOnly): array
    {
        $ids = array_values(array_filter(array_map('intval', $stateIds), static fn($v): bool => $v > 0));
        if (empty($ids)) {
            return ['processed' => 0, 'updated' => 0, 'skipped' => 0, 'rows' => []];
        }

        $cols = state_seo_columns($conn);
        $idSql = implode(',', $ids);
        $sql = "SELECT * FROM seo_states WHERE id IN ($idSql) AND is_active = 1 AND is_excluded = 0 ORDER BY state_name ASC";
        $res = mysqli_query($conn, $sql);

        $processed = 0;
        $updated = 0;
        $skipped = 0;
        $rows = [];

        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $processed++;
            $generated = state_seo_generate_values($row, $cols);

            $apply = [];
            foreach ($generated as $field => $value) {
                $existing = trim((string) ($row[$field] ?? ''));
                if ($forceOverwrite || $existing === '') {
                    $apply[$field] = $value;
                }
            }

            $rows[] = [
                'id' => (int) $row['id'],
                'state_name' => (string) $row['state_name'],
                'state_slug' => (string) $row['state_slug'],
                'generated' => $generated,
                'applied' => $apply,
            ];

            if (empty($apply)) {
                $skipped++;
                continue;
            }

            if ($previewOnly) {
                $updated++;
                continue;
            }

            $parts = [];
            $types = '';
            $vals = [];
            foreach ($apply as $field => $val) {
                $parts[] = "`{$field}` = ?";
                $types .= 's';
                $vals[] = $val;
            }
            $types .= 'i';
            $vals[] = (int) $row['id'];
            $updSql = "UPDATE seo_states SET " . implode(', ', $parts) . " WHERE id = ?";
            $stmt = mysqli_prepare($conn, $updSql);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, $types, ...$vals);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $updated++;
            } else {
                $skipped++;
            }
        }

        return ['processed' => $processed, 'updated' => $updated, 'skipped' => $skipped, 'rows' => $rows];
    }
}

