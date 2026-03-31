<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'City-wise SEO Management';
$flash = '';
$flashType = 'info';

$hasCityTable = false;
$res = mysqli_query($conn, "SHOW TABLES LIKE 'seo_cities'");
if ($res && mysqli_num_rows($res) > 0) {
    $hasCityTable = true;
}

if (!$hasCityTable) {
    include __DIR__ . '/includes/layout_top.php';
    echo '<div class="alert alert-info">City SEO architecture is not active in current schema.</div>';
    include __DIR__ . '/includes/layout_bottom.php';
    exit;
}

$cityCols = [];
$colRes = mysqli_query($conn, "SHOW COLUMNS FROM seo_cities");
while ($colRes && ($c = mysqli_fetch_assoc($colRes))) {
    $cityCols[(string) $c['Field']] = true;
}
$hasIsExcluded = !empty($cityCols['is_excluded']);

if (!function_exists('seo_city_slugify')) {
    function seo_city_slugify(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug);
        return trim((string) $slug, '-');
    }
}

if (!function_exists('seo_city_exists')) {
    function seo_city_exists(mysqli $conn, int $stateId, string $citySlug): bool
    {
        $stmt = mysqli_prepare($conn, "SELECT id FROM seo_cities WHERE state_id = ? AND city_slug = ? LIMIT 1");
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, 'is', $stateId, $citySlug);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        return !empty($row);
    }
}

