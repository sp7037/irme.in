<?php
$pageTitle = "Reviews & Testimonials | IRME Institute";
$pageDescription = "Discover inspiring stories and feedback from our successful candidates at IRME Institute. Watch video testimonials and explore our Google reviews to learn how our courses have impacted lives.";
$pageKeywords = "Reviews, Testimonials, IRME Institute, healthcare education, student feedback, video testimonials, Google reviews, CMS ED, healthcare training, rural healthcare";
include(__DIR__ . '/include/head.php');
include(__DIR__ . '/include/header.php');
?>
    <nav aria-label="breadcrumb" class="bg-light py-2">
        <div class="container">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Reviews</li>
            </ol>
        </div>
    </nav>
    <!-- YouTube Videos Section -->
    <section id="video-testimonials" class="pt-65 pb-65 bg-light">
        <div class="container">
            <div class="text-center mb-4">
                <h2>Our Successful Candidates</h2>
                <p class="text-muted">Watch testimonials from our students who have completed our courses and are now contributing to healthcare in rural areas.</p>
            </div>
            <div class="row">
                <!-- Video 1 -->
                <div class="col-md-6 mb-4">
                    <div class="video-wrapper shadow-sm rounded">
                        <iframe width="100%" height="280" src="https://www.youtube.com/embed/vaFHQ4fkyug" title="Dr. Roshani, Completed CMS ED successfully." frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                        <div class="video-description p-3">
                            <h5 class="video-title">Dr. Roshani - CMS ED Graduate</h5>
                            <p class="text-muted">Learn about Dr. Roshani's experience and journey after completing the CMS ED course.</p>
                        </div>
                    </div>
                </div>
                <!-- Video 2 -->
                <div class="col-md-6 mb-4">
                    <div class="video-wrapper shadow-sm rounded">
                        <iframe width="100%" height="280" src="https://www.youtube.com/embed/EuhhJCNSNI4" title="CMS ED Success Story" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                        <div class="video-description p-3">
                            <h5 class="video-title">CMS ED Success Story</h5>
                            <p class="text-muted">A success story from one of our graduates who is now making a difference in healthcare.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Google Reviews Section -->
 <script src="https://static.elfsight.com/platform/platform.js" async></script>
<div class="elfsight-app-8fef0eb5-89a0-46b9-8da3-6456abd1161e" data-elfsight-app-lazy></div>
    <!-- Include Footer -->
    <?php include(__DIR__ . '/include/footer.php'); ?>
