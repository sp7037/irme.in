<?php
/**
 * Shop Products & Coupons - Admin dashboard layout
 * Live debug: add ?debug=1 to URL (e.g. products.php?edit=1&debug=1) to see connection and SQL errors.
 */
session_start();

$debug = isset($_GET['debug']) && $_GET['debug'] === '1';
$debug_log = [];
if ($debug) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    $debug_log[] = 'Debug mode ON. PHP ' . PHP_VERSION;
}

if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    $return_url = urlencode('shop/products.php' . (isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''));
    header('Location: ../index.php?return_url=' . $return_url);
    exit;
}
$admin_username = $_SESSION['username'] ?? 'Admin';
$activeMenu = 'shop';

include __DIR__ . '/../include/config.php';
$shopSettingsFile = __DIR__ . '/../../shop/includes/shop_settings.php';
if (!is_file($shopSettingsFile)) {
    $shopSettingsFile = dirname(__DIR__, 2) . '/shop/includes/shop_settings.php';
}
if (is_file($shopSettingsFile)) {
    require_once $shopSettingsFile;
}

if ($conn && function_exists('shop_ensure_settings_schema')) {
    shop_ensure_settings_schema($conn);
}

if ($debug) {
    $debug_log[] = 'DB connection: ' . ($conn ? 'OK' : 'FAILED');
    if (!$conn && function_exists('mysqli_connect_error')) {
        $debug_log[] = 'mysqli_connect_error: ' . mysqli_connect_error();
    }
    $debug_log[] = 'Config loaded from: ' . (file_exists(__DIR__ . '/../include/config.php') ? 'admin/include/config.php' : 'MISSING');
}

// Ensure shop_products has all columns (safe on live if columns already exist — check first to avoid Duplicate column error)
if ($conn) {
    $alters = [
        'image_back' => "ALTER TABLE shop_products ADD COLUMN image_back VARCHAR(500) NULL",
        'image_2' => "ALTER TABLE shop_products ADD COLUMN image_2 VARCHAR(500) NULL",
        'image_3' => "ALTER TABLE shop_products ADD COLUMN image_3 VARCHAR(500) NULL",
        'author' => "ALTER TABLE shop_products ADD COLUMN author VARCHAR(200) NULL",
        'publisher' => "ALTER TABLE shop_products ADD COLUMN publisher VARCHAR(200) NULL",
        'height_cm' => "ALTER TABLE shop_products ADD COLUMN height_cm DECIMAL(6,2) NULL",
        'width_cm' => "ALTER TABLE shop_products ADD COLUMN width_cm DECIMAL(6,2) NULL",
        'length_cm' => "ALTER TABLE shop_products ADD COLUMN length_cm DECIMAL(6,2) NULL",
        'weight_g' => "ALTER TABLE shop_products ADD COLUMN weight_g DECIMAL(8,2) NULL",
    ];
    foreach ($alters as $col => $sql) {
        $chk = mysqli_query($conn, "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'shop_products' AND COLUMN_NAME = '" . mysqli_real_escape_string($conn, $col) . "' LIMIT 1");
        if ($chk && mysqli_num_rows($chk) === 0) {
            mysqli_query($conn, $sql);
        }
        if (is_object($chk)) mysqli_free_result($chk);
    }
}

$msg = $_GET['msg'] ?? '';

