<?php
/**
 * Post-submit view for Regular On-Campus study mode (campus partner matching).
 * Standalone page — no SEO course schema changes.
 */
session_start();

$pageTitle = 'Thank You | IRME Institute';
$pageDescription = 'Your enquiry has been received. Our academic panel will match your profile with approved regular colleges in your state.';

require_once __DIR__ . '/include/head.php';
require_once __DIR__ . '/include/header.php';
?>
<main class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
          <div class="card-body p-4 p-md-5 text-center">
            <h1 class="h4 mb-3" style="color:#0b3d91;">Thank you</h1>
            <p class="lead mb-3">
              Our academic panel is matching your profile with approved regular colleges in your state.
            </p>
            <p class="text-muted mb-4">
              A representative will contact you shortly with suitable on-campus options and next steps.
            </p>
            <a href="index.php" class="btn btn-primary" style="background:#0b3d91;border-color:#0b3d91;">Return to home</a>
            <a href="courses.php" class="btn btn-outline-secondary ms-2">Browse courses</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
<?php require_once __DIR__ . '/include/footer.php'; ?>
