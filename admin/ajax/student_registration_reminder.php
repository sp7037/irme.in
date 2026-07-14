<?php
/**
 * Admin API: resend student registration fee payment link (email + WhatsApp).
 */
@ob_start();
@session_start();
header('Content-Type: application/json; charset=UTF-8');

if (empty($_SESSION['aid'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$siteRoot = dirname(__DIR__, 2);
require_once __DIR__ . '/../include/config.php';
require_once $siteRoot . '/include/student_application.php';
require_once $siteRoot . '/include/student_payment_resume.php';

if (!$conn) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database unavailable']);
    exit;
}

irme_student_application_ensure_schema($conn);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

function student_reminder_get_id(): int
{
    $id = (int) ($_POST['student_id'] ?? $_GET['student_id'] ?? 0);
    if ($id <= 0) {
        $raw = file_get_contents('php://input');
        if ($raw) {
            $j = json_decode($raw, true);
            if (is_array($j) && !empty($j['student_id'])) {
                $id = (int) $j['student_id'];
            }
        }
    }
    return $id;
}

function student_reminder_fetch(mysqli $conn, int $studentId): ?array
{
    $studentId = (int) $studentId;
    $res = mysqli_query($conn, "
      SELECT s.*, c.coursename AS course_name
      FROM students s
      LEFT JOIN course c ON c.id = s.courseid
      WHERE s.id = {$studentId}
      LIMIT 1
    ");
    return $res ? mysqli_fetch_assoc($res) : null;
}

if ($method === 'GET' && $action === 'history') {
    $studentId = student_reminder_get_id();
    if ($studentId <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Invalid student']);
        exit;
    }
    $rows = [];
    $q = mysqli_query($conn, "SELECT id, channel, sent_at FROM student_registration_reminder_log WHERE student_id = {$studentId} ORDER BY sent_at DESC LIMIT 50");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }
    echo json_encode(['ok' => true, 'items' => $rows]);
    exit;
}

if (($method === 'POST' || $method === 'GET') && $action === 'whatsapp_open') {
    $studentId = student_reminder_get_id();
    if ($studentId <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Invalid student']);
        exit;
    }
    $student = student_reminder_fetch($conn, $studentId);
    if (!$student || ($student['application_status'] ?? '') !== 'pending') {
        echo json_encode(['ok' => false, 'error' => 'Application not pending']);
        exit;
    }
    if (($student['registration_fee_status'] ?? '') === 'paid') {
        echo json_encode(['ok' => false, 'error' => 'Registration fee already paid']);
        exit;
    }

    $e164 = irme_student_whatsapp_e164((string) ($student['phone'] ?? ''));
    if ($e164 === null) {
        echo json_encode([
            'ok' => false,
            'error' => 'whatsapp_inactive',
            'message' => 'No valid Indian mobile number on file.',
        ]);
        exit;
    }

    $payUrl = irme_student_registration_pay_url($studentId, (string) $student['email']);
    $msg = irme_student_whatsapp_payment_message(
        (string) $student['name'],
        (string) ($student['course_name'] ?? 'IRME course'),
        $payUrl
    );
    $waUrl = 'https://wa.me/' . $e164 . '?text=' . rawurlencode($msg);

    $now = date('Y-m-d H:i:s');
    mysqli_query($conn, "INSERT INTO student_registration_reminder_log (student_id, channel, sent_at) VALUES ({$studentId}, 'whatsapp', '" . mysqli_real_escape_string($conn, $now) . "')");

    echo json_encode(['ok' => true, 'wa_url' => $waUrl, 'last_whatsapp_at' => $now]);
    exit;
}

if ($method === 'POST' && $action === 'send_email') {
    $studentId = student_reminder_get_id();
    if ($studentId <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Invalid student']);
        exit;
    }
    $student = student_reminder_fetch($conn, $studentId);
    if (!$student || ($student['application_status'] ?? '') !== 'pending') {
        echo json_encode(['ok' => false, 'error' => 'Application not pending']);
        exit;
    }
    if (($student['registration_fee_status'] ?? '') === 'paid') {
        echo json_encode(['ok' => false, 'error' => 'Registration fee already paid']);
        exit;
    }
    $email = trim((string) ($student['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['ok' => false, 'error' => 'Invalid email on application']);
        exit;
    }

    $payUrl = irme_student_registration_pay_url($studentId, $email);
    $sent = irme_send_application_submitted_unpaid_email(
        $email,
        (string) $student['name'],
        (string) ($student['course_name'] ?? 'IRME course'),
        $payUrl
    );
    if (!$sent) {
        $detail = function_exists('irme_student_mail_last_error') ? irme_student_mail_last_error() : '';
        if ($detail === '' && function_exists('shop_mail_last_transport_error')) {
            $detail = shop_mail_last_transport_error();
        }
        echo json_encode([
            'ok' => false,
            'error' => 'Email could not be sent. Check SMTP / logs/shop_mail.log.',
            'detail' => $detail,
        ]);
        exit;
    }

    $now = date('Y-m-d H:i:s');
    mysqli_query($conn, "INSERT INTO student_registration_reminder_log (student_id, channel, sent_at) VALUES ({$studentId}, 'email', '" . mysqli_real_escape_string($conn, $now) . "')");

    echo json_encode(['ok' => true, 'last_email_at' => $now, 'pay_url' => $payUrl]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Unknown action']);