// Save product (only when DB connected; use prepared statement so description/price always save)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product']) && $conn) {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $slug = preg_replace('/[^a-z0-9\-]/', '-', strtolower(trim($_POST['slug'] ?? '')));
    if ($slug === '') $slug = 'product-' . ($id ?: time());
    $desc = trim($_POST['description'] ?? '');
    $img = trim($_POST['image_url'] ?? '');
    $imgBack = trim($_POST['image_back'] ?? '');
    $img2 = trim($_POST['image_2'] ?? '');
    $img3 = trim($_POST['image_3'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $publisher = trim($_POST['publisher'] ?? '');
    $height = strlen(trim($_POST['height_cm'] ?? '')) ? floatval($_POST['height_cm']) : 0.0;
    $width = strlen(trim($_POST['width_cm'] ?? '')) ? floatval($_POST['width_cm']) : 0.0;
    $length = strlen(trim($_POST['length_cm'] ?? '')) ? floatval($_POST['length_cm']) : 0.0;
    $weight = strlen(trim($_POST['weight_g'] ?? '')) ? floatval($_POST['weight_g']) : 0.0;
    $price = floatval($_POST['price'] ?? 0);
    $discount = floatval($_POST['discount_percent'] ?? 0);
    $active = isset($_POST['is_active']) ? 1 : 0;

    $save_ok = true;
    $debug_redirect = $debug ? '&debug=1' : '';

    if ($id > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE shop_products SET title=?, slug=?, description=?, image_url=?, image_back=?, image_2=?, image_3=?, author=?, publisher=?, height_cm=?, width_cm=?, length_cm=?, weight_g=?, price=?, discount_percent=?, is_active=? WHERE id=?");
        if (!$stmt) {
            if ($debug) { $debug_log[] = 'UPDATE prepare failed: ' . mysqli_error($conn); $save_ok = false; }
        } else {
            mysqli_stmt_bind_param($stmt, "sssssssssddddddii", $title, $slug, $desc, $img, $imgBack, $img2, $img3, $author, $publisher, $height, $width, $length, $weight, $price, $discount, $active, $id);
            if (!mysqli_stmt_execute($stmt)) {
                if ($debug) { $debug_log[] = 'UPDATE execute failed: ' . mysqli_error($conn); $save_ok = false; }
            }
            mysqli_stmt_close($stmt);
        }
        if ($save_ok) header('Location: products.php?msg=saved&edit=' . $id . $debug_redirect);
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO shop_products (title, slug, description, image_url, image_back, image_2, image_3, author, publisher, height_cm, width_cm, length_cm, weight_g, price, discount_percent, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        if (!$stmt) {
            if ($debug) { $debug_log[] = 'INSERT prepare failed: ' . mysqli_error($conn); $save_ok = false; }
        } else {
            mysqli_stmt_bind_param($stmt, "sssssssssddddddi", $title, $slug, $desc, $img, $imgBack, $img2, $img3, $author, $publisher, $height, $width, $length, $weight, $price, $discount, $active);
            if (!mysqli_stmt_execute($stmt)) {
                if ($debug) { $debug_log[] = 'INSERT execute failed: ' . mysqli_error($conn); $save_ok = false; }
            }
            $newId = $save_ok ? mysqli_insert_id($conn) : 0;
            mysqli_stmt_close($stmt);
            if ($save_ok && $newId) header('Location: products.php?msg=saved&edit=' . $newId . $debug_redirect);
            elseif ($save_ok) header('Location: products.php?msg=saved' . $debug_redirect);
        }
        if ($save_ok) { exit; }
    }
    if ($save_ok) exit;
}

// Save coupon (only when DB connected)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_coupon']) && $conn) {
    $code = mysqli_real_escape_string($conn, strtoupper(trim($_POST['code'] ?? '')));
    $type = mysqli_real_escape_string($conn, $_POST['discount_type'] ?? 'percent');
    $value = floatval($_POST['discount_value'] ?? 0);
    $minOrder = floatval($_POST['min_order'] ?? 0);
    $maxUses = (int)($_POST['max_uses'] ?? 0);
    $active = isset($_POST['is_active']) ? 1 : 0;
    if ($code && $value > 0) {
        mysqli_query($conn, "INSERT INTO shop_coupons (code, discount_type, discount_value, min_order, max_uses, is_active) VALUES ('$code','$type',$value,$minOrder,$maxUses,$active) ON DUPLICATE KEY UPDATE discount_type='$type', discount_value=$value, min_order=$minOrder, max_uses=$maxUses, is_active=$active");
    }
    header('Location: products.php?msg=coupon_saved');
    exit;
}

// Save shop settings (COD + Shiprocket)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_shop_settings']) && $conn) {
    $codEnabled = isset($_POST['cod_enabled']) ? '1' : '0';
    $codCharge = max(0, floatval($_POST['cod_shipping_charge'] ?? 0));
    $srEnabled = isset($_POST['shiprocket_enabled']) ? '1' : '0';
    $srEmail = trim($_POST['shiprocket_email'] ?? '');
    $srPickup = trim($_POST['shiprocket_pickup_location'] ?? 'Primary') ?: 'Primary';
    shop_set_setting($conn, 'cod_enabled', $codEnabled);
    shop_set_setting($conn, 'cod_shipping_charge', (string) $codCharge);
    shop_set_setting($conn, 'shiprocket_enabled', $srEnabled);
    shop_set_setting($conn, 'shiprocket_email', $srEmail);
    shop_set_setting($conn, 'shiprocket_pickup_location', $srPickup);
    if (!empty($_POST['shiprocket_password'])) {
        shop_set_setting($conn, 'shiprocket_password', trim($_POST['shiprocket_password']));
    }
    header('Location: products.php?msg=settings_saved');
    exit;
}

