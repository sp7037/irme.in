<?php
/**
 * Admin CRM updates for seo_leads (POST handlers).
 */

declare(strict_types=1);

require_once __DIR__ . '/lead_capture.php';
require_once __DIR__ . '/seo_leads_schema.php';
require_once __DIR__ . '/lead_counsellor_crm.php';

if (!function_exists('seo_leads_admin_csrf_ok')) {
    function seo_leads_admin_csrf_ok(string $token): bool
    {
        $t = (string) ($_SESSION['seo_admin_csrf'] ?? '');

        return $t !== '' && hash_equals($t, $token);
    }
}

if (!function_exists('seo_leads_process_crm_update')) {
    /**
     * @return array{ok:bool, error?:string}
     */
    function seo_leads_process_crm_update(mysqli $conn, array $post): array
    {
        $csrf = (string) ($post['csrf_token'] ?? '');
        if (!seo_leads_admin_csrf_ok($csrf)) {
            return ['ok' => false, 'error' => 'Invalid security token. Refresh the page and try again.'];
        }

        $id = (int) ($post['lead_id'] ?? 0);
        if ($id < 1) {
            return ['ok' => false, 'error' => 'Invalid lead.'];
        }

        if (lead_crm_module_ready($conn)) {
            return lead_crm_update_lead($conn, $post, 'admin', (int) ($_SESSION['aid'] ?? 0), null);
        }

        $status = trim((string) ($post['status'] ?? ''));
        if (!in_array($status, seo_leads_allowed_statuses(), true)) {
            return ['ok' => false, 'error' => 'Invalid status.'];
        }

        $notes = (string) ($post['notes'] ?? '');
        if (strlen($notes) > 65535) {
            $notes = substr($notes, 0, 65535);
        }

        $followup = trim((string) ($post['followup_date'] ?? ''));
        if ($followup !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $followup)) {
            return ['ok' => false, 'error' => 'Invalid follow-up date.'];
        }

        $assigned = lead_capture_trunc(trim((string) ($post['assigned_to'] ?? '')), 100);
        $convType = lead_capture_trunc(trim((string) ($post['conversion_type'] ?? '')), 100);

        $cvRaw = trim((string) ($post['converted_value'] ?? ''));
        $cvSql = 'NULL';
        if ($cvRaw !== '') {
            if (!is_numeric($cvRaw)) {
                return ['ok' => false, 'error' => 'Converted value must be a number.'];
            }
            $cvSql = sprintf('%.2f', (float) $cvRaw);
        }

        $convertedValue = $cvSql === 'NULL' ? null : $cvSql;
        $followupValue = $followup === '' ? null : $followup;
        $stmt = mysqli_prepare(
            $conn,
            'UPDATE seo_leads SET status = ?, notes = ?, followup_date = ?, assigned_to = ?, conversion_type = ?, converted_value = ?, last_contacted_at = NOW() WHERE id = ? LIMIT 1'
        );
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Could not save. Try again.'];
        }
        mysqli_stmt_bind_param($stmt, 'ssssssi', $status, $notes, $followupValue, $assigned, $convType, $convertedValue, $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if (!$ok) {
            return ['ok' => false, 'error' => 'Could not save. Try again.'];
        }

        return ['ok' => true];
    }
}

if (!function_exists('seo_leads_log_delete_action')) {
    function seo_leads_log_delete_action(int $leadId, string $adminLabel): void
    {
        $logFile = __DIR__ . '/../tmp/seo_lead_admin_delete.log';
        $dir = dirname($logFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $line = '[' . date('Y-m-d H:i:s') . '] deleted lead_id=' . $leadId
            . ' by=' . str_replace(["\r", "\n"], ' ', $adminLabel)
            . PHP_EOL;
        @file_put_contents($logFile, $line, FILE_APPEND);
    }
}

if (!function_exists('seo_leads_process_delete')) {
    /**
     * Hard delete one row. Call only from admin pages after bootstrap (session aid + CSRF).
     *
     * @return array{ok:bool, error?:string}
     */
    function seo_leads_process_delete(mysqli $conn, array $post): array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return ['ok' => false, 'error' => 'Lead could not be deleted.'];
        }

        if (empty($_SESSION['aid']) || (string) ($_SESSION['type'] ?? '1') !== '1') {
            return ['ok' => false, 'error' => 'Unauthorized.'];
        }

        $csrf = (string) ($post['csrf_token'] ?? '');
        if (!seo_leads_admin_csrf_ok($csrf)) {
            return ['ok' => false, 'error' => 'Invalid security token. Refresh the page and try again.'];
        }

        if (trim((string) ($post['action'] ?? '')) !== 'delete_lead') {
            return ['ok' => false, 'error' => 'Invalid action.'];
        }

        $id = (int) ($post['lead_id'] ?? 0);
        if ($id < 1) {
            return ['ok' => false, 'error' => 'Lead could not be deleted.'];
        }

        $stmt = mysqli_prepare($conn, 'SELECT id FROM seo_leads WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Lead could not be deleted.'];
        }
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $foundId = null;
        mysqli_stmt_bind_result($stmt, $foundId);
        $exists = mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if (!$exists) {
            return ['ok' => false, 'error' => 'Lead could not be deleted.'];
        }

        $stmt = mysqli_prepare($conn, 'DELETE FROM seo_leads WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Lead could not be deleted.'];
        }
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($affected < 1) {
            return ['ok' => false, 'error' => 'Lead could not be deleted.'];
        }

        $adminLabel = trim((string) ($_SESSION['username'] ?? 'Admin')) . ' (aid ' . (int) ($_SESSION['aid'] ?? 0) . ')';
        seo_leads_log_delete_action($id, $adminLabel);

        return ['ok' => true];
    }
}
