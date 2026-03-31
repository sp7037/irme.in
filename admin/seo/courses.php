<?php
require_once __DIR__ . '/includes/bootstrap.php';
$audit = seo_admin_load_audit($conn, false);
$flat = $audit['flat'] ?? [];
$courses = [];
foreach ($flat as $r) {
    if (($r['course_id'] ?? 0) <= 0) continue;
    $cid = (int) $r['course_id'];
    if (!isset($courses[$cid])) {
        $courses[$cid] = ['course' => $r['course_name'], 'course_slug' => $r['course_slug'], 'course_score' => null, 'state_pages' => 0, 'city_pages' => 0, 'strong' => 0, 'medium' => 0, 'weak' => 0, 'indexable' => 0, 'thin' => 0, 'issues' => []];
    }
    if ($r['page_type'] === 'course') $courses[$cid]['course_score'] = (int) $r['score'];
    if ($r['page_type'] === 'course_state') $courses[$cid]['state_pages']++;
    $courses[$cid][strtolower((string) $r['grade'])] = ($courses[$cid][strtolower((string) $r['grade'])] ?? 0) + 1;
    if ((string) ($r['is_indexable'] ?? '0') === '1') $courses[$cid]['indexable']++;
    if (!empty($r['thin'])) $courses[$cid]['thin']++;
    foreach (array_slice($r['issues'] ?? [], 0, 2) as $iss) $courses[$cid]['issues'][] = $iss;
}
$pageTitle = 'Course-wise SEO Management';
include __DIR__ . '/includes/layout_top.php';
?>
<div class="card"><div class="card-body p-0"><div class="table-responsive"><table class="table table-sm mb-0">
<tr><th>Course</th><th>URL</th><th>Score</th><th>State Pages</th><th>City Pages</th><th>Strong/Medium/Weak</th><th>Indexable</th><th>Thin</th><th>Top Issues</th><th>Links</th></tr>
<?php foreach ($courses as $cid => $c): $courseUrl = seo_admin_public_url('/courses/' . trim((string) $c['course_slug'], '/')); ?>
<tr><td><?= seo_admin_h((string) $c['course']) ?></td><td><a target="_blank" href="<?= seo_admin_h($courseUrl) ?>">Open</a></td><td><?= (int) ($c['course_score'] ?? 0) ?></td><td><?= (int) $c['state_pages'] ?></td><td><?= (int) $c['city_pages'] ?></td><td><?= (int) $c['strong'] ?>/<?= (int) $c['medium'] ?>/<?= (int) $c['weak'] ?></td><td><?= (int) $c['indexable'] ?></td><td><?= (int) $c['thin'] ?></td><td><small><?= seo_admin_h(implode(', ', array_slice(array_count_values($c['issues']) ? array_keys(array_count_values($c['issues'])) : [], 0, 3))) ?></small></td><td><a href="pages.php?course=<?= urlencode((string) $c['course']) ?>">View pages</a></td></tr>
<?php endforeach; ?>
</table></div></div></div>
<?php include __DIR__ . '/includes/layout_bottom.php'; ?>

