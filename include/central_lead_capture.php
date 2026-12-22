<?php
/**
 * Central Lead Capture (Phase 3A/3B)
 * ----------------------------------
 * Single, additive entry point that records an inquiry from ANY connected
 * form source into the approved unified CRM table `seo_leads`.
 *
 * Design rules honoured:
 *   - Reuses proven validation/normalisation helpers from include/lead_capture.php
 *     (does NOT modify or break that file or the existing SEO flow).
 *   - Prepared statements only; prepare/bind/execute results are all checked.
 *   - Never exposes SQL errors to the visitor; logs only a short error code
 *     plus the file location. Never logs names, mobiles, emails, payloads.
 *   - Additive only: the existing SEO insert path (lead_capture_insert) is
 *     untouched; new columns are nullable/defaulted.
 *   - Does NOT run any ALTER TABLE / schema installer. If the Phase-3 columns
 *     are not yet present, it transparently inserts only the columns that
 *     exist, so it can never fatal a live form.
 *   - Controlled by the CENTRAL_LEAD_CAPTURE_ENABLED feature flag (default off).
 *
 * Return shape (always this structure):
 *   [
 *     'success'            => bool,
 *     'lead_id'            => int|null,
 *     'reference_no'       => string|null,
 *     'possible_duplicate' => bool,
 *     'error_code'         => string|null,
 *   ]
 */

declare(strict_types=1);

require_once __DIR__ . '/central_lead_config.php';
// lead_capture.php only DEFINES helpers at include time (no side effects),
// so we can safely reuse its validation/normalisation primitives.
require_once __DIR__ . '/lead_capture.php';