$products = [];
$coupons = [];
$shopSettings = [
    'cod_enabled' => true,
    'cod_shipping_charge' => 80,
    'shiprocket_enabled' => false,
    'shiprocket_email' => '',
    'shiprocket_pickup_location' => 'Primary',
    'shiprocket_password_set' => false,
];
if ($conn) {
    $r = mysqli_query($conn, "SELECT * FROM shop_products ORDER BY id");
    if ($r) { while ($row = mysqli_fetch_assoc($r)) $products[] = $row; }
    else { if ($debug) $debug_log[] = 'Products query failed: ' . mysqli_error($conn); }
    $r = mysqli_query($conn, "SELECT * FROM shop_coupons ORDER BY id DESC");
    if ($r) { while ($row = mysqli_fetch_assoc($r)) $coupons[] = $row; }
    else { if ($debug) $debug_log[] = 'Coupons query failed: ' . mysqli_error($conn); }
    $shopSettings = [
        'cod_enabled' => shop_get_setting($conn, 'cod_enabled', '1') === '1',
        'cod_shipping_charge' => max(0, floatval(shop_get_setting($conn, 'cod_shipping_charge', '80'))),
        'shiprocket_enabled' => shop_get_setting($conn, 'shiprocket_enabled', '0') === '1',
        'shiprocket_email' => shop_get_setting($conn, 'shiprocket_email', ''),
        'shiprocket_pickup_location' => shop_get_setting($conn, 'shiprocket_pickup_location', 'Primary'),
        'shiprocket_password_set' => shop_get_setting($conn, 'shiprocket_password', '') !== '',
    ];
    if ($debug) {
        $debug_log[] = 'Products count: ' . count($products) . ', Coupons count: ' . count($coupons);
        $tr = mysqli_query($conn, "SHOW TABLES LIKE 'shop_products'");
        $debug_log[] = 'Table shop_products exists: ' . ($tr && mysqli_num_rows($tr) > 0 ? 'yes' : 'NO');
    }
}

$editProduct = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($products as $p) { if ($p['id'] == $editId) { $editProduct = $p; break; } }
}

