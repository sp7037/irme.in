<?php
/**
 * Phase 4 — Public listing of informational updates marked “public teaser” only.
 * No PII; full member-only items use member-access.php.
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/includes/membership_updates_helpers.php';

if (!isset($BASE_URL)) {
    $BASE_URL = $isLocal ? '/irme.in' : '';
}

$pageTitle = 'Member updates (public) | IRME';
$pageDescription = 'Educational and professional bulletins — public teasers from IRME membership.';
$pageKeywords = 'IRME member updates, CMS ED bulletins';

$items = membership_updates_fetch_public_teasers($conn, 30);

include dirname(__DIR__) . '/include/head.php';
include dirname(__DIR__) . '/include/header.php';
?>

<nav aria-label="breadcrumb" class="bg-light py-2">
  <div class="container">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="<?= htmlspecialchars($BASE_URL ?: '') ?>/index.php">Home</a></li>
      <li class="breadcrumb-item active">Member updates</li>
    </ol>
  </div>
</nav>

<div class="container py-5">
  <h1 class="h3 mb-3">Member updates <span class="text-muted small">(public teasers)</span></h1>
  <p class="text-muted small mb-4">
    These entries are <strong>general information</strong> for awareness — council notices, seasonal health topics, practice support, and related educational material.
    They are not personal medical advice. Active members may have additional items in
    <a href="<?= htmlspecialchars(MEMBERSHIP_BASE_URL) ?>/member-access.php">member access</a> (membership number + email).
  </p>

  <?php if (!$conn): ?>
    <div class="alert alert-danger">Service unavailable.</div>
  <?php elseif (empty($items)): ?>
    <p class="text-muted">No public teasers published yet.</p>
  <?php else: ?>
    <div class="list-group shadow-sm">
      <?php foreach ($items as $it): ?>
        <div class="list-group-item">
          <div class="d-flex justify-content-between align-items-start flex-wrap">
            <div>
              <span class="badge badge-light border mb-1"><?= htmlspecialchars(str_replace('_', ' ', $it['category'])) ?></span>
              <h2 class="h6 mb-1"><?= htmlspecialchars($it['title']) ?></h2>
              <?php if (!empty($it['summary'])): ?>
                <p class="small text-muted mb-0"><?= nl2br(htmlspecialchars($it['summary'])) ?></p>
              <?php endif; ?>
            </div>
            <small class="text-muted"><?= $it['published_at'] ? htmlspecialchars(date('d M Y', strtotime($it['published_at']))) : '' ?></small>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
