<?php
/**
 * MBBS Abroad Section (SEO + CTA + Fee table + FAQs + Schema)
 * File: /include/mbbs_abroad.php
 *
 * NOTE:
 * - Edit the fee variables below as per your latest package/pricing.
 * - Keep numbers truthful to your current offering.
 */

// ======= Editable Settings (Update these) =======
$mbbsPageUrl     = "https://mbbs.irme.in/";         // Your MBBS microsite
$applyUrl        = "https://www.irme.in/enquiry.php"; // Or your /apply page
require_once __DIR__ . '/lead_study_mode.php';
$whatsAppUrl = irme_admission_whatsapp_url('MBBS Abroad', 'India', '');
$contactEmail    = "info@irme.in";                  // Update if needed
$phoneDisplay    = "+91 70374 44888";               // Update if needed

// Fee / Package (Edit these to your real fee numbers)
$serviceFeeLabel = "IRME Admission Support Fee";
$serviceFeeValue = "Call for latest fee"; // e.g. "₹ 25,000 (limited-time)"
$processingFee   = "As per university/embassy norms";
$totalCostNote   = "Tuition & living cost varies by country, university, and exchange rate.";

// Countries shown (edit names only; avoid putting unverified numbers)
$countries = [
  ["name" => "Uzbekistan", "points" => ["High demand among Indian students", "Multiple English-medium options", "Budget-friendly universities"]],
  ["name" => "Georgia",    "points" => ["European exposure", "English-medium MBBS", "Strong student ecosystem"]],
  ["name" => "Russia",     "points" => ["Large medical university network", "Long-standing MBBS route", "Many cities/options"]],
  ["name" => "Bangladesh", "points" => ["Cultural similarity", "Indian food & proximity", "Clinical exposure focus"]],
];

// Small helper for safe output
function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>