$admin_base = (stripos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || stripos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false) ? '/irme.in/admin' : '/admin';
$shop_base = (stripos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || stripos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false) ? '/irme.in/shop' : '/shop';
$currentDateTime = date('l, F j, Y - g:i A');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Shop Products - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="<?= $admin_base ?>/assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="header-section">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center">
                <div class="admin-profile">
                    <div class="admin-avatar"><?= strtoupper(substr($admin_username, 0, 1)) ?></div>
                    <div class="admin-info">
                        <h5>Shop Products</h5>
                        <p>Manage book & coupons • IRME Portal</p>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap:12px;">
                    <span class="datetime-display"><i class="fas fa-clock"></i> <?= $currentDateTime ?></span>
                    <a href="<?= $admin_base ?>/dashboard.php" class="btn btn-outline-secondary btn-sm">Dashboard</a>
                    <a href="<?= $admin_base ?>/shop/orders.php" class="btn btn-outline-primary btn-sm">Orders</a>
                    <a href="<?= $shop_base ?>" target="_blank" class="btn btn-outline-success btn-sm">View Shop</a>
                </div>
            </div>
        </div>
    </header>

    <main class="dashboard-content">
        <div class="container-fluid">
            <?php if (!$conn): ?><div class="alert alert-danger">Database connection failed. Product edit and save are disabled.</div><?php endif; ?>
            <?php if ($msg === 'saved'): ?><div class="alert alert-success">Product saved.</div><?php endif; ?>
            <?php if ($msg === 'coupon_saved'): ?><div class="alert alert-success">Coupon saved.</div><?php endif; ?>
            <?php if ($msg === 'settings_saved'): ?><div class="alert alert-success">Shop settings saved.</div><?php endif; ?>

            <?php if ($debug && !empty($debug_log)): ?>
            <div class="alert alert-info" style="font-family:monospace;font-size:12px;">
                <strong>Debug (remove ?debug=1 on live when done):</strong><br>
                <?php foreach ($debug_log as $line): ?>
                <?= htmlspecialchars($line) ?><br>
                <?php endforeach; ?>
                <br><small>If DB connection: FAILED → upload and check <strong>admin/include/config.php</strong> (live DB host, user, password, database name).</small>
            </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-7">
                    <div class="card mb-4">
                        <div class="card-header">Products</div>
                        <div class="card-body">
                            <form method="post">
                                <input type="hidden" name="save_product" value="1">
                                <input type="hidden" name="id" value="<?= $editProduct['id'] ?? 0 ?>">
                                <div class="form-row">
                                    <div class="col-md-8 mb-2"><input type="text" name="title" class="form-control" placeholder="Title" value="<?= htmlspecialchars($editProduct['title'] ?? '') ?>" required></div>
                                    <div class="col-md-4 mb-2"><input type="text" name="slug" class="form-control" placeholder="Slug" value="<?= htmlspecialchars($editProduct['slug'] ?? '') ?>"></div>
                                </div>
                                <div class="form-group"><textarea name="description" class="form-control" rows="2" placeholder="Description"><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea></div>
                                <div class="form-group">
                                    <label class="small text-muted">Images</label>
                                    <input type="url" name="image_url" class="form-control mb-2" placeholder="Main Image URL" value="<?= htmlspecialchars($editProduct['image_url'] ?? '') ?>">
                                    <input type="url" name="image_back" class="form-control mb-2" placeholder="Back Cover Image URL" value="<?= htmlspecialchars($editProduct['image_back'] ?? '') ?>">
                                    <input type="url" name="image_2" class="form-control mb-2" placeholder="Extra Image 2 URL" value="<?= htmlspecialchars($editProduct['image_2'] ?? '') ?>">
                                    <input type="url" name="image_3" class="form-control" placeholder="Extra Image 3 URL" value="<?= htmlspecialchars($editProduct['image_3'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label class="small text-muted">Product Details</label>
                                    <div class="form-row mb-2">
                                        <div class="col-6"><input type="text" name="author" class="form-control" placeholder="Author" value="<?= htmlspecialchars($editProduct['author'] ?? '') ?>"></div>
                                        <div class="col-6"><input type="text" name="publisher" class="form-control" placeholder="Publisher" value="<?= htmlspecialchars($editProduct['publisher'] ?? '') ?>"></div>
                                    </div>
                                    <div class="form-row">
                                        <div class="col-3"><input type="number" step="0.01" name="height_cm" class="form-control" placeholder="H (cm)" value="<?= $editProduct['height_cm'] ?? '' ?>"></div>
                                        <div class="col-3"><input type="number" step="0.01" name="width_cm" class="form-control" placeholder="W (cm)" value="<?= $editProduct['width_cm'] ?? '' ?>"></div>
                                        <div class="col-3"><input type="number" step="0.01" name="length_cm" class="form-control" placeholder="L (cm)" value="<?= $editProduct['length_cm'] ?? '' ?>"></div>
                                        <div class="col-3"><input type="number" step="0.01" name="weight_g" class="form-control" placeholder="Wt (g)" value="<?= $editProduct['weight_g'] ?? '' ?>"></div>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="col-4"><input type="number" step="0.01" name="price" class="form-control" placeholder="Price (₹)" value="<?= $editProduct['price'] ?? '' ?>" required></div>
                                    <div class="col-4"><input type="number" step="0.01" name="discount_percent" class="form-control" placeholder="Discount %" value="<?= $editProduct['discount_percent'] ?? 0 ?>"></div>
                                    <div class="col-4"><label class="form-check mt-2"><input type="checkbox" name="is_active" <?= ($editProduct['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label></div>
                                </div>
                                <button type="submit" class="btn btn-primary"><?= $editProduct ? 'Update' : 'Add' ?> Product</button>
                                <?php if ($editProduct): ?><a href="products.php" class="btn btn-secondary">Cancel</a><?php endif; ?>
                            </form>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-header">Product List</div>
                        <div class="card-body p-0">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Product</th><th>Price</th><th>Discount</th><th></th></tr></thead>
                                <tbody>
                                <?php foreach ($products as $p): ?>
                                <tr>
                                    <td><?= htmlspecialchars($p['title']) ?></td>
                                    <td>₹<?= number_format($p['price'], 0) ?></td>
                                    <td><?= $p['discount_percent'] ?>%</td>
                                    <td><a href="?edit=<?= $p['id'] ?>">Edit</a></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="card mb-4">
                        <div class="card-header"><i class="fas fa-cog mr-1"></i> Shop Settings — COD &amp; Shiprocket</div>
                        <div class="card-body">
                            <form method="post">
                                <input type="hidden" name="save_shop_settings" value="1">
                                <h6 class="text-muted mb-2">Cash on Delivery</h6>
                                <div class="form-group">
                                    <label class="form-check">
                                        <input type="checkbox" name="cod_enabled" <?= $shopSettings['cod_enabled'] ? 'checked' : '' ?>>
                                        Enable COD at checkout
                                    </label>
                                </div>
                                <div class="form-group">
                                    <label class="small">COD shipping charge (₹)</label>
                                    <input type="number" step="1" min="0" name="cod_shipping_charge" class="form-control" value="<?= htmlspecialchars((string) $shopSettings['cod_shipping_charge']) ?>">
                                    <small class="text-muted">Online payments keep free delivery. This charge is added only for COD orders.</small>
                                </div>
                                <hr>
                                <h6 class="text-muted mb-2">Shiprocket <a href="https://apidocs.shiprocket.in/" target="_blank" rel="noopener" class="small">API docs</a></h6>
                                <div class="form-group">
                                    <label class="form-check">
                                        <input type="checkbox" name="shiprocket_enabled" <?= $shopSettings['shiprocket_enabled'] ? 'checked' : '' ?>>
                                        Enable Shiprocket integration
                                    </label>
                                </div>
                                <div class="form-group">
                                    <label class="small">Shiprocket login email</label>
                                    <input type="email" name="shiprocket_email" class="form-control" value="<?= htmlspecialchars($shopSettings['shiprocket_email']) ?>" placeholder="your@shiprocket.in">
                                </div>
                                <div class="form-group">
                                    <label class="small">Shiprocket password <?= $shopSettings['shiprocket_password_set'] ? '<span class="text-success">(saved)</span>' : '' ?></label>
                                    <input type="password" name="shiprocket_password" class="form-control" placeholder="<?= $shopSettings['shiprocket_password_set'] ? 'Leave blank to keep current' : 'API password' ?>" autocomplete="new-password">
                                </div>
                                <div class="form-group">
                                    <label class="small">Pickup location name</label>
                                    <input type="text" name="shiprocket_pickup_location" class="form-control" value="<?= htmlspecialchars($shopSettings['shiprocket_pickup_location']) ?>" placeholder="As shown in Shiprocket panel">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Save Settings</button>
                            </form>
                        </div>
                    </div>
                    <div class="card mb-4">
                        <div class="card-header">Add Coupon</div>
                        <div class="card-body">
                            <form method="post">
                                <input type="hidden" name="save_coupon" value="1">
                                <div class="form-row mb-2">
                                    <div class="col-6"><input type="text" name="code" class="form-control" placeholder="Code" required></div>
                                    <div class="col-3"><select name="discount_type" class="form-control"><option value="percent">%</option><option value="fixed">₹</option></select></div>
                                    <div class="col-3"><input type="number" step="0.01" name="discount_value" class="form-control" placeholder="Value" required></div>
                                </div>
                                <div class="form-row mb-2">
                                    <div class="col-6"><input type="number" step="0.01" name="min_order" class="form-control" placeholder="Min order (₹)"></div>
                                    <div class="col-6"><input type="number" name="max_uses" class="form-control" placeholder="Max uses (0=unlimited)"></div>
                                </div>
                                <label class="form-check"><input type="checkbox" name="is_active" checked> Active</label>
                                <button type="submit" class="btn btn-primary mt-2">Add Coupon</button>
                            </form>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-header">Coupons</div>
                        <div class="card-body p-0">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Code</th><th>Value</th><th>Used</th></tr></thead>
                                <tbody>
                                <?php foreach ($coupons as $c): ?>
                                <tr>
                                    <td><?= htmlspecialchars($c['code']) ?></td>
                                    <td><?= $c['discount_type'] === 'percent' ? $c['discount_value'] . '%' : '₹' . $c['discount_value'] ?></td>
                                    <td><?= $c['used_count'] ?>/<?= $c['max_uses'] ?: '∞' ?></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script src="<?= $admin_base ?>/assets/admin.js"></script>
</body>
</html>
