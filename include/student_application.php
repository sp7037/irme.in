<?php
/**
 * Student admission application helpers — validation, uploads, emails, schema.
 */
if (defined('IRME_STUDENT_APPLICATION_LOADED')) {
    return;
}
define('IRME_STUDENT_APPLICATION_LOADED', true);

/** Max document size: 1 MB */
define('IRME_STUDENT_DOC_MAX_BYTES', 1048576);

/** Max photo size: 200 KB */
define('IRME_STUDENT_PHOTO_MAX_BYTES', 204800);

define('IRME_STUDENT_DOC_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf']);
define('IRME_STUDENT_PHOTO_EXTENSIONS', ['jpg', 'jpeg', 'png']);

/** Registration / application fee in INR */
define('IRME_STUDENT_REG_FEE_INR', 199);

/** Admissions contact shown in emails and form messages */
define('IRME_STUDENT_CONTACT_EMAIL', 'info@irme.in');
define('IRME_STUDENT_CONTACT_PHONE', '7037444888');

function irme_student_contact_line_plain(): string
{
    return IRME_STUDENT_CONTACT_EMAIL . ' | +91 ' . IRME_STUDENT_CONTACT_PHONE;
}

/**
 * Default training center for direct IRME Institute admissions (not franchise partners).
 */
function irme_student_default_center_id(mysqli $conn): int
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $queries = [
        "SELECT id FROM center WHERE status = 1 AND UPPER(TRIM(traningpartner)) = 'IRME' ORDER BY id ASC LIMIT 1",
        "SELECT id FROM center WHERE status = 1 AND traningpartner LIKE '%IRME%' ORDER BY id ASC LIMIT 1",
        'SELECT id FROM center WHERE status = 1 ORDER BY id ASC LIMIT 1',
    ];

    foreach ($queries as $sql) {
        $res = mysqli_query($conn, $sql);
        if ($res && ($row = mysqli_fetch_assoc($res))) {
            $cached = (int) $row['id'];
            return $cached;
        }
    }

    $cached = 1;
    return $cached;
}

/**
 * Courses shown on the public student registration form.
 *
 * @return list<string>
 */
function irme_student_registration_course_catalog(): array
{
    return [
        'Bachelor of Naturopathy & Yogic Sciences (BNYS)',
        'Diploma in Yoga / BNYS stream (DBYS)',
        'Bachelor of Physiotherapy (BPT)',
        'Doctor of Physiotherapy (DPT)',
        'D.Pharm (Diploma in Pharmacy)',
        'B.Pharm (Bachelor of Pharmacy)',
        'Diploma in Naturopathy & Yoga (DNYS)',
        'Primary Health Care (CMS ED)',
        'Community Health Certificate (CCH)',
        'Maternal & Child Health Nursing (MCCHN)',
        'Child / Pediatric Health Care',
        'Bachelor of Ayurvedic Medicine (BAMS)',
        'Bachelor of Electropathy Medicine (BEMS)',
        'Diploma in Cupping Therapy',
        'Diploma in First Aid Specialist',
        'Emergency Medical Technician (EMT)',
        'SMT (Short medical / skill training)',
        'Certificate in Telemedicine Assistant',
    ];
}

/**
 * Sync registration course names into the course table (auto on first students.php / admin load).
 */
function irme_student_ensure_registration_courses(mysqli $conn): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $legacyRenames = [
        1 => 'Primary Health Care (CMS ED)',
        3 => 'Diploma in Naturopathy & Yoga (DNYS)',
        4 => 'Emergency Medical Technician (EMT)',
        6 => 'Bachelor of Naturopathy & Yogic Sciences (BNYS)',
        7 => 'Diploma in Cupping Therapy',
        8 => 'Diploma in First Aid Specialist',
        9 => 'Bachelor of Ayurvedic Medicine (BAMS)',
    ];

    foreach ($legacyRenames as $id => $name) {
        $esc = mysqli_real_escape_string($conn, $name);
        mysqli_query($conn, 'UPDATE course SET coursename = \'' . $esc . '\', status = 1 WHERE id = ' . (int) $id);
    }

    mysqli_query($conn, 'UPDATE course SET status = 0 WHERE id IN (2, 5)');

    irme_student_repair_course_ids($conn);

    $now = date('Y-m-d H:i:s');
    foreach (irme_student_registration_course_catalog() as $name) {
        $esc = mysqli_real_escape_string($conn, trim($name));
        $check = mysqli_query($conn, 'SELECT id FROM course WHERE LOWER(TRIM(coursename)) = LOWER(\'' . $esc . '\') LIMIT 1');
        if ($check && mysqli_num_rows($check) > 0) {
            mysqli_query($conn, 'UPDATE course SET status = 1 WHERE LOWER(TRIM(coursename)) = LOWER(\'' . $esc . '\')');
            continue;
        }
        $nextId = irme_student_next_course_id($conn);
        mysqli_query($conn, 'INSERT INTO course (id, coursename, amount, created, status) VALUES (' . $nextId . ', \'' . $esc . '\', 0, \'' . $now . '\', 1)');
    }

    irme_student_repair_course_ids($conn);
}

