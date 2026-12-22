<?php
// admin/partials/admin_sidebar.php
$activeMenu = $activeMenu ?? '';
if (!isset($admin_base)) {
    $admin_base = (stripos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || stripos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false) ? '/irme.in/admin' : '/admin';
}
?>

<div class="sidebar-overlay"></div>

<aside id="left-panel" class="left-panel">
    <nav class="navbar navbar-expand-sm navbar-default">
        <div class="navbar-header">
            <button class="navbar-toggler" type="button" id="mobile-toggle">
                <i class="fa fa-bars"></i>
            </button>
            <a class="navbar-brand" href="<?= htmlspecialchars($admin_base) ?>/dashboard.php">
                <h1>ADMIN PANEL</h1>
            </a>
        </div>

        <div id="main-menu" class="main-menu">
            <ul class="nav navbar-nav">

                <!-- Courses -->
                <li class="dropdown <?= ($activeMenu === 'courses') ? 'active' : '' ?>">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="menu-icon fa fa-book"></i> Courses
                    </a>
                    <ul class="dropdown-menu <?= ($activeMenu === 'courses') ? 'show' : '' ?>">
                        <li><a href="<?= $admin_base ?>/add_course.php"><i class="fa fa-plus"></i> Add Course</a></li>
                        <li><a href="<?= $admin_base ?>/courselist.php"><i class="fa fa-list"></i> Course List</a></li>
                    </ul>
                </li>

                <!-- Results -->
                <li class="dropdown <?= ($activeMenu === 'results') ? 'active' : '' ?>">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="menu-icon fa fa-graduation-cap"></i> Results
                    </a>
                    <ul class="dropdown-menu <?= ($activeMenu === 'results') ? 'show' : '' ?>">
                        <li><a href="<?= $admin_base ?>/marksheets/generate_marksheet.php"><i class="fa fa-file"></i> Generate Marksheet</a></li>
                        <li><a href="<?= $admin_base ?>/marksheets/edit_marksheet.php"><i class="fa fa-edit"></i> Manage Marksheet</a></li>
                    </ul>
                </li>

                <!-- Certificates -->
                <li class="dropdown <?= ($activeMenu === 'certificates') ? 'active' : '' ?>">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="menu-icon fa fa-certificate"></i> Certificates
                    </a>
                    <ul class="dropdown-menu <?= ($activeMenu === 'certificates') ? 'show' : '' ?>">
                        <li><a href="<?= $admin_base ?>/certificates/add_certificate.php"><i class="fa fa-plus"></i> Generate Certificate</a></li>
                        <li><a href="<?= $admin_base ?>/certificates/manage_certificates.php"><i class="fa fa-list"></i> Manage Certificates</a></li>
                    </ul>
                </li>

                <!-- Management -->
                <li class="dropdown <?= ($activeMenu === 'management' || $activeMenu === 'users') ? 'active' : '' ?>">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="menu-icon fa fa-university"></i> Management
                    </a>
                    <ul class="dropdown-menu <?= ($activeMenu === 'management' || $activeMenu === 'users') ? 'show' : '' ?>">
                        <li><a href="<?= $admin_base ?>/users.php"><i class="fa fa-users"></i> Users</a></li>
                        <li><a href="<?= $admin_base ?>/center.php"><i class="fa fa-university"></i> Center</a></li>
                        <li><a href="<?= $admin_base ?>/students.php"><i class="fa fa-user"></i> Students</a></li>
                    </ul>
                </li>

                <!-- Students Status -->
                <li class="dropdown <?= ($activeMenu === 'students_status') ? 'active' : '' ?>">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="menu-icon fa fa-user-graduate"></i> Students
                    </a>
                    <ul class="dropdown-menu <?= ($activeMenu === 'students_status') ? 'show' : '' ?>">
                        <li><a href="<?= $admin_base ?>/new_applications.php"><i class="fa fa-inbox"></i> New Applications</a></li>
                        <li><a href="<?= $admin_base ?>/activestudents.php"><i class="fa fa-user-check"></i> Active Students</a></li>
                        <li><a href="<?= $admin_base ?>/blocktudents.php"><i class="fa fa-user-times"></i> Inactive Students</a></li>
                        <li><a href="<?= $admin_base ?>/add_students.php"><i class="fa fa-user-plus"></i> Add New Student</a></li>
                    </ul>
                </li>

                <!-- Centers Status -->
                <li class="dropdown <?= ($activeMenu === 'centers_status') ? 'active' : '' ?>">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="menu-icon fa fa-building"></i> Centers
                    </a>
                    <ul class="dropdown-menu <?= ($activeMenu === 'centers_status') ? 'show' : '' ?>">
                        <li><a href="<?= $admin_base ?>/activecenter.php"><i class="fa fa-check"></i> Active Centers</a></li>
                        <li><a href="<?= $admin_base ?>/blockcenter.php"><i class="fa fa-times-circle"></i> Inactive Centers</a></li>
                        <li><a href="<?= $admin_base ?>/add_center.php"><i class="fa fa-plus"></i> Add New Center</a></li>
                    </ul>
                </li>

                <!-- Shop -->
                <li class="dropdown <?= ($activeMenu === 'shop') ? 'active' : '' ?>">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="menu-icon fa fa-shopping-cart"></i> Shop
                    </a>
                    <ul class="dropdown-menu <?= ($activeMenu === 'shop') ? 'show' : '' ?>">
                        <li><a href="<?= $admin_base ?>/shop/products.php"><i class="fa fa-book"></i> Products & Coupons</a></li>
                        <li><a href="<?= $admin_base ?>/shop/orders.php"><i class="fa fa-list-alt"></i> Orders</a></li>
                        <li><a href="<?= $admin_base ?>/payments/webhooks.php"><i class="fa fa-webhook"></i> Razorpay Webhooks</a></li>
                    </ul>
                </li>

                <!-- Annual membership (CMS ED / council) — modular; does not affect shop checkout -->
                <li class="dropdown <?= ($activeMenu === 'membership') ? 'active' : '' ?>">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="menu-icon fa fa-id-card"></i> Membership
                    </a>
                    <ul class="dropdown-menu <?= ($activeMenu === 'membership') ? 'show' : '' ?>">
                        <li><a href="<?= $admin_base ?>/membership/dashboard.php"><i class="fa fa-chart-bar"></i> Membership summary</a></li>
                        <li><a href="<?= $admin_base ?>/membership/fees.php"><i class="fa fa-rupee-sign"></i> Membership fees</a></li>
                        <li><a href="<?= $admin_base ?>/membership/list.php"><i class="fa fa-list"></i> Members</a></li>
                        <li><a href="<?= $admin_base ?>/membership/add_offline_member.php"><i class="fa fa-user-plus"></i> Add member (offline pay)</a></li>
                        <li><a href="<?= $admin_base ?>/membership/broadcasts.php"><i class="fa fa-bullhorn"></i> Broadcast batches</a></li>
                        <li><a href="<?= $admin_base ?>/membership/cleanup-stale.php"><i class="fa fa-broom"></i> Stale cleanup</a></li>
                        <li><a href="<?= $admin_base ?>/membership/benefits.php"><i class="fa fa-star"></i> Membership benefits</a></li>
                        <li><a href="<?= $admin_base ?>/membership/updates.php"><i class="fa fa-newspaper"></i> Member bulletins</a></li>
                        <li><a href="<?= $admin_base ?>/membership/send-update.php"><i class="fa fa-paper-plane"></i> Send bulletin email</a></li>
                        <li><a href="<?= $admin_base ?>/membership/send-reminders.php"><i class="fa fa-envelope"></i> Send renewal reminders</a></li>
                        <li><a href="<?= (stripos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || stripos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false) ? '/irme.in/membership/apply.php' : '/membership/apply.php' ?>" target="_blank" rel="noopener"><i class="fa fa-external-link-alt"></i> Public apply page</a></li>
                    </ul>
                </li>

                <!-- SEO Management -->
                <li class="dropdown <?= ($activeMenu === 'seo_management') ? 'active' : '' ?>">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="menu-icon fa fa-search"></i> SEO Management
                    </a>
                    <ul class="dropdown-menu <?= ($activeMenu === 'seo_management') ? 'show' : '' ?>">
                        <li><a href="<?= $admin_base ?>/seo/index.php"><i class="fa fa-tachometer-alt"></i> SEO Dashboard</a></li>
                        <li><a href="<?= $admin_base ?>/seo/pages.php"><i class="fa fa-list"></i> Master Page List</a></li>
                        <li><a href="<?= $admin_base ?>/seo/courses.php"><i class="fa fa-book"></i> Course-wise</a></li>
                        <li><a href="<?= $admin_base ?>/seo/states.php"><i class="fa fa-map"></i> State-wise</a></li>
                        <li><a href="<?= $admin_base ?>/seo/cities.php"><i class="fa fa-city"></i> City-wise</a></li>
                        <li><a href="<?= $admin_base ?>/seo/insights.php"><i class="fa fa-lightbulb"></i> Insights</a></li>
                        <li><a href="<?= $admin_base ?>/seo/tools.php"><i class="fa fa-tools"></i> Tools</a></li>
                        <li><a href="<?= $admin_base ?>/seo_leads.php"><i class="fa fa-address-book"></i> Lead Management</a></li>
                        <li><a href="<?= $admin_base ?>/counsellors.php"><i class="fa fa-user-tie"></i> Counsellors</a></li>
                        <li><a href="<?= $admin_base ?>/lead_reports.php"><i class="fa fa-chart-bar"></i> Lead Reports</a></li>
                    </ul>
                </li>

                <!-- Exams -->
                <li class="dropdown <?= ($activeMenu === 'exams') ? 'active' : '' ?>">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <i class="menu-icon fa fa-edit"></i> Exams
                    </a>
                    <ul class="dropdown-menu <?= ($activeMenu === 'exams') ? 'show' : '' ?>">
                        <li><a href="<?= $admin_base ?>/add_exam.php"><i class="fa fa-plus"></i> Create Exam</a></li>
                        <li><a href="<?= $admin_base ?>/examlist.php"><i class="fa fa-list"></i> Exam List</a></li>
                        <li><a href="<?= $admin_base ?>/examtaken.php"><i class="fa fa-check"></i> Exam Taken</a></li>
                        <li><a href="<?= $admin_base ?>/add_marks.php"><i class="fa fa-edit"></i> Add Marks</a></li>
                    </ul>
                </li>

                <li>
                    <a href="<?= $admin_base ?>/change_password.php">
                        <i class="menu-icon fa fa-key"></i> Change Password
                    </a>
                </li>

                <li>
                    <a href="<?= $admin_base ?>/logout.php">
                        <i class="menu-icon fa fa-sign-out-alt"></i> Logout
                    </a>
                </li>

            </ul>
        </div>
    </nav>
</aside>
