<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

@include(__DIR__ . '/include/config.php');

// process handler (same style as apply page)
require __DIR__ . '/process_contact.php';

$pageTitle = 'Contact Us | IRME Institute';
$pageDescription = 'Get in touch with IRME Institute for course enquiries, admissions, and healthcare education support. We respond quickly to help you start your journey.';
$pageKeywords = 'contact IRME, course enquiry, admissions help, healthcare education support, IRME Institute contact';
include(__DIR__ . '/include/head.php');
include(__DIR__ . '/include/header.php');
?>

<nav aria-label="breadcrumb" class="bg-light py-2">
  <div class="container">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="index.php">Home</a></li>
      <li class="breadcrumb-item active" aria-current="page">Contact</li>
    </ol>
  </div>
</nav>

<div class="container mt-5">

  <!-- Flash messages -->
  <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success">
      <?= htmlspecialchars($_SESSION['flash_success']); ?>
    </div>
    <?php unset($_SESSION['flash_success']); ?>
  <?php endif; ?>

  <?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger">
      <?= htmlspecialchars($_SESSION['flash_error']); ?>
    </div>
    <?php unset($_SESSION['flash_error']); ?>
  <?php endif; ?>

  <div class="row">
    <div class="col-md-6">
      <div class="p-4 bg-white shadow rounded">
        <h2>Contact Us</h2>

        <form method="POST" novalidate>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
          <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
          <input type="hidden" name="submit_contact" value="1">

          <div style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
            <label for="website">Leave this field empty</label>
            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
          </div>

          <div class="form-group">
            <label for="name">Name *</label>
            <input type="text" class="form-control" id="name" name="name" required maxlength="80">
          </div>

          <div class="form-group">
            <label for="email">Email *</label>
            <input type="email" class="form-control" id="email" name="email" required maxlength="120">
          </div>

          <div class="form-group">
            <label for="subject">Subject *</label>
            <input type="text" class="form-control" id="subject" name="subject" required maxlength="120">
          </div>

          <div class="form-group">
            <label for="phone">Phone *</label>
            <input type="text" class="form-control" id="phone" name="phone" required maxlength="20">
          </div>

          <div class="form-group">
            <label for="message">Message *</label>
            <textarea class="form-control" id="message" name="message" rows="4" required maxlength="800"></textarea>
          </div>

          <!-- Captcha -->
          <div class="form-group mt-2">
            <label>
              Security Check: What is
              <?= (int)($_SESSION['cap_a'] ?? 0); ?>
              <?= htmlspecialchars($_SESSION['cap_op'] ?? '+'); ?>
              <?= (int)($_SESSION['cap_b'] ?? 0); ?>
              ?
            </label>
            <input type="text" class="form-control" name="captcha_answer" required>
          </div>

          <button type="submit" class="btn btn-primary btn-block mt-3">
            Send Message
          </button>
        </form>
      </div>
    </div>

    <div class="col-md-6">
      <div class="p-4 bg-light rounded shadow-sm h-100">
        <h4>Contact Information</h4>
        <p><strong>Email:</strong> <a href="mailto:info@irme.in">info@irme.in</a></p>
        <?php require_once __DIR__ . '/include/irme_contact.php'; ?>
        <p><strong>WhatsApp:</strong> <a href="<?= htmlspecialchars(irme_whatsapp_counselling_url(), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(irme_whatsapp_display(), ENT_QUOTES, 'UTF-8') ?></a></p>
        <p><strong>Address:</strong> Greencity, Deoband, Saharanpur, U.P.</p>
        <p><strong>Phone:</strong> +91 79827 62202</p>
      </div>
    </div>
  </div>
</div>

<?php include(__DIR__ . '/include/footer.php'); ?>
