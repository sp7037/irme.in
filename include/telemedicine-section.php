<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Telemedicine Section</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8f9fa;
            padding: 2rem 0;
        }

        /* Main Section - Optimized Horizontal Layout */
        #telemedicine-section {
            position: relative;
            min-height: 600px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #dc3545 100%);
            overflow: hidden;
            margin: 0;
            border-radius: 20px;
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
            border-radius: 20px;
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
            background: linear-gradient(135deg, #dc3545, #764ba2);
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
            border-radius: 15px;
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
            background: linear-gradient(90deg, #dc3545, #764ba2);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .feature-card:hover::before {
            transform: scaleX(1);
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(220,53,69,0.15);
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
            background: linear-gradient(135deg, #dc3545, #764ba2);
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
            border-radius: 50px;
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
                border-radius: 15px;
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
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body>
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
                            <i class="fas fa-laptop-medical"></i>
                            Telemedicine Program
                        </h1>
                        <p class="telemedicine-subtitle">
                            Our <strong>Telemedicine Program</strong> brings healthcare to rural areas using advanced technology, providing virtual consultations, health monitoring, and real-time support to underserved communities.
                        </p>
                    </div>
                    
                    <!-- Horizontal Features Grid -->
                    <div class="features-horizontal">
                        <!-- Program Highlights -->
                        <div class="feature-card">
                            <h3 class="feature-title">
                                <i class="fas fa-video feature-icon"></i>
                                Program Highlights
                            </h3>
                            <ul class="feature-list">
                                <li>Remote Consultations</li>
                                <li>Health Monitoring</li>
                                <li>Emergency Support</li>
                                <li>Digital Records</li>
                            </ul>
                        </div>
                        
                        <!-- Provider Benefits -->
                        <div class="feature-card">
                            <h3 class="feature-title">
                                <i class="fas fa-user-md feature-icon"></i>
                                Provider Benefits
                            </h3>
                            <ul class="feature-list">
                                <li>Expanded Reach</li>
                                <li>Streamlined Care</li>
                                <li>Certified Training</li>
                                <li>Cost Effective</li>
                            </ul>
                        </div>
                        
                        <!-- Technology Features -->
                        <div class="feature-card">
                            <h3 class="feature-title">
                                <i class="fas fa-mobile-alt feature-icon"></i>
                                Technology
                            </h3>
                            <ul class="feature-list">
                                <li>HD Video Calls</li>
                                <li>Mobile Apps</li>
                                <li>AI Diagnostics</li>
                                <li>Cloud Storage</li>
                            </ul>
                        </div>
                        
                        <!-- Training & Support -->
                        <div class="feature-card">
                            <h3 class="feature-title">
                                <i class="fas fa-graduation-cap feature-icon"></i>
                                Training & Support
                            </h3>
                            <ul class="feature-list">
                                <li>Course Materials</li>
                                <li>Practice Sessions</li>
                                <li>24/7 Support</li>
                                <li>Certification</li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Bottom Section: Stats + CTA -->
                    <div class="bottom-section">
                        <!-- Statistics -->
                        <div class="stats-row">
                            <div class="stat-item">
                                <span class="stat-number">1000+</span>
                                <div class="stat-label">Patients</div>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number">50+</span>
                                <div class="stat-label">Centers</div>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number">24/7</span>
                                <div class="stat-label">Support</div>
                            </div>
                            <div class="stat-item">
                                <span class="stat-number">95%</span>
                                <div class="stat-label">Success</div>
                            </div>
                        </div>
                        
                        <!-- Call-to-Action Buttons -->
                        <div class="cta-buttons">
                            <a href="#" class="btn-telemedicine">
                                <i class="fas fa-arrow-right"></i>
                                Learn More
                            </a>
                            <a href="#" class="btn-telemedicine btn-outline">
                                <i class="fas fa-list"></i>
                                All Courses
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        // Highly optimized telemedicine section with performance focus
        (function() {
            'use strict';
            
            // Performance optimizations
            const THROTTLE_DELAY = 16; // 60fps
            let animationFrameId;
            let isScrolling = false;
            
            // Intersection Observer for animations
            const observerOptions = {
                threshold: [0.1, 0.3, 0.5],
                rootMargin: '50px 0px'
            };
            
            // Initialize telemedicine section
            function initTelemedicineSection() {
                // Feature cards animation observer
                const featureObserver = new IntersectionObserver((entries) => {
                    entries.forEach((entry, index) => {
                        if (entry.isIntersecting) {
                            // Stagger animation for better visual effect
                            setTimeout(() => {
                                entry.target.style.opacity = '1';
                                entry.target.style.transform = 'translateY(0)';
                            }, index * 150);
                            featureObserver.unobserve(entry.target);
                        }
                    });
                }, observerOptions);
                
                // Stats animation observer
                const statsObserver = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            animateStats(entry.target);
                            statsObserver.unobserve(entry.target);
                        }
                    });
                }, observerOptions);
                
                // Initialize feature cards
                const featureCards = document.querySelectorAll('.feature-card');
                featureCards.forEach(card => {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(30px)';
                    card.style.transition = 'all 0.8s cubic-bezier(0.4, 0, 0.2, 1)';
                    featureObserver.observe(card);
                });
                
                // Initialize stats animation
                const statsItems = document.querySelectorAll('.stat-item');
                statsItems.forEach(item => {
                    statsObserver.observe(item);
                });
                
                // Enhanced button interactions
                initButtonInteractions();
                
                // Parallax effect for tech icons (throttled)
                initParallaxEffect();
                
                // Enhanced hover effects
                initHoverEffects();
            }
            
            // Animate statistics numbers
            function animateStats(statItem) {
                const numberElement = statItem.querySelector('.stat-number');
                const finalValue = numberElement.textContent;
                const isNumeric = /^\d+/.test(finalValue);
                
                if (isNumeric) {
                    const targetNumber = parseInt(finalValue);
                    let currentNumber = 0;
                    const increment = targetNumber / 50;
                    const suffix = finalValue.replace(/^\d+/, '');
                    
                    const timer = setInterval(() => {
                        currentNumber += increment;
                        if (currentNumber >= targetNumber) {
                            numberElement.textContent = targetNumber + suffix;
                            clearInterval(timer);
                        } else {
                            numberElement.textContent = Math.floor(currentNumber) + suffix;
                        }
                    }, 30);
                }
            }
            
            // Enhanced button interactions
            function initButtonInteractions() {
                const buttons = document.querySelectorAll('.btn-telemedicine');
                
                buttons.forEach(button => {
                    button.addEventListener('click', function(e) {
                        // Create ripple effect
                        const ripple = document.createElement('span');
                        const rect = this.getBoundingClientRect();
                        const size = Math.max(rect.width, rect.height);
                        const x = e.clientX - rect.left - size / 2;
                        const y = e.clientY - rect.top - size / 2;
                        
                        ripple.style.cssText = `
                            position: absolute;
                            width: ${size}px;
                            height: ${size}px;
                            left: ${x}px;
                            top: ${y}px;
                            border-radius: 50%;
                            background: rgba(255,255,255,0.3);
                            transform: scale(0);
                            animation: ripple 0.6s linear;
                            pointer-events: none;
                            z-index: 1;
                        `;
                        
                        this.style.position = 'relative';
                        this.style.overflow = 'hidden';
                        this.appendChild(ripple);
                        
                        setTimeout(() => ripple.remove(), 600);
                    });
                });
            }
            
            // Optimized parallax effect
            function initParallaxEffect() {
                const techIcons = document.querySelectorAll('.tech-icon');
                const section = document.getElementById('telemedicine-section');
                
                function handleScroll() {
                    if (!isScrolling) {
                        isScrolling = true;
                        
                        animationFrameId = requestAnimationFrame(() => {
                            const scrolled = window.pageYOffset;
                            const sectionTop = section.offsetTop;
                            const sectionHeight = section.offsetHeight;
                            const windowHeight = window.innerHeight;
                            
                            // Check if section is in viewport
                            if (scrolled + windowHeight > sectionTop && scrolled < sectionTop + sectionHeight) {
                                const parallaxSpeed = (scrolled - sectionTop) * 0.05;
                                
                                techIcons.forEach((icon, index) => {
                                    const speed = (index + 1) * 0.01;
                                    const rotation = parallaxSpeed * 0.05;
                                    icon.style.transform = `translateY(${parallaxSpeed * speed}px) rotate(${rotation}deg)`;
                                });
                            }
                            
                            isScrolling = false;
                        });
                    }
                }
                
                // Throttled scroll listener
                let scrollTimer;
                window.addEventListener('scroll', () => {
                    if (!scrollTimer) {
                        scrollTimer = setTimeout(() => {
                            handleScroll();
                            scrollTimer = null;
                        }, THROTTLE_DELAY);
                    }
                }, { passive: true });
            }
            
            // Enhanced hover effects
            function initHoverEffects() {
                const featureCards = document.querySelectorAll('.feature-card');
                
                featureCards.forEach(card => {
                    card.addEventListener('mouseenter', function() {
                        this.style.background = 'rgba(255,255,255,0.95)';
                        this.style.transform = 'translateY(-5px) scale(1.02)';
                    });
                    
                    card.addEventListener('mouseleave', function() {
                        this.style.background = 'rgba(255,255,255,0.8)';
                        this.style.transform = 'translateY(0) scale(1)';
                    });
                });
            }
            
            // Cleanup function
            function cleanup() {
                if (animationFrameId) {
                    cancelAnimationFrame(animationFrameId);
                }
            }
            
            // Initialize when DOM is ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initTelemedicineSection);
            } else {
                initTelemedicineSection();
            }
            
            // Cleanup on page unload
            window.addEventListener('beforeunload', cleanup);
            
            // CSS animations
            const style = document.createElement('style');
            style.textContent = `
                @keyframes ripple {
                    to {
                        transform: scale(4);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        })();
    </script>
</body>
</html>