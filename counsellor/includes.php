<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';

function counsellor_h(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

function counsellor_layout_top(string $title, array $counsellor = []): void
{
    $base = counsellor_base_path();
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= counsellor_h($title) ?> - IRME Counsellor</title>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
        <style>
            body{background:#f5f7fb}.topbar{background:#0f172a;color:#fff}.topbar a{color:#fff}.app-card{border-radius:6px;border:1px solid #e5e7eb}.status-badge{font-size:.72rem}.lead-row{border-bottom:1px solid #edf2f7;padding:12px 0}.lead-row:last-child{border-bottom:0}
        </style>
    </head>
    <body>
    <nav class="navbar navbar-expand-lg topbar mb-3">
        <a class="navbar-brand" href="<?= counsellor_h($base) ?>/dashboard.php">IRME Counsellor</a>
        <?php if ($counsellor): ?>
            <button class="navbar-toggler text-white" type="button" data-toggle="collapse" data-target="#cnav"><i class="fa fa-bars"></i></button>
            <div class="collapse navbar-collapse" id="cnav">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item"><a class="nav-link" href="<?= counsellor_h($base) ?>/dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= counsellor_h($base) ?>/leads.php">Leads</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= counsellor_h($base) ?>/profile.php">Profile</a></li>
                </ul>
                <span class="small mr-3"><?= counsellor_h((string) ($counsellor['full_name'] ?? '')) ?></span>
                <a class="btn btn-outline-light btn-sm" href="<?= counsellor_h($base) ?>/logout.php">Logout</a>
            </div>
        <?php endif; ?>
    </nav>
    <main class="container-fluid">
    <?php
}

function counsellor_layout_bottom(): void
{
    ?>
    </main>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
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
        echo '<div class="alert alert-warning">Counsellor CRM migration is pending. Please contact the administrator.</div>';
        counsellor_layout_bottom();
        exit;
    }
}