function irme_student_next_course_id(mysqli $conn): int
{
    $res = mysqli_query($conn, 'SELECT COALESCE(MAX(id), 0) AS max_id FROM course');
    $row = $res ? mysqli_fetch_assoc($res) : null;
    $next = ((int) ($row['max_id'] ?? 0)) + 1;
    return $next > 0 ? $next : 1;
}

/**
 * Some live course rows were saved with id 0, so the admission form treated them as unselected.
 */
function irme_student_repair_course_ids(mysqli $conn): void
{
    try {
        $bad = mysqli_query($conn, 'SELECT coursename FROM course WHERE id < 1');
        if ($bad) {
            $names = [];
            while ($row = mysqli_fetch_assoc($bad)) {
                $names[] = (string) ($row['coursename'] ?? '');
            }
            foreach ($names as $name) {
                if ($name === '') {
                    continue;
                }
                $nextId = irme_student_next_course_id($conn);
                $esc = mysqli_real_escape_string($conn, $name);
                mysqli_query($conn, 'UPDATE course SET id = ' . $nextId . ' WHERE id < 1 AND coursename = \'' . $esc . '\' LIMIT 1');
            }
        }

        $col = mysqli_query($conn, "SHOW COLUMNS FROM course LIKE 'id'");
        $info = $col ? mysqli_fetch_assoc($col) : null;
        if (!$info || stripos((string) ($info['Extra'] ?? ''), 'auto_increment') !== false) {
            return;
        }
        $dup = mysqli_query($conn, 'SELECT id FROM course GROUP BY id HAVING COUNT(*) > 1 LIMIT 1');
        if ($dup && mysqli_num_rows($dup) > 0) {
            return;
        }
        $keyed = false;
        $indexes = mysqli_query($conn, 'SHOW INDEX FROM course');
        if ($indexes) {
            while ($idx = mysqli_fetch_assoc($indexes)) {
                if (($idx['Column_name'] ?? '') === 'id' && (int) ($idx['Non_unique'] ?? 1) === 0) {
                    $keyed = true;
                    break;
                }
            }
        }
        if (!$keyed) {
            return;
        }
        mysqli_query($conn, 'ALTER TABLE course MODIFY id INT(11) NOT NULL AUTO_INCREMENT');
    } catch (Throwable $e) {
        error_log('[student_application] course id repair skipped: ' . $e->getMessage());
    }
}

/**
 * Active courses for the registration dropdown (catalog order first).
 *
 * @return list<array{id:int,coursename:string}>
 */
function irme_student_registration_course_options(mysqli $conn): array
{
    $catalog = irme_student_registration_course_catalog();
    $byName = [];
    $res = mysqli_query($conn, 'SELECT id, coursename FROM course WHERE status = 1 ORDER BY coursename ASC');
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            if ((int) ($row['id'] ?? 0) < 1) {
                continue;
            }
            $byName[strtolower(trim((string) $row['coursename']))] = $row;
        }
    }

    $ordered = [];
    foreach ($catalog as $name) {
        $key = strtolower(trim($name));
        if (isset($byName[$key])) {
            $ordered[] = $byName[$key];
            unset($byName[$key]);
        }
    }
    foreach ($byName as $row) {
        $ordered[] = $row;
    }

    return $ordered;
}

/**
 * Ensure students table has application workflow columns.
 *
 * @param mysqli|null $conn
 */
