<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';
require_once __DIR__ . '/../include/counsellor_activity.php';
require_once __DIR__ . '/inc/crm_view.php';

function counsellor_h(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

/**
 * Build the sidebar navigation model. Only entries backed by the current
 * status model are shown. Badge counts come from cw_queue_counts().
 * @param array<string,int> $counts
 * @return list<array<string,mixed>>
 */
function counsellor_nav_model(string $base, array $counts): array
{
    return [
        ['section' => 'Workspace'],
        ['key' => 'dashboard', 'label' => 'Dashboard',   'icon' => 'fa-gauge-high',   'href' => $base . '/dashboard.php'],
        ['key' => 'leads',     'label' => 'My Leads',     'icon' => 'fa-users',        'href' => $base . '/leads.php'],
        ['section' => 'Follow-ups'],
        ['key' => 'fu_today',  'label' => 'Due Today',    'icon' => 'fa-calendar-day', 'href' => $base . '/followups.php?view=today',    'badge' => $counts['due_today'] ?? 0],
        ['key' => 'fu_over',   'label' => 'Overdue',      'icon' => 'fa-triangle-exclamation', 'href' => $base . '/followups.php?view=overdue', 'badge' => $counts['overdue'] ?? 0],
        ['key' => 'fu_up',     'label' => 'Upcoming',     'icon' => 'fa-calendar-plus','href' => $base . '/followups.php?view=upcoming'],
        ['section' => 'Pipeline'],
        ['key' => 'new',       'label' => 'New Leads',    'icon' => 'fa-inbox',        'href' => $base . '/leads.php?quick=new',        'badge' => $counts['new'] ?? 0, 'badge_warn' => true],
        ['key' => 'interested','label' => 'Interested',   'icon' => 'fa-star',         'href' => $base . '/leads.php?status=interested'],
        ['key' => 'inprogress','label' => 'In Progress',  'icon' => 'fa-spinner',      'href' => $base . '/leads.php?quick=in_progress'],
        ['key' => 'converted', 'label' => 'Converted',    'icon' => 'fa-circle-check', 'href' => $base . '/leads.php?status=converted'],
        ['key' => 'closed',    'label' => 'Closed / Not Interested', 'icon' => 'fa-circle-xmark', 'href' => $base . '/leads.php?quick=closed'],
        ['section' => 'Account'],
        ['key' => 'activity',  'label' => 'My Activity',  'icon' => 'fa-chart-line',   'href' => $base . '/my_activity.php'],
        ['key' => 'profile',   'label' => 'Profile',      'icon' => 'fa-user',         'href' => $base . '/profile.php'],
        ['key' => 'logout',    'label' => 'Logout',       'icon' => 'fa-right-from-bracket', 'href' => $base . '/logout.php'],
    ];
}

function counsellor_active_key(): string
{
    $s = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $view = (string) ($_GET['view'] ?? '');
    $quick = (string) ($_GET['quick'] ?? '');
    $status = (string) ($_GET['status'] ?? '');
    if ($s === 'dashboard.php') { return 'dashboard'; }
    if ($s === 'followups.php') { return $view === 'overdue' ? 'fu_over' : ($view === 'upcoming' ? 'fu_up' : 'fu_today'); }
    if ($s === 'my_activity.php') { return 'activity'; }
    if ($s === 'profile.php' || $s === 'change_password.php') { return 'profile'; }
    if ($s === 'leads.php' || $s === 'lead.php') {
        if ($quick === 'new') { return 'new'; }
        if ($quick === 'in_progress') { return 'inprogress'; }
        if ($quick === 'closed') { return 'closed'; }
        if ($status === 'interested') { return 'interested'; }
        if ($status === 'converted') { return 'converted'; }
        return 'leads';
    }
    return '';
}

function counsellor_layout_top(string $title, array $counsellor = [], string $active = ''): void
{
    global $conn;
    $base = counsellor_base_path();
    $active = $active !== '' ? $active : counsellor_active_key();
    $cid = (int) ($counsellor['id'] ?? 0);

    $counts = ($counsellor && isset($conn) && $conn) ? cw_queue_counts($conn, $cid) : [];

    // Server-side activity status so the widget is correct immediately on load.
    $cafBadgeClass = 'caf-offline'; $cafBadgeLabel = 'Connecting';
    $cafActiveTxt = '&ndash;'; $cafIdleTxt = '&ndash;'; $cafTotalTxt = '&ndash;'; $cafInTxt = '&ndash;'; $cafSyncTxt = '&ndash;';
    if ($cid > 0 && isset($conn) && $conn && function_exists('caf_tables_ready') && caf_tables_ready($conn)) {
        $st = caf_current_status($conn, $cid);
        $state = (string) ($st['state'] ?? 'logged_out');
        $dist = caf_daily_distinct($conn, $cid);
        $sum = caf_daily_summary($conn, $cid);
        if ($state === 'active') { $cafBadgeClass = 'caf-active'; $cafBadgeLabel = 'Active'; }
        elseif ($state === 'idle') { $cafBadgeClass = 'caf-idle'; $cafBadgeLabel = 'Idle'; }
        elseif ($state === 'offline') { $cafBadgeClass = 'caf-offline'; $cafBadgeLabel = 'Offline'; }
        else { $cafBadgeClass = 'caf-offline'; $cafBadgeLabel = 'Connecting'; }
        $cafActiveTxt = counsellor_h(caf_fmt_hms((int) $dist['distinct_active']));
        $cafIdleTxt = counsellor_h(caf_fmt_hms((int) $dist['distinct_idle']));
        $cafTotalTxt = counsellor_h(caf_fmt_hms((int) $dist['distinct_session']));
        $cafInTxt = !empty($sum['first_login_utc']) ? counsellor_h(caf_utc_to_ist((string) $sum['first_login_utc'], 'h:i A')) : '&ndash;';
        $cafSyncTxt = counsellor_h(caf_utc_to_ist(caf_now_utc(), 'h:i:s A'));
    }
    $dueCount = (int) ($counts['due_today'] ?? 0) + (int) ($counts['overdue'] ?? 0);
    $nav = counsellor_nav_model($base, $counts);
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex,nofollow">
        <title><?= counsellor_h($title) ?> · IRME Counsellor</title>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
        <link rel="stylesheet" href="<?= counsellor_h($base) ?>/assets/counsellor.css?v=1">
    </head>
    <body class="counsellor-app">
    <span id="c-live" class="sr-only" aria-live="polite"></span>
    <?php if ($counsellor): ?>
    <div class="c-shell">
        <div class="c-backdrop" aria-hidden="true"></div>
        <aside class="c-sidebar" aria-label="Main navigation">
            <div class="c-brand">
                <i class="fa fa-graduation-cap c-brand-mark" aria-hidden="true"></i>
                <span class="c-brand-text">IRME Counsellor</span>
                <button type="button" id="c-sidebar-close" class="c-sidebar-close" aria-label="Close menu"><i class="fa fa-xmark" aria-hidden="true"></i></button>
            </div>
            <ul class="c-nav">
                <?php foreach ($nav as $item): ?>
                    <?php if (isset($item['section'])): ?>
                        <li class="c-nav-section"><?= counsellor_h($item['section']) ?></li>
                    <?php else: ?>
                        <li>
                            <a href="<?= counsellor_h($item['href']) ?>" class="<?= $active === $item['key'] ? 'active' : '' ?>" title="<?= counsellor_h($item['label']) ?>"<?= $active === $item['key'] ? ' aria-current="page"' : '' ?>>
                                <span class="c-nav-icon"><i class="fa <?= counsellor_h($item['icon']) ?>" aria-hidden="true"></i></span>
                                <span class="c-nav-label"><?= counsellor_h($item['label']) ?></span>
                                <?php if (!empty($item['badge'])): ?>
                                    <span class="c-nav-badge<?= !empty($item['badge_warn']) ? ' is-warn' : '' ?>"><?= (int) $item['badge'] ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </aside>

        <div class="c-main">
            <header class="c-topbar">
                <button type="button" id="c-sidebar-toggle" class="c-iconbtn" aria-label="Toggle menu"><i class="fa fa-bars" aria-hidden="true"></i></button>
                <h1 class="c-page-title c-only-desktop"><?= counsellor_h($title) ?></h1>
                <form class="c-topbar-search" method="get" action="<?= counsellor_h($base) ?>/leads.php" role="search">
                    <div class="input-group">
                        <div class="input-group-prepend"><span class="input-group-text" aria-hidden="true"><i class="fa fa-magnifying-glass"></i></span></div>
                        <label for="c-global-search" class="sr-only">Search leads</label>
                        <input id="c-global-search" type="search" name="q" class="form-control" placeholder="Search name, mobile, email, ref…" value="<?= counsellor_h((string) ($_GET['q'] ?? '')) ?>">
                    </div>
                </form>
                <div class="c-topbar-right">
                    <div class="c-topbar-metrics">
                        <span id="caf-status" class="caf-badge <?= $cafBadgeClass ?>" title="Live dashboard work status"><?= $cafBadgeLabel ?></span>
                        <span class="c-hide-sm" title="Distinct dashboard-active time today">Active <b id="caf-active-time"><?= $cafActiveTxt ?></b></span>
                        <span class="c-hide-sm" title="Idle time today">Idle <b id="caf-idle-time"><?= $cafIdleTxt ?></b></span>
                        <span class="c-hide-sm" title="Total logged-in time today">Total <b id="caf-session-time"><?= $cafTotalTxt ?></b></span>
                        <span class="sr-only">First login <b id="caf-login-time"><?= $cafInTxt ?></b> Last sync <b id="caf-sync-time"><?= $cafSyncTxt ?></b></span>
                        <a class="c-hide-sm" href="<?= counsellor_h($base) ?>/followups.php?view=today" title="Follow-ups needing attention"><i class="fa fa-bell" aria-hidden="true"></i> <b><?= $dueCount ?></b></a>
                    </div>
                    <div class="c-profile">
                        <button type="button" class="c-profile-btn" data-c-menu="c-profile-menu" aria-haspopup="true" aria-expanded="false">
                            <span class="c-avatar"><?= counsellor_h(strtoupper(substr((string) ($counsellor['full_name'] ?? 'C'), 0, 1))) ?></span>
                            <span class="c-profile-name c-only-desktop"><?= counsellor_h((string) ($counsellor['full_name'] ?? '')) ?></span>
                            <i class="fa fa-chevron-down c-only-desktop" aria-hidden="true" style="font-size:.7rem"></i>
                        </button>
                        <div class="c-menu" id="c-profile-menu" role="menu">
                            <a role="menuitem" href="<?= counsellor_h($base) ?>/profile.php"><i class="fa fa-user" aria-hidden="true"></i> Profile</a>
                            <a role="menuitem" href="<?= counsellor_h($base) ?>/my_activity.php"><i class="fa fa-chart-line" aria-hidden="true"></i> My Activity</a>
                            <a role="menuitem" href="<?= counsellor_h($base) ?>/change_password.php"><i class="fa fa-key" aria-hidden="true"></i> Change Password</a>
                            <div class="c-menu-sep"></div>
                            <a role="menuitem" href="<?= counsellor_h($base) ?>/logout.php"><i class="fa fa-right-from-bracket" aria-hidden="true"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </header>

            <?php
            // Activity tracker config (unchanged hooks). Debug auto-on for localhost.
            $cafPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php'));
            $cafInterval = function_exists('caf_heartbeat_interval') ? caf_heartbeat_interval() : 60;
            $cafWindow = function_exists('caf_interaction_window') ? caf_interaction_window() : 75;
            $cafHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
            $cafDebug = (strpos($cafHost, 'localhost') !== false || strpos($cafHost, '127.0.0.1') !== false) ? 'true' : 'false';
            ?>
            <script>window.IRME_CAF={endpoint:"<?= counsellor_h($base) ?>/heartbeat.php",csrf:"<?= counsellor_h(counsellor_csrf()) ?>",page:"<?= counsellor_h($cafPage) ?>",interval:<?= (int) $cafInterval ?>,interaction_window:<?= (int) $cafWindow ?>,debug:<?= $cafDebug ?>};</script>

            <main class="c-content" id="c-content">
    <?php else: ?>
    <div class="c-shell"><div class="c-main"><main class="c-content" style="margin:0 auto;max-width:460px;padding-top:8vh;">
    <?php endif; ?>
    <?php
}

function counsellor_layout_bottom(bool $withMobileBar = true): void
{
    global $conn;
    $base = counsellor_base_path();
    $isAuthed = isset($_SESSION['counsellor_id']) && (int) $_SESSION['counsellor_id'] > 0;
    $active = counsellor_active_key();
    ?>
            </main>
        <?php if ($isAuthed && $withMobileBar): ?>
            <nav class="c-mobilebar" aria-label="Quick navigation">
                <a href="<?= counsellor_h($base) ?>/dashboard.php" class="<?= $active === 'dashboard' ? 'active' : '' ?>"><i class="fa fa-gauge-high" aria-hidden="true"></i>Home</a>
                <a href="<?= counsellor_h($base) ?>/leads.php" class="<?= in_array($active, ['leads','new','interested','inprogress','converted','closed'], true) ? 'active' : '' ?>"><i class="fa fa-users" aria-hidden="true"></i>Leads</a>
                <a href="<?= counsellor_h($base) ?>/followups.php?view=today" class="<?= in_array($active, ['fu_today','fu_over','fu_up'], true) ? 'active' : '' ?>"><i class="fa fa-calendar-day" aria-hidden="true"></i>Follow-ups</a>
                <a href="<?= counsellor_h($base) ?>/my_activity.php" class="<?= $active === 'activity' ? 'active' : '' ?>"><i class="fa fa-chart-line" aria-hidden="true"></i>Activity</a>
            </nav>
        <?php endif; ?>
        </div>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
    <?php if ($isAuthed): ?>
    <script src="<?= counsellor_h($base) ?>/assets/activity.js?v=2" defer></script>
    <?php endif; ?>
    <script src="<?= counsellor_h($base) ?>/assets/counsellor.js?v=1" defer></script>
    </body>
    </html>
    <?php
}

function counsellor_require_ready(mysqli $conn): void
{
    if (function_exists('seo_leads_install_or_upgrade')) {
        @seo_leads_install_or_upgrade($conn);
    }
    if (!lead_crm_module_ready($conn)) {
        counsellor_layout_top('Setup Required');
        echo '<div class="c-alert c-alert-danger">Counsellor CRM migration is pending. Please contact the administrator.</div>';
        counsellor_layout_bottom();
        exit;
    }
}
