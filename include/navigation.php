<?php
// navigation-optimized.php - High Performance Navigation Component
require_once __DIR__ . '/irme_focused_admission_course_links.php';
?>
<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark nav-custom" role="navigation" aria-label="Main navigation">
    <div class="container">
        <button class="navbar-toggler" 
                type="button" 
                aria-controls="navbarNavDropdown" 
                aria-expanded="false" 
                aria-label="Toggle navigation menu">
            <span class="navbar-toggler-icon">☰</span>
        </button>
        
        <div class="navbar-collapse" id="navbarNavDropdown">
            <ul class="navbar-nav ms-auto" role="menubar">
                <li class="nav-item" role="none">
                    <a class="nav-link" href="index.php" role="menuitem">Home</a>
                </li>
                
                <li class="nav-item" role="none">
                    <a class="nav-link" href="about.php" role="menuitem">About Us</a>
                </li>
                
                <li class="nav-item dropdown" role="none">
                    <a class="nav-link dropdown-toggle" 
                       href="#" 
                       id="coursesDropdown" 
                       role="menuitem"
                       aria-haspopup="true" 
                       aria-expanded="false">
                        Courses
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="coursesDropdown" role="menu">
                        <li role="none"><a class="dropdown-item" href="telemedicine.php" role="menuitem">
                            <i class="fas fa-laptop-medical me-2" aria-hidden="true"></i>Telemedicine
                        </a></li>
                        <li role="none"><a class="dropdown-item" href="cms_ed.php" role="menuitem">
                            <i class="fas fa-stethoscope me-2" aria-hidden="true"></i>CMS ED
                        </a></li>
                        <li role="none"><a class="dropdown-item" href="dnys.php" role="menuitem">
                            <i class="fas fa-leaf me-2" aria-hidden="true"></i>DNYS
                        </a></li>
                        <li role="none"><hr class="dropdown-divider"></li>
                        <li role="none"><a class="dropdown-item" href="cupping_therapy.php" role="menuitem">
                            <i class="fas fa-spa me-2" aria-hidden="true"></i>Cupping Therapy
                        </a></li>
                        <li role="none"><a class="dropdown-item" href="first-aid.php" role="menuitem">
                            <i class="fas fa-first-aid me-2" aria-hidden="true"></i>First Aid
                        </a></li>
                        <li role="none"><a class="dropdown-item" href="bnys.php" role="menuitem">
                            <i class="fas fa-seedling me-2" aria-hidden="true"></i>BNYS
                        </a></li>
                        <li role="none"><a class="dropdown-item" href="bams.php" role="menuitem">
                            <i class="fas fa-mortar-pestle me-2" aria-hidden="true"></i>BAMS
                        </a></li>
                        <li role="none"><a class="dropdown-item" href="bems.php" role="menuitem">
                            <i class="fas fa-clinic-medical me-2" aria-hidden="true"></i>BEMS
                        </a></li>
                        <li role="none"><hr class="dropdown-divider"></li>
                        <li role="none"><h6 class="dropdown-header">Admission hubs (2026)</h6></li>
                        <?php foreach (irme_focused_admission_courses_nav_data() as $fc) :
                            $navHref = irme_focused_course_hub_href($fc['slug']);
                            ?>
                        <li role="none"><a class="dropdown-item" href="<?= htmlspecialchars($navHref, ENT_QUOTES, 'UTF-8') ?>" role="menuitem"><?= htmlspecialchars($fc['label'], ENT_QUOTES, 'UTF-8') ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                
                <!-- Student Portal Dropdown -->
                <li class="nav-item dropdown student-portal" role="none">
                    <a class="nav-link dropdown-toggle" 
                       href="#" 
                       id="studentPortalDropdown" 
                       role="menuitem"
                       aria-haspopup="true" 
                       aria-expanded="false">
                        <i class="fas fa-user-graduate me-1" aria-hidden="true"></i>Student Portal
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="studentPortalDropdown" role="menu">
                        <li role="none"><a class="dropdown-item" href="https://irme.in/students.php" role="menuitem">
                            <i class="fas fa-user-plus me-2" aria-hidden="true"></i>Register Now
                        </a></li>
                        <li role="none"><a class="dropdown-item" href="https://irme.in/students/index.php" role="menuitem">
                            <i class="fas fa-sign-in-alt me-2" aria-hidden="true"></i>Student Login
                        </a></li>
                        <li role="none"><hr class="dropdown-divider"></li>
                        <li role="none"><a class="dropdown-item" href="verify_student.php" role="menuitem">
                            <i class="fas fa-check-circle me-2" aria-hidden="true"></i>Verify Certificate
                        </a></li>
                    </ul>
                </li>
                
                <li class="nav-item" role="none">
                    <a class="nav-link" href="approvals.php" role="menuitem">Approvals</a>
                </li>
                
                <li class="nav-item" role="none">
                    <a class="nav-link" href="news-and-gallery.php" role="menuitem">News-Gallery</a>
                </li>
                
                <li class="nav-item" role="none">
                    <a class="nav-link" href="reviews.php" role="menuitem">Reviews</a>
                </li>
                
                <li class="nav-item cta-item" role="none">
                    <a class="nav-link cta-link" href="enquiry.php" role="menuitem">
                        <i class="fas fa-paper-plane me-1" aria-hidden="true"></i>Enquiry
                    </a>
                </li>
                
                <li class="nav-item" role="none">
                    <a class="nav-link" href="knowledgebase.php" role="menuitem">Knowledge Base</a>
                </li>
                
                <li class="nav-item" role="none">
                    <a class="nav-link" href="contact.php" role="menuitem">Contact</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Load navigation-specific CSS asynchronously -->
