<?php
$pageTitle = "News and Gallery | IRME Institute";
$pageDescription = "Explore our latest advertisements, social media campaigns, and important updates on healthcare education.";
include('include/header.php');
?>

<body>
     <nav aria-label="breadcrumb" class="bg-light py-2">
        <div class="container">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">News and Gallery</li>
            </ol>
        </div>
    </nav>
<section id="news-gallery" class="pt-5 pb-5 bg-light">
    <div class="container">
        <div class="text-center mb-4">
            <h2>News and Gallery</h2>
            <p class="text-muted">Explore our latest advertisements, social media campaigns, and important updates. These images reflect our outreach efforts and our commitment to healthcare education.</p>
        </div>

        <!-- Gallery Grid -->
        <div class="row">
            <!-- Gallery Item 1 -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm">
                    <img src="images/ads/new-fb-ad-cmsed.png" class="card-img-top" alt="CMS ED Ad" width="400" height="300" loading="lazy">
                    <div class="card-body text-center">
                        <h5 class="card-title">CMS ED Campaign</h5>
                        <p class="card-text">Our latest campaign to promote the CMS ED program, reaching a broader audience through social media.</p>
                        <p class="card-text small mb-2"><a href="<?= htmlspecialchars($BASE_URL, ENT_QUOTES, 'UTF-8') ?>/cms-ed-book">Best CMS ED Book</a> · <a href="<?= htmlspecialchars($BASE_URL, ENT_QUOTES, 'UTF-8') ?>/cms-ed-book">CMS ED Study Material</a></p>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#imageModal1">
                            View Larger
                        </button>
                    </div>
                </div>
            </div>

            <!-- Gallery Item 2 -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm">
                    <img src="images/ads/telemedicine.webp" class="card-img-top" alt="IRME Professional Advertisement" width="400" height="300" loading="lazy">
                    <div class="card-body text-center">
                        <h5 class="card-title">Telemedicine Courses</h5>
                        <p class="card-text"> Telemdicine certificate and Diploma courses at affordable fee options and flexible schedules.</p>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#imageModal2">
                            View Larger
                        </button>
                    </div>
                </div>
            </div>

            <!-- Gallery Item 3 -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm">
                    <img src="images/ads/Para-Course1.png" class="card-img-top" alt="Social Media Campaign" width="400" height="300" loading="lazy">
                    <div class="card-body text-center">
                        <h5 class="card-title">Paramedical approed courses</h5>
                        <p class="card-text">Varous recognized paramedical courses includting lab technology, radiology, pharmacy and other most trending courses.</p>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#imageModal3">
                            View Larger
                        </button>
                    </div>
                </div>
            </div>

            <!-- Add more cards here as needed -->

            <!-- Modal 1 -->
            <div class="modal fade" id="imageModal1" tabindex="-1" aria-labelledby="imageModal1Label" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-body">
                            <img src="images/ads/new-fb-ad-cmsed.png" class="img-fluid" alt="CMS ED Ad Large View" width="800" height="600" loading="lazy">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal 2 -->
            <div class="modal fade" id="imageModal2" tabindex="-1" aria-labelledby="imageModal2Label" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-body">
                            <img src="images/ads/telemedicine.webp" class="img-fluid" alt="Professional Management Courses Large View" width="800" height="600" loading="lazy">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal 3 -->
            <div class="modal fade" id="imageModal3" tabindex="-1" aria-labelledby="imageModal3Label" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-body">
                            <img src="images/ads/Para-Course1.png" class="img-fluid" alt="Social Media Outreach Large View" width="800" height="600" loading="lazy">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

    <!-- Include Bootstrap JS (Make sure it's loaded for modal functionality) -->
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.min.js"></script>
</body>

<?php include('include/footer.php'); ?>
