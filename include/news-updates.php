<section id="news-updates-section" class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <h3 class="text-center mb-4">Latest News & Updates</h3>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow border-0">
                    <img src="news/admissions-open.png" class="card-img-top" alt="Admissions Open" width="150" height="150" loading="lazy">
                    <div class="card-body">
                        <h5 class="card-title">Admissions Now Open</h5>
                        <p class="card-text">Enroll today for our newly introduced healthcare courses for the academic year 2024.</p>
                        <a href="admissions.php" class="btn btn-primary btn-sm">Learn More</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow border-0">
                    <img src="news/webinar.png" class="card-img-top" alt="Webinar Announcement" width="150" height="150" loading="lazy">
                    <div class="card-body">
                        <h5 class="card-title">Webinar on Rural Healthcare</h5>
                        <p class="card-text">Join us for an insightful session on June 15th. Register for free today.</p>
                        <a href="news2-link.html" class="btn btn-primary btn-sm">Register Now</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow border-0">
                    <img src="news/scholarship.png" class="card-img-top scholarship-img" alt="Scholarships" width="150" height="180" loading="lazy">
                    <div class="card-body">
                        <h5 class="card-title">Scholarship Programs</h5>
                        <p class="card-text">We’re offering scholarships for meritorious students. Apply before the deadline.</p>
                        <a href="news3-link.html" class="btn btn-primary btn-sm">Apply Now</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <style>
        .news-ticker {
            height: 150px;
            overflow: hidden;
            position: relative;
            width: 100%;
        }
        .news-list {
            position: absolute;
            transform: translateY(0);
            animation: scrollUp 15s linear infinite;
            list-style: none;
            padding: 0;
            margin: 0;
            width: 100%;
        }
        .news-list li {
            padding: 11px 0;
            font-size: 13px;
            color: #003366;
            transition: color 0.3s;
        }
        .news-list li a {
            text-decoration: none;
            color: inherit;
        }
        .news-list li:hover {
            color: #990000;
        }
        @keyframes scrollUp {
            0% { transform: translateY(0); }
            100% { transform: translateY(-100%); }
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const newsTicker = document.querySelector('.news-ticker');
            const newsList = document.querySelector('.news-list');
            if (newsTicker && newsList) {
                newsTicker.addEventListener('mouseover', () => {
                    newsList.style.animationPlayState = 'paused';
                }, { passive: true });
                newsTicker.addEventListener('mouseout', () => {
                    newsList.style.animationPlayState = 'running';
                }, { passive: true });
            }
        });
    </script>
</section>