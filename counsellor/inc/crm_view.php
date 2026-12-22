<?php
/**
 * Shared view + query helpers for the counsellor workspace (Stage 3).
 * Reuses the stable Stage-1/2 backend (lead_counsellor_crm.php) — it does NOT
 * duplicate lead storage, statuses, or the activity tracker. Every query is
 * scoped to the logged-in counsellor's assigned leads and uses prepared
 * statements via the existing lead_crm_* helpers.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../include/lead_counsellor_crm.php';
require_once __DIR__ . '/../../include/lead_list_navigation.php';

if (!function_exists('cw_h')) {
    function cw_h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
}

/* ---------------------------------------------------------------------------
 * Friendly call-outcome -> existing DB status mapping.
 * Keeps the stable backend statuses; the UI never invents new ones.
 * ------------------------------------------------------------------------- */
if (!function_exists('cw_outcomes')) {
    /** @return array<string,array<string,mixed>> */
    function cw_outcomes(): array
    {
        return [
            'interested'      => ['label' => 'Connected — Interested',        'status' => 'interested',     'note' => true,  'followup' => 'optional'],
            'follow_up'       => ['label' => 'Connected — Follow-up Required', 'status' => 'follow_up',      'note' => true,  'followup' => 'required'],
            'not_interested'  => ['label' => 'Connected — Not Interested',     'status' => 'not_interested', 'note' => true,  'closure'  => true],
            'callback'        => ['label' => 'Call Back Requested',            'status' => 'follow_up',      'note' => false, 'followup' => 'required'],
            'no_answer'       => ['label' => 'No Answer',                      'status' => 'attempted',      'note' => false, 'followup' => 'optional'],
            'busy'            => ['label' => 'Busy',                           'status' => 'attempted',      'note' => false, 'followup' => 'optional'],
            'switched_off'    => ['label' => 'Switched Off',                   'status' => 'attempted',      'note' => false, 'followup' => 'optional'],
            'wrong_number'    => ['label' => 'Wrong Number',                   'status' => 'fake',           'note' => true,  'reason'   => true],
            'invalid'         => ['label' => 'Invalid / Duplicate Lead',       'status' => 'duplicate',      'note' => true,  'reason'   => true],
            'converted'       => ['label' => 'Admission Confirmed',            'status' => 'converted',      'note' => true,  'conversion' => true],
        ];
    }
}

if (!function_exists('cw_outcome_default_for_status')) {
    /** Best-guess UI outcome to preselect from an existing DB status. */
    function cw_outcome_default_for_status(string $status): string
    {
        $map = [
            'interested' => 'interested', 'follow_up' => 'follow_up', 'not_interested' => 'not_interested',
            'attempted' => 'no_answer', 'converted' => 'converted', 'fake' => 'wrong_number',
            'duplicate' => 'invalid', 'unreachable' => 'no_answer',
        ];
        return $map[$status] ?? '';
    }
}

/* ---------------------------------------------------------------------------
 * Status pill + priority display helpers
 * ------------------------------------------------------------------------- */
if (!function_exists('cw_status_pill_class')) {
    function cw_status_pill_class(string $status): string
    {
        switch ($status) {
            case 'new': case 'assigned': return 's-new';
            case 'contact_pending': case 'attempted': case 'contacted': return 's-progress';
            case 'interested': return 's-interested';
            case 'follow_up': case 'documents_pending': case 'payment_pending': return 's-followup';
            case 'converted': return 's-converted';
            case 'closed': case 'not_interested': return 's-closed';
            case 'fake': case 'duplicate': case 'unreachable': return 's-bad';
            default: return 's-progress';
        }
    }
}

if (!function_exists('cw_priority_class')) {
    function cw_priority_class(string $p): string
    {
        switch (strtolower($p)) {
            case 'urgent': return 'p-urgent';
            case 'high': return 'p-high';
            case 'low': return 'p-low';
            default: return 'p-normal';
        }
    }
}

if (!function_exists('cw_wa_url')) {
    function cw_wa_url(string $mobile, string $course): string
    {
        $digits = preg_replace('/\D+/', '', $mobile);
        if ($digits === '') { return ''; }
        if (strlen($digits) === 10) { $digits = '91' . $digits; }
        return 'https://wa.me/' . $digits . '?text=' . rawurlencode('Regarding your enquiry for ' . $course);
    }
}

if (!function_exists('cw_tel_url')) {
    function cw_tel_url(string $mobile): string
    {
        $digits = preg_replace('/[^\d+]/', '', $mobile);
        return $digits !== '' ? 'tel:' . $digits : '';
    }
}

