<?php
declare(strict_types=1);

require_once __DIR__ . '/include/irme_contact.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['whatsapp_lead_csrf'])) {
    $_SESSION['whatsapp_lead_csrf'] = bin2hex(random_bytes(32));
}

function whatsapp_form_h(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

function whatsapp_form_value(string $key): string
{
    return whatsapp_form_h((string) ($_POST[$key] ?? $_GET[$key] ?? ''));
}

$prefill = trim((string) ($_POST['prefill'] ?? $_GET['prefill'] ?? 'Hi IRME, I need admission and course guidance.'));
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if ($token === '' || !hash_equals((string) $_SESSION['whatsapp_lead_csrf'], $token)) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $mobile = preg_replace('/\D+/', '', (string) ($_POST['mobile'] ?? ''));
    $course = trim((string) ($_POST['course'] ?? ''));
    $state = trim((string) ($_POST['state'] ?? ''));
    $district = trim((string) ($_POST['district'] ?? ''));
    $studyMode = trim((string) ($_POST['study_mode'] ?? ''));
    $consent = !empty($_POST['consent']);

    if ($name === '') {
        $errors[] = 'Please enter your name.';
    }
    if (!preg_match('/^\d{10}$/', $mobile)) {
        $errors[] = 'Please enter a valid 10-digit mobile number.';
    }
    if ($course === '') {
        $errors[] = 'Please enter the course you want counselling for.';
    }
    if (!$consent) {
        $errors[] = 'Please confirm consent to be contacted.';
    }

    if ($errors === []) {
        $referenceNo = '';
        try {
            require_once __DIR__ . '/include/config.php';
            require_once __DIR__ . '/include/central_lead_capture.php';
            $db = (isset($conn) && $conn instanceof mysqli) ? $conn : null;
            if ($db instanceof mysqli) {
                $result = central_lead_capture($db, [
                    '_handler' => 'whatsapp_counselling',
                    'source' => 'whatsapp',
                    'whatsapp_status' => 'form_redirect',
                    'name' => $name,
                    'mobile' => $mobile,
                    'course' => $course,
                    'state' => $state,
                    'district' => $district,
                    'city' => $district,
                    'study_mode' => $studyMode,
                    'inquiry_message' => 'WhatsApp counselling pre-form',
                    'page_url' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
                    'referrer_url' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
                    'consent' => true,
                ]);
                if (!empty($result['reference_no'])) {
                    $referenceNo = (string) $result['reference_no'];
                }
            }
        } catch (Throwable $e) {
            @error_log('WhatsApp counselling capture failed safely');
        }

        $message = "Hello IRME, I submitted a counselling inquiry.";
        if ($referenceNo !== '') {
            $message .= "\nReference: " . $referenceNo;
        }
        $message .= "\nCourse: " . $course;
        if ($state !== '') {
            $message .= "\nState: " . $state;
        }
        if ($district !== '') {
            $message .= "\nDistrict: " . $district;
        }
        if ($studyMode !== '') {
            $message .= "\nStudy mode: " . $studyMode;
        }

        header('Location: ' . irme_main_whatsapp_url($message), true, 303);
        exit;
    }
}

$pageTitle = 'WhatsApp Counselling | IRME Institute';
$pageDescription = 'Submit a short counselling request before continuing to WhatsApp.';
include __DIR__ . '/include/head.php';
include __DIR__ . '/include/header.php';
?>

<main class="py-5" style="background:#fff;">
  <div class="container" style="max-width:760px;">
    <h1 class="h4 mb-3">WhatsApp Counselling</h1>
    <?php if ($errors !== []): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $error): ?>
          <div><?= whatsapp_form_h($error) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <form method="post" class="p-4 bg-light border rounded">
      <input type="hidden" name="csrf_token" value="<?= whatsapp_form_h((string) $_SESSION['whatsapp_lead_csrf']) ?>">
      <input type="hidden" name="prefill" value="<?= whatsapp_form_h($prefill) ?>">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label" for="wa-name">Name *</label>
          <input class="form-control" id="wa-name" name="name" required maxlength="120" value="<?= whatsapp_form_value('name') ?>">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label" for="wa-mobile">Mobile *</label>
          <input class="form-control" id="wa-mobile" name="mobile" required maxlength="10" inputmode="numeric" pattern="[0-9]{10}" value="<?= whatsapp_form_value('mobile') ?>">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label" for="wa-course">Course *</label>
          <input class="form-control" id="wa-course" name="course" required maxlength="160" value="<?= whatsapp_form_value('course') ?>">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label" for="wa-mode">Study Mode</label>
          <select class="form-control" id="wa-mode" name="study_mode">
            <?php $selectedMode = (string) ($_POST['study_mode'] ?? ''); ?>
            <?php foreach (['', 'online', 'regular', 'distance'] as $mode): ?>
              <option value="<?= whatsapp_form_h($mode) ?>"<?= $selectedMode === $mode ? ' selected' : '' ?>><?= $mode === '' ? 'Select' : whatsapp_form_h(ucfirst($mode)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label" for="wa-state">State</label>
          <input class="form-control" id="wa-state" name="state" maxlength="100" value="<?= whatsapp_form_value('state') ?>">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label" for="wa-district">City / District</label>
          <input class="form-control" id="wa-district" name="district" maxlength="100" value="<?= whatsapp_form_value('district') ?>">
        </div>
      </div>
      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" value="1" id="wa-consent" name="consent"<?= !empty($_POST['consent']) ? ' checked' : '' ?> required>
        <label class="form-check-label" for="wa-consent">I agree to be contacted by IRME Institute about this counselling request.</label>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary">Continue to WhatsApp</button>
        <a class="btn btn-outline-secondary" target="_blank" rel="noopener noreferrer" href="<?= whatsapp_form_h(irme_main_whatsapp_url($prefill)) ?>">Open WhatsApp Directly</a>
      </div>
    </form>
  </div>
</main>

<?php include __DIR__ . '/include/footer.php'; ?>
