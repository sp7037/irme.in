<?php
/**
 * Legacy download endpoint — retired; certificate is delivered by email.
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/includes/membership_constants.php';

header('Location: ' . MEMBERSHIP_BASE_URL . '/verify.php?notice=certificate', true, 302);
exit;
