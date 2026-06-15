<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$root = dirname(__DIR__);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/irme.in/tests/smoke_inquiry_forms.php';
require_once $root . '/include/config.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    exit("FAIL database connection unavailable\n");
}

$baseUrl = rtrim((string) ($argv[1] ?? 'http://127.0.0.1/irme.in'), '/');
$cleanup = in_array('--cleanup', $argv, true);
$marker = 'IRME LOCAL HTTP SMOKE TEST';
$sources = [
    'main_inquiry',
    'contact',
    'telemedicine_application',
    'telemedicine_certificate',
    'whatsapp',
    'manual_whatsapp',
    'manual_phone',
];

if ($cleanup) {
    $in = "'" . implode("','", array_map(static fn($s) => mysqli_real_escape_string($conn, $s), $sources)) . "'";
    $sql = "DELETE FROM seo_leads WHERE source IN ({$in}) AND name LIKE '" . mysqli_real_escape_string($conn, $marker) . "%'";
    mysqli_query($conn, $sql);
    echo 'PASS cleanup deleted=' . mysqli_affected_rows($conn) . "\n";
    exit(0);
}

final class SmokeHttp
{
    private string $cookieFile;

    public function __construct()
    {
        $this->cookieFile = tempnam(sys_get_temp_dir(), 'irme_smoke_cookie_') ?: '';
    }

    public function request(string $method, string $url, array $post = []): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 35,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
            CURLOPT_USERAGENT => 'IRME local smoke test',
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        return [
            'status' => $status,
            'headers' => is_string($raw) ? substr($raw, 0, $headerSize) : '',
            'body' => is_string($raw) ? substr($raw, $headerSize) : '',
            'error' => $err,
        ];
    }
}

function smoke_count(mysqli $conn): int
{
    $r = mysqli_query($conn, 'SELECT COUNT(*) AS c FROM seo_leads');
    $row = $r ? mysqli_fetch_assoc($r) : ['c' => 0];
    return (int) ($row['c'] ?? 0);
}

function smoke_latest(mysqli $conn, string $source, string $name): ?array
{
    $stmt = mysqli_prepare($conn, 'SELECT id, source, reference_no, name, mobile, email, course, state, city, district, pin_code, whatsapp_status, is_possible_duplicate, duplicate_of_lead_id, created_at FROM seo_leads WHERE source = ? AND name = ? ORDER BY id DESC LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ss', $source, $name);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $id, $src, $ref, $rowName, $mobile, $email, $course, $state, $city, $district, $pin, $wa, $dup, $dupOf, $created);
    $found = mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    if (!$found) {
        return null;
    }
    return compact('id', 'src', 'ref', 'rowName', 'mobile', 'email', 'course', 'state', 'city', 'district', 'pin', 'wa', 'dup', 'dupOf', 'created');
}

