<?php
require_once dirname(__DIR__) . '/includes/membership_html_sanitize.php';
/**
 * Phase 4 — reusable “membership benefits” block (DB-driven).
 * Expects $benefitRows from membership_benefits_fetch_for_context().
 *
 * @var list<array<string,mixed>> $benefitRows
 * @var string $sectionHeading
 */
if (empty($benefitRows)) {
    return;
}
$sectionHeading = $sectionHeading ?? 'What your membership supports';
?>
<section class="membership-benefits-section mb-4" aria-labelledby="membership-benefits-heading">
  <h2 id="membership-benefits-heading" class="h5"><?= htmlspecialchars($sectionHeading) ?></h2>
  <p class="small text-muted">
    These are <strong>educational and professional support</strong> benefits — council notices, awareness updates, and practice-oriented information.
    They are <em>not</em> statutory authorization, clinical prescribing advice, or a substitute for specialist supervision where the law requires it.
  </p>
  <div class="row">
    <?php foreach ($benefitRows as $b):
        $head = trim((string) ($b['short_title'] ?? '')) !== '' ? $b['short_title'] : $b['title'];
        $icon = trim((string) ($b['icon_key'] ?? ''));
        $iconSafe = $icon !== '' ? htmlspecialchars(preg_replace('/[^a-zA-Z0-9 _-]/', '', $icon)) : '';
        $bodyHtml = trim((string) ($b['body_html'] ?? ''));
        $sum = trim((string) ($b['summary_text'] ?? ''));
        ?>
    <div class="col-md-6 mb-3">
      <div class="card h-100 border-light shadow-sm">
        <div class="card-body">
          <div class="d-flex align-items-start">
            <?php if ($iconSafe !== ''): ?>
              <span class="mr-2 text-primary" aria-hidden="true"><i class="<?= $iconSafe ?>"></i></span>
            <?php endif; ?>
            <div>
              <strong><?= htmlspecialchars($head) ?></strong>
              <?php if ($bodyHtml !== ''): ?>
                <div class="small mt-2 text-muted membership-benefit-body"><?= membership_sanitize_public_html($bodyHtml) ?></div>
              <?php elseif ($sum !== ''): ?>
                <p class="small mt-2 mb-0 text-muted"><?= nl2br(htmlspecialchars($sum)) ?></p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