if (!function_exists('central_lead_safe_log')) {
    /**
     * Logs ONLY a short error code + location. No PII, no payloads, no SQL text.
     */
    function central_lead_safe_log(string $errorCode, string $where): void
    {
        $logFile = __DIR__ . '/../tmp/central_lead_capture.log';
        $dir = dirname($logFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $line = '[' . date('Y-m-d H:i:s') . '] code=' . preg_replace('/[^a-z0-9_\-]/i', '', $errorCode)
            . ' at=' . preg_replace('/[^a-z0-9_\-\.\/]/i', '', $where) . PHP_EOL;
        @file_put_contents($logFile, $line, FILE_APPEND);
    }
}

if (!function_exists('central_lead_local_diagnostic_log')) {
    function central_lead_local_diagnostic_log(
        string $handler,
        bool $attempted,
        bool $flagEnabled,
        bool $success,
        string $errorCode = '',
        ?int $leadId = null
    ): void {
        if (!function_exists('central_lead_is_local_runtime') || !central_lead_is_local_runtime()) {
            return;
        }

        $logFile = __DIR__ . '/../deployment/logs/central_lead_local_test.log';
        $dir = dirname($logFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $safeHandler = preg_replace('/[^a-z0-9_\-]/i', '', $handler);
        $safeCode = preg_replace('/[^a-z0-9_\-]/i', '', $errorCode);
        $line = '[' . date('Y-m-d H:i:s') . ']'
            . ' handler=' . ($safeHandler !== '' ? $safeHandler : 'unknown')
            . ' attempted=' . ($attempted ? 'yes' : 'no')
            . ' flag=' . ($flagEnabled ? 'enabled' : 'disabled')
            . ' success=' . ($success ? 'yes' : 'no')
            . ' error_code=' . ($safeCode !== '' ? $safeCode : 'none')
            . ' lead_id=' . ($leadId !== null ? (string) $leadId : 'none')
            . PHP_EOL;
        @file_put_contents($logFile, $line, FILE_APPEND);
    }
}

if (!function_exists('central_lead_column_exists')) {
    /**
     * Read-only column check (SHOW COLUMNS). Cached per request per column.
     * Works without mysqlnd. Never throws.
     */
    function central_lead_column_exists(mysqli $conn, string $column): bool
    {
        static $cache = [];
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
            return false;
        }
        if (array_key_exists($column, $cache)) {
            return $cache[$column];
        }
        $esc = mysqli_real_escape_string($conn, $column);
        $r = @mysqli_query($conn, "SHOW COLUMNS FROM seo_leads WHERE Field = '{$esc}'");
        $exists = $r && mysqli_num_rows($r) > 0;
        $cache[$column] = $exists;

        return $exists;
    }
}

if (!function_exists('central_lead_generate_reference')) {
    function central_lead_generate_reference(int $id): string
    {
        $prefix = defined('CENTRAL_LEAD_REFERENCE_PREFIX') ? (string) CENTRAL_LEAD_REFERENCE_PREFIX : 'IRME';

        return $prefix . '-' . date('Ymd') . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('central_lead_valid_mobile')) {
    /**
     * Slightly more permissive than the strict SEO validator: any 10-digit
     * numeric string. Avoids silently dropping otherwise-usable leads, while
     * still giving clean values for duplicate matching.
     */
    function central_lead_valid_mobile(string $digits): bool
    {
        return strlen($digits) === 10 && ctype_digit($digits);
    }
}

if (!function_exists('central_lead_find_recent_duplicate')) {
    /**
     * Looks for a recent matching mobile within the duplicate window and
     * reports WHY it looks like a duplicate (which of course/state/city/source
     * also matched). Does NOT block; the caller still stores the new record.
     *
     * @return array{id:int, reason:string}|null
     */
    function central_lead_find_recent_duplicate(
        mysqli $conn,
        string $mobile,
        string $course,
        string $state,
        string $city,
        string $source
    ): ?array {
        $hours = (int) (defined('CENTRAL_LEAD_DUPLICATE_HOURS') ? CENTRAL_LEAD_DUPLICATE_HOURS : 24);
        if ($hours < 1) {
            $hours = 24;
        }
        $sql = 'SELECT id, course, state, IFNULL(city, \'\') AS city, source
                FROM seo_leads
                WHERE mobile = ?
                  AND created_at >= DATE_SUB(NOW(), INTERVAL ' . $hours . ' HOUR)
                ORDER BY id DESC LIMIT 1';
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            return null;
        }
        if (!mysqli_stmt_bind_param($stmt, 's', $mobile)) {
            mysqli_stmt_close($stmt);
            return null;
        }
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            return null;
        }
        $rid = null;
        $rCourse = null;
        $rState = null;
        $rCity = null;
        $rSource = null;
        mysqli_stmt_bind_result($stmt, $rid, $rCourse, $rState, $rCity, $rSource);
        $found = mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if (!$found || (int) $rid < 1) {
            return null;
        }

        $matched = ['same mobile in ' . $hours . 'h'];
        if ($course !== '' && (string) $rCourse === $course) {
            $matched[] = 'same course';
        }
        if ($state !== '' && (string) $rState === $state) {
            $matched[] = 'same state';
        }
        if ($city !== '' && (string) $rCity === $city) {
            $matched[] = 'same city';
        }
        if ($source !== '' && (string) $rSource === $source) {
            $matched[] = 'same source';
        }

        return ['id' => (int) $rid, 'reason' => implode(', ', $matched)];
    }
}

if (!function_exists('central_lead_find_exact_repeat')) {
    /**
     * Exact browser refresh / double-submit guard. A genuine later inquiry is
     * still stored by the caller and flagged through normal duplicate logic.
     *
     * @return array{id:int, reference_no:?string}|null
     */
    function central_lead_find_exact_repeat(
        mysqli $conn,
        string $mobile,
        string $source,
        string $formContext,
        string $course
    ): ?array {
        $hasFormContext = central_lead_column_exists($conn, 'form_context');
        $hasReference = central_lead_column_exists($conn, 'reference_no');
        $selectRef = $hasReference ? 'reference_no' : 'NULL AS reference_no';
        $sql = 'SELECT id, ' . $selectRef . '
                FROM seo_leads
                WHERE mobile = ?
                  AND source = ?
                  AND course = ?
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)';
        $types = 'sss';
        $params = [$mobile, $source, $course];
        if ($hasFormContext) {
            $sql .= ' AND IFNULL(form_context, \'\') = ?';
            $types .= 's';
            $params[] = $formContext;
        }
        $sql .= ' ORDER BY id DESC LIMIT 1';

        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            return null;
        }
        $bindArgs = [$types];
        foreach ($params as $k => $v) {
            $bindArgs[] = &$params[$k];
        }
        if (!call_user_func_array([$stmt, 'bind_param'], $bindArgs) || !mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            return null;
        }
        $id = null;
        $referenceNo = null;
        mysqli_stmt_bind_result($stmt, $id, $referenceNo);
        $found = mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if (!$found || (int) $id < 1) {
            return null;
        }

        return ['id' => (int) $id, 'reference_no' => $referenceNo !== null ? (string) $referenceNo : null];
    }
}