function irme_student_application_ensure_schema($conn): void
{
    if (!$conn instanceof mysqli) {
        return;
    }
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $columns = [];
    $columnMeta = [];
    $res = mysqli_query($conn, 'SHOW COLUMNS FROM students');
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $columns[$row['Field']] = true;
            $columnMeta[$row['Field']] = $row;
        }
    }

    if (isset($columnMeta['id']) && stripos((string) ($columnMeta['id']['Extra'] ?? ''), 'auto_increment') === false) {
        @mysqli_query($conn, 'ALTER TABLE students MODIFY COLUMN id INT NOT NULL AUTO_INCREMENT');
    }

    if (!isset($columns['application_status'])) {
        mysqli_query($conn, "ALTER TABLE students ADD COLUMN application_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER status");
        mysqli_query($conn, "UPDATE students SET application_status = 'approved' WHERE status = 1");
        mysqli_query($conn, "UPDATE students SET application_status = 'approved' WHERE status = 0 AND username IS NOT NULL AND username != '' AND username NOT LIKE 'PENDING%'");
    }

    if (!isset($columns['aadhar'])) {
        mysqli_query($conn, "ALTER TABLE students ADD COLUMN aadhar VARCHAR(12) NULL DEFAULT NULL AFTER pan");
    }

    if (!isset($columns['pan_doc'])) {
        mysqli_query($conn, "ALTER TABLE students ADD COLUMN pan_doc VARCHAR(255) NULL DEFAULT NULL AFTER aadhar");
    }

    if (!isset($columns['approved_at'])) {
        mysqli_query($conn, "ALTER TABLE students ADD COLUMN approved_at DATETIME NULL DEFAULT NULL");
    }

    if (!isset($columns['approved_by'])) {
        mysqli_query($conn, "ALTER TABLE students ADD COLUMN approved_by INT NULL DEFAULT NULL");
    }

    if (!isset($columns['registration_fee_status'])) {
        mysqli_query($conn, "ALTER TABLE students ADD COLUMN registration_fee_status ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending'");
        mysqli_query($conn, "UPDATE students SET registration_fee_status = 'paid' WHERE pay_status = 1 AND amount >= " . (int) IRME_STUDENT_REG_FEE_INR);
    }

    if (!isset($columns['reg_fee_paid_at'])) {
        mysqli_query($conn, "ALTER TABLE students ADD COLUMN reg_fee_paid_at DATETIME NULL DEFAULT NULL");
    }

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS student_registration_reminder_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        channel ENUM('email','whatsapp') NOT NULL,
        sent_at DATETIME NOT NULL,
        KEY idx_student (student_id),
        KEY idx_sent (sent_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    irme_student_ensure_registration_courses($conn);
}

/**
 * Session flash messages for registration flow.
 */
function irme_student_set_flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    $_SESSION['irme_student_reg_flash'] = ['type' => $type, 'message' => $message];
}

/**
 * @return array{type:string,message:string}|null
 */
function irme_student_take_flash(): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    if (empty($_SESSION['irme_student_reg_flash']) || !is_array($_SESSION['irme_student_reg_flash'])) {
        return null;
    }
    $flash = $_SESSION['irme_student_reg_flash'];
    unset($_SESSION['irme_student_reg_flash']);
    return $flash;
}

function irme_student_redirect(string $url): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        header('Location: ' . $url);
        exit;
    }
    echo '<!DOCTYPE html><html><head><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES) . '"></head><body><p><a href="' . htmlspecialchars($url, ENT_QUOTES) . '">Continue</a></p></body></html>';
    exit;
}

/**
 * Resolve new student row id after INSERT (handles non-AUTO_INCREMENT id edge case).
 */
function irme_student_resolve_insert_id(mysqli $conn, string $email, string $phone): int
{
    $id = (int) mysqli_insert_id($conn);
    if ($id > 0) {
        return $id;
    }
    $escEmail = mysqli_real_escape_string($conn, $email);
    $escPhone = mysqli_real_escape_string($conn, $phone);
    $res = mysqli_query($conn, "SELECT id FROM students WHERE email = '{$escEmail}' AND phone = '{$escPhone}' ORDER BY id DESC LIMIT 1");
    $row = $res ? mysqli_fetch_assoc($res) : null;
    return (int) ($row['id'] ?? 0);
}

function irme_student_is_local_env(): bool
{
    $host = preg_replace('/:\d+$/', '', strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? ''))));
    return in_array($host, ['localhost', '127.0.0.1', '::1', 'irme.local'], true);
}

function irme_student_reg_fee_status_label(?string $status): array
{
    $status = strtolower(trim((string) $status));
    if ($status === 'paid') {
        return ['label' => 'Paid', 'class' => 'success'];
    }
    if ($status === 'failed') {
        return ['label' => 'Failed', 'class' => 'danger'];
    }
    return ['label' => 'Pending', 'class' => 'warning'];
}

/**
 * Create (or refresh) Razorpay order for application registration fee.
 *
 * @return array{ok:bool, order_id?:string, error?:string}
 */
