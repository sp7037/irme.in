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
$source = preg_replace('/[^a-z0-9_\-]/i', '', (string) ($_POST['source'] ?? $_GET['source'] ?? 'whatsapp'));
$source = $source !== '' ? $source : 'whatsapp';
$ctaLocation = substr(trim((string) ($_POST['cta'] ?? $_GET['cta'] ?? 'whatsapp_counselling')), 0, 100);
$formContext = substr(trim((string) ($_POST['form_context'] ?? $_GET['form_context'] ?? 'whatsapp_counselling')), 0, 100);
$originPage = substr(trim((string) ($_POST['page_url'] ?? $_GET['page_url'] ?? ($_SERVER['HTTP_REFERER'] ?? ''))), 0, 2000);
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if ($token === '' || !hash_equals((string) $_SESSION['whatsapp_lead_csrf'], $token)) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    }

    $name = trim((string) ($_POST['name'] ?? ''));
    $mobile = preg_replace('/\D+/', '', (string) ($_POST['mobile'] ?? ''));
    $course = trim((string) ($_POST['course'] ?? $_GET['course'] ?? ''));
    $state = trim((string) ($_POST['state'] ?? $_GET['state'] ?? ''));
    $district = trim((string) ($_POST['district'] ?? $_GET['district'] ?? $_GET['city'] ?? ''));
    $studyMode = trim((string) ($_POST['study_mode'] ?? $_GET['study_mode'] ?? ''));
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
                    'source' => $source,
                    'whatsapp_status' => 'form_redirect',
                    'name' => $name,
                    'mobile' => $mobile,
                    'course' => $course,
                    'state' => $state,
                    'district' => $district,
                    'city' => $district,
                    'study_mode' => $studyMode,
                    'inquiry_message' => 'WhatsApp counselling pre-form. Intended message: ' . $prefill,
                    'page_url' => $originPage,
                    'referrer_url' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
                    'form_context' => $formContext,
                    'cta_location' => $ctaLocation,
                    'utm_source' => (string) ($_POST['utm_source'] ?? $_GET['utm_source'] ?? ''),
                    'utm_medium' => (string) ($_POST['utm_medium'] ?? $_GET['utm_medium'] ?? ''),
                    'utm_campaign' => (string) ($_POST['utm_campaign'] ?? $_GET['utm_campaign'] ?? ''),
                    'utm_content' => (string) ($_POST['utm_content'] ?? $_GET['utm_content'] ?? ''),
                    'utm_term' => (string) ($_POST['utm_term'] ?? $_GET['utm_term'] ?? ''),
                    'consent' => true,
                ]);
                if (!empty($result['reference_no'])) {
                    $referenceNo = (string) $result['reference_no'];
                }
            }
        } catch (Throwable $e) {
            @error_log('WhatsApp counselling capture failed safely');
        }

        $message = $prefill !== '' ? $prefill : "Hello IRME, I submitted a counselling inquiry.";
        if ($referenceNo !== '') {
            $message .= "\n\nReference: " . $referenceNo;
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
      <input type="hidden" name="source" value="<?= whatsapp_form_h($source) ?>">
      <input type="hidden" name="cta" value="<?= whatsapp_form_h($ctaLocation) ?>">
      <input type="hidden" name="form_context" value="<?= whatsapp_form_h($formContext) ?>">
      <input type="hidden" name="page_url" value="<?= whatsapp_form_h($originPage) ?>">
      <input type="hidden" name="utm_source" value="<?= whatsapp_form_value('utm_source') ?>">
      <input type="hidden" name="utm_medium" value="<?= whatsapp_form_value('utm_medium') ?>">
      <input type="hidden" name="utm_campaign" value="<?= whatsapp_form_value('utm_campaign') ?>">
      <input type="hidden" name="utm_content" value="<?= whatsapp_form_value('utm_content') ?>">
      <input type="hidden" name="utm_term" value="<?= whatsapp_form_value('utm_term') ?>">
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
            <?php $selectedMode = (string) ($_POST['study_mode'] ?? $_GET['study_mode'] ?? ''); ?>
            <?php foreach (['' => 'Select', 'online' => 'Online', 'regular' => 'Regular', 'distance' => 'Distance', 'regular_campus_needed' => 'Regular campus classes needed'] as $mode => $label): ?>
              <option value="<?= whatsapp_form_h($mode) ?>"<?= $selectedMode === $mode ? ' selected' : '' ?>><?= whatsapp_form_h($label) ?></option>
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
      </div>
    </form>
  </div>
</main>

<?php include __DIR__ . '/include/footer.php'; ?>
