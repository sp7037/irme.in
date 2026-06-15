<?php
/**
 * Study mode options, campus-partner referral rules, course list for forms, WhatsApp message builder.
 * Does not modify SEO page meta, URLs, or seo_courses content.
 */

declare(strict_types=1);

if (!function_exists('irme_study_modes')) {
    /**
     * Canonical study mode labels (form values and storage).
     *
     * @return list<string>
     */
    function irme_study_modes(): array
    {
        return [
            'Online Classes',
            'Self-Study Mode',
            'Distance Education',
            'Regular On-Campus Classes',
            'Regular Campus Classes Needed',
        ];
    }
}

if (!function_exists('irme_study_mode_regular')) {
    function irme_study_mode_regular(): string
    {
        return 'Regular On-Campus Classes';
    }
}

if (!function_exists('irme_study_mode_is_valid')) {
    function irme_study_mode_is_valid(string $mode): bool
    {
        return in_array(trim($mode), irme_study_modes(), true);
    }
}

if (!function_exists('irme_study_mode_whatsapp_short')) {
    /** Short label for pre-filled WhatsApp text. */
    function irme_study_mode_whatsapp_short(string $mode): string
    {
        $map = [
            'Online Classes' => 'Online',
            'Self-Study Mode' => 'Self-Study',
            'Distance Education' => 'Distance',
            'Regular On-Campus Classes' => 'Regular',
            'Regular Campus Classes Needed' => 'Regular campus needed',
        ];
        $mode = trim($mode);

        return $map[$mode] ?? '';
    }
}

if (!function_exists('irme_campus_referral_course_names')) {
    /**
     * Nursing programmes routed to campus partner referral bucket.
     *
     * @return list<string>
     */
    function irme_campus_referral_course_names(): array
    {
        return [
            'ANM Nursing',
            'GNM Nursing',
            'B.Sc Nursing',
            'Post Basic B.Sc Nursing',
        ];
    }
}

if (!function_exists('irme_normalize_course_label')) {
    function irme_normalize_course_label(string $course): string
    {
        $course = trim($course);
        $course = preg_replace('/\s+/u', ' ', $course) ?? $course;

        return $course;
    }
}

if (!function_exists('irme_is_campus_referral_course')) {
    function irme_is_campus_referral_course(string $course): bool
    {
        $course = irme_normalize_course_label($course);
        if ($course === '') {
            return false;
        }
        foreach (irme_campus_referral_course_names() as $ref) {
            if (strcasecmp($course, $ref) === 0) {
                return true;
            }
        }
        $lower = strtolower($course);
        if (preg_match('/\b(anm|gnm)\b/i', $course) && stripos($lower, 'nurs') !== false) {
            return true;
        }
        if (stripos($lower, 'b.sc nursing') !== false || stripos($lower, 'bsc nursing') !== false) {
            return true;
        }
        if (stripos($lower, 'post basic') !== false && stripos($lower, 'nurs') !== false) {
            return true;
        }

        return false;
    }
}

if (!function_exists('irme_is_campus_partner_referral_lead')) {
    /**
     * Referral when nursing course and/or regular on-campus study mode.
     */
    function irme_is_campus_partner_referral_lead(string $course, string $studyMode): bool
    {
        if (irme_is_campus_referral_course($course)) {
            return true;
        }

        return in_array(trim($studyMode), [irme_study_mode_regular(), 'Regular Campus Classes Needed'], true);
    }
}

if (!function_exists('irme_lead_bucket_internal')) {
    function irme_lead_bucket_internal(): string
    {
        return 'internal';
    }
}

if (!function_exists('irme_lead_bucket_campus_referral')) {
    function irme_lead_bucket_campus_referral(): string
    {
        return 'campus_partner_referral';
    }
}

if (!function_exists('irme_resolve_lead_bucket')) {
    function irme_resolve_lead_bucket(string $course, string $studyMode): string
    {
        return irme_is_campus_partner_referral_lead($course, $studyMode)
            ? irme_lead_bucket_campus_referral()
            : irme_lead_bucket_internal();
    }
}

