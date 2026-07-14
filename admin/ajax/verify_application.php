<?php
@ob_start();
@session_start();
header('Content-Type: application/json; charset=utf-8');

include __DIR__ . '/../include/config.php';
$siteRoot = dirname(__DIR__, 2);
require_once $siteRoot . '/include/student_application.php';

if (empty($_SESSION['aid'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Unauthorized.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id < 1) {
    echo json_encode(['ok' => false, 'message' => 'Invalid application ID.']);
    exit;
}

$adminId = (int) $_SESSION['aid'];
$result = irme_approve_student_application($conn, $id, $adminId);

echo json_encode([
    'ok'      => $result['ok'],
    'message' => $result['message'],
    'username'=> $result['username'] ?? null,
]);