if (!function_exists('seo_seed_major_cities')) {
    function seo_seed_major_cities(mysqli $conn, array $stateFilterIds = []): array
    {
        $seed = [
            'uttar-pradesh' => ['Lucknow', 'Kanpur', 'Varanasi', 'Prayagraj', 'Noida', 'Ghaziabad', 'Meerut', 'Agra'],
            'karnataka' => ['Bengaluru', 'Mysuru', 'Mangaluru', 'Hubballi', 'Belagavi', 'Shivamogga'],
            'maharashtra' => ['Mumbai', 'Pune', 'Nagpur', 'Nashik', 'Aurangabad', 'Kolhapur'],
            'kerala' => ['Kochi', 'Thiruvananthapuram', 'Kozhikode', 'Thrissur', 'Kannur'],
            'tamil-nadu' => ['Chennai', 'Coimbatore', 'Madurai', 'Tiruchirappalli', 'Salem'],
            'telangana' => ['Hyderabad', 'Warangal', 'Karimnagar', 'Nizamabad', 'Khammam'],
            'west-bengal' => ['Kolkata', 'Durgapur', 'Siliguri', 'Asansol', 'Howrah'],
            'assam' => ['Guwahati', 'Dibrugarh', 'Jorhat', 'Silchar', 'Tezpur'],
            'bihar' => ['Patna', 'Gaya', 'Muzaffarpur', 'Bhagalpur', 'Darbhanga'],
            'gujarat' => ['Ahmedabad', 'Surat', 'Vadodara', 'Rajkot', 'Bhavnagar'],
        ];

        $out = ['inserted' => 0, 'skipped' => 0];
        $stateSql = "SELECT id, state_slug FROM seo_states WHERE is_active = 1 AND is_excluded = 0";
        if (!empty($stateFilterIds)) {
            $idSql = implode(',', array_map('intval', $stateFilterIds));
            $stateSql .= " AND id IN ($idSql)";
        }
        $res = mysqli_query($conn, $stateSql);
        while ($res && ($s = mysqli_fetch_assoc($res))) {
            $sid = (int) $s['id'];
            $slug = (string) $s['state_slug'];
            if (empty($seed[$slug])) {
                continue;
            }
            foreach ($seed[$slug] as $cityName) {
                $citySlug = seo_city_slugify($cityName);
                if (seo_city_exists($conn, $sid, $citySlug)) {
                    $out['skipped']++;
                    continue;
                }
                $stmt = mysqli_prepare($conn, "INSERT INTO seo_cities (state_id, city_name, city_slug, is_active, is_preferred, priority_score, quality_score) VALUES (?, ?, ?, 1, 1, 0, 0)");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'iss', $sid, $cityName, $citySlug);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $out['inserted']++;
                } else {
                    $out['skipped']++;
                }
            }
        }
        return $out;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = (string) $_POST['action'];
    $cityIds = [];
    if (!empty($_POST['city_id'])) {
        $cityIds[] = (int) $_POST['city_id'];
    }
    if (!empty($_POST['city_ids']) && is_array($_POST['city_ids'])) {
        foreach ($_POST['city_ids'] as $id) {
            $cityIds[] = (int) $id;
        }
    }
    $cityIds = array_values(array_filter(array_unique($cityIds), static fn($v): bool => $v > 0));

    if ($action === 'add_city') {
        $stateId = (int) ($_POST['state_id'] ?? 0);
        $cityName = trim((string) ($_POST['city_name'] ?? ''));
        $citySlug = trim((string) ($_POST['city_slug'] ?? ''));
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $isPreferred = isset($_POST['is_preferred']) ? 1 : 0;
        $isExcluded = isset($_POST['is_excluded']) ? 1 : 0;
        if ($citySlug === '') {
            $citySlug = seo_city_slugify($cityName);
        }
        if ($stateId <= 0 || $cityName === '' || $citySlug === '') {
            $flash = 'State, city name and slug are required.';
            $flashType = 'danger';
        } elseif (seo_city_exists($conn, $stateId, $citySlug)) {
            $flash = 'City already exists for this state.';
            $flashType = 'warning';
        } else {
            if ($hasIsExcluded) {
                $stmt = mysqli_prepare($conn, "INSERT INTO seo_cities (state_id, city_name, city_slug, is_active, is_excluded, is_preferred, priority_score, quality_score) VALUES (?, ?, ?, ?, ?, ?, 0, 0)");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'issiii', $stateId, $cityName, $citySlug, $isActive, $isExcluded, $isPreferred);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            } else {
                $stmt = mysqli_prepare($conn, "INSERT INTO seo_cities (state_id, city_name, city_slug, is_active, is_preferred, priority_score, quality_score) VALUES (?, ?, ?, ?, ?, 0, 0)");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'issii', $stateId, $cityName, $citySlug, $isActive, $isPreferred);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
            $flash = 'City added.';
            $flashType = 'success';
        }
    } elseif ($action === 'bulk_import') {
        $bulk = trim((string) ($_POST['bulk_lines'] ?? ''));
        $lines = preg_split('/\r\n|\r|\n/', $bulk);
        $inserted = 0;
        $skipped = 0;
        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line === '' || strpos($line, '|') === false) {
                continue;
            }
            [$stateName, $cityName] = array_map('trim', explode('|', $line, 2));
            if ($stateName === '' || $cityName === '') {
                continue;
            }
            $stateStmt = mysqli_prepare($conn, "SELECT id FROM seo_states WHERE state_name = ? LIMIT 1");
            if (!$stateStmt) {
                $skipped++;
                continue;
            }
            mysqli_stmt_bind_param($stateStmt, 's', $stateName);
            mysqli_stmt_execute($stateStmt);
            $stateRes = mysqli_stmt_get_result($stateStmt);
            $stateRow = $stateRes ? mysqli_fetch_assoc($stateRes) : null;
            mysqli_stmt_close($stateStmt);
            if (!$stateRow) {
                $skipped++;
                continue;
            }
            $sid = (int) $stateRow['id'];
            $slug = seo_city_slugify($cityName);
            if (seo_city_exists($conn, $sid, $slug)) {
                $skipped++;
                continue;
            }
            $ins = mysqli_prepare($conn, "INSERT INTO seo_cities (state_id, city_name, city_slug, is_active, is_preferred, priority_score, quality_score) VALUES (?, ?, ?, 1, 0, 0, 0)");
            if ($ins) {
                mysqli_stmt_bind_param($ins, 'iss', $sid, $cityName, $slug);
                mysqli_stmt_execute($ins);
                mysqli_stmt_close($ins);
                $inserted++;
            } else {
                $skipped++;
            }
        }
        $flash = "Bulk import done. Inserted: {$inserted}, Skipped: {$skipped}.";
        $flashType = 'info';
    } elseif ($action === 'seed_top_cities') {
        $stateFilterIds = [];
        if (!empty($_POST['state_id'])) {
            $stateFilterIds[] = (int) $_POST['state_id'];
        }
        $seedResult = seo_seed_major_cities($conn, $stateFilterIds);
        $flash = 'Major city seed complete. Inserted: ' . (int) $seedResult['inserted'] . ', Skipped: ' . (int) $seedResult['skipped'] . '.';
        $flashType = 'success';
    } elseif (!empty($cityIds)) {
        $idSql = implode(',', array_map('intval', $cityIds));
        if ($action === 'activate') {
            mysqli_query($conn, "UPDATE seo_cities SET is_active = 1 WHERE id IN ($idSql)");
            $flash = 'Selected cities activated.';
            $flashType = 'success';
        } elseif ($action === 'deactivate') {
            mysqli_query($conn, "UPDATE seo_cities SET is_active = 0 WHERE id IN ($idSql)");
            $flash = 'Selected cities deactivated.';
            $flashType = 'warning';
        } elseif ($action === 'mark_preferred') {
            mysqli_query($conn, "UPDATE seo_cities SET is_preferred = 1 WHERE id IN ($idSql)");
            $flash = 'Selected cities marked preferred.';
            $flashType = 'success';
        } elseif ($action === 'unmark_preferred') {
            mysqli_query($conn, "UPDATE seo_cities SET is_preferred = 0 WHERE id IN ($idSql)");
            $flash = 'Selected cities unmarked preferred.';
            $flashType = 'warning';
        } elseif ($action === 'exclude') {
            if ($hasIsExcluded) {
                mysqli_query($conn, "UPDATE seo_cities SET is_excluded = 1 WHERE id IN ($idSql)");
            } else {
                mysqli_query($conn, "UPDATE seo_cities SET is_active = 0 WHERE id IN ($idSql)");
            }
            $flash = 'Selected cities excluded.';
            $flashType = 'warning';
        } elseif ($action === 'include') {
            if ($hasIsExcluded) {
                mysqli_query($conn, "UPDATE seo_cities SET is_excluded = 0 WHERE id IN ($idSql)");
            } else {
                mysqli_query($conn, "UPDATE seo_cities SET is_active = 1 WHERE id IN ($idSql)");
            }
            $flash = 'Selected cities included.';
            $flashType = 'success';
        } elseif ($action === 'delete') {
            $confirm = strtoupper(trim((string) ($_POST['confirm_delete'] ?? '')));
            if ($confirm !== 'YES') {
                $flash = 'Delete cancelled. Type YES to confirm.';
                $flashType = 'danger';
            } else {
                mysqli_query($conn, "DELETE FROM seo_cities WHERE id IN ($idSql)");
                $flash = 'Selected cities deleted.';
                $flashType = 'danger';
            }
        }
    }
}