function irme_student_create_razorpay_order(mysqli $conn, int $studentId): array
{
    global $keyId, $keySecret;

    $studentId = (int) $studentId;
    $res = mysqli_query($conn, "SELECT id, name, email, phone, amount, registration_fee_status, application_status FROM students WHERE id = {$studentId} LIMIT 1");
    $student = $res ? mysqli_fetch_assoc($res) : null;
    if (!$student) {
        return ['ok' => false, 'error' => 'Application not found.'];
    }
    if (($student['registration_fee_status'] ?? '') === 'paid') {
        return ['ok' => false, 'error' => 'already_paid'];
    }
    if (($student['application_status'] ?? '') !== 'pending') {
        return ['ok' => false, 'error' => 'Application is not open for payment.'];
    }

    $amountInr = (float) ($student['amount'] ?? 0);
    if ($amountInr < 1) {
        $amountInr = (float) IRME_STUDENT_REG_FEE_INR;
        mysqli_query($conn, "UPDATE students SET amount = " . (int) IRME_STUDENT_REG_FEE_INR . " WHERE id = {$studentId}");
    }
    $amountPaise = (int) round($amountInr * 100);

    require_once dirname(__DIR__) . '/razorpay-php/Razorpay.php';

    try {
        $api = new Razorpay\Api\Api($keyId, $keySecret);
        $rzOrder = $api->order->create([
            'amount' => $amountPaise,
            'currency' => 'INR',
            'receipt' => substr('APP-' . $studentId . '-' . time(), 0, 40),
            'notes' => [
                'student_id' => $studentId,
                'type' => 'student_registration_fee',
            ],
        ]);
        $rzOrderId = (string) $rzOrder['id'];
        $esc = mysqli_real_escape_string($conn, $rzOrderId);
        mysqli_query($conn, "UPDATE students SET orderid = '{$esc}', registration_fee_status = 'pending' WHERE id = {$studentId}");
        return ['ok' => true, 'order_id' => $rzOrderId, 'amount_inr' => $amountInr, 'amount_paise' => $amountPaise];
    } catch (\Throwable $e) {
        error_log('[irme_student_reg_fee] Razorpay order: ' . $e->getMessage());
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Mark registration fee paid (idempotent).
 */
function irme_student_mark_reg_fee_paid(mysqli $conn, int $studentId, string $paymentId, string $rzOrderId): bool
{
    $studentId = (int) $studentId;
    $res = mysqli_query($conn, "SELECT registration_fee_status FROM students WHERE id = {$studentId} LIMIT 1");
    $row = $res ? mysqli_fetch_assoc($res) : null;
    if (!$row) {
        return false;
    }
    if (($row['registration_fee_status'] ?? '') === 'paid') {
        return true;
    }

    $payEsc = mysqli_real_escape_string($conn, $paymentId);
    $ordEsc = mysqli_real_escape_string($conn, $rzOrderId);
    $now = date('Y-m-d H:i:s');

    return (bool) mysqli_query($conn, "UPDATE students SET
        registration_fee_status = 'paid',
        reg_fee_paid_at = '{$now}',
        transactionid = '{$payEsc}',
        orderid = '{$ordEsc}',
        pay_status = 1,
        amount = " . (int) IRME_STUDENT_REG_FEE_INR . "
        WHERE id = {$studentId}");
}

function irme_student_mark_reg_fee_failed(mysqli $conn, string $rzOrderId): void
{
    $esc = mysqli_real_escape_string($conn, $rzOrderId);
    mysqli_query($conn, "UPDATE students SET registration_fee_status = 'failed' WHERE orderid = '{$esc}' AND registration_fee_status = 'pending'");
}

/**
 * Normalize Indian mobile to wa.me digits (91XXXXXXXXXX).
 */
function irme_student_whatsapp_e164(string $raw): ?string
{
    $d = preg_replace('/\D+/', '', $raw);
    if (strlen($d) === 12 && strpos($d, '91') === 0) {
        $d = substr($d, 2);
    }
    if (strlen($d) === 11 && $d[0] === '0') {
        $d = substr($d, 1);
    }
    if (strlen($d) === 10 && (int) $d[0] >= 6) {
        return '91' . $d;
    }
    return null;
}

function irme_student_whatsapp_payment_message(string $name, string $course, string $payUrl): string
{
    return "Hello {$name},\n\n"
        . "Your IRME Institute admission application for {$course} is saved.\n"
        . "Please pay the registration fee of ₹" . IRME_STUDENT_REG_FEE_INR . " to complete your application:\n\n"
        . $payUrl . "\n\n"
        . "After payment, our team will verify your documents.\n\n— IRME Admissions";
}


/**
 * Validate 12-digit Aadhaar (Verhoeff checksum).
 */
function irme_validate_aadhar(string $aadhar): bool
{
    $aadhar = preg_replace('/\s+/', '', $aadhar);
    if (!preg_match('/^\d{12}$/', $aadhar)) {
        return false;
    }

    $d = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
        [1, 2, 3, 4, 0, 6, 7, 8, 9, 5],
        [2, 3, 4, 0, 1, 7, 8, 9, 5, 6],
        [3, 4, 0, 1, 2, 8, 9, 5, 6, 7],
        [4, 0, 1, 2, 3, 9, 5, 6, 7, 8],
        [5, 9, 8, 7, 6, 0, 4, 3, 2, 1],
        [6, 5, 9, 8, 7, 1, 0, 4, 3, 2],
        [7, 6, 5, 9, 8, 2, 1, 0, 4, 3],
        [8, 7, 6, 5, 9, 3, 2, 1, 0, 4],
        [9, 8, 7, 6, 5, 4, 3, 2, 1, 0],
    ];
    $p = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
        [1, 5, 7, 6, 2, 8, 3, 0, 9, 4],
        [5, 8, 0, 3, 7, 9, 6, 1, 4, 2],
        [8, 9, 1, 6, 0, 4, 3, 5, 2, 7],
        [9, 4, 5, 3, 1, 2, 6, 8, 7, 0],
        [4, 2, 8, 6, 5, 7, 3, 9, 0, 1],
        [2, 7, 9, 3, 8, 0, 6, 4, 1, 5],
        [7, 0, 4, 6, 9, 1, 3, 2, 5, 8],
    ];

    $c = 0;
    $rev = strrev($aadhar);
    for ($i = 0; $i < strlen($rev); $i++) {
        $c = $d[$c][$p[$i % 8][(int) $rev[$i]]];
    }

    return $c === 0;
}

/**
 * Validate Indian PAN format (AAAAA9999A).
 */
function irme_validate_pan(string $pan): bool
{
    $pan = strtoupper(preg_replace('/\s+/', '', $pan));
    return (bool) preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $pan);
}

