<?php
/**
 * Shared login security for admin, counsellor, and student portals.
 * Password stays familiar. Email OTP is the extra check, with a 30-day remembered device.
 */
declare(strict_types=1);

if (!function_exists('irme_auth_h')) {
    function irme_auth_h(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('irme_auth_is_local')) {
    function irme_auth_is_local(): bool
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        return str_contains($host, 'localhost') || str_contains($host, '127.0.0.1');
    }
}

if (!function_exists('irme_auth_ensure_session')) {
    function irme_auth_ensure_session(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
    }
}

if (!function_exists('irme_auth_query')) {
    function irme_auth_query(mysqli $conn, string $sql): bool
    {
        try {
            return (bool) mysqli_query($conn, $sql);
        } catch (Throwable $e) {
            error_log('[irme_auth] query failed: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('irme_auth_prepare')) {
    function irme_auth_prepare(mysqli $conn, string $sql): ?mysqli_stmt
    {
        try {
            $stmt = mysqli_prepare($conn, $sql);
            return $stmt instanceof mysqli_stmt ? $stmt : null;
        } catch (Throwable $e) {
            error_log('[irme_auth] prepare failed: ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('irme_auth_csrf')) {
    function irme_auth_csrf(): string
    {
        irme_auth_ensure_session();
        if (empty($_SESSION['irme_auth_csrf'])) {
            $_SESSION['irme_auth_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['irme_auth_csrf'];
    }
}

if (!function_exists('irme_auth_csrf_ok')) {
    function irme_auth_csrf_ok(string $token): bool
    {
        irme_auth_ensure_session();
        $known = (string) ($_SESSION['irme_auth_csrf'] ?? '');
        return $known !== '' && hash_equals($known, $token);
    }
}

if (!function_exists('irme_auth_column_exists')) {
    function irme_auth_column_exists(mysqli $conn, string $table, string $column): bool
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
            return false;
        }
        $stmt = irme_auth_prepare($conn, 'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
        if (!$stmt) {
            return false;
        }
        try {
            mysqli_stmt_bind_param($stmt, 'ss', $table, $column);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $count);
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);
            return (int) $count > 0;
        } catch (Throwable $e) {
            error_log('[irme_auth] column check failed: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('irme_auth_table_exists')) {
    function irme_auth_table_exists(mysqli $conn, string $table): bool
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            return false;
        }
        $stmt = irme_auth_prepare($conn, 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        if (!$stmt) {
            return false;
        }
        try {
            mysqli_stmt_bind_param($stmt, 's', $table);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $count);
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);
            return (int) $count > 0;
        } catch (Throwable $e) {
            error_log('[irme_auth] table check failed: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('irme_auth_ensure_schema')) {
    function irme_auth_ensure_schema(mysqli $conn): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        try {
            if (irme_auth_table_exists($conn, 'admin')) {
                if (!irme_auth_column_exists($conn, 'admin', 'email')) {
                    irme_auth_query($conn, "ALTER TABLE admin ADD COLUMN email VARCHAR(255) NULL AFTER username");
                }
                if (!irme_auth_column_exists($conn, 'admin', 'status')) {
                    irme_auth_query($conn, "ALTER TABLE admin ADD COLUMN status INT NOT NULL DEFAULT 1");
                }
                if (!irme_auth_column_exists($conn, 'admin', 'type')) {
                    irme_auth_query($conn, "ALTER TABLE admin ADD COLUMN type VARCHAR(25) NULL DEFAULT '1'");
                }
            }

            irme_auth_query($conn, "CREATE TABLE IF NOT EXISTS irme_trusted_devices (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                role VARCHAR(20) NOT NULL,
                user_id BIGINT NOT NULL,
                token_hash CHAR(64) NOT NULL,
                user_agent VARCHAR(255) NULL,
                ip_address VARCHAR(45) NULL,
                expires_at DATETIME NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_irme_trusted_token (token_hash),
                KEY idx_irme_trusted_user (role, user_id),
                KEY idx_irme_trusted_expiry (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            irme_auth_query($conn, "CREATE TABLE IF NOT EXISTS irme_password_resets (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                role VARCHAR(20) NOT NULL,
                user_id BIGINT NOT NULL,
                email VARCHAR(190) NOT NULL,
                otp_hash VARCHAR(255) NOT NULL,
                expires_at DATETIME NOT NULL,
                used_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_irme_reset_lookup (role, email),
                KEY idx_irme_reset_expiry (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Throwable $e) {
            error_log('[irme_auth] schema ensure failed: ' . $e->getMessage());
        }
    }
}

if (!function_exists('irme_auth_password_matches')) {
    function irme_auth_password_matches(string $plain, string $stored): bool
    {
        if ($plain === '' || $stored === '') {
            return false;
        }
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$argon2')) {
            return password_verify($plain, $stored);
        }
        return hash_equals($stored, $plain);
    }
}

if (!function_exists('irme_auth_password_needs_upgrade')) {
    function irme_auth_password_needs_upgrade(string $stored): bool
    {
        return $stored === '' || !(str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$argon2'));
    }
}

if (!function_exists('irme_auth_hash_password')) {
    function irme_auth_hash_password(string $plain): string
    {
        return password_hash($plain, PASSWORD_DEFAULT);
    }
}

if (!function_exists('irme_auth_valid_email')) {
    function irme_auth_valid_email(string $email): bool
    {
        return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
    }
}

if (!function_exists('irme_auth_mask_email')) {
    function irme_auth_mask_email(string $email): string
    {
        $email = strtolower(trim($email));
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return 'your email';
        }
        $name = $parts[0];
        $keep = max(1, min(2, strlen($name)));
        return substr($name, 0, $keep) . str_repeat('*', max(2, strlen($name) - $keep)) . '@' . $parts[1];
    }
}

if (!function_exists('irme_auth_rate_ok')) {
    function irme_auth_rate_ok(string $key, int $max, int $windowSeconds): bool
    {
        irme_auth_ensure_session();
        $now = time();
        $bucket = $_SESSION['irme_auth_rate'][$key] ?? ['count' => 0, 'start' => $now];
        if (($now - (int) $bucket['start']) > $windowSeconds) {
            $bucket = ['count' => 0, 'start' => $now];
        }
        if ((int) $bucket['count'] >= $max) {
            $_SESSION['irme_auth_rate'][$key] = $bucket;
            return false;
        }
        $bucket['count'] = (int) $bucket['count'] + 1;
        $_SESSION['irme_auth_rate'][$key] = $bucket;
        return true;
    }
}

if (!function_exists('irme_auth_mailer_ready')) {
    function irme_auth_mailer_ready(): bool
    {
        return function_exists('shop_send_mail');
    }
}

$irmeAuthRoot = dirname(__DIR__);
$irmeAuthMailConfig = $irmeAuthRoot . '/shop/includes/mail_config.php';
$irmeAuthMailer = $irmeAuthRoot . '/shop/includes/mailer.php';
if (is_file($irmeAuthMailConfig) && is_file($irmeAuthMailer)) {
    require_once $irmeAuthMailConfig;
    require_once $irmeAuthMailer;
}

if (!function_exists('irme_auth_send_mail')) {
    function irme_auth_send_mail(string $email, string $name, string $subject, string $html): bool
    {
        if (!irme_auth_valid_email($email)) {
            return false;
        }
        $sent = false;
        if (irme_auth_mailer_ready()) {
            try {
                $sent = (bool) shop_send_mail($email, $name !== '' ? $name : 'IRME User', $subject, $html, null);
            } catch (Throwable $e) {
                $sent = false;
            }
        }
        if (!$sent && irme_auth_is_local()) {
            $dir = dirname(__DIR__) . '/logs';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            @file_put_contents(
                $dir . '/login_dev_mail.log',
                '[' . date('Y-m-d H:i:s') . "] TO={$email} SUBJECT={$subject}\n{$html}\n\n",
                FILE_APPEND | LOCK_EX
            );
            return true;
        }
        return $sent;
    }
}

if (!function_exists('irme_auth_send_otp_email')) {
    function irme_auth_send_otp_email(string $email, string $name, string $otp, string $roleLabel, string $purpose = 'login'): bool
    {
        $action = $purpose === 'reset' ? 'password reset' : 'login';
        $subject = 'IRME ' . $roleLabel . ' ' . ($purpose === 'reset' ? 'password reset code' : 'login code');
        $body = '<p>Dear ' . irme_auth_h($name !== '' ? $name : 'User') . ',</p>'
            . '<p>Your IRME ' . irme_auth_h($roleLabel) . ' ' . irme_auth_h($action) . ' code is:</p>'
            . '<p style="font-size:28px;font-weight:bold;letter-spacing:6px;">' . irme_auth_h($otp) . '</p>'
            . '<p>This code expires in 10 minutes. Do not share it with anyone.</p>'
            . '<p>If you did not request this, you can ignore this email.</p>'
            . '<p>Regards,<br>IRME Institute</p>';
        $ok = irme_auth_send_mail($email, $name, $subject, $body);
        if ($ok && irme_auth_is_local()) {
            irme_auth_ensure_session();
            $_SESSION['irme_local_otp_preview'] = $otp;
        }
        return $ok;
    }
}

if (!function_exists('irme_auth_clear_challenge')) {
    function irme_auth_clear_challenge(): void
    {
        irme_auth_ensure_session();
        unset($_SESSION['irme_auth_challenge'], $_SESSION['irme_local_otp_preview']);
    }
}

if (!function_exists('irme_auth_challenge')) {
    function irme_auth_challenge(): ?array
    {
        irme_auth_ensure_session();
        $challenge = $_SESSION['irme_auth_challenge'] ?? null;
        return is_array($challenge) ? $challenge : null;
    }
}

if (!function_exists('irme_auth_start_challenge')) {
    /**
     * @param array<string,mixed> $payload
     */
    function irme_auth_start_challenge(array $payload, string $otp): void
    {
        irme_auth_ensure_session();
        $payload['otp_hash'] = password_hash($otp, PASSWORD_DEFAULT);
        $payload['expires_at'] = time() + 600;
        $payload['attempts'] = 0;
        $payload['sent_at'] = time();
        $_SESSION['irme_auth_challenge'] = $payload;
    }
}

if (!function_exists('irme_auth_issue_otp')) {
    /**
     * @param array<string,mixed> $payload
     * @return array{ok:bool,error:string}
     */
    function irme_auth_issue_otp(array $payload, string $purpose = 'login'): array
    {
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $role = (string) ($payload['role'] ?? 'user');
        if (!irme_auth_valid_email($email)) {
            return ['ok' => false, 'error' => 'A valid email is needed before a login code can be sent.'];
        }
        if (!irme_auth_rate_ok('otp_send_' . $role . '_' . $email, 5, 900)) {
            return ['ok' => false, 'error' => 'Too many codes were requested. Please wait a few minutes and try again.'];
        }
        $otp = (string) random_int(100000, 999999);
        $roleLabel = match ($role) {
            'admin' => 'Admin',
            'counsellor' => 'Counsellor',
            'student' => 'Student',
            default => 'User',
        };
        if (!irme_auth_send_otp_email($email, (string) ($payload['name'] ?? ''), $otp, $roleLabel, $purpose)) {
            return ['ok' => false, 'error' => 'Unable to send the email code right now. Please try again.'];
        }
        $payload['email'] = $email;
        $payload['purpose'] = $purpose;
        irme_auth_start_challenge($payload, $otp);
        return ['ok' => true, 'error' => ''];
    }
}

if (!function_exists('irme_auth_verify_otp')) {
    /**
     * @return array{ok:bool,error:string,challenge:?array}
     */
    function irme_auth_verify_otp(string $otpInput, string $expectedRole, string $expectedPurpose = 'login'): array
    {
        $challenge = irme_auth_challenge();
        if (!$challenge) {
            return ['ok' => false, 'error' => 'Please start login again.', 'challenge' => null];
        }
        if ((string) ($challenge['role'] ?? '') !== $expectedRole || (string) ($challenge['purpose'] ?? 'login') !== $expectedPurpose) {
            irme_auth_clear_challenge();
            return ['ok' => false, 'error' => 'Please start login again.', 'challenge' => null];
        }
        if ((int) ($challenge['expires_at'] ?? 0) < time()) {
            irme_auth_clear_challenge();
            return ['ok' => false, 'error' => 'That code has expired. Please request a new one.', 'challenge' => null];
        }
        $attempts = (int) ($challenge['attempts'] ?? 0);
        if ($attempts >= 5) {
            irme_auth_clear_challenge();
            return ['ok' => false, 'error' => 'Too many incorrect codes. Please start login again.', 'challenge' => null];
        }
        $otp = preg_replace('/\D+/', '', $otpInput) ?? '';
        $hash = (string) ($challenge['otp_hash'] ?? '');
        if (strlen($otp) !== 6 || $hash === '' || !password_verify($otp, $hash)) {
            $challenge['attempts'] = $attempts + 1;
            $_SESSION['irme_auth_challenge'] = $challenge;
            return ['ok' => false, 'error' => 'Incorrect code. Please try again.', 'challenge' => $challenge];
        }
        return ['ok' => true, 'error' => '', 'challenge' => $challenge];
    }
}

if (!function_exists('irme_auth_cookie_name')) {
    function irme_auth_cookie_name(string $role): string
    {
        return 'irme_td_' . preg_replace('/[^a-z]/', '', strtolower($role));
    }
}

if (!function_exists('irme_auth_device_trusted')) {
    function irme_auth_device_trusted(mysqli $conn, string $role, int $userId): bool
    {
        $cookie = (string) ($_COOKIE[irme_auth_cookie_name($role)] ?? '');
        if ($cookie === '' || $userId < 1) {
            return false;
        }
        $hash = hash('sha256', $cookie);
        $stmt = irme_auth_prepare($conn, 'SELECT id FROM irme_trusted_devices WHERE role = ? AND user_id = ? AND token_hash = ? AND expires_at > NOW() LIMIT 1');
        if (!$stmt) {
            return false;
        }
        try {
            mysqli_stmt_bind_param($stmt, 'sis', $role, $userId, $hash);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $ok = $res && mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);
            return (bool) $ok;
        } catch (Throwable $e) {
            error_log('[irme_auth] trusted device check failed: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('irme_auth_remember_device')) {
    function irme_auth_remember_device(mysqli $conn, string $role, int $userId): void
    {
        if ($userId < 1) {
            return;
        }
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
        $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        irme_auth_ensure_schema($conn);
        $stmt = irme_auth_prepare($conn, 'INSERT INTO irme_trusted_devices (role, user_id, token_hash, user_agent, ip_address, expires_at, created_at) VALUES (?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY), NOW())');
        if ($stmt) {
            try {
                mysqli_stmt_bind_param($stmt, 'sisss', $role, $userId, $hash, $ua, $ip);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } catch (Throwable $e) {
                error_log('[irme_auth] remember device failed: ' . $e->getMessage());
            }
        }
        if (!headers_sent()) {
            setcookie(irme_auth_cookie_name($role), $token, [
                'expires' => time() + (30 * 24 * 60 * 60),
                'path' => '/',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }
}

if (!function_exists('irme_auth_forget_device')) {
    function irme_auth_forget_device(string $role): void
    {
        if (!headers_sent()) {
            setcookie(irme_auth_cookie_name($role), '', [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }
}

if (!function_exists('irme_auth_local_otp_hint')) {
    function irme_auth_local_otp_hint(): string
    {
        if (!irme_auth_is_local()) {
            return '';
        }
        irme_auth_ensure_session();
        $otp = (string) ($_SESSION['irme_local_otp_preview'] ?? '');
        return $otp !== '' ? $otp : '';
    }
}

if (!function_exists('irme_auth_upgrade_admin_password')) {
    function irme_auth_upgrade_admin_password(mysqli $conn, int $id, string $plain, string $stored): void
    {
        if ($id < 1 || !irme_auth_password_needs_upgrade($stored)) {
            return;
        }
        $hash = irme_auth_hash_password($plain);
        $stmt = irme_auth_prepare($conn, 'UPDATE admin SET password = ? WHERE id = ? LIMIT 1');
        if ($stmt) {
            try {
                mysqli_stmt_bind_param($stmt, 'si', $hash, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } catch (Throwable $e) {
                error_log('[irme_auth] admin password upgrade failed: ' . $e->getMessage());
            }
        }
    }
}

if (!function_exists('irme_auth_upgrade_student_password')) {
    function irme_auth_upgrade_student_password(mysqli $conn, int $id, string $plain, string $stored): void
    {
        if ($id < 1 || !irme_auth_password_needs_upgrade($stored)) {
            return;
        }
        $hash = irme_auth_hash_password($plain);
        $stmt = irme_auth_prepare($conn, 'UPDATE students SET password = ? WHERE id = ? LIMIT 1');
        if ($stmt) {
            try {
                mysqli_stmt_bind_param($stmt, 'si', $hash, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } catch (Throwable $e) {
                error_log('[irme_auth] student password upgrade failed: ' . $e->getMessage());
            }
        }
    }
}

if (!function_exists('irme_auth_create_reset')) {
    /**
     * @return array{ok:bool,error:string}
     */
    function irme_auth_create_reset(mysqli $conn, string $role, int $userId, string $email, string $name): array
    {
        $email = strtolower(trim($email));
        if ($userId < 1 || !irme_auth_valid_email($email)) {
            return ['ok' => false, 'error' => 'This account does not have a valid email for password reset.'];
        }
        if (!irme_auth_rate_ok('reset_' . $role . '_' . $email, 5, 900)) {
            return ['ok' => false, 'error' => 'Too many reset emails were requested. Please wait a few minutes.'];
        }
        $otp = (string) random_int(100000, 999999);
        $hash = password_hash($otp, PASSWORD_DEFAULT);
        irme_auth_ensure_schema($conn);
        $stmt = irme_auth_prepare($conn, 'INSERT INTO irme_password_resets (role, user_id, email, otp_hash, expires_at, created_at) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE), NOW())');
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Unable to start password reset right now.'];
        }
        try {
            mysqli_stmt_bind_param($stmt, 'siss', $role, $userId, $email, $hash);
            $saved = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } catch (Throwable $e) {
            error_log('[irme_auth] reset insert failed: ' . $e->getMessage());
            $saved = false;
        }
        if (!$saved) {
            return ['ok' => false, 'error' => 'Unable to start password reset right now.'];
        }
        $roleLabel = match ($role) {
            'admin' => 'Admin',
            'counsellor' => 'Counsellor',
            'student' => 'Student',
            default => 'User',
        };
        if (!irme_auth_send_otp_email($email, $name, $otp, $roleLabel, 'reset')) {
            return ['ok' => false, 'error' => 'Unable to send the reset email right now.'];
        }
        irme_auth_ensure_session();
        $_SESSION['irme_reset_pending'] = [
            'role' => $role,
            'email' => $email,
            'user_id' => $userId,
        ];
        return ['ok' => true, 'error' => ''];
    }
}

if (!function_exists('irme_auth_verify_reset')) {
    /**
     * @return array{ok:bool,error:string,user_id:int}
     */
    function irme_auth_verify_reset(mysqli $conn, string $role, string $email, string $otpInput): array
    {
        $email = strtolower(trim($email));
        $otp = preg_replace('/\D+/', '', $otpInput) ?? '';
        $stmt = irme_auth_prepare($conn, 'SELECT id, user_id, otp_hash FROM irme_password_resets WHERE role = ? AND email = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1');
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Unable to check the reset code.', 'user_id' => 0];
        }
        try {
            mysqli_stmt_bind_param($stmt, 'ss', $role, $email);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
        } catch (Throwable $e) {
            error_log('[irme_auth] reset verify failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Unable to check the reset code.', 'user_id' => 0];
        }
        if (!$row || strlen($otp) !== 6 || !password_verify($otp, (string) $row['otp_hash'])) {
            return ['ok' => false, 'error' => 'Incorrect or expired reset code.', 'user_id' => 0];
        }
        $id = (int) $row['id'];
        $upd = irme_auth_prepare($conn, 'UPDATE irme_password_resets SET used_at = NOW() WHERE id = ? LIMIT 1');
        if ($upd) {
            try {
                mysqli_stmt_bind_param($upd, 'i', $id);
                mysqli_stmt_execute($upd);
                mysqli_stmt_close($upd);
            } catch (Throwable $e) {
                error_log('[irme_auth] reset mark-used failed: ' . $e->getMessage());
            }
        }
        return ['ok' => true, 'error' => '', 'user_id' => (int) $row['user_id']];
    }
}

if (!function_exists('irme_auth_login_css_href')) {
    function irme_auth_login_css_href(string $prefix = ''): string
    {
        return $prefix . '/css/irme-login.css?v=1';
    }
}