<link rel="preload" href="/css/navigation.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="/css/navigation.css"></noscript>

<!-- Navigation JavaScript -->
<script>
// Navigation functionality - loaded after DOM
document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu functionality
    const toggleButton = document.querySelector('.navbar-toggler');
    const navbarCollapse = document.querySelector('.navbar-collapse');
    
    if (toggleButton && navbarCollapse) {
        toggleButton.addEventListener('click', function(e) {
            e.preventDefault();
            const isExpanded = navbarCollapse.classList.contains('show');
            
            if (isExpanded) {
                navbarCollapse.classList.remove('show');
                toggleButton.setAttribute('aria-expanded', 'false');
            } else {
                navbarCollapse.classList.add('show');
                toggleButton.setAttribute('aria-expanded', 'true');
            }
        });
    }
    
    // Dropdown functionality for touch devices
    const dropdownToggles = document.querySelectorAll('.dropdown-toggle');
    
    dropdownToggles.forEach(toggle => {
        toggle.addEventListener('click', function(e) {
            // On mobile, prevent default and toggle dropdown
            if (window.innerWidth <= 991) {
                e.preventDefault();
                const dropdown = this.nextElementSibling;
                const isOpen = dropdown.classList.contains('show');
                
                // Close all other dropdowns
                document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                    if (menu !== dropdown) {
                        menu.classList.remove('show');
                        menu.previousElementSibling.setAttribute('aria-expanded', 'false');
                    }
                });
                
                // Toggle current dropdown
                if (isOpen) {
                    dropdown.classList.remove('show');
                    this.setAttribute('aria-expanded', 'false');
                } else {
                    dropdown.classList.add('show');
                    this.setAttribute('aria-expanded', 'true');
                }
            }
        });
    });
    
    // Close mobile menu when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.navbar')) {
            navbarCollapse?.classList.remove('show');
            toggleButton?.setAttribute('aria-expanded', 'false');
            
            // Close all dropdowns
            document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                menu.classList.remove('show');
                menu.previousElementSibling.setAttribute('aria-expanded', 'false');
            });
        }
    });
    
    // Handle window resize
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            if (window.innerWidth > 991) {
                navbarCollapse?.classList.remove('show');
                toggleButton?.setAttribute('aria-expanded', 'false');
                
                // Reset all dropdowns on desktop
                document.querySelectorAll('.dropdown-menu.show').forEach(menu => {
                    menu.classList.remove('show');
                    menu.previousElementSibling.setAttribute('aria-expanded', 'false');
                });
            }
        }, 250);
    });
    
    // Add smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
                
                // Close mobile menu after navigation
                navbarCollapse?.classList.remove('show');
                toggleButton?.setAttribute('aria-expanded', 'false');
            }
        });
    });
});

// Performance optimization: Intersection Observer for navigation animations
if ('IntersectionObserver' in window) {
    const nav = document.querySelector('.nav-custom');
    let lastScrollY = window.scrollY;
    
    window.addEventListener('scroll', () => {
        const currentScrollY = window.scrollY;
        
        if (currentScrollY > lastScrollY && currentScrollY > 100) {
            // Scrolling down
            nav?.classList.add('nav-hidden');
        } else {
            // Scrolling up
            nav?.classList.remove('nav-hidden');
        }
        
        lastScrollY = currentScrollY;
    }, { passive: true });
}
</script>