/**
 * Validate Indian mobile (10 digits, starts 6–9).
 */
function irme_validate_mobile(string $mobile): bool
{
    $mobile = preg_replace('/\s+/', '', $mobile);
    return (bool) preg_match('/^[6-9]\d{9}$/', $mobile);
}

/**
 * @return array{ok:bool, error?:string, filename?:string}
 */
function irme_student_upload_file(array $file, string $destDir, array $allowedExt, int $maxBytes, bool $required = true): array
{
    $name = $file['name'] ?? '';
    if (empty($name)) {
        if ($required) {
            return ['ok' => false, 'error' => 'This document is required.'];
        }
        return ['ok' => true, 'filename' => ''];
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        if (($file['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($file['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE) {
            return ['ok' => false, 'error' => 'One or more files exceed the server upload limit. Use smaller files (max 1 MB each).'];
        }
        return ['ok' => false, 'error' => 'File upload failed. Please try again.'];
    }

    if (($file['size'] ?? 0) > $maxBytes) {
        $mb = round($maxBytes / 1048576, 1);
        if ($maxBytes < 1048576) {
            return ['ok' => false, 'error' => 'This file is larger than the allowed ' . round($maxBytes / 1024) . ' KB. Please upload a smaller file.'];
        }
        return ['ok' => false, 'error' => 'This file is larger than the allowed ' . $mb . ' MB. Please upload a smaller file.'];
    }

    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return ['ok' => false, 'error' => 'This file format is not allowed. Please upload ' . strtoupper(implode(', ', $allowedExt)) . '.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedMimes = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'pdf'  => ['application/pdf', 'application/x-pdf'],
    ];
    if (isset($allowedMimes[$ext]) && $mime && !in_array($mime, $allowedMimes[$ext], true)) {
        return ['ok' => false, 'error' => 'Invalid file type. Please upload a genuine ' . strtoupper($ext) . ' file.'];
    }

    if (!is_dir($destDir)) {
        @mkdir($destDir, 0755, true);
    }

    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '', pathinfo($name, PATHINFO_FILENAME));
    $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '_' . substr($safeBase, 0, 30) . '.' . $ext;
    $dest = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Could not save uploaded file.'];
    }

    return ['ok' => true, 'filename' => $filename];
}

/**
 * Document field labels for admin display.
 */
function irme_student_document_labels(): array
{
    return [
        'photo'   => ['label' => 'Passport Photo', 'dir' => 'simg/header', 'image' => true],
        'pan_doc' => ['label' => 'PAN Card', 'dir' => 'simg/pan', 'image' => false],
        'image'   => ['label' => 'Aadhaar Card', 'dir' => 'simg/image1', 'image' => false],
        'image1'  => ['label' => '10th Marksheet', 'dir' => 'simg/image2', 'image' => false],
        'image2'  => ['label' => '12th Marksheet', 'dir' => 'simg/image3', 'image' => false],
        'image3'  => ['label' => 'Higher Qualification', 'dir' => 'simg/image4', 'image' => false],
    ];
}

function irme_student_doc_url(string $field, string $filename): string
{
    if ($filename === '') {
        return '';
    }
    $labels = irme_student_document_labels();
    $dir = $labels[$field]['dir'] ?? 'simg';
    return $dir . '/' . rawurlencode($filename);
}