if (!function_exists('irme_fetch_form_course_names')) {
    /**
     * Distinct course_name values from seo_courses for inquiry dropdowns.
     *
     * @return list<string>
     */
    function irme_fetch_form_course_names(?mysqli $conn = null): array
    {
        if (!($conn instanceof mysqli)) {
            require_once __DIR__ . '/config.php';
            if (isset($conn) && $conn instanceof mysqli) {
                $dbConn = $conn;
            } elseif (isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof mysqli) {
                $dbConn = $GLOBALS['conn'];
            } else {
                $dbConn = null;
            }
        } else {
            $dbConn = $conn;
        }

        if ($dbConn instanceof mysqli) {
            $names = [];
            $sql = "SELECT DISTINCT course_name FROM seo_courses
                    WHERE course_name IS NOT NULL AND TRIM(course_name) <> ''
                      AND is_active = 1
                    ORDER BY course_name ASC";
            if ($res = mysqli_query($dbConn, $sql)) {
                while ($row = mysqli_fetch_assoc($res)) {
                    $n = trim((string) ($row['course_name'] ?? ''));
                    if ($n !== '') {
                        $names[] = $n;
                    }
                }
                mysqli_free_result($res);
            }
            if ($names !== []) {
                if (!in_array('Course Not Available', $names, true)) {
                    $names[] = 'Course Not Available';
                }
                sort($names, SORT_NATURAL | SORT_FLAG_CASE);

                return $names;
            }
        }

        if (file_exists(__DIR__ . '/seo_helpers.php')) {
            require_once __DIR__ . '/seo_helpers.php';
            if (function_exists('seo_fetch_published_courses')) {
                $rows = seo_fetch_published_courses();
                $uniq = [];
                foreach ($rows as $row) {
                    $n = trim((string) ($row['course_name'] ?? ''));
                    if ($n !== '') {
                        $uniq[$n] = true;
                    }
                }
                $out = array_keys($uniq);
                if (!in_array('Course Not Available', $out, true)) {
                    $out[] = 'Course Not Available';
                }
                sort($out, SORT_NATURAL | SORT_FLAG_CASE);

                return $out;
            }
        }

        return ['Course Not Available'];
    }
}

if (!function_exists('irme_admission_whatsapp_message')) {
    function irme_admission_whatsapp_message(
        string $course,
        string $state,
        string $city = '',
        string $studyMode = ''
    ): string {
        $course = irme_normalize_course_label($course);
        if ($course === '') {
            $course = 'your course';
        }
        $state = trim($state);
        $city = trim($city);
        $location = $state;
        if ($city !== '' && $state !== '') {
            $location = $city . ', ' . $state;
        } elseif ($city !== '') {
            $location = $city;
        } elseif ($location === '') {
            $location = 'my area';
        }

        $short = irme_study_mode_whatsapp_short($studyMode);
        if ($short === '') {
            $modePhrase = '(please specify: Online / Regular / Distance / Self-Study)';
        } else {
            $modePhrase = $short;
        }

        return 'Hi IRME, I\'m interested in ' . $course
            . '. My preferred study mode is ' . $modePhrase
            . ' and my location is ' . $location . '.';
    }
}

if (!function_exists('irme_admission_whatsapp_url')) {
    function irme_admission_whatsapp_url(
        string $course,
        string $state,
        string $city = '',
        string $studyMode = '',
        string $phoneE164 = ''
    ): string {
        if ($phoneE164 === '') {
            require_once __DIR__ . '/irme_contact.php';
            $phoneE164 = IRME_WHATSAPP_E164;
        }
        $message = irme_admission_whatsapp_message($course, $state, $city, $studyMode);

        if (function_exists('irme_whatsapp_counselling_url')) {
            return irme_whatsapp_counselling_url($message, [
                'course' => irme_normalize_course_label($course),
                'state' => trim($state),
                'city' => trim($city),
                'study_mode' => trim($studyMode),
                'source' => 'whatsapp',
                'cta' => 'admission_whatsapp',
                'form_context' => 'admission_whatsapp_cta',
                'page_url' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
                'utm_source' => (string) ($_GET['utm_source'] ?? ''),
                'utm_medium' => (string) ($_GET['utm_medium'] ?? ''),
                'utm_campaign' => (string) ($_GET['utm_campaign'] ?? ''),
                'utm_content' => (string) ($_GET['utm_content'] ?? ''),
                'utm_term' => (string) ($_GET['utm_term'] ?? ''),
            ]);
        }

        return 'https://wa.me/' . preg_replace('/\D+/', '', $phoneE164) . '?text=' . rawurlencode($message);
    }
}

