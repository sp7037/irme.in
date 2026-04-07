<?php
session_start();
ob_start();
include_once("include/config.php");
if (empty($_SESSION['username'])) {
    header("location:index.php");
    exit;
}

$userid = (int) ($_SESSION['userid'] ?? 0);
$ac = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM students WHERE id=" . $userid));
if (!$ac) {
    header("location:logout.php");
    exit;
}
$cou = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM course WHERE id=" . (int) $ac['courseid']));
$hasPhoto = !empty($ac['photo']);
$photoPath = $hasPhoto ? "../simg/header/" . $ac['photo'] : "";
?>

<?php include('include/header.php'); ?>

<div class="content-wrapper">
    <div class="container-fluid">
        <div class="d-sm-flex align-items-center justify-content-between mb-4 mt-3">
            <h1 class="h3 mb-0 text-primary">Student Dashboard</h1>
            <a href="profile.php" class="btn btn-outline-primary btn-sm">Update Profile</a>
        </div>

        <div class="row">
            <div class="col-lg-4 mb-4">
                <div class="card shadow-sm h-100 border-0">
                    <div class="card-body text-center">
                        <?php if ($hasPhoto) { ?>
                            <img src="<?= htmlspecialchars($photoPath); ?>" alt="Photo" class="img-fluid rounded-circle mb-3" style="width: 120px; height: 120px; object-fit: cover;">
                        <?php } else { ?>
                            <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 120px; height: 120px; background: #e8eefc; color: #2b4ea2; font-size: 38px;">👤</div>
                            <p class="small text-danger mb-2">Photo not uploaded</p>
                            <a href="profile.php" class="btn btn-sm btn-warning">Upload Photo</a>
                        <?php } ?>
                        <h5 class="card-title mb-1"><?= htmlspecialchars($ac['name']); ?></h5>
                        <p class="text-muted small mb-3"><?= htmlspecialchars($ac['username']); ?></p>
                        <p class="card-text mb-1"><strong>Course:</strong> <?= htmlspecialchars($cou['coursename'] ?? 'N/A'); ?></p>
                        <p class="card-text mb-1"><strong>Mobile:</strong> <?= htmlspecialchars($ac['phone']); ?></p>
                        <p class="card-text mb-0"><strong>Email:</strong> <?= htmlspecialchars($ac['email']); ?></p>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <h6 class="text-primary">Academic Resources</h6>
                                <ul class="mb-0 pl-3">
                                    <li><a href="syllabus/Syllabus_BAMS_AM.pdf" target="_blank">BAMS(AM) Syllabus</a></li>
                                    <li><a href="syllabus/cmsed_syllabus.pdf" target="_blank">CMS ED Syllabus</a></li>
                                    <li><a href="syllabus/CMSED_Book.pdf" target="_blank">Essential Drugs by W.H.O.</a></li>
                                    <li><a href="syllabus/FirstAid_Guide.pdf" target="_blank">First Aid Guide</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <h6 class="text-primary">Quick Actions</h6>
                                <div class="d-flex flex-wrap">
                                    <a href="marksheet.php" class="btn btn-outline-primary btn-sm mr-2 mb-2">Marksheet</a>
                                    <a href="my_certificates.php" class="btn btn-outline-success btn-sm mr-2 mb-2">Certificates</a>
                                    <a href="examlist.php" class="btn btn-outline-info btn-sm mr-2 mb-2">Exam</a>
                                    <a href="id_card.php" class="btn btn-outline-dark btn-sm mr-2 mb-2">ID Card</a>
                                </div>
                                <?php if (!$hasPhoto) { ?>
                                    <div class="alert alert-warning mt-2 mb-0 py-2 px-3 small">
                                        Upload photo from <a href="profile.php">Profile</a> to enable proper ID card download.
                                    </div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title text-primary">Supreme Court Orders</h5>
                        <ul>
                            <li><a href="court_orders/Supreme _Court_Order1.pdf" target="_blank">Supreme Court Order 1 (Alternative medicine system)</a></li>
                            <li><a href="court_orders/Supreme _Court_Order2.pdf" target="_blank">Supreme Court Order 2 (Alternative medicine system)</a></li>
                            <li><a href="court_orders/Supreme_Court_Order_CMS_ED.pdf" target="_blank">Supreme Court Order (CMS ED)</a></li>
                        </ul>
                    </div>
                </div>

                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title text-primary">Important FAQs</h5>
                        <div class="accordion" id="faqAccordion">
                            <div class="card">
                                <div class="card-header" id="headingOne">
                                    <button class="btn btn-link text-left" type="button" data-toggle="collapse" data-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                                        Q1: What shall I learn from the course?
                                    </button>
                                </div>
                                <div id="collapseOne" class="collapse show" aria-labelledby="headingOne" data-parent="#faqAccordion">
                                    <div class="card-body">
                                        Ans: You will learn the use of essential drugs and human body knowledge.
                                    </div>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-header" id="headingTwo">
                                    <button class="btn btn-link text-left collapsed" type="button" data-toggle="collapse" data-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                                        Q2: Can I open my own Clinic?
                                    </button>
                                </div>
                                <div id="collapseTwo" class="collapse" aria-labelledby="headingTwo" data-parent="#faqAccordion">
                                    <div class="card-body">
                                        Ans: You can work as a primary healthcare worker in rural remote areas where medical treatment is not available easily.
                                    </div>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-header" id="headingThree">
                                    <button class="btn btn-link text-left collapsed" type="button" data-toggle="collapse" data-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                                        Q3: Does Indian government recognize CMS ED course?
                                    </button>
                                </div>
                                <div id="collapseThree" class="collapse" aria-labelledby="headingThree" data-parent="#faqAccordion">
                                    <div class="card-body">
                                        Ans: CMS ED was first launched by W.H.O. SERO. There is no government council to recognize the diploma.
                                    </div>
                                </div>
                            </div>
                            <div class="card">
                                <div class="card-header" id="headingFour">
                                    <button class="btn btn-link text-left collapsed" type="button" data-toggle="collapse" data-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                                        Q4: What are other similar courses?
                                    </button>
                                </div>
                                <div id="collapseFour" class="collapse" aria-labelledby="headingFour" data-parent="#faqAccordion">
                                    <div class="card-body">
                                        Ans: You can pursue other courses like Emergency Medical Treatment, Diploma in Nursing Assistant, DNYS, or BNYS.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title text-primary">Important Notes</h5>
                        <ul class="mb-0">
                            <li>Please ensure that you regularly check the course updates and syllabus.</li>
                            <li>All exams must be completed within the given time duration, and extensions will not be granted.</li>
                            <li>The online marksheet provided is for reference only and does not serve as an official document of completion.</li>
                            <li>Keep your login credentials secure and do not share them with anyone.</li>
                            <li>For any assistance, reach out to the support team via the official email address info@irme.in</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include('include/footer.php'); ?>