if (!function_exists('cw_overdue_text')) {
    /** Human "how overdue" using IST lead timestamps (project convention). */
    function cw_overdue_text(?string $followUpAt): string
    {
        if (empty($followUpAt)) { return ''; }
        $ts = strtotime((string) $followUpAt);
        if ($ts === false) { return ''; }
        $diff = time() - $ts;
        if ($diff <= 0) { return ''; }
        $h = intdiv($diff, 3600);
        if ($h < 1) { return intdiv($diff, 60) . 'm overdue'; }
        if ($h < 24) { return $h . 'h overdue'; }
        return intdiv($h, 24) . 'd overdue';
    }
}

if (!function_exists('cw_ist_short')) {
    function cw_ist_short(?string $dt, string $fmt = 'd M, h:i A'): string
    {
        if (empty($dt) || $dt === '0000-00-00 00:00:00') { return ''; }
        $ts = strtotime((string) $dt);
        return $ts ? date($fmt, $ts) : '';
    }
}

/* ---------------------------------------------------------------------------
 * Sort whitelist — never place raw URL values into ORDER BY.
 * ------------------------------------------------------------------------- */
if (!function_exists('cw_sort_whitelist')) {
    /** @return array<string,string> key => safe ORDER BY fragment */
    function cw_sort_whitelist(): array
    {
        return [
            'priority'      => "FIELD(priority,'urgent','high','normal','low') ASC, created_at DESC",
            'followup'      => 'next_follow_up_at IS NULL, next_follow_up_at ASC',
            'newest'        => 'created_at DESC',
            'oldest_uncontacted' => 'last_contacted_at IS NOT NULL, created_at ASC',
            'recent_contact' => 'last_contacted_at IS NULL, last_contacted_at DESC',
            'name'          => 'name ASC',
        ];
    }
}
if (!function_exists('cw_sort_sql')) {
    function cw_sort_sql(string $key): string
    {
        $w = cw_sort_whitelist();
        return $w[$key] ?? $w['priority'];
    }
}

/* ---------------------------------------------------------------------------
 * Counts for sidebar badges / KPI cards (assigned to this counsellor only).
 * ------------------------------------------------------------------------- */
if (!function_exists('cw_queue_counts')) {
    /** @return array<string,int> */
    function cw_queue_counts(mysqli $conn, int $cid): array
    {
        static $cache = [];
        if (isset($cache[$cid])) { return $cache[$cid]; } // memoize: layout + page share one query
        $out = ['new' => 0, 'due_today' => 0, 'overdue' => 0, 'upcoming' => 0, 'interested' => 0,
                'in_progress' => 0, 'contacted_today' => 0, 'converted_month' => 0];
        if ($cid < 1 || !lead_crm_module_ready($conn)) { return $out; }
        $first = lead_crm_pending_first_contact_condition('');
        $dueToday = lead_crm_pending_followup_today_condition('');
        $tomorrow = lead_crm_scheduled_followup_condition('', 'tomorrow');
        $open = 'status IN ' . lead_crm_sql_in_list(lead_crm_open_statuses());
        $inProg = "status IN ('attempted','contacted','follow_up','interested','documents_pending','payment_pending','regular_course_needed','campus_study_needed','regular_campus_needed')";
        $row = lead_crm_prepared_all(
            $conn,
            "SELECT
                SUM($first) AS c_new,
                SUM($dueToday) AS c_due,
                SUM(next_follow_up_at IS NOT NULL AND next_follow_up_at < NOW() AND $open) AS c_over,
                SUM($tomorrow) AS c_up,
                SUM(status='interested') AS c_int,
                SUM($inProg) AS c_prog,
                SUM(DATE(last_contacted_at)=CURDATE()) AS c_contacted,
                SUM(status='converted' AND closed_at IS NOT NULL AND YEAR(closed_at)=YEAR(CURDATE()) AND MONTH(closed_at)=MONTH(CURDATE())) AS c_conv_m
             FROM seo_leads WHERE assigned_counsellor_id = ?",
            'i',
            [$cid]
        )[0] ?? [];
        $out['new'] = (int) ($row['c_new'] ?? 0);
        $out['due_today'] = (int) ($row['c_due'] ?? 0);
        $out['overdue'] = (int) ($row['c_over'] ?? 0);
        $out['upcoming'] = (int) ($row['c_up'] ?? 0);
        $out['interested'] = (int) ($row['c_int'] ?? 0);
        $out['in_progress'] = (int) ($row['c_prog'] ?? 0);
        $out['contacted_today'] = (int) ($row['c_contacted'] ?? 0);
        $out['converted_month'] = (int) ($row['c_conv_m'] ?? 0);
        $cache[$cid] = $out;
        return $out;
    }
}

