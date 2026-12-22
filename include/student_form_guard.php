<?php
/**
 * Public student admission form protection and PIN address lookup.
 */
declare(strict_types=1);

if (!function_exists('irme_student_reg_csrf')) {
    function irme_student_reg_csrf(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        if (empty($_SESSION['irme_student_reg_csrf'])) {
            $_SESSION['irme_student_reg_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['irme_student_reg_csrf'];
    }
}

if (!function_exists('irme_student_reg_csrf_ok')) {
    function irme_student_reg_csrf_ok(string $token): bool
    {
        $known = irme_student_reg_csrf();
        return $token !== '' && hash_equals($known, $token);
    }
}

if (!function_exists('irme_student_valid_person_name')) {
    function irme_student_valid_person_name(string $name): bool
    {
        $name = trim(preg_replace('/\s+/', ' ', $name) ?? '');
        $len = function_exists('mb_strlen') ? mb_strlen($name) : strlen($name);
        if ($len < 3 || $len > 80) {
            return false;
        }
        if (preg_match('/https?:|www\.|\d/i', $name)) {
            return false;
        }
        if (strpos($name, ' ') === false) {
            return false;
        }
        return (bool) preg_match("/^[\\p{L}][\\p{L} .']+$/u", $name);
    }
}

if (!function_exists('irme_student_normalize_email')) {
    function irme_student_normalize_email(string $email): string
    {
        $email = strtolower(trim($email));
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return $email;
        }
        $local = $parts[0];
        $domain = $parts[1];
        if ($domain === 'gmail.com' || $domain === 'googlemail.com') {
            $local = str_replace('.', '', $local);
            $plus = strpos($local, '+');
            if ($plus !== false) {
                $local = substr($local, 0, $plus);
            }
            $domain = 'gmail.com';
        }
        return $local . '@' . $domain;
    }
}

if (!function_exists('irme_student_form_rate_ok')) {
    function irme_student_form_rate_ok(string $bucket, int $max, int $windowSeconds): bool
    {
        $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
        $dir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'irme_reg_rate';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $file = $dir . DIRECTORY_SEPARATOR . hash('sha256', $bucket . '|' . $ip) . '.json';
        $now = time();
        $hits = [];
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                foreach ($decoded as $ts) {
                    if (is_int($ts) && ($now - $ts) < $windowSeconds) {
                        $hits[] = $ts;
                    }
                }
            }
        }
        if (count($hits) >= $max) {
            return false;
        }
        $hits[] = $now;
        @file_put_contents($file, json_encode($hits), LOCK_EX);
        return true;
    }
}

if (!function_exists('irme_student_lookup_pincode')) {
    /**
     * @return array{ok:bool,state:string,district:string,offices:list<string>,error:string}
     */
    function irme_student_lookup_pincode(string $pin): array
    {
        $pin = preg_replace('/\D+/', '', $pin) ?? '';
        if (strlen($pin) !== 6) {
            return ['ok' => false, 'state' => '', 'district' => '', 'offices' => [], 'error' => 'Enter a valid 6-digit PIN code.'];
        }

        $url = 'https://api.postalpincode.in/pincode/' . rawurlencode($pin);
        $raw = irme_student_fetch_pincode_json($url);
        if ($raw === '') {
            return ['ok' => false, 'state' => '', 'district' => '', 'offices' => [], 'error' => 'PIN lookup is temporarily unavailable. Please try again in a minute.'];
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || (($data[0]['Status'] ?? '') !== 'Success')) {
            return ['ok' => false, 'state' => '', 'district' => '', 'offices' => [], 'error' => 'PIN code not found. Please check the PIN and try again.'];
        }
        $offices = $data[0]['PostOffice'] ?? [];
        $office = null;
        $names = [];
        if (is_array($offices)) {
            foreach ($offices as $po) {
                if (!is_array($po)) {
                    continue;
                }
                $poName = trim((string) ($po['Name'] ?? ''));
                if ($poName !== '' && !in_array($poName, $names, true)) {
                    $names[] = $poName;
                }
                if ($office === null && ($po['BranchType'] ?? '') === 'Head Post Office') {
                    $office = $po;
                }
            }
            if ($office === null) {
                foreach ($offices as $po) {
                    if (is_array($po) && ($po['DeliveryStatus'] ?? '') === 'Delivery') {
                        $office = $po;
                        break;
                    }
                }
            }
            if ($office === null && isset($offices[0]) && is_array($offices[0])) {
                $office = $offices[0];
            }
        }
        $state = trim((string) ($office['State'] ?? ''));
        $district = trim((string) ($office['District'] ?? ''));
        if ($state === '' || $district === '') {
            return ['ok' => false, 'state' => '', 'district' => '', 'offices' => [], 'error' => 'Could not read state and district for this PIN.'];
        }
        return ['ok' => true, 'state' => $state, 'district' => $district, 'offices' => $names, 'error' => ''];
    }
}

if (!function_exists('irme_student_fetch_pincode_json')) {
    function irme_student_fetch_pincode_json(string $url): string
    {
        $ua = 'IRME-Site/1.0 (+https://irme.in; student-registration)';
        if (function_exists('curl_init')) {
            $run = static function (bool $verify) use ($url, $ua): string {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 12,
                    CURLOPT_CONNECTTIMEOUT => 6,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_USERAGENT => $ua,
                    CURLOPT_HTTPHEADER => ['Accept: application/json'],
                    CURLOPT_SSL_VERIFYPEER => $verify,
                    CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
                ]);
                $res = curl_exec($ch);
                $errno = (int) curl_errno($ch);
                curl_close($ch);
                if (is_string($res) && $res !== '') {
                    return $res;
                }
                if (!$verify || !in_array($errno, [35, 51, 58, 60, 77], true)) {
                    return '';
                }
                return '';
            };
            $raw = $run(true);
            if ($raw === '') {
                $raw = $run(false);
            }
            if ($raw !== '') {
                return $raw;
            }
        }
        if (ini_get('allow_url_fopen')) {
            $ctx = stream_context_create(['http' => ['timeout' => 12, 'header' => "Accept: application/json\r\nUser-Agent: {$ua}\r\n"]]);
            $res = @file_get_contents($url, false, $ctx);
            if (is_string($res) && $res !== '') {
                return $res;
            }
        }
        return '';
    }
}