if (!function_exists('render_lead_study_mode_field')) {
    /**
     * @param array{id?:string,name?:string,required?:bool,class?:string,selected?:string,invalid?:bool} $opts
     */
    function render_lead_study_mode_field(array $opts = []): void
    {
        $id = (string) ($opts['id'] ?? 'study_mode');
        $name = (string) ($opts['name'] ?? 'study_mode');
        $required = !array_key_exists('required', $opts) || (bool) $opts['required'];
        $class = (string) ($opts['class'] ?? 'form-control');
        if (!empty($opts['invalid'])) {
            $class .= ' is-invalid';
        }
        $selected = trim((string) ($opts['selected'] ?? ''));
        ?>
<div class="mb-3">
  <label for="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" class="form-label">
    Preferred Study Mode <?php if ($required) : ?><span class="text-danger">*</span><?php endif; ?>
  </label>
  <select class="<?= htmlspecialchars($class, ENT_QUOTES, 'UTF-8') ?>" id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"<?= $required ? ' required' : '' ?>>
    <option value="" disabled<?= $selected === '' ? ' selected' : '' ?>>Select study mode</option>
    <?php foreach (irme_study_modes() as $mode) : ?>
    <option value="<?= htmlspecialchars($mode, ENT_QUOTES, 'UTF-8') ?>"<?= $selected === $mode ? ' selected' : '' ?>><?= htmlspecialchars($mode, ENT_QUOTES, 'UTF-8') ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (!empty($opts['invalid'])) : ?>
  <div class="invalid-feedback d-block">Please select your preferred study mode.</div>
  <?php endif; ?>
</div>
        <?php
    }
}

if (!function_exists('render_lead_course_select')) {
    /**
     * @param list<string> $courses
     * @param array{id?:string,name?:string,required?:bool,class?:string,selected?:string,allow_custom?:bool,invalid?:bool} $opts
     */
    function render_lead_course_select(array $courses, array $opts = []): void
    {
        $id = (string) ($opts['id'] ?? 'course');
        $name = (string) ($opts['name'] ?? 'course');
        $required = !array_key_exists('required', $opts) || (bool) $opts['required'];
        $class = (string) ($opts['class'] ?? 'form-control');
        if (!empty($opts['invalid'])) {
            $class .= ' is-invalid';
        }
        $selected = trim((string) ($opts['selected'] ?? ''));
        $allowCustom = !empty($opts['allow_custom']);
        ?>
<div class="mb-3">
  <label for="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" class="form-label">
    Course <?php if ($required) : ?><span class="text-danger">*</span><?php endif; ?>
  </label>
  <select class="<?= htmlspecialchars($class, ENT_QUOTES, 'UTF-8') ?>" id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>" name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"<?= $required ? ' required' : '' ?>>
    <option value="" disabled<?= $selected === '' ? ' selected' : '' ?>>Select course</option>
    <?php foreach ($courses as $courseName) :
        $courseName = trim((string) $courseName);
        if ($courseName === '') {
            continue;
        }
        ?>
    <option value="<?= htmlspecialchars($courseName, ENT_QUOTES, 'UTF-8') ?>"<?= $selected === $courseName ? ' selected' : '' ?>><?= htmlspecialchars($courseName, ENT_QUOTES, 'UTF-8') ?></option>
    <?php endforeach; ?>
    <?php if ($allowCustom) : ?>
    <option value="__other__"<?= $selected !== '' && !in_array($selected, $courses, true) ? ' selected' : '' ?>>Other (type below)</option>
    <?php endif; ?>
  </select>
  <?php if (!empty($opts['invalid'])) : ?>
  <div class="invalid-feedback d-block">Please select a course.</div>
  <?php endif; ?>
</div>
        <?php
    }
}
