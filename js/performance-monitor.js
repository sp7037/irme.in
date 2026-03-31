// performance-monitor.js - Advanced Performance Monitoring for IRME Website
// Load this script asynchronously for non-blocking performance monitoring

(function() {
    'use strict';
    
    // Performance monitoring configuration
    const config = {
        enableLogging: true,
        enableAnalytics: false, // Set to true if you have analytics
        thresholds: {
            loadTime: 3000,     // 3 seconds
            fcp: 1500,          // First Contentful Paint
            lcp: 2500,          // Largest Contentful Paint
            fid: 100,           // First Input Delay
            cls: 0.1            // Cumulative Layout Shift
        }
    };
    
    // Performance metrics collector
    const performanceMetrics = {
        navigationStart: 0,
        domContentLoaded: 0,
        loadComplete: 0,
        firstPaint: 0,
        firstContentfulPaint: 0,
        largestContentfulPaint: 0,
        firstInputDelay: 0,
        cumulativeLayoutShift: 0,
        timeToInteractive: 0,
        resourceLoadTimes: []
    };
    
    // Initialize performance monitoring
    function initPerformanceMonitoring() {
        if (!('performance' in window)) {
            console.warn('[Performance] Performance API not supported');
            return;
        }
        
        // Collect basic navigation timing
        collectNavigationTiming();
        
        // Monitor Web Vitals
        collectWebVitals();
        
        // Monitor resource loading
        collectResourceTiming();
        
        // Monitor long tasks
        collectLongTasks();
        
        // Set up observers
        setupPerformanceObservers();
        
        // Report metrics when page is fully loaded
        window.addEventListener('load', reportMetrics);
        
        // Report metrics when page is hidden (user navigates away)
        document.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'hidden') {
                reportMetrics();
            }
        });
    }
    
    // Collect navigation timing data
    function collectNavigationTiming() {
        const timing = performance.timing;
        performanceMetrics.navigationStart = timing.navigationStart;
        
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                performanceMetrics.domContentLoaded = performance.now();
            });
        } else {
            performanceMetrics.domContentLoaded = performance.now();
        }
        
        // Wait for load event
        window.addEventListener('load', function() {
            performanceMetrics.loadComplete = performance.now();
            
            // Calculate load time
            const loadTime = timing.loadEventEnd - timing.navigationStart;
            performanceMetrics.totalLoadTime = loadTime;
            
            if (config.enableLogging) {
                console.log(`[Performance] Page load time: ${loadTime}ms`);
                
                if (loadTime > config.thresholds.loadTime) {
                    console.warn(`[Performance] Slow page load detected: ${loadTime}ms (threshold: ${config.thresholds.loadTime}ms)`);
                    identifySlowResources();
                }
            }
        });
    }
    
    // Collect Web Vitals (Core Web Vitals)
    function collectWebVitals() {
        // First Contentful Paint (FCP)
        if ('PerformanceObserver' in window) {
            try {
                const paintObserver = new PerformanceObserver(function(list) {
                    list.getEntries().forEach(function(entry) {
                        if (entry.name === 'first-paint') {
                            performanceMetrics.firstPaint = entry.startTime;
                        } else if (entry.name === 'first-contentful-paint') {
                            performanceMetrics.firstContentfulPaint = entry.startTime;
                            
                            if (config.enableLogging) {
                                console.log(`[Performance] First Contentful Paint: ${entry.startTime.toFixed(2)}ms`);
                            }
                            
                            if (entry.startTime > config.thresholds.fcp) {
                                console.warn(`[Performance] Slow FCP: ${entry.startTime.toFixed(2)}ms`);
                            }
                        }
                    });
                });
                
                paintObserver.observe({ entryTypes: ['paint'] });
            } catch (e) {
                console.warn('[Performance] Paint observer not supported');
            }
            
            // Largest Contentful Paint (LCP)
            try {
                const lcpObserver = new PerformanceObserver(function(list) {
                    const entries = list.getEntries();
                    const lastEntry = entries[entries.length - 1];
                    performanceMetrics.largestContentfulPaint = lastEntry.startTime;
                    
                    if (config.enableLogging) {
                        console.log(`[Performance] Largest Contentful Paint: ${lastEntry.startTime.toFixed(2)}ms`);
                    }
                    
                    if (lastEntry.startTime > config.thresholds.lcp) {
                        console.warn(`[Performance] Slow LCP: ${lastEntry.startTime.toFixed(2)}ms`);
                    }
                });
                
                lcpObserver.observe({ entryTypes: ['largest-contentful-paint'] });
            } catch (e) {
                console.warn('[Performance] LCP observer not supported');
            }
            
            // First Input Delay (FID)
            try {
                const fidObserver = new PerformanceObserver(function(list) {
                    list.getEntries().forEach(function(entry) {
                        performanceMetrics.firstInputDelay = entry.processingStart - entry.startTime;
                        
                        if (config.enableLogging) {
                            console.log(`[Performance] First Input Delay: ${performanceMetrics.firstInputDelay.toFixed(2)}ms`);
                        }
                        
                        if (performanceMetrics.firstInputDelay > config.thresholds.fid) {
                            console.warn(`[Performance] High First Input Delay: ${performanceMetrics.firstInputDelay.toFixed(2)}ms`);
                        }
                    });
                });
                
                fidObserver.observe({ entryTypes: ['first-input'] });
            } catch (e) {
                console.warn('[Performance] FID observer not supported');
            }
            
            // Cumulative Layout Shift (CLS)
            try {
                let clsValue = 0;
                const clsObserver = new PerformanceObserver(function(list) {
                    list.getEntries().forEach(function(entry) {
                        if (!entry.hadRecentInput) {
                            clsValue += entry.value;
                        }
                    });
                    
                    performanceMetrics.cumulativeLayoutShift = clsValue;
                    
                    if (config.enableLogging && clsValue > 0) {
                        console.log(`[Performance] Cumulative Layout Shift: ${clsValue.toFixed(4)}`);
                    }
                    
                    if (clsValue > config.thresholds.cls) {
                        console.warn(`[Performance] High Cumulative Layout Shift: ${clsValue.toFixed(4)}`);
                    }
                });
                
                clsObserver.observe({ entryTypes: ['layout-shift'] });
            } catch (e) {
                console.warn('[Performance] CLS observer not supported');
            }
        }
    }
    
    // Collect resource timing data
    function collectResourceTiming() {
        window.addEventListener('load', function() {
            setTimeout(function() {
                const resources = performance.getEntriesByType('resource');
                
                resources.forEach(function(resource) {
                    const loadTime = resource.responseEnd - resource.startTime;
                    
                    performanceMetrics.resourceLoadTimes.push({
                        name: resource.name,
                        type: resource.initiatorType,
                        loadTime: loadTime,
                        size: resource.transferSize || 0
                    });
                    
                    // Flag slow resources
                    if (loadTime > 1000) { // 1 second threshold
                        console.warn(`[Performance] Slow resource: ${resource.name} (${loadTime.toFixed(2)}ms)`);
                    }
                });
                
                // Sort by load time to identify slowest resources
                performanceMetrics.resourceLoadTimes.sort((a, b) => b.loadTime - a.loadTime);
                
                if (config.enableLogging) {
                    console.log(`[Performance] Total resources loaded: ${resources.length}`);
                    console.log('[Performance] Slowest resources:', performanceMetrics.resourceLoadTimes.slice(0, 5));
                }
            }, 1000);
        });
    }
    
    // Monitor long tasks that block the main thread
    function collectLongTasks() {
        if ('PerformanceObserver' in window) {
            try {
                const longTaskObserver = new PerformanceObserver(function(list) {
                    list.getEntries().forEach(function(entry) {
                        console.warn(`[Performance] Long task detected: ${entry.duration.toFixed(2)}ms`);
                        
                        // Log attribution if available
                        if (entry.attribution && entry.attribution.length > 0) {
                            console.warn('[Performance] Long task attribution:', entry.attribution);
                        }
                    });
                });
                
                longTaskObserver.observe({ entryTypes: ['longtask'] });
            } catch (e) {
                console.warn('[Performance] Long task observer not supported');
            }
        }
    }
    
    // Set up additional performance observers
    function setupPerformanceObservers() {
        // Monitor navigation entries
        if ('PerformanceObserver' in window) {
            try {
                const navigationObserver = new PerformanceObserver(function(list) {
                    list.getEntries().forEach(function(entry) {
                        console.log('[Performance] Navigation entry:', {
                            type: entry.type,
                            loadTime: (entry.loadEventEnd - entry.loadEventStart).toFixed(2) + 'ms',
                            domContentLoaded: (entry.domContentLoadedEventEnd - entry.domContentLoadedEventStart).toFixed(2) + 'ms'
                        });
                    });
                });
                
                navigationObserver.observe({ entryTypes: ['navigation'] });
            } catch (e) {
                console.warn('[Performance] Navigation observer not supported');
            }
        }
    }
    
    // Identify slow resources
    function identifySlowResources() {
        const resources = performance.getEntriesByType('resource');
        const slowResources = resources.filter(resource => {
            return (resource.responseEnd - resource.startTime) > 1000;
        });
        
        if (slowResources.length > 0) {
            console.warn('[Performance] Slow resources identified:', slowResources.map(r => ({
                url: r.name,
                loadTime: (r.responseEnd - r.startTime).toFixed(2) + 'ms',
                size: r.transferSize || 'unknown'
            })));
        }
    }
    
    // Calculate Time to Interactive (TTI)
    function calculateTimeToInteractive() {
        // Simplified TTI calculation
        const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
        const domInteractive = performance.timing.domInteractive - performance.timing.navigationStart;
        
        performanceMetrics.timeToInteractive = Math.max(loadTime, domInteractive);
        
        if (config.enableLogging) {
            console.log(`[Performance] Time to Interactive: ${performanceMetrics.timeToInteractive}ms`);
        }
    }
    
    // Report all collected metrics
    function reportMetrics() {
        calculateTimeToInteractive();
        
        const report = {
            url: window.location.href,
            userAgent: navigator.userAgent,
            timestamp: Date.now(),
            metrics: performanceMetrics,
            connection: getConnectionInfo(),
            deviceInfo: getDeviceInfo()
        };
        
        if (config.enableLogging) {
            console.group('[Performance] Final Report');
            console.log('Metrics:', performanceMetrics);
            console.log('Connection:', report.connection);
            console.log('Device:', report.deviceInfo);
            console.groupEnd();
        }
        
        // Send to analytics if configured
        if (config.enableAnalytics) {
            sendToAnalytics(report);
        }
        
        // Store in localStorage for debugging
        try {
            localStorage.setItem('irme_performance_data', JSON.stringify(report));
        } catch (e) {
            // localStorage not available
        }
    }
    
    // Get connection information
    function getConnectionInfo() {
        const connection = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
        
        if (connection) {
            return {
                effectiveType: connection.effectiveType,
                downlink: connection.downlink,
                rtt: connection.rtt,
                saveData: connection.saveData
            };
        }
        
        return { type: 'unknown' };
    }
    
    // Get device information
    function getDeviceInfo() {
        return {
            isMobile: /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent),
            isTablet: /iPad|Android/i.test(navigator.userAgent) && !/Mobile/i.test(navigator.userAgent),
            screenSize: `${screen.width}x${screen.height}`,
            viewportSize: `${window.innerWidth}x${window.innerHeight}`,
            pixelRatio: window.devicePixelRatio || 1,
            cookieEnabled: navigator.cookieEnabled,
            onlineStatus: navigator.onLine
        };
    }
    
    // Send metrics to analytics (placeholder)
    function sendToAnalytics(data) {
        // Implement your analytics sending logic here
        // For example, send to Google Analytics, custom endpoint, etc.
        
        // Example: Custom endpoint
        /*
        fetch('/api/performance-metrics', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        }).catch(err => {
            console.warn('[Performance] Failed to send analytics:', err);
        });
        */
    }
    
    // Utility function to format bytes
    function formatBytes(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    // Public API for manual performance checks
    window.IRMEPerformance = {
        getMetrics: function() {
            return performanceMetrics;
        },
        
        checkPageSpeed: function() {
            const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
            const grade = loadTime < 1000 ? 'A' : loadTime < 2000 ? 'B' : loadTime < 3000 ? 'C' : 'D';
            
            console.log(`[Performance] Page Speed Grade: ${grade} (${loadTime}ms)`);
            return { grade, loadTime };
        },
        
        analyzeResources: function() {
            const resources = performance.getEntriesByType('resource');
            const analysis = {
                total: resources.length,
                byType: {},
                slowest: [],
                totalSize: 0
            };
            
            resources.forEach(resource => {
                const type = resource.initiatorType || 'other';
                analysis.byType[type] = (analysis.byType[type] || 0) + 1;
                analysis.totalSize += resource.transferSize || 0;
                
                const loadTime = resource.responseEnd - resource.startTime;
                if (loadTime > 500) {
                    analysis.slowest.push({
                        url: resource.name,
                        type: type,
                        loadTime: loadTime.toFixed(2) + 'ms',
                        size: formatBytes(resource.transferSize || 0)
                    });
                }
            });
            
            analysis.slowest.sort((a, b) => parseFloat(b.loadTime) - parseFloat(a.loadTime));
            analysis.totalSize = formatBytes(analysis.totalSize);
            
            console.table(analysis.byType);
            console.log('[Performance] Resource Analysis:', analysis);
            return analysis;
        }
    };
    
    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPerformanceMonitoring);
    } else {
        initPerformanceMonitoring();
    }
    
})();