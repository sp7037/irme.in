<?php
/**
 * SEO lead capture: name + mobile + context → DB (seo_leads) + email backup.
 * Used by /lead-capture.php (POST only).
 */

declare(strict_types=1);

require_once __DIR__ . '/lead_study_mode.php';

/** Set to true for tmp/seo_lead_debug.log + DB summary in admin email; set false in production after diagnosis. */
if (!defined('LEAD_CAPTURE_DEBUG')) {
    define('LEAD_CAPTURE_DEBUG', false);
}
/** Hours for duplicate detection (same mobile + course + state + city). */
if (!defined('LEAD_CAPTURE_DUPLICATE_HOURS')) {
    define('LEAD_CAPTURE_DUPLICATE_HOURS', 24);
}
/** Minimum seconds between form render and submit (anti-bot). */
if (!defined('LEAD_CAPTURE_MIN_FORM_SECONDS')) {
    define('LEAD_CAPTURE_MIN_FORM_SECONDS', 3);
}
/** Append duplicate attempts to tmp/seo_lead_duplicate.log (no PII beyond mobile). */
if (!defined('LEAD_CAPTURE_LOG_DUPLICATES')) {
    define('LEAD_CAPTURE_LOG_DUPLICATES', true);
}

if (!function_exists('lead_capture_debug_log')) {
    function lead_capture_debug_log(string $label, $data = null): void
    {
        if (!LEAD_CAPTURE_DEBUG) {
            return;
        }
        $logFile = __DIR__ . '/../tmp/seo_lead_debug.log';
        $dir = dirname($logFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $label;
        if ($data !== null) {
            if (is_array($data) || is_object($data)) {
                $line .= ' :: ' . print_r($data, true);
            } else {
                $line .= ' :: ' . (string) $data;
            }
        }
        $line .= PHP_EOL;
        @file_put_contents($logFile, $line, FILE_APPEND);
    }
}

if (!function_exists('lead_capture_trunc')) {
    function lead_capture_trunc(string $s, int $max): string
    {
        $s = trim($s);
        if (strlen($s) <= $max) {
            return $s;
        }

        return substr($s, 0, $max);
    }
}

if (!function_exists('lead_capture_normalize_city')) {
    function lead_capture_normalize_city(string $city): string
    {
        return trim($city);
    }
}

if (!function_exists('lead_capture_valid_indian_mobile')) {
    function lead_capture_valid_indian_mobile(string $digits10): bool
    {
        return strlen($digits10) === 10 && preg_match('/^[6-9]\d{9}$/', $digits10) === 1;
    }
}

if (!function_exists('lead_capture_log_duplicate_attempt')) {
    function lead_capture_log_duplicate_attempt(string $mobile, string $course, string $state, string $city): void
    {
        if (!LEAD_CAPTURE_LOG_DUPLICATES) {
            return;
        }
        $logFile = __DIR__ . '/../tmp/seo_lead_duplicate.log';
        $dir = dirname($logFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $line = '[' . date('Y-m-d H:i:s') . '] duplicate_24h'
            . ' | mobile=' . $mobile
            . ' | course=' . str_replace(["\r", "\n"], ' ', $course)
            . ' | state=' . str_replace(["\r", "\n"], ' ', $state)
            . ' | city=' . str_replace(["\r", "\n"], ' ', $city)
            . PHP_EOL;
        @file_put_contents($logFile, $line, FILE_APPEND);
    }
}

if (!function_exists('lead_capture_recent_duplicate_exists')) {
    function lead_capture_recent_duplicate_exists(mysqli $conn, string $mobile, string $course, string $state, string $city): bool
    {
        $hours = (int) LEAD_CAPTURE_DUPLICATE_HOURS;
        if ($hours < 1) {
            $hours = 24;
        }
        $sql = 'SELECT id FROM seo_leads WHERE mobile = ? AND course = ? AND state = ?'
            . ' AND IFNULL(city, \'\') = ?'
            . ' AND created_at >= DATE_SUB(NOW(), INTERVAL ' . $hours . ' HOUR) LIMIT 1';
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, 'ssss', $mobile, $course, $state, $city);
        mysqli_stmt_execute($stmt);
        $dupId = null;
        mysqli_stmt_bind_result($stmt, $dupId);
        $exists = mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        return (bool) $exists;
    }
}

if (!function_exists('lead_capture_safe_redirect')) {
    function lead_capture_safe_redirect(): string
    {
        require_once __DIR__ . '/seo_helpers.php';
        $bp = seo_base_path();
        $base = rtrim($bp, '/') . '/';
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if ($ref === '' || $host === '') {
            return $base;
        }
        $p = parse_url($ref);
        $refHost = strtolower((string) ($p['host'] ?? ''));
        $expected = strtolower($host);
        if ($refHost !== $expected) {
            return $base;
        }

        return $ref;
    }
}

if (!function_exists('lead_capture_ensure_table')) {
    function lead_capture_ensure_table(mysqli $conn): void
    {
        require_once __DIR__ . '/seo_leads_schema.php';
        seo_leads_install_or_upgrade($conn);
    }
}

if (!function_exists('lead_capture_insert')) {
    /**
     * @param array{name:string,mobile:string,source:string,course:string,state:string,city:string,page_url:string,study_mode?:string,lead_bucket?:string,ip_address?:string,user_agent?:string} $row
     */
    function lead_capture_insert(mysqli $conn, array $row): bool
    {
        lead_capture_ensure_table($conn);
        require_once __DIR__ . '/seo_leads_schema.php';
        // mysqli_stmt_bind_param requires variables (not array offsets) for reference binding on many PHP builds.
        $name = (string) $row['name'];
        $mobile = (string) $row['mobile'];
        $source = (string) $row['source'];
        $course = (string) $row['course'];
        $state = (string) $row['state'];
        $city = (string) $row['city'];
        $page_url = (string) $row['page_url'];
        $studyMode = lead_capture_trunc((string) ($row['study_mode'] ?? ''), 100);
        $leadBucket = lead_capture_trunc((string) ($row['lead_bucket'] ?? irme_lead_bucket_internal()), 64);
        $ip = isset($row['ip_address']) ? substr(trim((string) $row['ip_address']), 0, 45) : '';
        $ua = isset($row['user_agent']) ? substr((string) $row['user_agent'], 0, 65535) : '';

        $hasExtended = seo_leads_column_exists($conn, 'ip_address')
            && seo_leads_column_exists($conn, 'user_agent')
            && seo_leads_column_exists($conn, 'study_mode')
            && seo_leads_column_exists($conn, 'lead_bucket');

        if ($hasExtended) {
            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO seo_leads (name, mobile, source, course, state, city, page_url, ip_address, user_agent, study_mode, lead_bucket) VALUES (?,?,?,?,?,?,?,?,?,?,?)'
            );
            if (!$stmt) {
                lead_capture_debug_log('insert_prepare_failed', mysqli_error($conn));

                return false;
            }
            mysqli_stmt_bind_param($stmt, 'sssssssssss', $name, $mobile, $source, $course, $state, $city, $page_url, $ip, $ua, $studyMode, $leadBucket);
        } elseif (seo_leads_column_exists($conn, 'ip_address') && seo_leads_column_exists($conn, 'user_agent')) {
            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO seo_leads (name, mobile, source, course, state, city, page_url, ip_address, user_agent) VALUES (?,?,?,?,?,?,?,?,?)'
            );
            if (!$stmt) {
                lead_capture_debug_log('insert_prepare_failed', mysqli_error($conn));

                return false;
            }
            mysqli_stmt_bind_param($stmt, 'sssssssss', $name, $mobile, $source, $course, $state, $city, $page_url, $ip, $ua);
        } else {
            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO seo_leads (name, mobile, source, course, state, city, page_url) VALUES (?,?,?,?,?,?,?)'
            );
            if (!$stmt) {
                lead_capture_debug_log('insert_prepare_failed', mysqli_error($conn));

                return false;
            }
            mysqli_stmt_bind_param($stmt, 'sssssss', $name, $mobile, $source, $course, $state, $city, $page_url);
        }
        $ok = mysqli_stmt_execute($stmt);
        if (!$ok) {
            lead_capture_debug_log('insert_execute_failed', mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);

        return $ok;
    }
}

