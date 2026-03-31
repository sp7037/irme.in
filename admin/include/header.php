<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Admin Panel - IRME</title>
    <meta name="description" content="Admin Dashboard">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap & FontAwesome -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --sidebar-bg: #2c3e50;
            --sidebar-dark: #1a252f;
            --accent-color: #FFD700;
            --text-light: #ecf0f1;
            --text-muted: #95a5a6;
            --hover-bg: rgba(255, 255, 255, 0.1);
            --active-bg: rgba(255, 215, 0, 0.1);
            --shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #f4f6f9 0%, #e8ecf1 100%);
            transition: var(--transition);
            overflow-x: hidden;
        }

        /* Enhanced Sidebar */
        .left-panel {
            background: linear-gradient(180deg, var(--sidebar-bg) 0%, var(--sidebar-dark) 100%);
            width: 280px;
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            z-index: 1000;
            box-shadow: 2px 0 20px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
            overflow-y: auto;
            overflow-x: hidden;
        }

        .left-panel::-webkit-scrollbar {
            width: 4px;
        }

        .left-panel::-webkit-scrollbar-track {
            background: transparent;
        }

        .left-panel::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 2px;
        }

        /* Body Adjustment */
        body.has-sidebar {
            padding-left: 280px;
        }

        /* Modern Header/Brand */
        .navbar-header {
            padding: 25px 20px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
            overflow: hidden;
        }

        .navbar-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .navbar-brand {
            text-decoration: none;
            position: relative;
            z-index: 2;
        }

        .navbar-brand h1 {
            color: #ffffff;
            font-size: 22px;
            font-weight: 700;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .admin-badge {
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 600;
            margin-top: 5px;
            display: inline-block;
            backdrop-filter: blur(10px);
        }

        /* Navigation Container */
        .navbar {
            padding: 0;
            background: transparent;
            border: none;
            flex-direction: column;
        }

        .main-menu {
            padding: 20px 0;
        }

        /* Enhanced Menu Items */
        .navbar-nav {
            width: 100%;
            flex-direction: column;
        }

        .navbar-nav > li {
            width: 100%;
            margin-bottom: 2px;
        }

        .navbar-nav > li > a {
            color: var(--text-light) !important;
            padding: 15px 20px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            transition: var(--transition);
            text-decoration: none;
            border: none;
            background: none;
            width: 100%;
            border-radius: 0;
            position: relative;
            overflow: hidden;
        }

        .navbar-nav > li > a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 0;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            transition: width 0.3s ease;
        }

        .navbar-nav > li > a:hover {
            background: var(--hover-bg);
            color: #ffffff !important;
            padding-left: 25px;
            transform: translateX(5px);
        }

        .navbar-nav > li > a:hover::before {
            width: 4px;
        }

        /* Enhanced Icons */
        .menu-icon {
            color: var(--accent-color);
            margin-right: 15px;
            width: 20px;
            text-align: center;
            font-size: 16px;
            transition: var(--transition);
        }

        .navbar-nav > li > a:hover .menu-icon {
            transform: scale(1.1);
            color: #ffffff;
        }

        /* Modern Dropdown */
        .dropdown-menu {
            background: var(--sidebar-dark);
            border: none;
            border-radius: 0;
            padding: 0;
            margin: 0;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.2);
            position: static !important;
            transform: none !important;
            float: none;
            width: auto;
            margin-top: 0;
            display: none;
            overflow: hidden;
        }

        .dropdown-menu.show {
            display: block;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                max-height: 0;
            }
            to {
                opacity: 1;
                max-height: 300px;
            }
        }

        .dropdown-menu > li {
            width: 100%;
        }

        .dropdown-menu > li > a {
            color: var(--text-muted) !important;
            padding: 12px 20px 12px 50px !important;
            font-size: 13px;
            transition: var(--transition);
            display: block;
            text-decoration: none;
            position: relative;
        }

        .dropdown-menu > li > a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 0;
            background: var(--accent-color);
            transition: width 0.3s ease;
        }

        .dropdown-menu > li > a:hover {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)) !important;
            color: #ffffff !important;
            padding-left: 55px !important;
        }

        .dropdown-menu > li > a:hover::before {
            width: 3px;
        }

        .dropdown-menu > li > a i {
            margin-right: 8px;
            font-size: 12px;
            width: 16px;
            text-align: center;
        }

        /* Active State */
        .navbar-nav > li.active > a {
            background: var(--active-bg);
            border-left: 4px solid var(--accent-color);
            color: var(--accent-color) !important;
            font-weight: 600;
        }

        .navbar-nav > li.active > a .menu-icon {
            color: var(--accent-color);
        }

        /* Enhanced Dropdown Arrow */
        .dropdown-toggle::after {
            float: right;
            margin-left: auto;
            transition: transform 0.3s ease;
            border: none;
            content: '\f107';
            font-family: 'Font Awesome 5 Free';
            font-weight: 900;
        }

        .dropdown.show .dropdown-toggle::after {
            transform: rotate(180deg);
        }

        /* Mobile Toggle Button */
        .navbar-toggler {
            color: #ffffff;
            border: none;
            padding: 12px;
            font-size: 18px;
            position: fixed;
            left: 20px;
            top: 20px;
            display: none;
            cursor: pointer;
            z-index: 1001;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            width: 50px;
            height: 50px;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }

        .navbar-toggler:hover {
            transform: scale(1.1);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        /* Mobile Overlay */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            z-index: 999;
            display: none;
            backdrop-filter: blur(2px);
        }

        /* Section Dividers */
        .menu-section {
            margin: 15px 20px;
            padding-top: 15px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
        }

        .menu-section:first-child {
            margin-top: 0;
            padding-top: 0;
            border-top: none;
        }

        .section-label {
            color: var(--text-muted);
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
            padding: 0 5px;
        }

        /* Enhanced Responsive */
        @media (max-width: 992px) {
            body.has-sidebar {
                padding-left: 0;
            }
            
            .left-panel {
                left: -280px;
                box-shadow: none;
            }
            
            .left-panel.active {
                left: 0;
                box-shadow: 2px 0 20px rgba(0, 0, 0, 0.3);
            }
            
            body.sidebar-active {
                overflow: hidden;
            }
            
            .navbar-toggler {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .sidebar-active .sidebar-overlay {
                display: block;
            }
        }

        @media (max-width: 576px) {
            .left-panel {
                width: 260px;
            }
            
            .navbar-header {
                padding: 20px 15px;
            }
            
            .navbar-brand h1 {
                font-size: 18px;
            }
            
            .navbar-nav > li > a {
                padding: 12px 15px;
                font-size: 13px;
            }
        }

        /* Loading Animation */
        .menu-loading {
            display: none;
            text-align: center;
            padding: 20px;
            color: var(--text-muted);
        }

        .loading-spinner {
            width: 20px;
            height: 20px;
            border: 2px solid var(--text-muted);
            border-top: 2px solid var(--accent-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Notification Badge */
        .notification-badge {
            background: #e74c3c;
            color: white;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 10px;
            position: absolute;
            top: -5px;
            right: -5px;
            font-weight: 600;
        }
    </style>
</head>

<body class="has-sidebar">
    <!-- Mobile Toggle Button -->
    <button class="navbar-toggler" type="button" id="mobile-toggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar Overlay (for mobile) -->
    <div class="sidebar-overlay"></div>

    <!-- Enhanced Sidebar -->
    <aside id="left-panel" class="left-panel">
        <nav class="navbar navbar-expand-sm navbar-default">
            <!-- Modern Header -->
            <div class="navbar-header">
                <a class="navbar-brand" href="./">
                    <h1><i class="fas fa-graduation-cap"></i> IRME ADMIN</h1>
                    <div class="admin-badge">Control Panel</div>
                </a>
            </div>

            <!-- Navigation Menu -->
            <div id="main-menu" class="main-menu">
                <ul class="nav navbar-nav">
                    
                    <!-- Academic Section -->
                    <li class="menu-section">
                        <div class="section-label">Academic Management</div>
                    </li>
                    
                    <!-- Courses -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fas fa-book"></i> 
                            <span>Courses</span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="add_course.php"><i class="fas fa-plus"></i> Add Course</a></li>
                            <li><a href="courselist.php"><i class="fas fa-list"></i> Course List</a></li>
                        </ul>
                    </li>

                    <!-- Results -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fas fa-graduation-cap"></i> 
                            <span>Results</span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="marksheets/generate_marksheet.php"><i class="fas fa-file-alt"></i> Generate Marksheet</a></li>
                            <li><a href="marksheets/manage_marksheets.php"><i class="fas fa-list"></i> Manage Marksheets</a></li>
                        </ul>
                    </li>

                    <!-- Certificates -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fas fa-certificate"></i> 
                            <span>Certificates</span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="certificates/index.php"><i class="fas fa-plus"></i> Generate Certificate</a></li>
                            <li><a href="certificates/manage_certificates.php"><i class="fas fa-list"></i> Manage Certificates</a></li>
                        </ul>
                    </li>

                    <!-- Management Section -->
                    <li class="menu-section">
                        <div class="section-label">User Management</div>
                    </li>

                    <!-- Center & Students -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fas fa-university"></i> 
                            <span>Management</span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="center.php"><i class="fas fa-building"></i> Centers</a></li>
                            <li><a href="students.php"><i class="fas fa-user-graduate"></i> Students</a></li>
                        </ul>
                    </li>

                    <!-- Students -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fas fa-user-graduate"></i> 
                            <span>Students</span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="activestudents.php"><i class="fas fa-user-check"></i> Active Students</a></li>
                            <li><a href="blocktudents.php"><i class="fas fa-user-times"></i> Inactive Students</a></li>
                            <li><a href="add_students.php"><i class="fas fa-user-plus"></i> Add New Student</a></li>
                        </ul>
                    </li>

                    <!-- Centers -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fas fa-building"></i> 
                            <span>Centers</span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="activecenter.php"><i class="fas fa-check"></i> Active Centers</a></li>
                            <li><a href="blockcenter.php"><i class="fas fa-times-circle"></i> Inactive Centers</a></li>
                            <li><a href="add_center.php"><i class="fas fa-plus"></i> Add New Center</a></li>
                        </ul>
                    </li>

                    <!-- Examination Section -->
                    <li class="menu-section">
                        <div class="section-label">Examination</div>
                    </li>

                    <!-- Exams -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fas fa-edit"></i> 
                            <span>Exams</span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="add_exam.php"><i class="fas fa-plus"></i> Create Exam</a></li>
                            <li><a href="examlist.php"><i class="fas fa-list"></i> Exam List</a></li>
                            <li><a href="examtaken.php"><i class="fas fa-check"></i> Exam Taken</a></li>
                            <li><a href="add_marks.php"><i class="fas fa-edit"></i> Add Marks</a></li>
                        </ul>
                    </li>

                    <!-- System Section -->
                    <li class="menu-section">
                        <div class="section-label">System</div>
                    </li>

                    <!-- Account Management -->
                    <li>
                        <a href="change_password.php">
                            <i class="menu-icon fas fa-key"></i> 
                            <span>Change Password</span>
                        </a>
                    </li>
                    
                    <li>
                        <a href="logout.php" onclick="return confirm('Are you sure you want to logout?')">
                            <i class="menu-icon fas fa-sign-out-alt"></i> 
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
    </aside>

    <!-- JavaScript -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            // Initialize sidebar state
            updateSidebarState();
            
            // Mobile toggle functionality
            $('#mobile-toggle').click(function(e) {
                e.preventDefault();
                e.stopPropagation();
                toggleSidebar();
            });
            
            // Close sidebar when clicking overlay
            $('.sidebar-overlay').click(function() {
                closeSidebar();
            });
            
            // Enhanced dropdown handling
            $('.dropdown-toggle').click(function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                var $dropdown = $(this).parent('.dropdown');
                var isCurrentlyOpen = $dropdown.hasClass('show');
                
                // Close all dropdowns first
                $('.dropdown').removeClass('show');
                $('.dropdown-menu').removeClass('show');
                
                // Open current dropdown if it wasn't open
                if (!isCurrentlyOpen) {
                    $dropdown.addClass('show');
                    $(this).siblings('.dropdown-menu').addClass('show');
                }
            });
            
            // Close dropdowns when clicking outside
            $(document).click(function(e) {
                if (!$(e.target).closest('.dropdown').length) {
                    $('.dropdown').removeClass('show');
                    $('.dropdown-menu').removeClass('show');
                }
            });
            
            // Auto-close sidebar on mobile when clicking links
            $('.navbar-nav a').not('.dropdown-toggle').click(function() {
                if (window.innerWidth <= 992) {
                    closeSidebar();
                }
            });
            
            // Handle window resize
            $(window).on('resize', function() {
                updateSidebarState();
            });
            
            // Prevent dropdown menu clicks from bubbling
            $('.dropdown-menu').click(function(e) {
                e.stopPropagation();
            });
            
            // Add smooth scrolling to anchor links
            $('a[href^="#"]').on('click', function(event) {
                var target = $(this.getAttribute('href'));
                if (target.length) {
                    event.preventDefault();
                    $('html, body').stop().animate({
                        scrollTop: target.offset().top - 100
                    }, 1000);
                }
            });
            
            // Add loading state to navigation links
            $('.navbar-nav a').not('.dropdown-toggle').click(function() {
                $(this).find('.menu-icon').addClass('fa-spin');
            });
            
            // Keyboard navigation
            $(document).keydown(function(e) {
                // ESC key closes sidebar on mobile
                if (e.keyCode === 27 && window.innerWidth <= 992) {
                    closeSidebar();
                }
            });
        });
        
        function toggleSidebar() {
            $('.left-panel').toggleClass('active');
            $('body').toggleClass('sidebar-active');
            
            // Update button icon
            var $icon = $('#mobile-toggle i');
            if ($('.left-panel').hasClass('active')) {
                $icon.removeClass('fa-bars').addClass('fa-times');
            } else {
                $icon.removeClass('fa-times').addClass('fa-bars');
            }
        }
        
        function closeSidebar() {
            $('.left-panel').removeClass('active');
            $('body').removeClass('sidebar-active');
            $('#mobile-toggle i').removeClass('fa-times').addClass('fa-bars');
        }
        
        function updateSidebarState() {
            if (window.innerWidth > 992) {
                closeSidebar();
            }
        }
        
        // Add page loading indication
        $(window).on('beforeunload', function() {
            $('.menu-loading').show();
        });
        
        // Console welcome message
        console.log('🎓 IRME Admin Panel loaded successfully!');
    </script>
</body>
</html>