<?php
require_once __DIR__ . '/irme_icons.php';
?>
<div class="irme-telemedicine-root">
<style>
        .irme-telemedicine-root * {
            box-sizing: border-box;
        }

        .irme-telemedicine-root {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        /* Main Section - Optimized Horizontal Layout */
        #telemedicine-section {
            position: relative;
            min-height: 600px;
            background: linear-gradient(135deg, #0b1f3a 0%, #0f766e 55%, #6b0f1a 100%);
            overflow: hidden;
            margin: 0;
            border-radius: 8px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        /* Optimized Background Pattern */
        .telemedicine-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 1;
        }

        .tech-pattern {
            position: absolute;
            width: 120%;
            height: 120%;
            background: 
                radial-gradient(circle at 20% 20%, rgba(255,255,255,0.1) 1px, transparent 1px),
                radial-gradient(circle at 80% 80%, rgba(255,255,255,0.08) 1px, transparent 1px);
            background-size: 30px 30px, 50px 50px;
            animation: techMove 40s linear infinite;
        }

        /* Floating Medical Tech Icons - Optimized */
        .tech-icons {
            position: absolute;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }

        .tech-icon {
            position: absolute;
            color: rgba(255,255,255,0.15);
            font-size: 2rem;
            animation: float 8s ease-in-out infinite;
            will-change: transform;
        }

        .tech-icon:nth-child(1) { top: 15%; left: 5%; animation-delay: 0s; }
        .tech-icon:nth-child(2) { top: 20%; right: 8%; animation-delay: 1.5s; }
        .tech-icon:nth-child(3) { bottom: 25%; left: 12%; animation-delay: 3s; }
        .tech-icon:nth-child(4) { bottom: 30%; right: 15%; animation-delay: 4.5s; }
        .tech-icon:nth-child(5) { top: 60%; left: 8%; animation-delay: 2s; }
        .tech-icon:nth-child(6) { top: 50%; right: 5%; animation-delay: 3.5s; }

        /* Main Content Container - Horizontal Focus */
        .telemedicine-content {
            position: relative;
            z-index: 10;
            height: 100%;
            display: flex;
            align-items: center;
            padding: 3rem 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .content-wrapper {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(20px);
            border-radius: 8px;
            padding: 3rem;
            box-shadow: 0 25px 50px rgba(0,0,0,0.15);
            border: 1px solid rgba(255,255,255,0.3);
            width: 100%;
        }

        /* Header Section - Compact */
        .telemedicine-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .telemedicine-title {
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 800;
            background: linear-gradient(135deg, #6b0f1a, #0b1f3a);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }

        .telemedicine-subtitle {
            font-size: 1.1rem;
            color: #495057;
            line-height: 1.6;
            max-width: 900px;
            margin: 0 auto;
        }

        /* Horizontal Features Grid - Optimized */
        .features-horizontal {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
            margin: 2rem 0;
        }

        .feature-card {
            background: rgba(255,255,255,0.8);
            border: 2px solid transparent;
            border-radius: 8px;
            padding: 2rem 1.5rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #6b0f1a, #b8860b);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .feature-card:hover::before {
            transform: scaleX(1);
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(11,31,58,0.14);
            border-color: rgba(220,53,69,0.2);
        }

        .feature-title {
            color: #dc3545;
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .feature-icon {
            font-size: 1.5rem;
            color: #dc3545;
            background: rgba(220,53,69,0.1);
            padding: 0.5rem;
            border-radius: 10px;
        }

        .feature-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .feature-list li {
            padding: 0.4rem 0;
            color: #495057;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .feature-list li::before {
            content: "✓";
            color: #28a745;
            font-weight: bold;
            font-size: 1rem;
            background: rgba(40,167,69,0.1);
            padding: 0.2rem 0.4rem;
            border-radius: 50%;
            min-width: 1.5rem;
            height: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Bottom Section - Horizontal Layout */
        .bottom-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 2.5rem;
            padding-top: 2rem;
            border-top: 2px solid rgba(220,53,69,0.1);
            flex-wrap: wrap;
            gap: 2rem;
        }

        .stats-row {
            display: flex;
            gap: 3rem;
            flex-wrap: wrap;
        }

        .stat-item {
            text-align: center;
            min-width: 80px;
            position: relative;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 900;
            background: linear-gradient(135deg, #6b0f1a, #0b1f3a);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: block;
            line-height: 1;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #6c757d;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .cta-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn-telemedicine {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: #fff;
            border: none;
            padding: 1rem 2rem;
            border-radius: 7px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            position: relative;
            overflow: hidden;
        }

        .btn-telemedicine::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn-telemedicine:hover::before {
            left: 100%;
        }

        .btn-telemedicine:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(220,53,69,0.4);
            color: #fff;
            text-decoration: none;
        }

        .btn-outline {
            border: 2px solid #dc3545;
            color: #dc3545;
            background: transparent;
            padding: 0.875rem 2rem;
        }

        .btn-outline:hover {
            background: #dc3545;
            color: #fff;
        }

        .telemedicine-portal-cta {
            margin: 1.25rem auto 0;
            max-width: 1400px;
            display: grid;
            grid-template-columns: minmax(160px, 260px) 1fr;
            gap: 1.5rem;
            align-items: center;
            padding: 1.2rem;
            border-radius: 8px;
            border: 1px solid rgba(11,31,58,0.12);
            background: #fff;
            box-shadow: 0 10px 24px rgba(11,31,58,0.08);
        }

        .telemedicine-portal-cta__media {
            margin: 0;
            min-height: 132px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background: #f5f7fb;
            border: 1px solid rgba(11,31,58,0.08);
        }

        .telemedicine-portal-cta__media img {
            display: block;
            width: min(100%, 220px);
            height: auto;
            object-fit: contain;
        }

        .telemedicine-portal-cta__eyebrow {
            display: inline-flex;
            margin-bottom: 0.45rem;
            color: #6b0f1a;
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .telemedicine-portal-cta__title {
            margin: 0 0 0.45rem;
            color: #0b1f3a;
            font-size: clamp(1.25rem, 2.2vw, 1.65rem);
            line-height: 1.25;
            font-weight: 900;
        }

        .telemedicine-portal-cta__copy {
            margin: 0;
            color: #475569;
            line-height: 1.6;
            max-width: 70ch;
        }

        .telemedicine-portal-cta__actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
            margin-top: 1rem;
        }

        .telemedicine-portal-cta__btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 42px;
            padding: 0.55rem 0.95rem;
            border-radius: 7px;
            background: #0b1f3a;
            color: #fff;
            text-decoration: none;
            font-weight: 800;
        }

        .telemedicine-portal-cta__btn:hover {
            background: #6b0f1a;
            color: #fff;
            text-decoration: none;
        }

        .telemedicine-portal-cta__btn--secondary {
            background: #fff;
            color: #0b1f3a;
            border: 1px solid rgba(11,31,58,0.18);
        }

        .telemedicine-portal-cta__btn--secondary:hover {
            background: #f5f7fb;
            color: #6b0f1a;
        }

        /* Decorative Elements - Optimized */
        .pulse-circle {
            position: absolute;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            animation: pulse 4s ease-in-out infinite;
            will-change: transform;
        }

        .pulse-circle:nth-child(1) {
            top: 20%;
            right: 10%;
            width: 80px;
            height: 80px;
        }

        .pulse-circle:nth-child(2) {
            top: 60%;
            right: 25%;
            width: 60px;
            height: 60px;
            animation-delay: 2s;
        }

        /* Optimized Animations */
        @keyframes techMove {
            0% { transform: translateX(0) translateY(0); }
            100% { transform: translateX(-30px) translateY(-30px); }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-15px) rotate(5deg); }
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.3; }
            50% { transform: scale(1.2); opacity: 0.1; }
        }

        /* Responsive Design - Maintains Horizontal Layout */
        @media (max-width: 1200px) {
            .features-horizontal {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.5rem;
            }
        }

        @media (max-width: 992px) {
            .telemedicine-content {
                padding: 2rem 1rem;
            }
            
            .content-wrapper {
                padding: 2rem;
            }
            
            .bottom-section {
                flex-direction: column;
                text-align: center;
            }
            
            .stats-row {
                justify-content: center;
                gap: 2rem;
            }
        }

        @media (max-width: 768px) {
            #telemedicine-section {
                min-height: auto;
                padding: 1rem 0;
                margin: 1rem 0;
                border-radius: 8px;
            }
            
            .content-wrapper {
                margin: 0 1rem;
                padding: 1.5rem;
            }
            
            .features-horizontal {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .feature-card {
                padding: 1.5rem;
            }
            
            .cta-buttons {
                width: 100%;
            }
            
            .btn-telemedicine, .btn-outline {
                width: 100%;
                justify-content: center;
            }

            .telemedicine-portal-cta {
                grid-template-columns: 1fr;
                margin-top: 1rem;
            }

            .telemedicine-portal-cta__actions {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .content-wrapper {
                padding: 1rem;
                margin: 0 0.5rem;
            }
            
            .stats-row {
                flex-direction: column;
                gap: 1rem;
            }
            
            .stat-number {
                font-size: 2rem;
            }
        }

        /* Performance Optimizations */
        .tech-icon, .pulse-circle {
            will-change: transform;
        }

        .feature-card {
            will-change: transform;
        }

        /* Reduce motion for accessibility */
        @media (prefers-reduced-motion: reduce) {
            .irme-telemedicine-root * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        .telemedicine-title .tm-title-ico {
            width: 1.15em;
            height: 1.15em;
            vertical-align: -0.18em;
            margin-right: 0.45rem;
            display: inline-block;
        }

        .feature-icon.irme-inline-svg {
            width: 1.35em;
            height: 1.35em;
            flex-shrink: 0;
        }
    </style>
    <div class="container" style="max-width: 1400px; margin: 0 auto; padding: 0 1rem;">
        <section id="telemedicine-section">
            <!-- Animated Background -->
            <div class="telemedicine-bg">
                <!-- Tech Grid Pattern -->
                <div class="tech-pattern"></div>
                
                <!-- Floating Tech Icons -->
                <div class="tech-icons">
                    <div class="tech-icon">💻</div>
                    <div class="tech-icon">🩺</div>
                    <div class="tech-icon">📱</div>
                    <div class="tech-icon">⚕️</div>
                    <div class="tech-icon">🌐</div>
                    <div class="tech-icon">💊</div>
                </div>
                
                <!-- Decorative Pulse Circles -->
                <div class="pulse-circle"></div>
                <div class="pulse-circle"></div>
            </div>
            
            <!-- Main Content -->
            <div class="telemedicine-content">
                <div class="content-wrapper">
                    <!-- Header Section -->
                    <div class="telemedicine-header">
                        <h1 class="telemedicine-title">
                            <?= irme_tm_laptop_title() ?>
                            Telemedicine Program
                        </h1>
                        <p class="telemedicine-subtitle">
                            Our <strong>Telemedicine Program</strong> introduces learners and centers to digital health workflows, remote-care coordination, and responsible use of telemedicine tools in community settings.
                        </p>
                    </div>
                    
                    <!-- Horizontal Features Grid -->
                    <div class="features-horizontal">
                        <!-- Program Highlights -->
                        <div class="feature-card">
                            <h3 class="feature-title">
                                <?= irme_tm_video() ?>
                                Program Highlights
                            </h3>
                            <ul class="feature-list">
                                <li>Remote-care concepts</li>
                                <li>Community follow-up basics</li>
                                <li>Referral coordination</li>
                                <li>Digital record awareness</li>
                            </ul>
                        </div>
                        
                        <!-- Provider Benefits -->
                        <div class="feature-card">
                            <h3 class="feature-title">
                                <?= irme_tm_user_doctor() ?>
                                Provider Benefits
                            </h3>
                            <ul class="feature-list">
                                <li>Center orientation</li>
                                <li>Workflow guidance</li>
                                <li>Structured training</li>
                                <li>Rural access focus</li>
                            </ul>
                        </div>
                        
                        <!-- Technology Features -->
                        <div class="feature-card">
                            <h3 class="feature-title">
                                <?= irme_tm_mobile() ?>
                                Technology
                            </h3>
                            <ul class="feature-list">
                                <li>Digital learning tools</li>
                                <li>Mobile-friendly access</li>
                                <li>Portal orientation</li>
                                <li>Data privacy awareness</li>
                            </ul>
                        </div>
                        
                        <!-- Training & Support -->
                        <div class="feature-card">
                            <h3 class="feature-title">
                                <?= irme_tm_graduation() ?>
                                Training & Support
                            </h3>
                            <ul class="feature-list">
                                <li>Course Materials</li>
                                <li>Practice Sessions</li>
                                <li>Learner Support</li>
                                <li>Certification</li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Bottom Section: Stats + CTA -->
                    <div class="bottom-section">
                        <!-- Statistics -->
                        <div class="stats-row">
                            <div class="stat-item">
                                <span class="stat-number">Access</span>
                                <div class="stat-label">Digital</div>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number">Centers</span>
                                <div class="stat-label">Guidance</div>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number">Learners</span>
                                <div class="stat-label">Support</div>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number">Practice</span>
                                <div class="stat-label">Sessions</div>
                            </div>
                        </div>
                        
                        <!-- Call-to-Action Buttons -->
                        <div class="cta-buttons">
                            <a href="<?= $BASE_URL ?>/telemedicine.php" class="btn-telemedicine">
                                <?= irme_tm_arrow_right() ?>
                                Learn More
                            </a>
                            <a href="<?= $BASE_URL ?>/courses.php" class="btn-telemedicine btn-outline">
                                <?= irme_tm_list() ?>
                                All Courses
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <section class="telemedicine-portal-cta" aria-labelledby="telemedicine-portal-heading">
            <figure class="telemedicine-portal-cta__media">
                <img src="<?= $BASE_URL ?>/images/logos/IRME_Telemedicine_Logo.webp"
                     width="320"
                     height="180"
                     loading="lazy"
                     decoding="async"
                     alt="IRME Telemedicine logo">
            </figure>
            <div class="telemedicine-portal-cta__body">
                <span class="telemedicine-portal-cta__eyebrow">Dedicated portal</span>
                <h2 id="telemedicine-portal-heading" class="telemedicine-portal-cta__title">Access the IRME Telemedicine Portal</h2>
                <p class="telemedicine-portal-cta__copy">Telemedicine learners, centers and authorized users can visit the dedicated IRME telemedicine portal for portal-specific workflows. Use the training page for course details and the portal link for telemedicine access.</p>
                <div class="telemedicine-portal-cta__actions">
                    <a class="telemedicine-portal-cta__btn" href="https://telemedicine.irme.in/" target="_blank" rel="noopener noreferrer">Open portal</a>
                    <a class="telemedicine-portal-cta__btn telemedicine-portal-cta__btn--secondary" href="<?= $BASE_URL ?>/telemedicine.php">Explore telemedicine training</a>
                </div>
            </div>
        </section>
    </div>

    <script>
        /* Telemedicine: scoped stats animation only — no global scroll listeners (perf).
           Deferred via requestIdleCallback after DOM ready. */
        (function () {
            'use strict';

            function animateStatNumber(el) {
                var raw = (el.textContent || '').trim();
                var mPlus = raw.match(/^(\d+)\+$/);
                if (mPlus) {
                    runCount(el, parseInt(mPlus[1], 10), '+', 45);
                    return;
                }
                var mPct = raw.match(/^(\d+)%$/);
                if (mPct) {
                    runCount(el, parseInt(mPct[1], 10), '%', 40);
                    return;
                }
                /* Skip labels like "24/7" — avoids bad parseInt / layout churn */
            }

            function runCount(el, target, suffix, steps) {
                var n = 0;
                var step = 0;
                var id = window.setInterval(function () {
                    step += 1;
                    n = Math.round((target * step) / steps);
                    if (step >= steps) {
                        el.textContent = String(target) + suffix;
                        window.clearInterval(id);
                    } else {
                        el.textContent = String(n) + suffix;
                    }
                }, 22);
            }

            function boot() {
                var root = document.getElementById('telemedicine-section');
                if (!root || !('IntersectionObserver' in window)) {
                    return;
                }
                var stats = root.querySelectorAll('.stat-item');
                if (!stats.length) {
                    return;
                }
                var io = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (!entry.isIntersecting) return;
                        io.unobserve(entry.target);
                        var numEl = entry.target.querySelector('.stat-number');
                        if (numEl) {
                            animateStatNumber(numEl);
                        }
                    });
                }, { root: null, rootMargin: '100px 0px 40px 0px', threshold: 0.12 });
                stats.forEach(function (node) {
                    io.observe(node);
                });
            }

            function schedule() {
                if (typeof requestIdleCallback === 'function') {
                    requestIdleCallback(boot, { timeout: 2800 });
                } else {
                    setTimeout(boot, 1);
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', schedule, { once: true });
            } else {
                schedule();
            }
        })();
    </script>
</div>
