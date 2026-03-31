<?php
/**
 * Public certificate download was retired — certificate is emailed (and admins can resend).
 * Kept URL stable: redirect to verification.
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/includes/membership_constants.php';

header('Location: ' . MEMBERSHIP_BASE_URL . '/verify.php?notice=certificate', true, 302);
exit;
