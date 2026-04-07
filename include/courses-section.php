<?php
if (!isset($BASE_URL)) {
  $host = $_SERVER['HTTP_HOST'] ?? '';
  $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
  $BASE_URL = $isLocal ? '/irme.in' : '';
}
?>

<section id="courses-section" class="py-5">
  <div class="container">

    <div class="text-center mb-5">
      <h2 class="h2 fw-bold text-primary mb-2">Explore Our Courses</h2>
      <p class="text-muted">
        Discover a range of programs designed to support healthcare and education in rural areas.
      </p>
    </div>

    <!-- ================= ROW 1 ================= -->
    <div class="row g-4">

      <!-- CMS ED -->
      <div class="col-lg-4 col-md-6">
        <div class="course-card rounded-4 shadow-sm h-100 overflow-hidden">
          <img src="<?= $BASE_URL ?>/images/course/CMS_ED.webp"
               alt="Primary Health Care CMS ED"
               class="w-100"
               width="368"
               height="251"
               style="object-fit:cover;"
               loading="lazy">
          <div class="p-4">
            <h4 class="fw-bold">Primary Health Care (CMS ED)</h4>
            <p class="text-muted">Essential skills for delivering primary healthcare in rural communities.</p>
            <span class="badge bg-success">3 Semesters</span>
            <span class="badge bg-info">10th</span>
            <span class="badge bg-warning">Popular</span>
            <a href="/cms_ed.php" class="btn btn-primary mt-3 rounded-pill">Know More</a>
          </div>
        </div>
      </div>

      <!-- DNYS -->
      <div class="col-lg-4 col-md-6">
        <div class="course-card rounded-4 shadow-sm h-100 overflow-hidden">
          <img src="<?= $BASE_URL ?>/images/course/DNYS.webp"
               alt="Diploma in Naturopathy DNYS"
               class="w-100"
               width="368"
               height="251"
               style="object-fit:cover;"
               loading="lazy">
          <div class="p-4">
            <h4 class="fw-bold">Diploma in Naturopathy (DNYS)</h4>
            <p class="text-muted">Training in holistic healing and natural wellness.</p>
            <span class="badge bg-success">1 Year</span>
            <span class="badge bg-info">10th</span>
            <a href="/dnys.php" class="btn btn-primary mt-3 rounded-pill">Know More</a>
          </div>
        </div>
      </div>

      <!-- BPT -->
      <div class="col-lg-4 col-md-6">
        <div class="course-card rounded-4 shadow-sm h-100 overflow-hidden">
          <img src="<?= $BASE_URL ?>/images/course/BPT.webp"
               alt="Bachelor of Physiotherapy BPT"
               class="w-100"
               width="368"
               height="251"
               style="object-fit:cover;"
               loading="lazy">
          <div class="p-4">
            <h4 class="fw-bold">Bachelor of Physiotherapy (BPT)</h4>
            <p class="text-muted">Professional physiotherapy training with clinical exposure.</p>
            <span class="badge bg-success">4.5 Years</span>
            <span class="badge bg-info">12th PCB</span>
            <a href="/bpt.php" class="btn btn-primary mt-3 rounded-pill">Know More</a>
          </div>
        </div>
      </div>

    </div>

    <!-- ================= ROW 2 ================= -->
    <div class="row g-4 mt-1">

      <!-- BNYS -->
      <div class="col-lg-4 col-md-6">
        <div class="course-card rounded-4 shadow-sm h-100 overflow-hidden">
          <img src="<?= $BASE_URL ?>/images/course/BNYS.webp"
               alt="Bachelor of Naturopathy BNYS"
               class="w-100"
               width="371"
               height="251"
               style="object-fit:cover;"
               loading="lazy">
          <div class="p-4">
            <h4 class="fw-bold">Bachelor of Naturopathy (BNYS)</h4>
            <p class="text-muted">Naturopathy integrated with yogic sciences.</p>
            <span class="badge bg-success">4.5 Years</span>
            <span class="badge bg-info">12th PCB</span>
            <a href="/bnys.php" class="btn btn-primary mt-3 rounded-pill">Know More</a>
          </div>
        </div>
      </div>

      <!-- BEMS -->
      <div class="col-lg-4 col-md-6">
        <div class="course-card rounded-4 shadow-sm h-100 overflow-hidden">
          <img src="<?= $BASE_URL ?>/images/course/BEMS.webp"
               alt="Bachelor in Electropathy BEMS"
               class="w-100"
               width="371"
               height="251"
               style="object-fit:cover;"
               loading="lazy">
          <div class="p-4">
            <h4 class="fw-bold">Bachelor in Electropathy (BEMS)</h4>
            <p class="text-muted">Plant-based alternative medicine systems.</p>
            <span class="badge bg-success">4.5 Years</span>
            <span class="badge bg-info">12th PCB</span>
            <a href="/bems.php" class="btn btn-primary mt-3 rounded-pill">Know More</a>
          </div>
        </div>
      </div>

      <!-- BAMS -->
      <div class="col-lg-4 col-md-6">
        <div class="course-card rounded-4 shadow-sm h-100 overflow-hidden">
          <img src="<?= $BASE_URL ?>/images/course/BAMS.webp"
               alt="Bachelor in Alternative Medicine BAMS"
               class="w-100"
               width="370"
               height="251"
               style="object-fit:cover;"
               loading="lazy">
          <div class="p-4">
            <h4 class="fw-bold">Bachelor in Alternative Medicine (BAMS)</h4>
            <p class="text-muted">Preventive and holistic healthcare approaches.</p>
            <span class="badge bg-success">4.5 Years</span>
            <span class="badge bg-info">12th PCB</span>
            <a href="/bams.php" class="btn btn-primary mt-3 rounded-pill">Know More</a>
          </div>
        </div>
      </div>

    </div>

    <!-- ================= ROW 3 ================= -->
    <div class="row g-4 mt-1">

      <!-- Cupping -->
      <div class="col-lg-4 col-md-6">
        <div class="course-card rounded-4 shadow-sm h-100 overflow-hidden">
          <img src="<?= $BASE_URL ?>/images/course/Cupping_Therapy.webp"
               alt="Diploma in Cupping Therapy"
               class="w-100"
               width="370"
               height="251"
               style="object-fit:cover;"
               loading="lazy">
          <div class="p-4">
            <h4 class="fw-bold">Diploma in Cupping Therapy</h4>
            <p class="text-muted">Traditional cupping and hijama therapy.</p>
            <span class="badge bg-success">1 Year</span>
            <span class="badge bg-info">10th</span>
            <a href="/cupping_therapy.php" class="btn btn-primary mt-3 rounded-pill">Know More</a>
          </div>
        </div>
      </div>

      <!-- First Aid -->
      <div class="col-lg-4 col-md-6">
        <div class="course-card rounded-4 shadow-sm h-100 overflow-hidden">
          <img src="<?= $BASE_URL ?>/images/course/First_Aid.webp"
               alt="Diploma in First Aid"
               class="w-100"
               width="370"
               height="251"
               style="object-fit:cover;"
               loading="lazy">
          <div class="p-4">
            <h4 class="fw-bold">Diploma in First Aid</h4>
            <p class="text-muted">Emergency life-saving and first response skills.</p>
            <span class="badge bg-success">6 Months</span>
            <span class="badge bg-info">10th</span>
            <a href="/first-aid.php" class="btn btn-primary mt-3 rounded-pill">Know More</a>
          </div>
        </div>
      </div>

      <!-- EMT -->
      <div class="col-lg-4 col-md-6">
        <div class="course-card rounded-4 shadow-sm h-100 overflow-hidden">
          <img src="<?= $BASE_URL ?>/images/course/EMT.webp"
               alt="Emergency Medical Technician EMT"
               class="w-100"
               width="370"
               height="251"
               style="object-fit:cover;"
               loading="lazy">
          <div class="p-4">
            <h4 class="fw-bold">Emergency Medical Technician (EMT)</h4>
            <p class="text-muted">Pre-hospital emergency care training.</p>
            <span class="badge bg-success">1 Year</span>
            <span class="badge bg-info">12th PCB</span>
            <a href="/emt.php" class="btn btn-primary mt-3 rounded-pill">Know More</a>
          </div>
        </div>
      </div>

    </div>

  </div>
</section>