if (!function_exists('irme_student_compose_address')) {
    function irme_student_compose_address(string $street, string $town, string $district, string $state, string $pin): string
    {
        return trim($street) . ', ' . trim($town) . ', ' . trim($district) . ', ' . trim($state) . ' - ' . trim($pin);
    }
}

if (!function_exists('irme_student_pending_upload_dir')) {
    function irme_student_pending_upload_dir(): string
    {
        $dir = dirname(__DIR__) . '/simg/pending';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $deny = $dir . '/.htaccess';
        if (!is_file($deny)) {
            @file_put_contents($deny, "Require all denied\nDeny from all\n");
        }
        $index = $dir . '/index.html';
        if (!is_file($index)) {
            @file_put_contents($index, '');
        }
        return $dir;
    }
}

if (!function_exists('irme_student_send_apply_otp')) {
    function irme_student_send_apply_otp(string $email, string $name): bool
    {
        $otp = (string) random_int(100000, 999999);
        $safeName = htmlspecialchars($name !== '' ? $name : 'Applicant', ENT_QUOTES, 'UTF-8');
        $html = '<p>Dear ' . $safeName . ',</p>'
            . '<p>Your IRME admission application code is:</p>'
            . '<p style="font-size:28px;font-weight:bold;letter-spacing:6px;">' . htmlspecialchars($otp, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>This code expires in 10 minutes. Do not share it with anyone.</p>'
            . '<p>If you did not start an application, you can ignore this email.</p>'
            . '<p>Regards,<br>IRME Institute</p>';
        $sent = irme_student_send_mail($email, $name, 'IRME admission application code', $html, 'Your IRME admission application code is ' . $otp);
        if (!$sent && function_exists('irme_student_is_local_env') && irme_student_is_local_env()) {
            $sent = true;
        }
        if (!$sent) {
            return false;
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $pending = $_SESSION['irme_student_apply'] ?? [];
        if (!is_array($pending)) {
            $pending = [];
        }
        $pending['otp_hash'] = password_hash($otp, PASSWORD_DEFAULT);
        $pending['otp_expires'] = time() + 600;
        $pending['otp_attempts'] = 0;
        $pending['otp_sent_at'] = time();
        if (function_exists('irme_student_is_local_env') && irme_student_is_local_env()) {
            $pending['local_otp'] = $otp;
        }
        $_SESSION['irme_student_apply'] = $pending;
        return true;
    }
}

if (!function_exists('irme_student_finalize_pending_uploads')) {
    /**
     * Move files held until email verification into the permanent student folders.
     *
     * @param array<string,string> $uploads
     * @param array<string,array{dir:string}> $uploadMap
     * @return array{ok:bool,uploads:array<string,string>,error:string}
     */
    function irme_student_finalize_pending_uploads(array $uploads, array $uploadMap): array
    {
        $pendingDir = irme_student_pending_upload_dir();
        $moved = [];
        foreach ($uploadMap as $field => $cfg) {
            $filename = basename((string) ($uploads[$field] ?? ''));
            if ($filename === '') {
                $moved[$field] = '';
                continue;
            }
            $from = $pendingDir . DIRECTORY_SEPARATOR . $filename;
            $destDir = rtrim((string) $cfg['dir'], '/\\');
            if (!is_dir($destDir)) {
                @mkdir($destDir, 0755, true);
            }
            $to = $destDir . DIRECTORY_SEPARATOR . $filename;
            if (is_file($to)) {
                $moved[$field] = $filename;
                continue;
            }
            if (!is_file($from) || !@rename($from, $to)) {
                return ['ok' => false, 'uploads' => $moved, 'error' => 'Please upload the required documents again.'];
            }
            $moved[$field] = $filename;
        }
        return ['ok' => true, 'uploads' => $moved, 'error' => ''];
    }
}

if (!function_exists('irme_student_duplicate_application')) {
    /**
     * @return array<string,mixed>|null
     */
    function irme_student_duplicate_application(mysqli $conn, string $email, string $mobile, int $courseid): ?array
    {
        $norm = irme_student_normalize_email($email);
        $sql = "SELECT id, application_status, registration_fee_status, email, phone
                FROM students
                WHERE courseid = " . (int) $courseid . "
                  AND application_status IN ('pending','approved')
                ORDER BY id DESC
                LIMIT 400";
        $res = mysqli_query($conn, $sql);
        if (!$res) {
            return null;
        }
        while ($row = mysqli_fetch_assoc($res)) {
            $rowEmail = irme_student_normalize_email((string) ($row['email'] ?? ''));
            $rowPhone = preg_replace('/\D+/', '', (string) ($row['phone'] ?? '')) ?? '';
            if ($rowEmail === $norm || ($mobile !== '' && $rowPhone === $mobile)) {
                return $row;
            }
        }
        return null;
    }
}

if (!function_exists('irme_student_apply_pending')) {
    function irme_student_apply_pending(): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $pending = $_SESSION['irme_student_apply'] ?? null;
        return is_array($pending) ? $pending : null;
    }
}