function irme_student_is_image_file(string $filename): bool
{
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg', 'jpeg', 'png'], true);
}

/**
 * Load SMTP credentials only (avoid shop/mailer.php path issues from admin/ajax).
 */
function irme_student_mail_load_config(): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;
    $cfg = dirname(__DIR__) . '/shop/includes/mail_config.php';
    if (is_file($cfg)) {
        require_once $cfg;
    }
}

function irme_student_mail_last_error(): string
{
    return (string) ($GLOBALS['IRME_STUDENT_MAIL_LAST_ERROR'] ?? '');
}

/**
 * Direct PHPMailer send using shop/includes/mail_config.php credentials.
 */
function irme_student_send_mail_direct(string $toEmail, string $toName, string $subject, string $htmlBody, ?string $altPlain = null): bool
{
    $GLOBALS['IRME_STUDENT_MAIL_LAST_ERROR'] = '';
    irme_student_mail_load_config();
    if (!defined('SHOP_MAIL_USER') || !defined('SHOP_MAIL_PASS')) {
        $GLOBALS['IRME_STUDENT_MAIL_LAST_ERROR'] = 'mail_config.php missing SHOP_MAIL_* constants';
        error_log('[irme_student_mail] ' . $GLOBALS['IRME_STUDENT_MAIL_LAST_ERROR']);
        return false;
    }

    $phpmailerBase = dirname(__DIR__) . '/PHPMailer/src';
    if (!is_file($phpmailerBase . '/PHPMailer.php')) {
        $GLOBALS['IRME_STUDENT_MAIL_LAST_ERROR'] = 'PHPMailer not found at ' . $phpmailerBase;
        error_log('[irme_student_mail] ' . $GLOBALS['IRME_STUDENT_MAIL_LAST_ERROR']);
        return false;
    }
    require_once $phpmailerBase . '/Exception.php';
    require_once $phpmailerBase . '/PHPMailer.php';
    require_once $phpmailerBase . '/SMTP.php';

    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = defined('SHOP_MAIL_HOST') ? SHOP_MAIL_HOST : 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = SHOP_MAIL_USER;
        $mail->Password = SHOP_MAIL_PASS;
        $mail->Port = defined('SHOP_MAIL_PORT') ? (int) SHOP_MAIL_PORT : 587;
        if (defined('SHOP_MAIL_SECURE') && SHOP_MAIL_SECURE === 'ssl') {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        }
        $mail->CharSet = 'UTF-8';
        $mail->setFrom(
            defined('SHOP_MAIL_FROM_EMAIL') ? SHOP_MAIL_FROM_EMAIL : SHOP_MAIL_USER,
            defined('SHOP_MAIL_FROM_NAME') ? SHOP_MAIL_FROM_NAME : 'IRME Institute'
        );
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = ($altPlain !== null && $altPlain !== '')
            ? $altPlain
            : strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $htmlBody));
        $ok = $mail->send();
        if (!$ok) {
            $GLOBALS['IRME_STUDENT_MAIL_LAST_ERROR'] = (string) ($mail->ErrorInfo ?? 'send() returned false');
        }
        return $ok;
    } catch (Throwable $e) {
        $GLOBALS['IRME_STUDENT_MAIL_LAST_ERROR'] = $e->getMessage();
        error_log('[irme_student_mail] direct send failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * Send student admission email (SMTP via mail_config.php + PHPMailer).
 */
function irme_student_send_mail(string $toEmail, string $toName, string $subject, string $htmlBody, ?string $altPlain = null): bool
{
    try {
        $ok = irme_student_send_mail_direct($toEmail, $toName, $subject, $htmlBody, $altPlain);
        if (!$ok) {
            error_log('[irme_student_mail] Failed to send to ' . $toEmail . ': ' . irme_student_mail_last_error());
        }
        return $ok;
    } catch (Throwable $e) {
        $GLOBALS['IRME_STUDENT_MAIL_LAST_ERROR'] = $e->getMessage();
        error_log('[irme_student_mail] send_mail exception: ' . $e->getMessage());
        return false;
    }
}

/**
 * Queue an email to send after the HTTP response (never blocks save / payment redirect).
 */
function irme_student_queue_mail(callable $sender): void
{
    register_shutdown_function(static function () use ($sender) {
        try {
            $sender();
        } catch (Throwable $e) {
            error_log('[irme_student_mail] shutdown mail failed: ' . $e->getMessage());
        }
    });
}

/**
 * Send email: application saved but registration fee not paid (includes pay link).
 */
function irme_send_application_submitted_unpaid_email(string $email, string $name, string $course, string $payUrl): bool
{
    $fee = (int) IRME_STUDENT_REG_FEE_INR;
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeCourse = htmlspecialchars($course, ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($payUrl, ENT_QUOTES, 'UTF-8');

    $htmlBody = "<html><body style='font-family:Arial,sans-serif;color:#333;'>
        <div style='max-width:560px;margin:0 auto;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;'>
            <div style='background:#0d6efd;color:#fff;padding:16px 20px;font-weight:bold;'>Application Received — Payment Pending</div>
            <div style='padding:24px 20px;background:#fff;'>
                <p>Dear {$safeName},</p>
                <p>Your admission application for <strong>{$safeCourse}</strong> has been <strong>saved successfully</strong>.</p>
                <p style='background:#f8d7da;border-left:4px solid #dc3545;padding:12px 16px;'><strong>Registration fee ₹{$fee} not paid yet.</strong><br>
                Your application will be processed only after the registration fee is received.</p>
                <p style='text-align:center;margin:24px 0;'>
                    <a href='{$safeUrl}' style='display:inline-block;background:#198754;color:#fff;padding:14px 28px;text-decoration:none;border-radius:8px;font-weight:bold;'>Pay ₹{$fee} Now</a>
                </p>
                <p style='font-size:13px;color:#666;'>Or copy this link: <a href='{$safeUrl}'>{$safeUrl}</a></p>
                <p>After payment, our admissions team will verify your documents. You will receive your registration number after approval.</p>
                <p>Contact: <?= htmlspecialchars(irme_student_contact_line_plain(), ENT_QUOTES, 'UTF-8') ?></p>
                <p>Regards,<br><strong>IRME Admissions</strong></p>
            </div>
        </div></body></html>";

    $altPlain = "Dear {$name},\n\nYour application for {$course} is saved.\nRegistration fee Rs.{$fee} is NOT paid yet.\nPay here: {$payUrl}\n\nRegards,\nIRME Institute";

    return irme_student_send_mail(
        $email,
        $name,
        'Application Submitted — Pay Registration Fee ₹' . $fee . ' | IRME',
        $htmlBody,
        $altPlain
    );
}

/**
 * Send email after registration fee payment success (still pending admin verification).
 */
function irme_send_registration_fee_paid_email(string $email, string $name, string $course, string $paymentId): bool
{
    $fee = (int) IRME_STUDENT_REG_FEE_INR;
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeCourse = htmlspecialchars($course, ENT_QUOTES, 'UTF-8');
    $safePay = htmlspecialchars($paymentId, ENT_QUOTES, 'UTF-8');

    $htmlBody = "<html><body style='font-family:Arial,sans-serif;color:#333;'>
        <div style='max-width:560px;margin:0 auto;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;'>
            <div style='background:#198754;color:#fff;padding:16px 20px;font-weight:bold;'>Payment Successful</div>
            <div style='padding:24px 20px;background:#fff;'>
                <p>Dear {$safeName},</p>
                <p>We have received your registration fee of <strong>₹{$fee}</strong> for <strong>{$safeCourse}</strong>.</p>
                <p>Payment reference: <code>{$safePay}</code></p>
                <p style='background:#fff3cd;border-left:4px solid #ffc107;padding:12px 16px;'><strong>Status: Under institute verification</strong><br>
                Your documents are being reviewed. You will receive registration number and login details after admission approval.</p>
                <p>Regards,<br><strong>IRME Admissions</strong></p>
            </div>
        </div></body></html>";

    $altPlain = "Dear {$name},\n\nRegistration fee Rs.{$fee} received for {$course}. Payment ref: {$paymentId}\nYour application is under verification.\n\nRegards,\nIRME Institute";

    return irme_student_send_mail(
        $email,
        $name,
        'Registration Fee Received — Application Under Review | IRME',
        $htmlBody,
        $altPlain
    );
}

/**
 * @deprecated Use irme_send_application_submitted_unpaid_email or irme_send_registration_fee_paid_email
 */
function irme_send_application_pending_email(string $email, string $name, string $course): bool
{
    require_once __DIR__ . '/student_payment_resume.php';
    return irme_send_application_submitted_unpaid_email($email, $name, $course, irme_student_public_base_url() . '/students.php');
}

/**
 * Send admission approved email with registration credentials.
 */
function irme_send_admission_approved_email(string $email, string $name, string $username, string $password, string $course): bool
{
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeCourse = htmlspecialchars($course, ENT_QUOTES, 'UTF-8');
    $safeUser = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
    $safePass = htmlspecialchars($password, ENT_QUOTES, 'UTF-8');

    $htmlBody = "<html><body style='font-family:Arial,sans-serif;color:#333;'>
        <div style='max-width:560px;margin:0 auto;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;'>
            <div style='background:#198754;color:#fff;padding:16px 20px;font-weight:bold;'>Congratulations — Admission Approved!</div>
            <div style='padding:24px 20px;background:#fff;'>
                <p>Dear {$safeName},</p>
                <p>Your admission to <strong>{$safeCourse}</strong> at IRME Institute has been <strong>approved</strong>.</p>
                <table style='width:100%;border-collapse:collapse;margin:16px 0;'>
                    <tr><td style='padding:8px;border:1px solid #dee2e6;background:#f8f9fa;'><strong>Registration No.</strong></td><td style='padding:8px;border:1px solid #dee2e6;'>{$safeUser}</td></tr>
                    <tr><td style='padding:8px;border:1px solid #dee2e6;background:#f8f9fa;'><strong>Password</strong></td><td style='padding:8px;border:1px solid #dee2e6;'>{$safePass}</td></tr>
                    <tr><td style='padding:8px;border:1px solid #dee2e6;background:#f8f9fa;'><strong>Course</strong></td><td style='padding:8px;border:1px solid #dee2e6;'>{$safeCourse}</td></tr>
                </table>
                <p>Login here: <a href='https://irme.in/students/index.php'>https://irme.in/students/index.php</a></p>
                <p>Regards,<br>Dr. Adil<br>Director and Controller of Admissions<br>IRME Institute<br>Contact: +91 <?= htmlspecialchars(IRME_STUDENT_CONTACT_PHONE, ENT_QUOTES, 'UTF-8') ?> | <?= htmlspecialchars(IRME_STUDENT_CONTACT_EMAIL, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div></body></html>";

    $altPlain = "Dear {$name},\n\nYour admission to {$course} is approved.\nRegistration No: {$username}\nPassword: {$password}\nLogin: https://irme.in/students/index.php\n\nRegards,\nIRME Institute";

    return irme_student_send_mail(
        $email,
        $name,
        'Admission Approved — Registration Details | IRME Institute',
        $htmlBody,
        $altPlain
    );
}

/**
 * Generate unique IRME registration number.
 */
function irme_generate_registration_number(mysqli $conn): string
{
    do {
        $username = 'IRME' . random_int(10000000, 99999999);
        $esc = mysqli_real_escape_string($conn, $username);
        $check = mysqli_query($conn, "SELECT id FROM students WHERE username = '{$esc}' LIMIT 1");
    } while ($check && mysqli_num_rows($check) > 0);

    return $username;
}

/**
 * Approve a pending application.
 *
 * @return array{ok:bool, message:string, username?:string}
 */
function irme_approve_student_application(mysqli $conn, int $studentId, int $adminId): array
{
    irme_student_application_ensure_schema($conn);

    $studentId = (int) $studentId;
    $res = mysqli_query($conn, "SELECT s.*, c.coursename FROM students s LEFT JOIN course c ON c.id = s.courseid WHERE s.id = {$studentId} LIMIT 1");
    $student = $res ? mysqli_fetch_assoc($res) : null;

    if (!$student) {
        return ['ok' => false, 'message' => 'Application not found.'];
    }

    if (($student['application_status'] ?? '') === 'approved' && (int) $student['status'] === 1) {
        return ['ok' => false, 'message' => 'This application is already approved.'];
    }

    if (($student['registration_fee_status'] ?? '') !== 'paid') {
        return ['ok' => false, 'message' => 'Cannot approve: registration fee (₹' . IRME_STUDENT_REG_FEE_INR . ') is not paid yet.'];
    }

    $username = trim((string) ($student['username'] ?? ''));
    if ($username === '' || strpos($username, 'PENDING') === 0) {
        $username = irme_generate_registration_number($conn);
    }

    $password = (string) ($student['password'] ?? '');
    if ($password === '' || strlen($password) < 6) {
        $password = (string) random_int(100000, 99999999);
    }

    $escUser = mysqli_real_escape_string($conn, $username);
    $escPass = mysqli_real_escape_string($conn, $password);
    $adminId = (int) $adminId;

    $sql = "UPDATE students SET
        username = '{$escUser}',
        password = '{$escPass}',
        status = 1,
        application_status = 'approved',
        approved_at = NOW(),
        approved_by = {$adminId}
        WHERE id = {$studentId} AND application_status = 'pending'";

    if (!mysqli_query($conn, $sql) || mysqli_affected_rows($conn) < 1) {
        return ['ok' => false, 'message' => 'Could not approve application. It may have already been processed.'];
    }

    $course = $student['coursename'] ?? 'your course';
    irme_send_admission_approved_email($student['email'], $student['name'], $username, $password, $course);

    return ['ok' => true, 'message' => 'Admission approved. Registration details sent to student.', 'username' => $username];
}
