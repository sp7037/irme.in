<?php
declare(strict_types=1);

require_once __DIR__ . '/seo_leads_schema.php';

if (!function_exists('lead_crm_h')) {
    function lead_crm_h(string $v): string
    {
        return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('lead_crm_table_exists')) {
    function lead_crm_table_exists(mysqli $conn, string $table): bool
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            return false;
        }
        $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, 's', $table);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $count);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        return (int) $count > 0;
    }
}

if (!function_exists('lead_crm_column_exists')) {
    function lead_crm_column_exists(mysqli $conn, string $table, string $column): bool
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
            return false;
        }
        $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, 'ss', $table, $column);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $count);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        return (int) $count > 0;
    }
}

if (!function_exists('lead_crm_module_ready')) {
    function lead_crm_module_ready(mysqli $conn): bool
    {
        return lead_crm_table_exists($conn, 'counsellors')
            && lead_crm_table_exists($conn, 'lead_assignments')
            && lead_crm_table_exists($conn, 'lead_activities')
            && lead_crm_column_exists($conn, 'seo_leads', 'assigned_counsellor_id')
            && lead_crm_column_exists($conn, 'seo_leads', 'next_follow_up_at');
    }
}

if (!function_exists('lead_crm_priority_labels')) {
    function lead_crm_priority_labels(): array
    {
        return ['normal' => 'Normal', 'high' => 'Important', 'urgent' => 'Urgent', 'low' => 'Low'];
    }
}

if (!function_exists('lead_crm_statuses')) {
    /**
     * @return array<string,string>
     */
    function lead_crm_statuses(): array
    {
        return [
            'new' => 'New',
            'assigned' => 'Assigned',
            'contact_pending' => 'Contact pending',
            'attempted' => 'Attempted',
            'contacted' => 'Contacted',
            'follow_up' => 'Follow-up',
            'interested' => 'Interested',
            'documents_pending' => 'Documents pending',
            'payment_pending' => 'Payment pending',
            'converted' => 'Converted',
            'not_interested' => 'Not interested',
            'course_not_available' => 'Course not available',
            'regular_course_needed' => 'Regular course needed',
            'campus_study_needed' => 'Campus study needed',
            'regular_campus_needed' => 'Regular campus classes needed',
            'fake' => 'Fake/invalid',
            'duplicate' => 'Duplicate',
            'unreachable' => 'Unreachable',
            'closed' => 'Closed',
        ];
    }
}

if (!function_exists('lead_crm_status_label')) {
    function lead_crm_status_label(string $status): string
    {
        $all = lead_crm_statuses();
        return $all[$status] ?? ucwords(str_replace('_', ' ', $status));
    }
}

if (!function_exists('lead_crm_allowed_statuses')) {
    /**
     * @return list<string>
     */
    function lead_crm_allowed_statuses(): array
    {
        return array_keys(lead_crm_statuses());
    }
}

if (!function_exists('lead_crm_open_statuses')) {
    /**
     * @return list<string>
     */
    function lead_crm_open_statuses(): array
    {
        return [
            'new',
            'assigned',
            'contact_pending',
            'attempted',
            'contacted',
            'follow_up',
            'interested',
            'documents_pending',
            'payment_pending',
            'regular_course_needed',
            'campus_study_needed',
            'regular_campus_needed',
        ];
    }
}

if (!function_exists('lead_crm_sql_in_list')) {
    /**
     * @param list<string> $values
     */
    function lead_crm_sql_in_list(array $values): string
    {
        $quoted = array_map(static fn(string $v): string => "'" . str_replace("'", "''", $v) . "'", $values);

        return '(' . implode(',', $quoted) . ')';
    }
}

if (!function_exists('lead_crm_pending_first_contact_condition')) {
    function lead_crm_pending_first_contact_condition(string $alias = 'sl'): string
    {
        $p = preg_match('/^[a-zA-Z0-9_]+$/', $alias) ? $alias . '.' : '';

        return $p . 'assigned_counsellor_id IS NOT NULL'
            . ' AND ' . $p . 'last_contacted_at IS NULL'
            . ' AND ' . $p . 'status IN ' . lead_crm_sql_in_list(['new', 'assigned', 'contact_pending']);
    }
}