if (!function_exists('central_lead_capture')) {
    /**
     * @param array<string,mixed> $payload
     * @return array{success:bool, lead_id:int|null, reference_no:string|null, possible_duplicate:bool, error_code:string|null}
     */
    function central_lead_capture(mysqli $conn, array $payload): array
    {
        $handler = trim((string) ($payload['_handler'] ?? $payload['handler'] ?? $payload['source'] ?? 'unknown'));
        $flagEnabled = central_lead_capture_enabled((string) ($payload['source'] ?? ''));
        $fail = function (string $code) use ($handler, $flagEnabled): array {
            central_lead_local_diagnostic_log($handler, true, $flagEnabled, false, $code, null);

            return [
                'success' => false,
                'lead_id' => null,
                'reference_no' => null,
                'possible_duplicate' => false,
                'error_code' => $code,
            ];
        };

        if (!$flagEnabled) {
            return $fail('disabled');
        }
        if (!($conn instanceof mysqli)) {
            central_lead_safe_log('no_db', 'include/central_lead_capture.php');
            return $fail('no_db');
        }

        $spamText = implode(' ', [
            (string) ($payload['name'] ?? ''),
            (string) ($payload['email'] ?? ''),
            (string) ($payload['inquiry_message'] ?? ''),
        ]);
        if (preg_match('/[\x{0400}-\x{04FF}]/u', $spamText)
            || preg_match('/share\.google|t\.me\/|telegra\.ph/i', $spamText)
            || preg_match('/https?:\/\/|www\./i', (string) ($payload['name'] ?? ''))
        ) {
            return $fail('spam');
        }

        // --- Normalise (reuse proven helpers where available) ---
        $trunc = static function (string $s, int $n): string {
            return function_exists('lead_capture_trunc') ? lead_capture_trunc($s, $n) : substr(trim($s), 0, $n);
        };

        $name   = $trunc((string) ($payload['name'] ?? ''), 255);
        $mobile = preg_replace('/\D+/', '', (string) ($payload['mobile'] ?? ''));
        // Remove an Indian country/trunk prefix only when ten digits follow.
        $mobile = preg_replace('/^(?:0091|91|0)(?=\d{10}$)/', '', $mobile);
        $email  = $trunc((string) ($payload['email'] ?? ''), 190);
        $source = $trunc((string) ($payload['source'] ?? 'website'), 100);
        $course = $trunc((string) ($payload['course'] ?? ''), 255);
        $state  = $trunc((string) ($payload['state'] ?? ''), 100);
        $cityRaw = (string) ($payload['city'] ?? '');
        $city   = $trunc(function_exists('lead_capture_normalize_city') ? lead_capture_normalize_city($cityRaw) : trim($cityRaw), 100);
        $district = $trunc((string) ($payload['district'] ?? ''), 100);
        $pin    = $trunc((string) ($payload['pin_code'] ?? ''), 10);
        $qual   = $trunc((string) ($payload['qualification'] ?? ''), 150);
        $msg    = (string) ($payload['inquiry_message'] ?? '');
        if (strlen($msg) > 65535) {
            $msg = substr($msg, 0, 65535);
        }
        $notes = (string) ($payload['notes'] ?? '');
        if (strlen($notes) > 65535) {
            $notes = substr($notes, 0, 65535);
        }
        $studyMode = $trunc((string) ($payload['study_mode'] ?? ''), 100);
        $leadBucket = $trunc((string) ($payload['lead_bucket'] ?? 'internal'), 64);
        $pageUrl = $trunc((string) ($payload['page_url'] ?? ''), 2000);
        $referrer = $trunc((string) ($payload['referrer_url'] ?? ''), 2000);
        $utmSource = $trunc((string) ($payload['utm_source'] ?? ''), 100);
        $utmMedium = $trunc((string) ($payload['utm_medium'] ?? ''), 100);
        $utmCampaign = $trunc((string) ($payload['utm_campaign'] ?? ''), 150);
        $utmContent = $trunc((string) ($payload['utm_content'] ?? ''), 150);
        $utmTerm = $trunc((string) ($payload['utm_term'] ?? ''), 150);
        $formContext = $trunc((string) ($payload['form_context'] ?? $handler), 100);
        $ctaLocation = $trunc((string) ($payload['cta_location'] ?? $payload['cta'] ?? ''), 100);
        $priority = $trunc((string) ($payload['priority'] ?? 'normal'), 20);
        $whatsappStatus = $trunc((string) ($payload['whatsapp_status'] ?? 'none'), 30);
        $consent = !empty($payload['consent']) ? '1' : '0';
        $relatedModule = $trunc((string) ($payload['related_module'] ?? ''), 50);
        $relatedRecordId = $trunc((string) ($payload['related_record_id'] ?? ''), 100);
        $leadTemperature = $trunc((string) ($payload['lead_temperature'] ?? ''), 20);
        $closureReason = $trunc((string) ($payload['closure_reason'] ?? ''), 255);
        $partnerInstituteId = $trunc((string) ($payload['partner_institute_id'] ?? ''), 100);
        $admissionStatus = $trunc((string) ($payload['admission_status'] ?? ''), 50);
        $ip = substr(trim((string) ($payload['ip_address'] ?? ($_SERVER['REMOTE_ADDR'] ?? ''))), 0, 45);
        $ua = substr((string) ($payload['user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 65535);
        $isManual = !empty($payload['is_manual']);

        if ($source === '') {
            $source = 'website';
        }
        if ($priority === '') {
            $priority = 'normal';
        }

        // --- Validate (do not block the form; just skip capture if unusable) ---
        if ($name === '') {
            return $fail('invalid_name');
        }
        if (!central_lead_valid_mobile($mobile)) {
            return $fail('invalid_mobile');
        }

        $repeat = central_lead_find_exact_repeat($conn, $mobile, $source, $formContext, $course);
        if ($repeat !== null) {
            central_lead_local_diagnostic_log($handler, true, $flagEnabled, true, 'idempotent_repeat', (int) $repeat['id']);

            return [
                'success' => true,
                'lead_id' => (int) $repeat['id'],
                'reference_no' => $repeat['reference_no'],
                'possible_duplicate' => false,
                'error_code' => null,
            ];
        }

        // --- Duplicate detection (flag, never discard) ---
        $dup = central_lead_find_recent_duplicate($conn, $mobile, $course, $state, $city, $source);
        $possibleDuplicate = $dup !== null;

        // --- Build the insert column map, filtered by actual table columns ---
        // Base columns are part of the original seo_leads schema and always exist.
        $data = [
            'name' => $name,
            'mobile' => $mobile,
            'source' => $source,
            'course' => $course,
            'state' => $state,
            'city' => $city,
            'page_url' => $pageUrl,
        ];
        // study_mode / lead_bucket / ip_address / user_agent exist in current schema,
        // but guard anyway for older copies.
        $optional = [
            'study_mode' => $studyMode,
            'lead_bucket' => $leadBucket,
            'ip_address' => $ip,
            'user_agent' => $ua,
            // Phase-3 additive columns:
            'email' => $email,
            'district' => $district,
            'pin_code' => $pin,
            'qualification' => $qual,
            'notes' => $notes,
            'inquiry_message' => $msg,
            'priority' => $priority,
            'whatsapp_status' => $whatsappStatus,
            'consent' => $consent,
            'referrer_url' => $referrer,
            'utm_source' => $utmSource,
            'utm_medium' => $utmMedium,
            'utm_campaign' => $utmCampaign,
            'utm_content' => $utmContent,
            'utm_term' => $utmTerm,
            'form_context' => $formContext,
            'cta_location' => $ctaLocation,
            'related_module' => $relatedModule,
            'related_record_id' => $relatedRecordId,
            'lead_temperature' => $leadTemperature,
            'closure_reason' => $closureReason,
            'partner_institute_id' => $partnerInstituteId,
            'admission_status' => $admissionStatus,
        ];
        foreach ($optional as $col => $val) {
            if (central_lead_column_exists($conn, $col)) {
                $data[$col] = (string) $val;
            }
        }
        if ($possibleDuplicate) {
            if (central_lead_column_exists($conn, 'is_possible_duplicate')) {
                $data['is_possible_duplicate'] = '1';
            }
            if (central_lead_column_exists($conn, 'duplicate_of_lead_id')) {
                $data['duplicate_of_lead_id'] = (string) $dup['id'];
            }
            if (central_lead_column_exists($conn, 'duplicate_reason')) {
                $data['duplicate_reason'] = substr(($isManual ? 'manual: ' : '') . $dup['reason'], 0, 255);
            }
        }

        // --- Prepared INSERT (dynamic columns, all values bound as strings) ---
        $cols = array_keys($data);
        $colSql = '`' . implode('`,`', $cols) . '`';
        $placeholders = implode(',', array_fill(0, count($cols), '?'));
        $sql = 'INSERT INTO seo_leads (' . $colSql . ') VALUES (' . $placeholders . ')';

        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            central_lead_safe_log('prepare_failed', 'include/central_lead_capture.php');
            return $fail('prepare_failed');
        }

        $types = str_repeat('s', count($cols));
        $values = array_values($data);
        // Reference-preserving bind. Do NOT use array_merge() here: it copies
        // values and drops the references that mysqli_stmt_bind_param() requires
        // (PHP 7+ would then emit "expected to be a reference" and binding fails).
        // Build [types, &v0, &v1, ...] and call via the object method form.
        $bindArgs = [];
        $bindArgs[] = $types;
        foreach ($values as $k => $v) {
            $bindArgs[] = &$values[$k];
        }
        if (!call_user_func_array([$stmt, 'bind_param'], $bindArgs)) {
            mysqli_stmt_close($stmt);
            central_lead_safe_log('bind_failed', 'include/central_lead_capture.php');
            return $fail('bind_failed');
        }
        if (!mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            central_lead_safe_log('execute_failed', 'include/central_lead_capture.php');
            return $fail('execute_failed');
        }
        $newId = (int) mysqli_stmt_insert_id($stmt);
        mysqli_stmt_close($stmt);

        if ($newId < 1) {
            central_lead_safe_log('no_insert_id', 'include/central_lead_capture.php');
            return $fail('no_insert_id');
        }

        // --- Reference number (after insert), if the column exists ---
        $referenceNo = null;
        if (central_lead_column_exists($conn, 'reference_no')) {
            $referenceNo = central_lead_generate_reference($newId);
            $u = mysqli_prepare($conn, 'UPDATE seo_leads SET reference_no = ? WHERE id = ? LIMIT 1');
            if ($u) {
                if (mysqli_stmt_bind_param($u, 'si', $referenceNo, $newId) && mysqli_stmt_execute($u)) {
                    // ok
                } else {
                    central_lead_safe_log('reference_update_failed', 'include/central_lead_capture.php');
                    $referenceNo = null;
                }
                mysqli_stmt_close($u);
            }
        }

        central_lead_local_diagnostic_log($handler, true, $flagEnabled, true, '', $newId);

        return [
            'success' => true,
            'lead_id' => $newId,
            'reference_no' => $referenceNo,
            'possible_duplicate' => $possibleDuplicate,
            'error_code' => null,
        ];
    }
}