<section id="mbbs-abroad" class="mbbs-abroad">
  <div class="container">

    <!-- Header -->
    <div class="d-flex flex-column flex-lg-row align-items-start align-items-lg-center justify-content-between gap-3 mb-3">
      <div>
        <h2 class="h3 mb-2">Study MBBS Abroad for Indian Students</h2>
        <p class="text-muted mb-0">
          IRME Institute provides structured counselling, university shortlisting, admission support, documentation,
          visa guidance, and pre-departure orientation for MBBS Abroad.
        </p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-success" href="<?= e($mbbsPageUrl) ?>" target="_blank" rel="noopener">Explore MBBS Abroad</a>
        <a class="btn btn-outline-dark" href="<?= e($applyUrl) ?>">Apply / Enquiry</a>
      </div>
    </div>

    <!-- Main Grid -->
    <div class="row g-3 align-items-stretch">
      <!-- Left: Content -->
      <div class="col-lg-7">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <div class="mb-3">
              <span class="badge bg-primary">MBBS Abroad Consultancy</span>
              <span class="badge bg-secondary">NMC Guidance</span>
              <span class="badge bg-success">Documentation Support</span>
            </div>

            <h3 class="h5">Why MBBS Abroad is a Popular Choice</h3>
            <ul class="mb-3">
              <li>Limited MBBS seats in India + high private college fees</li>
              <li>Multiple English-medium MBBS options abroad</li>
              <li>Guided pathway with counselling + step-by-step documentation</li>
              <li>Pre-departure planning for safety, hostel, travel, and initial settlement</li>
            </ul>

            <div class="row g-3">
              <div class="col-md-6">
                <div class="p-3 rounded border bg-light h-100">
                  <div class="fw-bold mb-1">End-to-End Support</div>
                  <div class="text-muted small">
                    Counselling → University Shortlist → Admission → Visa → Travel → Joining Support
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="p-3 rounded border bg-light h-100">
                  <div class="fw-bold mb-1">Transparent Guidance</div>
                  <div class="text-muted small">
                    Clear process, document checklist, timelines, and parent/student support.
                  </div>
                </div>
              </div>
            </div>

            <hr class="my-4">

            <h3 class="h5 mb-2">Quick Eligibility Checklist</h3>
            <div class="row g-2">
              <div class="col-md-6">
                <div class="p-3 rounded border">
                  <div class="fw-semibold">Academic</div>
                  <div class="text-muted small">10+2 (PCB) / equivalent as applicable</div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="p-3 rounded border">
                  <div class="fw-semibold">Documents</div>
                  <div class="text-muted small">Passport, marksheets, photos, ID proof, etc.</div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="p-3 rounded border">
                  <div class="fw-semibold">Counselling</div>
                  <div class="text-muted small">Country selection based on budget + university fit</div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="p-3 rounded border">
                  <div class="fw-semibold">Timeline</div>
                  <div class="text-muted small">Intakes & visa time depend on country/university</div>
                </div>
              </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
              <a class="btn btn-success" href="<?= e($applyUrl) ?>">Get Free Counselling</a>
              <a class="btn btn-outline-primary" href="<?= e($whatsAppUrl) ?>" onclick="trackWhatsAppClick('seo_page')" target="_blank" rel="noopener">WhatsApp Now</a>
              <a class="btn btn-outline-secondary" href="mailto:<?= e($contactEmail) ?>">Email: <?= e($contactEmail) ?></a>
            </div>

          </div>
        </div>
      </div>

      <!-- Right: Fee + Countries -->
      <div class="col-lg-5">
        <div class="card shadow-sm mb-3">
          <div class="card-body">
            <h3 class="h5 mb-2">Fee & Cost Overview</h3>
            <div class="text-muted small mb-3">
              We keep the process transparent. Fees and university costs change frequently—contact us for the latest updated breakup.
            </div>

            <div class="p-3 rounded border mb-2">
              <div class="d-flex justify-content-between align-items-center">
                <div class="fw-semibold"><?= e($serviceFeeLabel) ?></div>
                <div class="fw-bold"><?= e($serviceFeeValue) ?></div>
              </div>
              <div class="text-muted small mt-1">
                Includes counselling + admission assistance + documentation & visa guidance (scope as per your package).
              </div>
            </div>

            <div class="p-3 rounded border mb-2">
              <div class="d-flex justify-content-between align-items-center">
                <div class="fw-semibold">University / Embassy Charges</div>
                <div class="fw-bold"><?= e($processingFee) ?></div>
              </div>
              <div class="text-muted small mt-1">Paid directly as applicable (university / visa / medical / insurance, etc.).</div>
            </div>

            <div class="alert alert-warning small mb-0">
              <strong>Note:</strong> <?= e($totalCostNote) ?>
            </div>
          </div>
        </div>

        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h3 class="h5 mb-3">Popular MBBS Abroad Destinations</h3>

            <div class="mb-2 text-muted small">
              Shortlisting depends on: budget, intake month, medium, city safety, hostel options, and academic fit.
            </div>

            <div class="mbbs-destinations-grid">
              <?php foreach ($countries as $c): ?>
                <div class="mbbs-destinations-item p-3 rounded border bg-light">
                  <div class="fw-semibold mb-1"><?= e($c["name"]) ?></div>
                  <ul class="mb-0 small text-muted mbbs-destinations-points">
                    <?php foreach ($c["points"] as $p): ?>
                      <li><?= e($p) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="mt-3 d-flex flex-wrap gap-2">
              <a class="btn btn-primary" href="<?= e($mbbsPageUrl) ?>" target="_blank" rel="noopener">See Details</a>
              <a class="btn btn-outline-dark" href="<?= e($applyUrl) ?>">Request Call Back</a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- SEO FAQ -->
    <div class="row g-3 mt-3">
      <div class="col-12">
        <div class="card shadow-sm">
          <div class="card-body">
            <h3 class="h5 mb-3">MBBS Abroad FAQs</h3>

            <div class="accordion" id="mbbsFaq">
              <div class="accordion-item">
                <h4 class="accordion-header" id="q1">
                  <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#a1" aria-expanded="true" aria-controls="a1">
                    What services does IRME provide for MBBS abroad admission?
                  </button>
                </h4>
                <div id="a1" class="accordion-collapse collapse show" aria-labelledby="q1" data-bs-parent="#mbbsFaq">
                  <div class="accordion-body text-muted">
                    IRME provides counselling, country & university shortlisting, documentation support, admission guidance,
                    visa process guidance, and pre-departure support. For full scope and latest fee, please connect with our team.
                  </div>
                </div>
              </div>

              <div class="accordion-item">
                <h4 class="accordion-header" id="q2">
                  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a2" aria-expanded="false" aria-controls="a2">
                    Is MBBS abroad valid for practice in India?
                  </button>
                </h4>
                <div id="a2" class="accordion-collapse collapse" aria-labelledby="q2" data-bs-parent="#mbbsFaq">
                  <div class="accordion-body text-muted">
                    Rules and requirements can change. We guide students on the current pathway and documentation needed
                    as per applicable norms and latest updates. Always verify the latest rules before final admission.
                  </div>
                </div>
              </div>

              <div class="accordion-item">
                <h4 class="accordion-header" id="q3">
                  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a3" aria-expanded="false" aria-controls="a3">
                    What is the total cost of MBBS abroad?
                  </button>
                </h4>
                <div id="a3" class="accordion-collapse collapse" aria-labelledby="q3" data-bs-parent="#mbbsFaq">
                  <div class="accordion-body text-muted">
                    Total cost depends on country, university, tuition, hostel/living cost, currency rate, and travel.
                    We share a country-wise cost breakup during counselling with the latest updates.
                  </div>
                </div>
              </div>

              <div class="accordion-item">
                <h4 class="accordion-header" id="q4">
                  <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#a4" aria-expanded="false" aria-controls="a4">
                    How can I apply for counselling?
                  </button>
                </h4>
                <div id="a4" class="accordion-collapse collapse" aria-labelledby="q4" data-bs-parent="#mbbsFaq">
                  <div class="accordion-body text-muted">
                    Use the enquiry form on our website, or WhatsApp us directly. Our counsellor will call you and guide you step-by-step.
                    Phone: <?= e($phoneDisplay) ?>.
                  </div>
                </div>
              </div>

            </div>

          </div>
        </div>
      </div>
    </div>

  </div>

  <!-- Scoped styling (minimal, safe) -->
  <style>
    #mbbs-abroad .card { border-radius: 14px; }
    #mbbs-abroad .badge { margin-right: 6px; }
    #mbbs-abroad ul { padding-left: 18px; }
    /* Popular destinations: 2-up grid in sidebar (avoids one long vertical strip + empty width) */
    #mbbs-abroad .mbbs-destinations-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 0.65rem;
      align-items: stretch;
    }
    @media (min-width: 420px) {
      #mbbs-abroad .mbbs-destinations-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }
    #mbbs-abroad .mbbs-destinations-item {
      min-width: 0;
    }
    #mbbs-abroad .mbbs-destinations-points {
      padding-left: 1rem;
      margin: 0;
      line-height: 1.35;
    }
    #mbbs-abroad .mbbs-destinations-points li {
      margin-bottom: 0.2rem;
    }
    #mbbs-abroad .mbbs-destinations-points li:last-child {
      margin-bottom: 0;
    }
  </style>

  <!-- FAQ Schema (SEO) -->
  <script type="application/ld+json">
  <?= json_encode([
    "@context" => "https://schema.org",
    "@type" => "FAQPage",
    "mainEntity" => [
      [
        "@type" => "Question",
        "name" => "What services does IRME provide for MBBS abroad admission?",
        "acceptedAnswer" => [
          "@type" => "Answer",
          "text" => "IRME provides counselling, country & university shortlisting, documentation support, admission guidance, visa process guidance, and pre-departure support."
        ]
      ],
      [
        "@type" => "Question",
        "name" => "Is MBBS abroad valid for practice in India?",
        "acceptedAnswer" => [
          "@type" => "Answer",
          "text" => "Requirements can change. IRME guides students on the currently applicable pathway and documentation needed, and students should verify the latest rules before final admission."
        ]
      ],
      [
        "@type" => "Question",
        "name" => "What is the total cost of MBBS abroad?",
        "acceptedAnswer" => [
          "@type" => "Answer",
          "text" => "Total cost depends on country, university, tuition, hostel/living cost, currency rate, and travel. IRME shares updated cost breakup during counselling."
        ]
      ],
      [
        "@type" => "Question",
        "name" => "How can I apply for counselling?",
        "acceptedAnswer" => [
          "@type" => "Answer",
          "text" => "You can apply via IRME enquiry form or WhatsApp. A counsellor will contact you and guide you step-by-step."
        ]
      ],
    ]
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT); ?>
  </script>
</section>