if (!function_exists('lead_crm_pending_followup_today_condition')) {
    function lead_crm_pending_followup_today_condition(string $alias = 'sl'): string
    {
        $p = preg_match('/^[a-zA-Z0-9_]+$/', $alias) ? $alias . '.' : '';

        return $p . 'next_follow_up_at IS NOT NULL'
            . ' AND DATE(' . $p . 'next_follow_up_at)=CURDATE()'
            . ' AND (' . $p . 'last_contacted_at IS NULL OR DATE(' . $p . 'last_contacted_at)<CURDATE())'
            . ' AND ' . $p . 'status IN ' . lead_crm_sql_in_list(lead_crm_open_statuses());
    }
}

if (!function_exists('lead_crm_scheduled_followup_condition')) {
    function lead_crm_scheduled_followup_condition(string $alias = 'sl', string $day = 'today'): string
    {
        $p = preg_match('/^[a-zA-Z0-9_]+$/', $alias) ? $alias . '.' : '';
        $dateExpr = $day === 'tomorrow' ? 'DATE_ADD(CURDATE(), INTERVAL 1 DAY)' : 'CURDATE()';

        return $p . 'next_follow_up_at IS NOT NULL'
            . ' AND DATE(' . $p . 'next_follow_up_at)=' . $dateExpr
            . ' AND ' . $p . 'status IN ' . lead_crm_sql_in_list(lead_crm_open_statuses());
    }
}

if (!function_exists('lead_crm_bind_dynamic')) {
    /**
     * @param list<mixed> $values
     */
    function lead_crm_bind_dynamic(mysqli_stmt $stmt, string $types, array &$values): bool
    {
        $args = [$types];
        foreach ($values as $k => $v) {
            $args[] = &$values[$k];
        }
        return (bool) call_user_func_array([$stmt, 'bind_param'], $args);
    }
}

if (!function_exists('lead_crm_fetch_all')) {
    /**
     * @return list<array<string,mixed>>
     */
    function lead_crm_fetch_all(mysqli_stmt $stmt): array
    {
        $res = mysqli_stmt_get_result($stmt);
        $rows = [];
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $rows[] = $row;
            }
        }
        return $rows;
    }
}

if (!function_exists('lead_crm_fetch_one_prepared')) {
    /**
     * @param list<mixed> $values
     * @return array<string,mixed>|null
     */
    function lead_crm_fetch_one_prepared(mysqli $conn, string $sql, string $types = '', array $values = []): ?array
    {
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            return null;
        }
        if ($types !== '') {
            lead_crm_bind_dynamic($stmt, $types, $values);
        }
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        return $row ?: null;
    }
}

if (!function_exists('lead_crm_prepared_all')) {
    /**
     * @param list<mixed> $values
     * @return list<array<string,mixed>>
     */
    function lead_crm_prepared_all(mysqli $conn, string $sql, string $types = '', array $values = []): array
    {
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            return [];
        }
        if ($types !== '') {
            lead_crm_bind_dynamic($stmt, $types, $values);
        }
        mysqli_stmt_execute($stmt);
        $rows = lead_crm_fetch_all($stmt);
        mysqli_stmt_close($stmt);

        return $rows;
    }
}

if (!function_exists('lead_crm_admin_id')) {
    function lead_crm_admin_id(): int
    {
        return (int) ($_SESSION['aid'] ?? $_SESSION['userid'] ?? 0);
    }
}

if (!function_exists('lead_crm_admin_csrf')) {
    function lead_crm_admin_csrf(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['seo_admin_csrf'])) {
            $_SESSION['seo_admin_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['seo_admin_csrf'];
    }
}

if (!function_exists('lead_crm_admin_csrf_ok')) {
    function lead_crm_admin_csrf_ok(string $token): bool
    {
        $known = (string) ($_SESSION['seo_admin_csrf'] ?? '');
        return $known !== '' && hash_equals($known, $token);
    }
}