$stateFilter = (int) ($_GET['state_id'] ?? 0);
$states = [];
$stateRes = mysqli_query($conn, "SELECT id, state_name, state_slug, is_active, is_excluded FROM seo_states ORDER BY state_name ASC");
while ($stateRes && ($s = mysqli_fetch_assoc($stateRes))) {
    $states[] = $s;
}

$where = '1=1';
if ($stateFilter > 0) {
    $where .= ' AND c.state_id = ' . (int) $stateFilter;
}
$citySql = "SELECT c.*, s.state_name, s.state_slug, s.is_active AS state_active, s.is_excluded AS state_excluded
            FROM seo_cities c
            INNER JOIN seo_states s ON s.id = c.state_id
            WHERE {$where}
            ORDER BY s.state_name ASC, c.city_name ASC";
$cities = [];
$cityRes = mysqli_query($conn, $citySql);
while ($cityRes && ($r = mysqli_fetch_assoc($cityRes))) {
    $cities[] = $r;
}

include __DIR__ . '/includes/layout_top.php';
?>

<?php if ($flash !== ''): ?>
<div class="alert alert-<?= seo_admin_h($flashType) ?>"><?= seo_admin_h($flash) ?></div>
<?php endif; ?>

<div class="alert alert-warning">
    City records are managed here first. City public pages should only be enabled later for preferred/data-rich cities to avoid thin page explosion.
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">Add City</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="add_city">
                    <div class="form-group">
                        <label>State</label>
                        <select class="form-control" name="state_id" required>
                            <option value="">Select state</option>
                            <?php foreach ($states as $s): ?>
                                <option value="<?= (int) $s['id'] ?>"><?= seo_admin_h((string) $s['state_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>City Name</label><input class="form-control" name="city_name" required></div>
                    <div class="form-group"><label>City Slug (optional)</label><input class="form-control" name="city_slug" placeholder="auto-generated if blank"></div>
                    <label class="mr-3"><input type="checkbox" name="is_active" value="1" checked> Active</label>
                    <label class="mr-3"><input type="checkbox" name="is_preferred" value="1"> Preferred</label>
                    <?php if ($hasIsExcluded): ?>
                    <label class="mr-3"><input type="checkbox" name="is_excluded" value="1"> Excluded</label>
                    <?php endif; ?>
                    <div class="mt-2"><button class="btn btn-primary btn-sm">Add City</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-3">
        <div class="card">
            <div class="card-header">Bulk Import (State Name | City Name)</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="bulk_import">
                    <textarea class="form-control" name="bulk_lines" rows="8" placeholder="Karnataka | Bengaluru&#10;Assam | Guwahati"></textarea>
                    <div class="mt-2"><button class="btn btn-secondary btn-sm">Import Cities</button></div>
                </form>
                <hr>
                <form method="post">
                    <input type="hidden" name="action" value="seed_top_cities">
                    <?php if ($stateFilter > 0): ?><input type="hidden" name="state_id" value="<?= (int) $stateFilter ?>"><?php endif; ?>
                    <button class="btn btn-success btn-sm">Seed Major Cities for <?= $stateFilter > 0 ? 'This State' : 'Active States' ?></button>
                </form>
            </div>
        </div>
    </div>
</div>

<form method="get" class="mb-2">
    <div class="form-inline">
        <label class="mr-2">Filter state</label>
        <select class="form-control form-control-sm mr-2" name="state_id">
            <option value="0">All states</option>
            <?php foreach ($states as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= $stateFilter === (int) $s['id'] ? 'selected' : '' ?>><?= seo_admin_h((string) $s['state_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-outline-primary">Apply</button>
    </div>
</form>

<form method="post" id="bulkCityForm">
    <div class="mb-2">
        <button class="btn btn-sm btn-outline-success" name="action" value="activate">Activate selected</button>
        <button class="btn btn-sm btn-outline-warning" name="action" value="exclude">Exclude selected</button>
        <button class="btn btn-sm btn-outline-info" name="action" value="mark_preferred">Mark preferred</button>
        <button class="btn btn-sm btn-outline-secondary" name="action" value="deactivate">Deactivate selected</button>
        <button class="btn btn-sm btn-outline-danger" name="action" value="delete" onclick="return confirmCityBulkDelete()">Delete selected</button>
        <input type="hidden" name="confirm_delete" id="cityBulkConfirmDelete" value="">
    </div>

    <div class="card"><div class="card-body p-0"><div class="table-responsive">
        <table class="table table-sm mb-0">
            <tr>
                <th><input type="checkbox" id="selectAllCities"></th>
                <th>State</th><th>City</th><th>Slug</th><th>Status</th><th>Preferred</th><th>Actions</th>
            </tr>
            <?php foreach ($cities as $c): ?>
            <tr>
                <td><input type="checkbox" name="city_ids[]" value="<?= (int) $c['id'] ?>"></td>
                <td><?= seo_admin_h((string) $c['state_name']) ?></td>
                <td><?= seo_admin_h((string) $c['city_name']) ?></td>
                <td><?= seo_admin_h((string) $c['city_slug']) ?></td>
                <td>
                    <span class="badge badge-<?= ((int) $c['is_active'] === 1) ? 'success' : 'secondary' ?>"><?= ((int) $c['is_active'] === 1) ? 'Active' : 'Inactive' ?></span>
                    <?php if ($hasIsExcluded): ?>
                    <span class="badge badge-<?= ((int) ($c['is_excluded'] ?? 0) === 1) ? 'warning' : 'info' ?>"><?= ((int) ($c['is_excluded'] ?? 0) === 1) ? 'Excluded' : 'Included' ?></span>
                    <?php endif; ?>
                </td>
                <td><span class="badge badge-<?= ((int) $c['is_preferred'] === 1) ? 'primary' : 'light' ?>"><?= ((int) $c['is_preferred'] === 1) ? 'Yes' : 'No' ?></span></td>
                <td>
                    <form method="post" class="d-inline"><input type="hidden" name="city_id" value="<?= (int) $c['id'] ?>"><button class="btn btn-xs btn-outline-success" name="action" value="activate">Activate</button></form>
                    <form method="post" class="d-inline"><input type="hidden" name="city_id" value="<?= (int) $c['id'] ?>"><button class="btn btn-xs btn-outline-secondary" name="action" value="deactivate">Deactivate</button></form>
                    <form method="post" class="d-inline"><input type="hidden" name="city_id" value="<?= (int) $c['id'] ?>"><button class="btn btn-xs btn-outline-warning" name="action" value="exclude">Exclude</button></form>
                    <form method="post" class="d-inline"><input type="hidden" name="city_id" value="<?= (int) $c['id'] ?>"><button class="btn btn-xs btn-outline-info" name="action" value="include">Include</button></form>
                    <form method="post" class="d-inline"><input type="hidden" name="city_id" value="<?= (int) $c['id'] ?>"><button class="btn btn-xs btn-outline-primary" name="action" value="mark_preferred">Preferred</button></form>
                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this city?');">
                        <input type="hidden" name="city_id" value="<?= (int) $c['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="confirm_delete" value="YES">
                        <button class="btn btn-xs btn-outline-danger">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div></div></div>
</form>

<script>
document.getElementById('selectAllCities').addEventListener('change', function () {
    document.querySelectorAll('input[name="city_ids[]"]').forEach(function (cb) { cb.checked = document.getElementById('selectAllCities').checked; });
});
function confirmCityBulkDelete() {
    var ok = confirm('Delete selected cities?');
    if (!ok) return false;
    var typed = prompt('Type YES to confirm delete');
    if (typed !== 'YES') return false;
    document.getElementById('cityBulkConfirmDelete').value = 'YES';
    return true;
}
</script>

<?php include __DIR__ . '/includes/layout_bottom.php'; ?>