/* ---------------------------------------------------------------------------
 * Priority work queue — one ranked list of actionable open leads.
 * ------------------------------------------------------------------------- */
if (!function_exists('cw_priority_rank_sql')) {
    function cw_priority_rank_sql(string $alias = ''): string
    {
        $p = $alias !== '' ? $alias . '.' : '';
        $open = 'status IN ' . lead_crm_sql_in_list(lead_crm_open_statuses());
        return "CASE
            WHEN {$p}next_follow_up_at IS NOT NULL AND {$p}next_follow_up_at < NOW() AND {$open} THEN 1
            WHEN {$p}next_follow_up_at IS NOT NULL AND DATE({$p}next_follow_up_at)=CURDATE() THEN 2
            WHEN {$p}last_contacted_at IS NULL AND {$p}status IN ('new','assigned','contact_pending') THEN 3
            WHEN {$p}priority IN ('high','urgent') THEN 4
            WHEN {$p}last_contacted_at IS NULL THEN 5
            ELSE 6 END";
    }
}

if (!function_exists('cw_priority_queue')) {
    /**
     * @return list<array<string,mixed>>
     */
    function cw_priority_queue(mysqli $conn, int $cid, int $limit = 15, int $excludeId = 0): array
    {
        if ($cid < 1 || !lead_crm_module_ready($conn)) { return []; }
        $open = 'status IN ' . lead_crm_sql_in_list(lead_crm_open_statuses());
        $rank = cw_priority_rank_sql('');
        $limit = max(1, min(100, $limit));
        $types = 'i';
        $values = [$cid];
        $extra = '';
        if ($excludeId > 0) { $extra = ' AND id <> ?'; $types .= 'i'; $values[] = $excludeId; }
        return lead_crm_prepared_all(
            $conn,
            "SELECT id, reference_no, name, mobile, email, course, state, city, status, priority,
                    next_follow_up_at, last_contacted_at, created_at,
                    ($rank) AS prio_rank
             FROM seo_leads
             WHERE assigned_counsellor_id = ? AND {$open}{$extra}
             ORDER BY prio_rank ASC, COALESCE(next_follow_up_at, created_at) ASC
             LIMIT {$limit}",
            $types,
            $values
        );
    }
}

if (!function_exists('cw_next_actionable_id')) {
    /** Highest-priority actionable lead id for this counsellor (optionally excluding one). */
    function cw_next_actionable_id(mysqli $conn, int $cid, int $excludeId = 0): int
    {
        $q = cw_priority_queue($conn, $cid, 1, $excludeId);
        return $q ? (int) $q[0]['id'] : 0;
    }
}

/* ---------------------------------------------------------------------------
 * Reusable renderers (single source of truth for list rows + mobile cards).
 * ------------------------------------------------------------------------- */
if (!function_exists('cw_lead_actions_html')) {
    function cw_lead_actions_html(array $l, string $base, bool $small = true): string
    {
        $sm = $small ? ' c-btn-sm' : '';
        $tel = cw_tel_url((string) ($l['mobile'] ?? ''));
        $wa = cw_wa_url((string) ($l['mobile'] ?? ''), (string) ($l['course'] ?? ''));
        $id = (int) ($l['id'] ?? 0);
        $returnTo = lead_list_return_url((string) ($_SERVER['REQUEST_URI'] ?? ''), $base . '/leads.php', [$base . '/followups.php', $base . '/dashboard.php']);
        $h = '';
        if ($tel !== '') {
            $h .= '<a class="c-btn c-btn-call c-btn-icon' . $sm . '" href="' . cw_h($tel) . '" title="Call ' . cw_h($l['mobile'] ?? '') . '" aria-label="Call student"><i class="fa fa-phone" aria-hidden="true"></i></a>';
        }
        if ($wa !== '') {
            $h .= '<a class="c-btn c-btn-wa c-btn-icon' . $sm . '" href="' . cw_h($wa) . '" target="_blank" rel="noopener" title="WhatsApp" aria-label="WhatsApp student"><i class="fab fa-whatsapp" aria-hidden="true"></i></a>';
        }
        $h .= '<a class="c-btn c-btn-primary' . $sm . '" href="' . cw_h($base) . '/lead.php?id=' . $id . '&amp;return_to=' . rawurlencode($returnTo) . '">Open</a>';
        return $h;
    }
}