if (!function_exists('lead_crm_log_activity')) {
    function lead_crm_log_activity(
        mysqli $conn,
        int $leadId,
        ?int $counsellorId,
        ?int $adminId,
        string $actorType,
        string $activityType,
        ?string $oldValue,
        ?string $newValue,
        ?string $note,
        ?string $followUpAt = null
    ): void {
        if (!lead_crm_table_exists($conn, 'lead_activities')) {
            return;
        }
        $stmt = mysqli_prepare($conn, 'INSERT INTO lead_activities
            (lead_id, counsellor_id, admin_id, actor_type, activity_type, old_value, new_value, note, follow_up_at, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
        if (!$stmt) {
            return;
        }
        $cid = $counsellorId;
        $aid = $adminId;
        mysqli_stmt_bind_param($stmt, 'iiissssss', $leadId, $cid, $aid, $actorType, $activityType, $oldValue, $newValue, $note, $followUpAt);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

if (!function_exists('lead_crm_active_counsellors')) {
    /**
     * @return list<array<string,mixed>>
     */
    function lead_crm_active_counsellors(mysqli $conn): array
    {
        if (!lead_crm_table_exists($conn, 'counsellors')) {
            return [];
        }
        $stmt = mysqli_prepare($conn, "SELECT id, counsellor_code, full_name, mobile, email FROM counsellors WHERE status = 'active' ORDER BY full_name ASC");
        if (!$stmt) {
            return [];
        }
        mysqli_stmt_execute($stmt);
        $rows = lead_crm_fetch_all($stmt);
        mysqli_stmt_close($stmt);
        return $rows;
    }
}

if (!function_exists('lead_crm_get_counsellor')) {
    function lead_crm_get_counsellor(mysqli $conn, int $id): ?array
    {
        return lead_crm_fetch_one_prepared($conn, 'SELECT * FROM counsellors WHERE id = ? LIMIT 1', 'i', [$id]);
    }
}

if (!function_exists('lead_crm_get_active_assignment')) {
    function lead_crm_get_active_assignment(mysqli $conn, int $leadId): ?array
    {
        if (!lead_crm_table_exists($conn, 'lead_assignments')) {
            return null;
        }
        return lead_crm_fetch_one_prepared(
            $conn,
            "SELECT la.*, c.full_name AS counsellor_name, c.email AS counsellor_email, c.mobile AS counsellor_mobile
             FROM lead_assignments la
             LEFT JOIN counsellors c ON c.id = la.counsellor_id
             WHERE la.lead_id = ? AND la.assignment_status = 'active'
             ORDER BY la.id DESC LIMIT 1",
            'i',
            [$leadId]
        );
    }
}

if (!function_exists('lead_crm_assign_lead')) {
    /**
     * @return array{ok:bool,error?:string}
     */
    function lead_crm_assign_lead(mysqli $conn, int $leadId, int $counsellorId, int $adminId, string $reason = ''): array
    {
        if (!lead_crm_module_ready($conn)) {
            return ['ok' => false, 'error' => 'Counsellor CRM migration has not been applied.'];
        }
        if ($leadId < 1 || $counsellorId < 1) {
            return ['ok' => false, 'error' => 'Invalid lead or counsellor.'];
        }
        $lead = lead_crm_fetch_one_prepared($conn, 'SELECT id, assigned_counsellor_id, assigned_to FROM seo_leads WHERE id = ? LIMIT 1', 'i', [$leadId]);
        if (!$lead) {
            return ['ok' => false, 'error' => 'Lead not found.'];
        }
        $c = lead_crm_fetch_one_prepared($conn, "SELECT id, full_name FROM counsellors WHERE id = ? AND status = 'active' LIMIT 1", 'i', [$counsellorId]);
        if (!$c) {
            return ['ok' => false, 'error' => 'Select an active counsellor.'];
        }
        $active = lead_crm_get_active_assignment($conn, $leadId);
        $oldName = $active ? (string) ($active['counsellor_name'] ?? '') : (string) ($lead['assigned_to'] ?? '');
        if ($active && (int) $active['counsellor_id'] === $counsellorId) {
            return ['ok' => true];
        }
        if ($active && trim($reason) === '') {
            return ['ok' => false, 'error' => 'Reassignment reason is required.'];
        }

        $stmt = mysqli_prepare($conn, "UPDATE lead_assignments SET assignment_status = 'reassigned', unassigned_at = NOW(), reassignment_reason = ?, updated_at = NOW() WHERE lead_id = ? AND assignment_status = 'active'");
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Could not update previous assignment.'];
        }
        mysqli_stmt_bind_param($stmt, 'si', $reason, $leadId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conn, 'INSERT INTO lead_assignments (lead_id, counsellor_id, assigned_by, assigned_at, assignment_status, reassignment_reason, created_at, updated_at) VALUES (?, ?, ?, NOW(), "active", ?, NOW(), NOW())');
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Could not assign lead.'];
        }
        mysqli_stmt_bind_param($stmt, 'iiis', $leadId, $counsellorId, $adminId, $reason);
        mysqli_stmt_execute($stmt);
        $ok = mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
        if (!$ok) {
            return ['ok' => false, 'error' => 'Could not assign lead.'];
        }

        $newName = (string) $c['full_name'];
        $newStatus = ((string) ($lead['assigned_counsellor_id'] ?? '') === '' && (string) ($lead['assigned_to'] ?? '') === '') ? 'assigned' : null;
        if ($newStatus !== null) {
            $stmt = mysqli_prepare($conn, 'UPDATE seo_leads SET assigned_counsellor_id = ?, assigned_to = ?, status = ?, updated_at = NOW() WHERE id = ? LIMIT 1');
            mysqli_stmt_bind_param($stmt, 'issi', $counsellorId, $newName, $newStatus, $leadId);
        } else {
            $stmt = mysqli_prepare($conn, 'UPDATE seo_leads SET assigned_counsellor_id = ?, assigned_to = ?, updated_at = NOW() WHERE id = ? LIMIT 1');
            mysqli_stmt_bind_param($stmt, 'isi', $counsellorId, $newName, $leadId);
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        lead_crm_log_activity(
            $conn,
            $leadId,
            $counsellorId,
            $adminId,
            'admin',
            $active ? 'reassigned' : 'assigned',
            $oldName !== '' ? $oldName : null,
            $newName,
            $reason !== '' ? $reason : null,
            null
        );

        return ['ok' => true];
    }
}

if (!function_exists('lead_crm_format_followup')) {
    function lead_crm_format_followup(string $date, string $time)
    {
        $date = trim($date);
        $time = trim($time);
        if ($date === '') {
            return null;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        if ($time === '') {
            $time = '09:00';
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
            return false;
        }
        return $date . ' ' . $time . ':00';
    }
}

if (!function_exists('lead_crm_update_lead')) {
    /**
     * @return array{ok:bool,error?:string}
     */
    function lead_crm_update_lead(mysqli $conn, array $post, string $actorType, int $actorId, ?int $forcedCounsellorId = null): array
    {
        if (!lead_crm_module_ready($conn)) {
            return ['ok' => false, 'error' => 'Counsellor CRM migration has not been applied.'];
        }
        $leadId = (int) ($post['lead_id'] ?? 0);
        if ($leadId < 1) {
            return ['ok' => false, 'error' => 'Invalid lead.'];
        }
        $lead = lead_crm_fetch_one_prepared($conn, 'SELECT * FROM seo_leads WHERE id = ? LIMIT 1', 'i', [$leadId]);
        if (!$lead) {
            return ['ok' => false, 'error' => 'Lead not found.'];
        }
        if ($forcedCounsellorId !== null && (int) ($lead['assigned_counsellor_id'] ?? 0) !== $forcedCounsellorId) {
            return ['ok' => false, 'error' => 'Lead is not assigned to this counsellor.'];
        }

        $status = trim((string) ($post['status'] ?? ($lead['status'] ?? 'new')));
        if (!in_array($status, lead_crm_allowed_statuses(), true)) {
            return ['ok' => false, 'error' => 'Invalid status.'];
        }

        $followUpAt = lead_crm_format_followup((string) ($post['followup_date'] ?? ''), (string) ($post['followup_time'] ?? ''));
        if ($followUpAt === false) {
            return ['ok' => false, 'error' => 'Invalid follow-up date or time.'];
        }
        $note = trim((string) ($post['notes'] ?? ''));
        $closureReason = trim((string) ($post['closure_reason'] ?? ''));
        $convType = trim((string) ($post['conversion_type'] ?? ''));
        $contactMethod = trim((string) ($post['contact_method'] ?? ''));
        $priority = trim((string) ($post['priority'] ?? ($lead['priority'] ?? 'normal')));
        $leadQuality = trim((string) ($post['lead_quality'] ?? ''));
        $cvRaw = trim((string) ($post['converted_value'] ?? ''));
        $convertedValue = null;

        if ($status === 'follow_up' && $followUpAt === null) {
            return ['ok' => false, 'error' => 'Follow-up status requires a next follow-up date.'];
        }
        if ($status === 'fake' && $closureReason === '' && $note === '') {
            return ['ok' => false, 'error' => 'Fake/invalid status requires a reason.'];
        }
        if ($status === 'closed' && $closureReason === '' && $note === '') {
            return ['ok' => false, 'error' => 'Closed status requires a closing note.'];
        }
        if ($status === 'converted') {
            if ($convType === '') {
                return ['ok' => false, 'error' => 'Converted status requires a conversion type.'];
            }
            if ($cvRaw === '' || !is_numeric($cvRaw)) {
                return ['ok' => false, 'error' => 'Converted status requires a numeric converted value.'];
            }
        }
        if ($cvRaw !== '') {
            if (!is_numeric($cvRaw)) {
                return ['ok' => false, 'error' => 'Converted value must be numeric.'];
            }
            $convertedValue = number_format((float) $cvRaw, 2, '.', '');
        }

        $legacyFollowup = $followUpAt !== null ? substr($followUpAt, 0, 10) : null;
        $nowPrefix = '[' . date('Y-m-d H:i:s') . ' ' . $actorType . '] ';
        $oldNotes = (string) ($lead['notes'] ?? '');
        $newNotes = $oldNotes;
        if ($note !== '') {
            $newNotes = trim($oldNotes . "\n" . $nowPrefix . $note);
        }
        $closedAt = in_array($status, ['closed', 'fake', 'duplicate'], true) ? date('Y-m-d H:i:s') : null;

        $stmt = mysqli_prepare($conn, 'UPDATE seo_leads SET
            status = ?,
            followup_date = ?,
            next_follow_up_at = ?,
            priority = ?,
            contact_method = ?,
            lead_quality = ?,
            notes = ?,
            closure_reason = ?,
            conversion_type = ?,
            converted_value = ?,
            last_contacted_at = NOW(),
            closed_at = ?,
            updated_at = NOW()
            WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Could not prepare lead update.'];
        }
        mysqli_stmt_bind_param(
            $stmt,
            'sssssssssssi',
            $status,
            $legacyFollowup,
            $followUpAt,
            $priority,
            $contactMethod,
            $leadQuality,
            $newNotes,
            $closureReason,
            $convType,
            $convertedValue,
            $closedAt,
            $leadId
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $adminId = $actorType === 'admin' ? $actorId : null;
        $counsellorId = $actorType === 'counsellor' ? $actorId : (int) ($lead['assigned_counsellor_id'] ?? 0);
        if ($counsellorId < 1) {
            $counsellorId = null;
        }

        if ((string) ($lead['status'] ?? '') !== $status) {
            lead_crm_log_activity($conn, $leadId, $counsellorId, $adminId, $actorType, 'status_changed', (string) ($lead['status'] ?? ''), $status, $note !== '' ? $note : null, $followUpAt);
        }
        if ($note !== '') {
            lead_crm_log_activity($conn, $leadId, $counsellorId, $adminId, $actorType, 'note_added', null, null, $note, $followUpAt);
        }
        if ($followUpAt !== null) {
            lead_crm_log_activity($conn, $leadId, $counsellorId, $adminId, $actorType, 'follow_up_scheduled', (string) ($lead['next_follow_up_at'] ?? $lead['followup_date'] ?? ''), $followUpAt, $note !== '' ? $note : null, $followUpAt);
        }
        if ($status === 'converted') {
            lead_crm_log_activity($conn, $leadId, $counsellorId, $adminId, $actorType, 'conversion_recorded', (string) ($lead['converted_value'] ?? ''), (string) $convertedValue, $convType, null);
        }
        if (in_array($status, ['closed', 'fake', 'duplicate'], true)) {
            lead_crm_log_activity($conn, $leadId, $counsellorId, $adminId, $actorType, 'closed', null, $status, $closureReason !== '' ? $closureReason : $note, null);
        }

        return ['ok' => true];
    }
}

if (!function_exists('lead_crm_get_lead_detail')) {
    function lead_crm_get_lead_detail(mysqli $conn, int $leadId, ?int $counsellorOwnerId = null): ?array
    {
        $sql = "SELECT sl.*, c.full_name AS counsellor_name, c.email AS counsellor_email, c.mobile AS counsellor_mobile
                FROM seo_leads sl
                LEFT JOIN counsellors c ON c.id = sl.assigned_counsellor_id
                WHERE sl.id = ?";
        $types = 'i';
        $values = [$leadId];
        if ($counsellorOwnerId !== null) {
            $sql .= ' AND sl.assigned_counsellor_id = ?';
            $types .= 'i';
            $values[] = $counsellorOwnerId;
        }
        $sql .= ' LIMIT 1';
        $lead = lead_crm_fetch_one_prepared($conn, $sql, $types, $values);
        if (!$lead) {
            return null;
        }
        $stmt = mysqli_prepare($conn, 'SELECT la.*, c.full_name AS counsellor_name FROM lead_assignments la LEFT JOIN counsellors c ON c.id = la.counsellor_id WHERE la.lead_id = ? ORDER BY la.assigned_at DESC, la.id DESC');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $leadId);
            mysqli_stmt_execute($stmt);
            $lead['assignments'] = lead_crm_fetch_all($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $lead['assignments'] = [];
        }
        $stmt = mysqli_prepare($conn, 'SELECT la.*, c.full_name AS counsellor_name FROM lead_activities la LEFT JOIN counsellors c ON c.id = la.counsellor_id WHERE la.lead_id = ? ORDER BY la.created_at DESC, la.id DESC LIMIT 100');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $leadId);
            mysqli_stmt_execute($stmt);
            $lead['activities'] = lead_crm_fetch_all($stmt);
            mysqli_stmt_close($stmt);
        } else {
            $lead['activities'] = [];
        }
        return $lead;
    }
}

if (!function_exists('lead_crm_csv_cell')) {
    function lead_crm_csv_cell($value): string
    {
        $s = (string) $value;
        return preg_match('/^[=+\-@]/', $s) ? "'" . $s : $s;
    }
}

if (!function_exists('counsellor_secure_session_start')) {
    function counsellor_secure_session_start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if (!headers_sent()) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        session_name('IRME_COUNSELLOR');
        session_start();
    }
}

if (!function_exists('counsellor_base_path')) {
    function counsellor_base_path(): string
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        return (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false) ? '/irme.in/counsellor' : '/counsellor';
    }
}

