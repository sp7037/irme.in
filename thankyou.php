<?php
$pageTitle = "Thank You | IRME Institute"; // Set a page title
require_once __DIR__ . '/include/irme_contact.php';
include('include/header.php'); // Include your header
?>

<div class="container mt-5 mb-5">
    <div class="card shadow-lg">
        <div class="card-body text-center">
            <img src="images/thank-you.gif" alt="Thank You" class="img-fluid mb-4" style="max-width: 150px;">
            <h1 class="text-success">Thank You!</h1>
            <p class="mt-3" style="font-size: 1.1rem;">
                Dear User, your inquiry has been successfully submitted. A confirmation email has been sent to your provided email address.
            </p>
            <p style="font-size: 1.1rem;">
                Our team will contact you shortly. If you do not hear back within 24 hours, feel free to WhatsApp us at 
                <strong><?= htmlspecialchars(irme_whatsapp_display(), ENT_QUOTES, 'UTF-8') ?></strong>.
            </p>
            <a href="index.php" class="btn btn-primary mt-4">Back to Home</a>
        </div>
    </div>
</div>

<?php include('include/footer.php'); // Include your footer ?>