if (!function_exists('lead_capture_handle_post')) {
    function lead_capture_handle_post(): void
    {
        lead_capture_debug_log('handler_entry', ['method' => $_SERVER['REQUEST_METHOD'] ?? '']);

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || empty($_POST['lead_capture'])) {
            header('Location: ' . lead_capture_safe_redirect(), true, 302);
            exit;
        }

        lead_capture_debug_log('post_keys', array_keys($_POST));

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $token = (string) ($_POST['csrf_token'] ?? '');
        $sess = (string) ($_SESSION['lead_csrf_token'] ?? '');
        $csrfOk = $sess !== '' && hash_equals($sess, $token);
        lead_capture_debug_log('csrf', $csrfOk ? 'passed' : 'failed');
        if (!$csrfOk) {
            $_SESSION['lead_capture_flash'] = ['type' => 'error', 'msg' => 'Security check failed. Please try again.'];
            header('Location: ' . lead_capture_safe_redirect(), true, 302);
            exit;
        }

        $honeypot = trim((string) ($_POST['website'] ?? ''));
        if ($honeypot !== '') {
            $_SESSION['lead_capture_flash'] = [
                'type' => 'error',
                'msg' => 'Unable to submit right now. Please refresh the page and try again.',
            ];
            header('Location: ' . lead_capture_safe_redirect(), true, 302);
            exit;
        }

        $genAt = (int) ($_POST['generated_at'] ?? 0);
        $nowTs = time();
        if ($genAt > 0) {
            $elapsed = $nowTs - $genAt;
            if ($elapsed < (int) LEAD_CAPTURE_MIN_FORM_SECONDS || $genAt > $nowTs + 120) {
                $_SESSION['lead_capture_flash'] = [
                    'type' => 'error',
                    'msg' => 'Unable to submit right now. Please refresh the page and try again.',
                ];
                header('Location: ' . lead_capture_safe_redirect(), true, 302);
                exit;
            }
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $mobile = preg_replace('/\D+/', '', (string) ($_POST['mobile'] ?? ''));
        $source = lead_capture_trunc(trim((string) ($_POST['source'] ?? 'seo_page')), 100);
        $course = lead_capture_trunc(trim((string) ($_POST['course_name'] ?? '')), 255);
        $state = lead_capture_trunc(trim((string) ($_POST['state_name'] ?? '')), 100);
        $cityRaw = lead_capture_trunc(trim((string) ($_POST['city_name'] ?? '')), 100);
        $city = lead_capture_normalize_city($cityRaw);
        $pageUrl = lead_capture_trunc((string) ($_POST['page_url'] ?? ''), 2000);
        $studyMode = trim((string) ($_POST['study_mode'] ?? ''));
        $formContext = lead_capture_trunc(trim((string) ($_POST['form_context'] ?? 'seo_inline_callback')), 100);
        $ctaLocation = lead_capture_trunc(trim((string) ($_POST['cta'] ?? 'seo_callback_form')), 100);

        if ($source === '') {
            $source = 'seo_page';
        }

        if (!irme_study_mode_is_valid($studyMode)) {
            $_SESSION['lead_capture_flash'] = [
                'type' => 'error',
                'msg' => 'Please select your preferred study mode.',
            ];
            header('Location: ' . lead_capture_safe_redirect(), true, 302);
            exit;
        }

        $leadBucket = irme_resolve_lead_bucket($course, $studyMode);
        $isReferral = $leadBucket === irme_lead_bucket_campus_referral();
        $preserveSeoSource = $formContext === 'mbbs_abroad_state_page' && strcasecmp($course, 'MBBS Abroad') === 0;
        if ($isReferral && !$preserveSeoSource) {
            $source = 'campus_partner_referral';
        }

        if ($name === '' || strlen($name) > 120) {
            $_SESSION['lead_capture_flash'] = ['type' => 'error', 'msg' => 'Please enter a valid name.'];
            header('Location: ' . lead_capture_safe_redirect(), true, 302);
            exit;
        }

        if (!lead_capture_valid_indian_mobile($mobile)) {
            $_SESSION['lead_capture_flash'] = [
                'type' => 'error',
                'msg' => 'Please enter a valid 10-digit Indian mobile number (starting with 6, 7, 8, or 9).',
            ];
            header('Location: ' . lead_capture_safe_redirect(), true, 302);
            exit;
        }

        $name = lead_capture_trunc($name, 255);

        require_once __DIR__ . '/config.php';
        // CRITICAL: config.php is included inside this function, so $conn is local here.
        // Do NOT use `global $conn` — it would replace the real connection with an unset global (null).
        $dbConn = isset($conn) && $conn instanceof mysqli ? $conn : null;
        if ($dbConn === null && isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof mysqli) {
            $dbConn = $GLOBALS['conn'];
        }

        require_once __DIR__ . '/seo_leads_schema.php';

        $ipAddr = substr(trim((string) ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 45);
        $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 65535);

        $dbDebug = [
            'connection_ok' => false,
            'db_name' => '',
            'host_info' => '',
            'connect_errno' => null,
            'table_found' => false,
            'columns_sample' => '',
            'insert_ok' => false,
            'sql_error' => '',
        ];

        if ($dbConn instanceof mysqli) {
            $dbDebug['connection_ok'] = true;
            $dbDebug['host_info'] = mysqli_get_host_info($dbConn);
            $dbDebug['connect_errno'] = mysqli_connect_errno();
            $rn = mysqli_query($dbConn, 'SELECT DATABASE() AS d');
            if ($rn && $rrow = mysqli_fetch_assoc($rn)) {
                $dbDebug['db_name'] = (string) ($rrow['d'] ?? '');
            }
            lead_capture_debug_log('db_connected', $dbDebug);

            lead_capture_ensure_table($dbConn);

            $tbl = mysqli_query($dbConn, "SHOW TABLES LIKE 'seo_leads'");
            $dbDebug['table_found'] = $tbl && mysqli_num_rows($tbl) > 0;
            lead_capture_debug_log('show_tables_seo_leads', $dbDebug['table_found'] ? 'yes' : 'no');

            if ($dbDebug['table_found']) {
                $cols = mysqli_query($dbConn, 'SHOW COLUMNS FROM seo_leads');
                $colNames = [];
                if ($cols) {
                    while ($c = mysqli_fetch_assoc($cols)) {
                        $colNames[] = (string) ($c['Field'] ?? '');
                    }
                }
                $dbDebug['columns_sample'] = implode(', ', array_slice($colNames, 0, 25));
                lead_capture_debug_log('show_columns', $dbDebug['columns_sample']);
            }

            lead_capture_debug_log('insert_payload', compact('name', 'mobile', 'source', 'course', 'state', 'city', 'pageUrl'));

            require_once __DIR__ . '/central_lead_capture.php';
            $capture = central_lead_capture($dbConn, [
                '_handler' => 'seo_lead_capture',
                'name' => $name,
                'mobile' => $mobile,
                'source' => $source,
                'course' => $course,
                'state' => $state,
                'city' => $city,
                'page_url' => $pageUrl,
                'referrer_url' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
                'study_mode' => $studyMode,
                'lead_bucket' => $leadBucket,
                'ip_address' => $ipAddr,
                'user_agent' => $userAgent,
                'inquiry_message' => 'SEO inline callback form',
                'form_context' => $formContext,
                'cta_location' => $ctaLocation,
                'utm_source' => (string) ($_POST['utm_source'] ?? $_GET['utm_source'] ?? ''),
                'utm_medium' => (string) ($_POST['utm_medium'] ?? $_GET['utm_medium'] ?? ''),
                'utm_campaign' => (string) ($_POST['utm_campaign'] ?? $_GET['utm_campaign'] ?? ''),
                'utm_content' => (string) ($_POST['utm_content'] ?? $_GET['utm_content'] ?? ''),
                'utm_term' => (string) ($_POST['utm_term'] ?? $_GET['utm_term'] ?? ''),
                'consent' => true,
            ]);
            $dbOk = !empty($capture['success']);
            if (!$dbOk && (string) ($capture['error_code'] ?? '') === 'disabled') {
                $dbOk = lead_capture_insert($dbConn, [
                    'name' => $name,
                    'mobile' => $mobile,
                    'source' => $source,
                    'course' => $course,
                    'state' => $state,
                    'city' => $city,
                    'page_url' => $pageUrl,
                    'study_mode' => $studyMode,
                    'lead_bucket' => $leadBucket,
                    'ip_address' => $ipAddr,
                    'user_agent' => $userAgent,
                ]);
            }
            $dbDebug['insert_ok'] = $dbOk;
            if (!$dbOk) {
                $dbDebug['sql_error'] = mysqli_error($dbConn);
                lead_capture_debug_log('insert_failed', $dbDebug['sql_error']);
                @error_log('lead_capture_insert failed: ' . mysqli_error($dbConn));
            }
        } else {
            $dbDebug['sql_error'] = 'mysqli connection missing after include/config.php (local $conn and $GLOBALS[conn] both unavailable)';
            lead_capture_debug_log('db_conn_missing', $dbDebug['sql_error']);
        }

        $dbOk = $dbDebug['insert_ok'];

        require_once __DIR__ . '/../PHPMailer/src/Exception.php';
        require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
        require_once __DIR__ . '/../PHPMailer/src/SMTP.php';

        $SMTP_HOST = 'smtp.gmail.com';
        $SMTP_USER = 'srworld.dev2024@gmail.com';
        $SMTP_PASS = 'xfvq pprb kqgm ackq';
        $SMTP_PORT = 587;
        $ADMIN_TO = ['s7037444888@gmail.com'];

        $mailOk = false;
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = $SMTP_USER;
            $mail->Password = $SMTP_PASS;
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $SMTP_PORT;
            $mail->setFrom($SMTP_USER, 'IRME SEO Lead');
            foreach ($ADMIN_TO as $addr) {
                $mail->addAddress($addr);
            }
            $mail->isHTML(true);
            if ($isReferral) {
                $stateLabel = $state !== '' ? $state : 'India';
                $mail->Subject = 'REFERRAL LEAD: ' . $course . ' - ' . $stateLabel;
            } else {
                $mail->Subject = 'SEO lead — callback request';
            }
            $dbSummaryHtml = '';
            if (LEAD_CAPTURE_DEBUG) {
                $dbSummaryHtml = '<p><b>DB Debug Summary (temporary):</b><br>'
                    . 'connection_ok: ' . ($dbDebug['connection_ok'] ? 'yes' : 'no') . '<br>'
                    . 'db_name: ' . htmlspecialchars($dbDebug['db_name'], ENT_QUOTES, 'UTF-8') . '<br>'
                    . 'table_found: ' . ($dbDebug['table_found'] ? 'yes' : 'no') . '<br>'
                    . 'insert_ok: ' . ($dbDebug['insert_ok'] ? 'yes' : 'no') . '<br>'
                    . 'sql_error: ' . htmlspecialchars($dbDebug['sql_error'] !== '' ? $dbDebug['sql_error'] : '(none)', ENT_QUOTES, 'UTF-8')
                    . '</p>';
            }

            $leadTypeLabel = $isReferral ? '[Campus Partner Referral Lead]' : 'Core internal enrollment lead';
            $mail->Body = '<html><body><h2>' . htmlspecialchars($leadTypeLabel, ENT_QUOTES, 'UTF-8') . '</h2>'
                . '<p><b>Name:</b> ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p><b>Mobile:</b> ' . htmlspecialchars($mobile, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p><b>Source:</b> ' . htmlspecialchars($source, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p><b>Lead bucket:</b> ' . htmlspecialchars($leadBucket, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p><b>Study mode:</b> ' . htmlspecialchars($studyMode, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p><b>Course:</b> ' . htmlspecialchars($course, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p><b>State:</b> ' . htmlspecialchars($state, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p><b>City:</b> ' . htmlspecialchars($city, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p><b>Page URL:</b> ' . htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p><b>Stored in DB:</b> ' . ($dbOk ? 'yes' : 'no') . '</p>'
                . $dbSummaryHtml
                . '</body></html>';

            $mail->send();
            $mailOk = true;
        } catch (\Exception $e) {
            @error_log('lead_capture mail: ' . $e->getMessage());
        }

        lead_capture_debug_log('result', ['db_ok' => $dbOk, 'mail_ok' => $mailOk]);

        if ($dbOk || $mailOk) {
            require_once __DIR__ . '/seo_leads_schema.php';
            if ($studyMode === irme_study_mode_regular()) {
                require_once __DIR__ . '/seo_helpers.php';
                $bp = function_exists('seo_base_path') ? seo_base_path() : '';
                header('Location: ' . rtrim($bp, '/') . '/referral-thankyou.php', true, 302);
                exit;
            }
            $_SESSION['lead_capture_flash'] = [
                'type' => 'success',
                'rich' => true,
                'wa_url' => seo_leads_build_whatsapp_url($course, $state, $city, $studyMode),
            ];
        } else {
            $_SESSION['lead_capture_flash'] = ['type' => 'error', 'msg' => 'Could not submit right now. Please try WhatsApp or call us.'];
        }

        header('Location: ' . lead_capture_safe_redirect(), true, 302);
        exit;
    }
}