if (!function_exists('counsellor_require_login')) {
    function counsellor_require_login(mysqli $conn): array
    {
        counsellor_secure_session_start();
        $base = counsellor_base_path();
        $id = (int) ($_SESSION['counsellor_id'] ?? 0);
        $last = (int) ($_SESSION['counsellor_last_seen'] ?? 0);
        if ($id < 1 || ($last > 0 && time() - $last > 1800)) {
            $_SESSION = [];
            session_destroy();
            header('Location: ' . $base . '/login.php');
            exit;
        }
        $_SESSION['counsellor_last_seen'] = time();
        $c = lead_crm_fetch_one_prepared($conn, "SELECT * FROM counsellors WHERE id = ? AND status = 'active' LIMIT 1", 'i', [$id]);
        if (!$c) {
            $_SESSION = [];
            session_destroy();
            header('Location: ' . $base . '/login.php');
            exit;
        }
        return $c;
    }
}

if (!function_exists('counsellor_csrf')) {
    function counsellor_csrf(): string
    {
        counsellor_secure_session_start();
        if (empty($_SESSION['counsellor_csrf'])) {
            $_SESSION['counsellor_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['counsellor_csrf'];
    }
}

if (!function_exists('counsellor_csrf_ok')) {
    function counsellor_csrf_ok(string $token): bool
    {
        $known = (string) ($_SESSION['counsellor_csrf'] ?? '');
        return $known !== '' && hash_equals($known, $token);
    }
}
