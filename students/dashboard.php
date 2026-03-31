<?php
session_start();
ob_start();
include_once("include/config.php");
if ($_SESSION['username'] == '') {
    header("location:index.php");
}

$userid = $_SESSION['userid'];
$ac = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM students WHERE id=" . $userid));
$cou = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM course WHERE id=" . $ac['courseid']));
?>

<?php include('include/header.php'); ?>

<!-- Main Content -->
<div class="content-wrapper">
    <div class="container-fluid">
        <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0">Dashboard</h1>
        </div>

        <div class="row">
            <!-- Student Details Section -->
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <img src="../simg/header/<?= $ac['photo'] ?>" alt="Photo" class="img-fluid rounded-circle mb-3" style="width: 120px; height: 120px;">
                        <h5 class="card-title"><?= $ac['name'] ?></h5>
                        <p class="card-text mb-1"><strong>Course:</strong> <?= $cou['coursename'] ?></p>
                        <p class="card-text mb-1"><strong>Mobile:</strong> <?= $ac['phone'] ?></p>
                        <p class="card-text"><strong>Email:</strong> <?= $ac['email'] ?></p>
                    </div>
                </div>
            </div>

            <!-- Syllabus, Study Material & FAQs Section -->
            <div class="col-md-8">
                <!-- Syllabus Section -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Syllabus</h5>
                        <ul>
                           
                            <li><a href="syllabus/Syllabus_BAMS_AM.pdf" target="_blank">BAMS(AM) Syllabus</a></li>
                            <li><a href="syllabus/cmsed_syllabus.pdf" target="_blank">CMS ED Syllabus</a></li>
                            <!-- Add more syllabus links as needed -->
                        </ul>
                    </div>
                </div>

                <!-- Study Material Section -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Study Material</h5>
                        <ul>
     
                            <li><a href="syllabus/CMSED_Book.pdf" target="_blank">Essential Drugs by W.H.O.</a></li>
                            <li><a href="syllabus/FirstAid_Guide.pdf" target="_blank">First Aid Guide</a></li>
                         
                        </ul>
                    </div>
                </div>
                 <!-- Court Orders Section -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Supreme Court Orders</h5>
                        <ul>
     
                            <li><a href="court_orders/Supreme _Court_Order1.pdf" target="_blank">Supreme Court Order 1(Alternative medicine system)</a></li>
                            <li><a href="court_orders/Supreme _Court_Order2.pdf" target="_blank">Supreme Court Oorder2 (Alternative medicine system)</a></li>
                            <li><a href="court_orders/Supreme_Court_Order_CMS_ED.pdf" target="_blank">Supreme Court Oorder(CMS ED)</a></li>
                        </ul>
                    </div>
                </div>

                <!-- FAQs Section -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Important Points (FAQs)</h5>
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

                <!-- Important Notes Section -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title text-left" style="font-style: italic; font-family: 'Georgia', serif; font-size: 0.9rem;">Important Notes</h5>
                        <ul style="font-style: italic; font-family: 'Georgia', serif; font-size: 0.9rem;">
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
<br>
<?php include('include/footer.php'); ?>
