<?php
/**
 * DEPRECATED: Old PhonePe SDK (OAuth token + checkout/v2/pay). Do NOT use for LIVE.
 * Pay Page flow uses checksum (saltKey/saltIndex) and is implemented in phonepe_create_payment.php
 * which loads include/config.php only. This file must not be included by the Pay Page flow.
 * It contains hardcoded UAT URLs and must not override LIVE config.
 */
function phonepe_get_base_url($isLocal = false) {
    if ($isLocal) {
        return 'https://api-preprod.phonepe.com/apis/pg-sandbox';
    }
    return 'https://api.phonepe.com/apis/pg';
}

function phonepe_get_token($clientId, $clientSecret, $clientVersion, $isLocal = false) {
    $base = phonepe_get_base_url($isLocal);
    $url = $isLocal
        ? $base . '/v1/oauth/token'
        : 'https://api.phonepe.com/apis/identity-manager/v1/oauth/token';

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'client_version' => $clientVersion,
        'grant_type' => 'client_credentials'
    ]));
    if ($isLocal) curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($err) throw new Exception('Token request failed: ' . $err);
    $data = json_decode($res, true);
    if ($code >= 400) {
        $msg = $data['message'] ?? $data['error_description'] ?? 'HTTP ' . $code;
        throw new Exception('PhonePe token error: ' . $msg . (isset($data['message']) ? '' : ' (response: ' . substr($res, 0, 200) . ')'));
    }
    if (empty($data['access_token'])) {
        throw new Exception($data['message'] ?? $data['error_description'] ?? 'Could not get PhonePe token');
    }
    return $data['access_token'];
}

function phonepe_create_payment($token, $merchantOrderId, $amountPaise, $redirectUrl, $isLocal = false) {
    $base = phonepe_get_base_url($isLocal);
    $url = $base . '/checkout/v2/pay';

    // merchantOrderId: max 63 chars, only underscore and hyphen allowed (no spaces, dots, etc.)
    $merchantOrderId = preg_replace('/[^A-Za-z0-9_-]/', '-', substr($merchantOrderId, 0, 63));

    $payload = [
        'merchantOrderId' => $merchantOrderId,
        'amount' => (int) $amountPaise,
        'paymentFlow' => [
            'type' => 'PG_CHECKOUT',
            'merchantUrls' => [
                'redirectUrl' => $redirectUrl
            ]
        ]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: O-Bearer ' . $token
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    if ($isLocal) curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($err) throw new Exception('Payment request failed: ' . $err);
    $data = json_decode($res, true);
    if ($code >= 400) {
        $msg = $data['message'] ?? 'HTTP ' . $code . ' Bad Request';
        throw new Exception('PhonePe: ' . $msg . ' (Add redirect URL to whitelist in PhonePe Dashboard)');
    }
    if (!empty($data['code']) && in_array($data['code'], ['BAD_REQUEST', 'UNAUTHORIZED', 'INTERNAL_SERVER_ERROR'], true)) {
        throw new Exception($data['message'] ?? 'PhonePe payment creation failed');
    }
    if (empty($data['redirectUrl'])) {
        throw new Exception($data['message'] ?? 'No redirect URL from PhonePe');
    }
    return $data['redirectUrl'];
}
