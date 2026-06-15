<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/include/mbbs_abroad_popup_security.php';

function mbbs_landing_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function mbbs_landing_str(string $key, int $limit): string
{
    $value = trim((string) ($_POST[$key] ?? ''));
    if (strlen($value) > $limit) {
        $value = substr($value, 0, $limit);
    }
    return $value;
}

function mbbs_landing_mobile(string $value): string
{
    $digits = preg_replace('/\D+/', '', $value);
    if (strlen($digits) === 12 && strpos($digits, '91') === 0) {
        $digits = substr($digits, 2);
    }
    if (strlen($digits) === 11 && $digits[0] === '0') {
        $digits = substr($digits, 1);
    }
    return $digits;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    mbbs_landing_json(['ok' => false, 'message' => 'Unsupported request.'], 405);
}

$token = (string) ($_POST['csrf_token'] ?? '');
if ($token === '' || !irme_mbbs_popup_csrf_valid($token)) {
    mbbs_landing_json(['ok' => false, 'message' => 'Security check failed. Please refresh and try again.'], 403);
}

if (trim((string) ($_POST['mbbs_landing_company_fax'] ?? '')) !== '') {
    mbbs_landing_json(['ok' => false, 'message' => 'Unable to submit right now. Please try again.'], 400);
}

$renderedAt = (int) ($_POST['form_rendered_at'] ?? 0);
if ($renderedAt > 0) {
    $age = time() - $renderedAt;
    if ($age >= 0 && $age < 1) {
        mbbs_landing_json(['ok' => false, 'message' => 'Unable to submit right now. Please try again.'], 400);
    }
}

$name = mbbs_landing_str('name', 120);
$mobile = mbbs_landing_mobile((string) ($_POST['mobile'] ?? ''));
$email = mbbs_landing_str('email', 190);
$qualification = mbbs_landing_str('qualification', 150);
$neetStatus = mbbs_landing_str('neet_status', 80);
$preferredCountry = mbbs_landing_str('preferred_country', 100);
$budget = mbbs_landing_str('budget', 100);
$state = mbbs_landing_str('state', 100);
$city = mbbs_landing_str('city', 100);
$message = mbbs_landing_str('message', 1000);
$pageUrl = mbbs_landing_str('page_url', 2000);
$referrer = mbbs_landing_str('referrer_url', 2000);

$errors = [];
if ($name === '' || strlen($name) < 2 || !preg_match('/[A-Za-z0-9]/', $name)) {
    $errors['name'] = 'Please enter a valid name.';
}
if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
    $errors['mobile'] = 'Please enter a valid 10-digit Indian mobile number.';
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}
if ($errors !== []) {
    mbbs_landing_json(['ok' => false, 'message' => 'Please correct the highlighted fields.', 'errors' => $errors], 422);
}

require_once __DIR__ . '/include/config.php';
require_once __DIR__ . '/include/central_lead_capture.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    mbbs_landing_json(['ok' => false, 'message' => 'Unable to submit right now. Please try again.'], 500);
}

$details = [
    'Lead title/purpose: MBBS Abroad Lead from IRME.in Landing Page',
    'Origin website: irme.in',
];
if ($neetStatus !== '') {
    $details[] = 'NEET status: ' . $neetStatus;
}
if ($preferredCountry !== '') {
    $details[] = 'Preferred country: ' . $preferredCountry;
}
if ($budget !== '') {
    $details[] = 'Approximate budget: ' . $budget;
}
if ($qualification !== '') {
    $details[] = 'Qualification/Class: ' . $qualification;
}
if ($message !== '') {
    $details[] = 'Visitor message: ' . $message;
}

$result = central_lead_capture($conn, [
    '_handler' => 'mbbs_abroad_landing_page',
    'source' => 'IRME.in MBBS Abroad Landing Page',
    'name' => $name,
    'mobile' => $mobile,
    'email' => $email,
    'course' => 'MBBS Abroad',
    'state' => $state,
    'city' => $city,
    'qualification' => $qualification,
    'inquiry_message' => implode("\n", $details),
    'notes' => 'MBBS Abroad Lead from IRME.in Landing Page. Personalised guidance request captured through dedicated landing page.',
    'page_url' => $pageUrl !== '' ? $pageUrl : (string) ($_SERVER['HTTP_REFERER'] ?? ''),
    'referrer_url' => $referrer,
    'form_context' => 'mbbs_abroad_landing_page',
    'cta_location' => 'mbbs_abroad_page_main_form',
    'lead_bucket' => 'internal',
    'lead_temperature' => 'warm',
    'priority' => 'normal',
    'utm_source' => mbbs_landing_str('utm_source', 100),
    'utm_medium' => mbbs_landing_str('utm_medium', 100),
    'utm_campaign' => mbbs_landing_str('utm_campaign', 150),
    'utm_content' => mbbs_landing_str('utm_content', 150),
    'utm_term' => mbbs_landing_str('utm_term', 150),
    'consent' => true,
]);

if (empty($result['success'])) {
    mbbs_landing_json(['ok' => false, 'message' => 'Unable to submit right now. Please try again.'], 500);
}

mbbs_landing_json([
    'ok' => true,
    'message' => 'Thank you. Your MBBS Abroad guidance request has been received. Our team will contact you shortly.',
    'lead_id' => (int) ($result['lead_id'] ?? 0),
    'reference_no' => (string) ($result['reference_no'] ?? ''),
]);
