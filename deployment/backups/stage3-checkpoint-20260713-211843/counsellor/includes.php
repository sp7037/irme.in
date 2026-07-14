<?php
declare(strict_types=1);

require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';
require_once __DIR__ . '/../include/counsellor_activity.php';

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
            .caf-wrap{display:flex;align-items:center;gap:12px;color:#cbd5e1;font-size:.72rem;flex-wrap:wrap}
            .caf-badge{display:inline-block;padding:.2rem .55rem;border-radius:999px;font-weight:600;font-size:.7rem;background:#475569;color:#fff;letter-spacing:.02em}
            .caf-badge.caf-active{background:#16a34a}.caf-badge.caf-idle{background:#f59e0b}.caf-badge.caf-offline{background:#64748b}.caf-badge.caf-recon{background:#dc2626}
            .caf-metric{white-space:nowrap}.caf-metric b{color:#fff;font-weight:600}
            @media (max-width:991px){.caf-wrap{margin:8px 0}}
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
                <?php
                // Render the status server-side so it is correct immediately on
                // page load / reload (no "Connecting" flash, no blank values).
                // The heartbeat then keeps these values live.
                global $conn;
                $cafBadgeClass = 'caf-offline';
                $cafBadgeLabel = 'Connecting';
                $cafActiveTxt