function smoke_token(string $html, string $name = 'csrf_token'): string
{
    if (preg_match('/name="' . preg_quote($name, '/') . '"\s+value="([^"]*)"/i', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    if (preg_match('/value="([^"]*)"\s+name="' . preg_quote($name, '/') . '"/i', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    return '';
}

function smoke_captcha_answer(string $html): string
{
    if (preg_match('/Security Check:\s*What is\s*(\d+)\s*([+*])\s*(\d+)/i', strip_tags($html), $m)) {
        $a = (int) $m[1];
        $b = (int) $m[3];
        return (string) ($m[2] === '*' ? $a * $b : $a + $b);
    }
    return '';
}

function smoke_first_course(string $html): string
{
    if (preg_match_all('/<option[^>]+value="([^"]+)"[^>]*>/i', $html, $matches)) {
        foreach ($matches[1] as $value) {
            $decoded = trim(html_entity_decode($value, ENT_QUOTES, 'UTF-8'));
            if ($decoded !== '') {
                return $decoded;
            }
        }
    }
    return 'ANM Nursing';
}

function smoke_report(string $label, bool $pass, array $details): void
{
    echo ($pass ? 'PASS' : 'FAIL') . ' ' . $label;
    foreach ($details as $k => $v) {
        echo ' ' . $k . '=' . str_replace(["\r", "\n", ' '], '_', (string) $v);
    }
    echo "\n";
}

$beforeAll = smoke_count($conn);
$suffix = date('YmdHis');
$tests = [];

$http = new SmokeHttp();
$get = $http->request('GET', $baseUrl . '/enquiry.php');
$csrf = smoke_token($get['body']);
$course = smoke_first_course($get['body']);
$name = $marker . ' MAIN ' . $suffix;
$before = smoke_count($conn);
$post = $http->request('POST', $baseUrl . '/enquiry.php', [
    'csrf_token' => $csrf,
    'submit_enquiry' => '1',
    'name' => $name,
    'mobile' => '91' . substr((string) time(), -8),
    'email' => 'main-' . $suffix . '@example.test',
    'course' => $course,
    'study_mode' => 'Online Classes',
    'message' => 'Main inquiry smoke ' . $suffix,
    'pin' => '110001',
    'village' => 'Smoke City',
    'state' => 'Delhi',
    'district' => 'Central Delhi',
]);
$row = smoke_latest($conn, 'main_inquiry', $name);
$pass = $csrf !== '' && $row !== null && smoke_count($conn) === $before + 1 && (string) $row['ref'] !== '';
smoke_report('Main inquiry', $pass, ['http' => $post['status'], 'id' => $row['id'] ?? '', 'source' => $row['src'] ?? '', 'ref' => $row['ref'] ?? '']);
$tests[] = $pass;

$http = new SmokeHttp();
$get = $http->request('GET', $baseUrl . '/contact.php');
$csrf = smoke_token($get['body']);
$captcha = smoke_captcha_answer($get['body']);
$name = $marker . ' CONTACT ' . $suffix;
$before = smoke_count($conn);
$post = $http->request('POST', $baseUrl . '/contact.php', [
    'csrf_token' => $csrf,
    'redirect_to' => '/irme.in/contact.php',
    'submit_contact' => '1',
    'name' => $name,
    'email' => 'contact-' . $suffix . '@example.test',
    'subject' => 'Smoke Contact',
    'phone' => '92' . substr((string) time(), -8),
    'message' => 'Contact smoke ' . $suffix,
    'captcha_answer' => $captcha,
]);
$row = smoke_latest($conn, 'contact', $name);
$pass = $csrf !== '' && $captcha !== '' && $row !== null && smoke_count($conn) === $before + 1 && (string) $row['ref'] !== '';
smoke_report('Contact', $pass, ['http' => $post['status'], 'id' => $row['id'] ?? '', 'source' => $row['src'] ?? '', 'ref' => $row['ref'] ?? '']);
$tests[] = $pass;

$http = new SmokeHttp();
$name = $marker . ' TELEAPP ' . $suffix;
$before = smoke_count($conn);
$post = $http->request('POST', $baseUrl . '/apply_now.php?context=telemedicine_center', [
    'name' => $name,
    'mobile' => '93' . substr((string) time(), -8),
    'pin' => '110001',
    'state' => 'Delhi',
    'district' => 'Central Delhi',
    'village' => 'Smoke Village',
    'address' => 'Local smoke address',
    'qualification' => 'Graduate',
    'experience' => 'Smoke',
    'remarks' => 'Telemedicine application smoke ' . $suffix,
]);
$row = smoke_latest($conn, 'telemedicine_application', $name);
$pass = $row !== null && smoke_count($conn) === $before + 1 && (string) $row['ref'] !== '';
smoke_report('Telemedicine application', $pass, ['http' => $post['status'], 'id' => $row['id'] ?? '', 'source' => $row['src'] ?? '', 'ref' => $row['ref'] ?? '']);
$tests[] = $pass;

$http = new SmokeHttp();
$get = $http->request('GET', $baseUrl . '/apply_now_tcertificate.php');
$csrf = smoke_token($get['body']);
$name = $marker . ' TELECERT ' . $suffix;
$before = smoke_count($conn);
$post = $http->request('POST', $baseUrl . '/apply_now_tcertificate.php', [
    'csrf_token' => $csrf,
    'redirect_to' => '/irme.in/apply_now_tcertificate.php',
    'submit_application' => '1',
    'name' => $name,
    'email' => 'telecert-' . $suffix . '@example.test',
    'mobile' => '94' . substr((string) time(), -8),
    'pin' => '110001',
    'state' => 'Delhi',
    'district' => 'Central Delhi',
    'qualification' => 'Graduate',
    'remarks' => 'Telemedicine certificate smoke ' . $suffix,
]);
$row = smoke_latest($conn, 'telemedicine_certificate', $name);
$pass = $csrf !== '' && $row !== null && smoke_count($conn) === $before + 1 && (string) $row['ref'] !== '';
smoke_report('Telemedicine certificate', $pass, ['http' => $post['status'], 'id' => $row['id'] ?? '', 'source' => $row['src'] ?? '', 'ref' => $row['ref'] ?? '']);
$tests[] = $pass;

$http = new SmokeHttp();
$get = $http->request('GET', $baseUrl . '/whatsapp-counselling.php');
$csrf = smoke_token($get['body']);
$name = $marker . ' WHATSAPP ' . $suffix;
$before = smoke_count($conn);
$post = $http->request('POST', $baseUrl . '/whatsapp-counselling.php', [
    'csrf_token' => $csrf,
    'prefill' => 'Smoke WhatsApp prefill',
    'name' => $name,
    'mobile' => '95' . substr((string) time(), -8),
    'course' => 'D.Pharm',
    'study_mode' => 'online',
    'state' => 'Kerala',
    'district' => 'Smoke District',
    'consent' => '1',
]);
$row = smoke_latest($conn, 'whatsapp', $name);
$redirectHasWa = stripos($post['headers'], 'wa.me/917037444888') !== false || stripos($post['headers'], 'api.whatsapp.com') !== false;
$pass = $csrf !== '' && $row !== null && smoke_count($conn) === $before + 1 && (string) $row['ref'] !== '' && (string) $row['wa'] === 'form_redirect' && $redirectHasWa;
smoke_report('WhatsApp pre-form', $pass, ['http' => $post['status'], 'id' => $row['id'] ?? '', 'source' => $row['src'] ?? '', 'ref' => $row['ref'] ?? '', 'wa' => $row['wa'] ?? '']);
$tests[] = $pass;

$afterAll = smoke_count($conn);
echo 'SUMMARY before=' . $beforeAll . ' after=' . $afterAll . ' added=' . ($afterAll - $beforeAll) . ' result=' . (in_array(false, $tests, true) ? 'FAIL' : 'PASS') . "\n";
exit(in_array(false, $tests, true) ? 1 : 0);
