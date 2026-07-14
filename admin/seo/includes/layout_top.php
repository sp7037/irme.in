<?php
/** @var string $pageTitle */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?= seo_admin_h($pageTitle ?? 'SEO Management') ?> - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="<?= $admin_base ?>/assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/../../partials/admin_sidebar.php'; ?>
<div class="main-content">
    <header class="header-section">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center">
                <div class="admin-profile">
                    <div class="admin-avatar"><?= strtoupper(substr($admin_username, 0, 1)) ?></div>
                    <div class="admin-info">
                        <h5><?= seo_admin_h($pageTitle ?? 'SEO Management') ?></h5>
                        <p>SEO Control Center • IRME</p>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap:10px;">
                    <span class="datetime-display"><i class="fas fa-clock"></i> <?= seo_admin_h($currentDateTime) ?></span>
                    <a href="<?= $admin_base ?>/dashboard.php" class="btn btn-outline-secondary btn-sm">Dashboard</a>
                </div>
            </div>
        </div>
    </header>
    <main class="dashboard-content">
        <div class="container-fluid">
            <div class="mb-3">
                <a class="btn btn-sm btn-outline-primary" href="<?= $admin_base ?>/seo/index.php">Summary</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $admin_base ?>/seo/pages.php">Pages</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $admin_base ?>/seo/courses.php">Courses</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $admin_base ?>/seo/states.php">States</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $admin_base ?>/seo/cities.php">Cities</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $admin_base ?>/seo/insights.php">Insights</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= $admin_base ?>/seo/tools.php">Tools</a>
                <a class="btn btn-sm btn-outline-success" href="<?= $admin_base ?>/seo_leads.php">Lead Management</a>
                <a class="btn btn-sm btn-outline-dark" href="<?= $admin_base ?>/counsellors.php">Counsellors</a>
                <a class="btn btn-sm btn-outline-dark" href="<?= $admin_base ?>/counsellor_monitor.php">Live Activity Monitor</a>
                <a class="btn btn-sm btn-outline-dark" href="<?= $admin_base ?>/counsellor_activity.php">Activity Reports</a>
                <a class="btn btn-sm btn-outline-dark" href="<?= $admin_base ?>/lead_reports.php">Lead Reports</a>
            </div>
