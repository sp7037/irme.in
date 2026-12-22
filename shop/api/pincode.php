<?php
/**
 * India PIN code lookup — proxies api.postalpincode.in
 * Returns JSON: state, city (district), district for a 6-digit PIN.
 *
 * Resilience: optional CA bundle (cacert.pem next to this file or include/cacert.pem),
 * SSL retry without peer verify only when the first attempt fails with an SSL error (common on misconfigured shared hosting).
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$pincode = isset($_GET['pincode']) ? preg_replace('/[^0-9]/', '', $_GET['pincode']) : '';

if (strlen($pincode) !== 6) {
    echo json_encode(['success' => false, 'error' => 'Invalid PIN code']);
    exit;
}

$url = 'https://api.postalpincode.in/pincode/' . rawurlencode($pincode);

// Some hosts/API edges behave better with an explicit UA; avoids empty responses from picky CDNs.
$pincodeUserAgent = 'IRME-Site/1.0 (+https://irme.in; pincode-autofill)';

/**
 * @return array{0:string|false,1:string}
 */
function pincode_fetch_url(string $url, string $userAgent): array
{
    $caCandidates = [
        __DIR__ . '/cacert.pem',
        dirname(__DIR__, 2) . '/include/cacert.pem',
    ];
    $caFile = null;
    foreach ($caCandidates as $p) {
        if (is_readable($p)) {
            $caFile = $p;
            break;
        }
    }

    $iniCa = ini_get('curl.cainfo');
    if (!$caFile && is_string($iniCa) && $iniCa !== '' && is_readable($iniCa)) {
        $caFile = $iniCa;
    }

    if (function_exists('curl_init')) {
        $runCurl = function (bool $verifySsl) use ($url, $caFile, $userAgent): array {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => $userAgent,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
                CURLOPT_SSL_VERIFYPEER => $verifySsl,
                CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            ]);
            if ($verifySsl && $caFile) {
                curl_setopt($ch, CURLOPT_CAINFO, $caFile);
            }
            $res = curl_exec($ch);
            $err = curl_error($ch);
            $errno = (int) curl_errno($ch);
            curl_close($ch);
            return [$res, $err, $errno];
        };

        [$res, $err, $errno] = $runCurl(true);

        // cURL SSL errors: 60 (CA bundle), 51, 58, 77 — retry once without verify (outbound only to postal API).
        $sslErrnos = [51, 58, 60, 77, 35];
        if (($res === false || $res === '') && $err !== '' && in_array($errno, $sslErrnos, true)) {
            [$res, $err, $errno] = $runCurl(false);
        }

        // Occasional empty body (busy API / edge) — one short retry.
        if ($res === false || $res === '') {
            usleep(250000);
            [$res, $err, $errno] = $runCurl(true);
            if (($res === false || $res === '') && $err !== '' && in_array($errno, $sslErrnos, true)) {
                [$res, $err] = $runCurl(false);
            }
        }

        if ($res !== false && $res !== '') {
            return [$res, ''];
        }
        if ($err !== '') {
            return [false, $err];
        }
    }

    // Fallback: allow_url_fopen
    if (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 20,
                'header' => "Accept: application/json\r\nUser-Agent: {$userAgent}\r\n",
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);
        $res = @file_get_contents($url, false, $ctx);
        if ($res !== false && $res !== '') {
            return [$res, ''];
        }
        $ctxInsecure = stream_context_create([
            'http' => [
                'timeout' => 20,
                'header' => "Accept: application/json\r\nUser-Agent: {$userAgent}\r\n",
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);
        $res = @file_get_contents($url, false, $ctxInsecure);
        if ($res !== false && $res !== '') {
            return [$res, ''];
        }
    }

    return [false, $err ?: 'HTTP fetch failed'];
}

[$raw, $fetchErr] = pincode_fetch_url($url, $pincodeUserAgent);

if ($raw === false || $raw === '') {
    echo json_encode(['success' => false, 'error' => 'Service unavailable']);
    exit;
}

$data = json_decode($raw, true);
if (!$data || !isset($data[0]) || ($data[0]['Status'] ?? '') !== 'Success') {
    echo json_encode(['success' => false, 'error' => 'PIN code not found']);
    exit;
}

// Dense PINs (e.g. 247554 → 29 offices): prefer a Head / Delivery office so state+district stay stable.
$postOffices = $data[0]['PostOffice'] ?? [];
$postOffice = null;
if (is_array($postOffices)) {
    foreach ($postOffices as $po) {
        if (!is_array($po)) {
            continue;
        }
        if (($po['BranchType'] ?? '') === 'Head Post Office' && ($po['DeliveryStatus'] ?? '') === 'Delivery') {
            $postOffice = $po;
            break;
        }
    }
    if (!$postOffice) {
        foreach ($postOffices as $po) {
            if (is_array($po) && ($po['DeliveryStatus'] ?? '') === 'Delivery') {
                $postOffice = $po;
                break;
            }
        }
    }
    if (!$postOffice && isset($postOffices[0]) && is_array($postOffices[0])) {
        $postOffice = $postOffices[0];
    }
}
if (!$postOffice) {
    echo json_encode(['success' => false, 'error' => 'PIN code not found']);
    exit;
}

$officeNames = [];
if (is_array($postOffices)) {
    foreach ($postOffices as $po) {
        if (!is_array($po)) {
            continue;
        }
        $poName = trim((string) ($po['Name'] ?? ''));
        if ($poName !== '' && !in_array($poName, $officeNames, true)) {
            $officeNames[] = $poName;
        }
    }
}

echo json_encode([
    'success' => true,
    'state' => $postOffice['State'] ?? '',
    'city' => $postOffice['District'] ?? $postOffice['Division'] ?? '',
    'district' => $postOffice['District'] ?? '',
    'offices' => $officeNames,
]);
