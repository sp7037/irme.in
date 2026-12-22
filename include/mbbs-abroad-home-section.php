<?php
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    $BASE_URL = $isLocal ? '/irme.in' : '';
}
$mbbsLandingHref = rtrim((string) $BASE_URL, '/') . '/mbbs-abroad/';
?>
<section class="irme-home-mbbs section-pad" aria-labelledby="home-mbbs-abroad-heading">
  <style>
    .irme-home-mbbs{background:#f7fbff;border-top:1px solid #e3edf8;border-bottom:1px solid #e3edf8}
    .irme-home-mbbs__box{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:22px;align-items:center}
    .irme-home-mbbs__kicker{display:inline-flex;margin-bottom:8px;color:#0b5cab;font-weight:900;font-size:13px}
    .irme-home-mbbs__title{margin:0 0 8px;color:#10223f;font-size:clamp(24px,3vw,34px);line-height:1.16}
    .irme-home-mbbs__text{margin:0;color:#42546b;line-height:1.6;max-width:760px}
    .irme-home-mbbs__actions{display:flex;gap:10px;flex-wrap:wrap;justify-content:flex-end}
    .irme-home-mbbs__btn{display:inline-flex;align-items:center;justify-content:center;border-radius:999px;padding:11px 16px;font-weight:800;text-decoration:none;border:1px solid #b9cde4;min-height:44px}
    .irme-home-mbbs__btn--primary{background:#0b5cab;color:#fff!important;border-color:#0b5cab}
    .irme-home-mbbs__btn--light{background:#fff;color:#0b5cab!important}
    @media (max-width:767px){.irme-home-mbbs__box{grid-template-columns:1fr}.irme-home-mbbs__actions{justify-content:stretch}.irme-home-mbbs__btn{width:100%}}
  </style>
  <div class="container irme-home-mbbs__box">
    <div>
      <span class="irme-home-mbbs__kicker">MBBS Abroad guidance</span>
      <h2 id="home-mbbs-abroad-heading" class="irme-home-mbbs__title">Compare universities and verified consultants before choosing MBBS Abroad</h2>
      <p class="irme-home-mbbs__text">IRME helps students and parents understand countries, fees, eligibility, university comparison and consultant verification without unsupported admission or visa guarantees.</p>
    </div>
    <div class="irme-home-mbbs__actions">
      <a class="irme-home-mbbs__btn irme-home-mbbs__btn--primary" href="<?= htmlspecialchars($mbbsLandingHref, ENT_QUOTES, 'UTF-8') ?>">MBBS Abroad Guidance</a>
      <a class="irme-home-mbbs__btn irme-home-mbbs__btn--light" href="https://mbbs.irme.in/compare/" target="_blank" rel="noopener">Compare Universities</a>
    </div>
  </div>
</section>