if (!function_exists('cw_render_lead_row')) {
    /** Desktop queue/list row. */
    function cw_render_lead_row(array $l, string $base): void
    {
        $status = (string) ($l['status'] ?? 'new');
        $overdue = cw_overdue_text($l['next_follow_up_at'] ?? null);
        $loc = trim((string) ($l['city'] ?? '') . (empty($l['city']) ? '' : ', ') . (string) ($l['state'] ?? ''), ', ');
        ?>
        <div class="c-lead-row">
            <div class="c-lead-main">
                <div class="c-lead-name"><?= cw_h($l['name'] ?? 'Lead') ?>
                    <span class="c-pill <?= cw_h(cw_status_pill_class($status)) ?>"><?= cw_h(lead_crm_status_label($status)) ?></span>
                    <?php if (!empty($l['priority']) && in_array($l['priority'], ['high', 'urgent'], true)): ?>
                        <span class="c-prio <?= cw_h(cw_priority_class((string) $l['priority'])) ?>"><i class="fa fa-flag" aria-hidden="true"></i> <?= cw_h(lead_crm_priority_labels()[$l['priority']]) ?></span>
                    <?php endif; ?>
                </div>
                <div class="c-lead-meta">
                    <?= cw_h($l['mobile'] ?? '') ?> &middot; <?= cw_h($l['course'] ?? '') ?><?= $loc !== '' ? ' &middot; ' . cw_h($loc) : '' ?>
                    <?php if (!empty($l['next_follow_up_at'])): ?> &middot; Follow-up <?= cw_h(cw_ist_short((string) $l['next_follow_up_at'])) ?><?php endif; ?>
                    <?php if ($overdue !== ''): ?> &middot; <span class="c-overdue"><?= cw_h($overdue) ?></span><?php endif; ?>
                </div>
            </div>
            <div class="c-lead-actions"><?= cw_lead_actions_html($l, $base) ?></div>
        </div>
        <?php
    }
}

if (!function_exists('cw_render_empty')) {
    function cw_render_empty(string $msg, string $icon = 'fa-check-circle'): void
    {
        ?>
        <div class="c-empty">
            <div class="c-empty-icon"><i class="fa <?= cw_h($icon) ?>" aria-hidden="true"></i></div>
            <div><?= cw_h($msg) ?></div>
        </div>
        <?php
    }
}

/* ---------------------------------------------------------------------------
 * Pagination helper (server-side).
 * ------------------------------------------------------------------------- */
if (!function_exists('cw_page_sizes')) {
    function cw_page_sizes(): array { return [20, 50, 100]; }
}
if (!function_exists('cw_clamp_per_page')) {
    function cw_clamp_per_page($v): int
    {
        $v = (int) $v;
        return in_array($v, cw_page_sizes(), true) ? $v : 20;
    }
}
if (!function_exists('cw_render_pager')) {
    /** @param array<string,string|int> $baseParams query params to preserve (without 'p') */
    function cw_render_pager(int $total, int $page, int $perPage, array $baseParams, string $script): void
    {
        $pages = (int) max(1, ceil($total / max(1, $perPage)));
        if ($pages <= 1) { return; }
        $mk = function (int $p) use ($baseParams, $script): string {
            $q = $baseParams; $q['p'] = $p;
            return cw_h($script . '?' . http_build_query($q));
        };
        echo '<nav class="c-pager" aria-label="Pagination">';
        echo '<a class="' . ($page <= 1 ? 'is-disabled' : '') . '" href="' . $mk(max(1, $page - 1)) . '" rel="prev">&laquo; Prev</a>';
        $start = max(1, $page - 2); $end = min($pages, $page + 2);
        if ($start > 1) { echo '<a href="' . $mk(1) . '">1</a>'; if ($start > 2) { echo '<span class="is-disabled">…</span>'; } }
        for ($i = $start; $i <= $end; $i++) {
            echo $i === $page ? '<span class="is-active" aria-current="page">' . $i . '</span>' : '<a href="' . $mk($i) . '">' . $i . '</a>';
        }
        if ($end < $pages) { if ($end < $pages - 1) { echo '<span class="is-disabled">…</span>'; } echo '<a href="' . $mk($pages) . '">' . $pages . '</a>'; }
        echo '<a class="' . ($page >= $pages ? 'is-disabled' : '') . '" href="' . $mk(min($pages, $page + 1)) . '" rel="next">Next &raquo;</a>';
        echo '</nav>';
    }
}
