<?php
/**
 * Shop admin - redirects to dashboard-integrated admin/shop/products.php when admin logged in
 */
session_start();
require_once dirname(dirname(__DIR__)) . '/include/config.php';
if (!empty($_SESSION['aid'])) {
    $adminBase = (stripos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || stripos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false) ? '/irme.in/admin' : '/admin';
    header('Location: ' . $adminBase . '/shop/products.php' . (isset($_GET['edit']) ? '?edit=' . (int)$_GET['edit'] : ''));
    exit;
}
require_once __DIR__ . '/../config.php';
// Auth: shop_admin or password
$adminKey = 'shop_admin_irme_' . md5('irme_secret');
$isAdmin = !empty($_SESSION['aid']) || (isset($_SESSION['shop_admin']) && $_SESSION['shop_admin'] === $adminKey);
if (!$isAdmin) {
    if (($_POST['admin_pass'] ?? '') === 'irme_shop_2024') {
        $_SESSION['shop_admin'] = $adminKey;
        $isAdmin = true;
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['edit'])) {
        header('Location: products.php?msg=auth');
        exit;
    }
}

$msg = $_GET['msg'] ?? '';

// Save product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product']) && $isAdmin) {
    $id = (int)($_POST['id'] ?? 0);
    $title = mysqli_real_escape_string($conn, trim($_POST['title'] ?? ''));
    $slug = mysqli_real_escape_string($conn, preg_replace('/[^a-z0-9\-]/', '-', strtolower(trim($_POST['slug'] ?? ''))));
    $desc = mysqli_real_escape_string($conn, trim($_POST['description'] ?? ''));
    $img = mysqli_real_escape_string($conn, trim($_POST['image_url'] ?? ''));
    $price = floatval($_POST['price'] ?? 0);
    $discount = floatval($_POST['discount_percent'] ?? 0);
    $active = isset($_POST['is_active']) ? 1 : 0;

    if ($id > 0) {
        mysqli_query($conn, "UPDATE shop_products SET title='$title', slug='$slug', description='$desc', image_url='$img', price=$price, discount_percent=$discount, is_active=$active WHERE id=$id");
    } else {
        mysqli_query($conn, "INSERT INTO shop_products (title, slug, description, image_url, price, discount_percent, is_active) VALUES ('$title','$slug','$desc','$img',$price,$discount,$active)");
    }
    header('Location: products.php?msg=saved');
    exit;
}

// Save coupon
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_coupon']) && $isAdmin) {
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

// Fetch products
$products = [];
$r = mysqli_query($conn, "SELECT * FROM shop_products ORDER BY id");
while ($row = mysqli_fetch_assoc($r)) $products[] = $row;

$coupons = [];
$r = mysqli_query($conn, "SELECT * FROM shop_coupons ORDER BY id DESC");
while ($row = mysqli_fetch_assoc($r)) $coupons[] = $row;

$editProduct = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($products as $p) { if ($p['id'] == $editId) { $editProduct = $p; break; } }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Shop Admin - IRME</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <?php if (!$isAdmin): ?>
    <div class="card shadow-sm mx-auto" style="max-width: 400px;">
        <div class="card-body">
            <h5 class="card-title">Shop Admin Login</h5>
            <form method="post">
                <div class="mb-2">
                    <label class="form-label">Password</label>
                    <input type="password" name="admin_pass" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
        </div>
    </div>
    <?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Shop Admin</h1>
        <div>
            <a href="orders.php" class="btn btn-outline-secondary me-2">Orders</a>
            <a href="../index.php" class="btn btn-outline-secondary me-2">View Shop</a>
            <?php $adminBase = (stripos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || stripos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false) ? '/irme.in/admin' : '/admin'; ?>
            <a href="<?= $adminBase ?>/dashboard.php" class="btn btn-outline-secondary">Dashboard</a>
        </div>
    </div>

    <?php if ($msg === 'saved'): ?><div class="alert alert-success">Product saved.</div><?php endif; ?>
    <?php if ($msg === 'coupon_saved'): ?><div class="alert alert-success">Coupon saved.</div><?php endif; ?>

    <div class="row">
        <div class="col-lg-7">
            <div class="card shadow-sm mb-4">
                <div class="card-header">Products</div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="save_product" value="1">
                        <input type="hidden" name="id" value="<?= $editProduct['id'] ?? 0 ?>">
                        <div class="row g-2 mb-2">
                            <div class="col-md-8"><input type="text" name="title" class="form-control" placeholder="Title" value="<?= htmlspecialchars($editProduct['title'] ?? '') ?>" required></div>
                            <div class="col-md-4"><input type="text" name="slug" class="form-control" placeholder="Slug" value="<?= htmlspecialchars($editProduct['slug'] ?? '') ?>"></div>
                        </div>
                        <div class="mb-2"><textarea name="description" class="form-control" rows="2" placeholder="Description"><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea></div>
                        <div class="mb-2"><input type="url" name="image_url" class="form-control" placeholder="Image URL" value="<?= htmlspecialchars($editProduct['image_url'] ?? '') ?>"></div>
                        <div class="row g-2 mb-2">
                            <div class="col-4"><input type="number" step="0.01" name="price" class="form-control" placeholder="Price (₹)" value="<?= $editProduct['price'] ?? '' ?>" required></div>
                            <div class="col-4"><input type="number" step="0.01" name="discount_percent" class="form-control" placeholder="Discount %" value="<?= $editProduct['discount_percent'] ?? 0 ?>"></div>
                            <div class="col-4"><label class="form-check mt-2"><input type="checkbox" name="is_active" <?= ($editProduct['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label></div>
                        </div>
                        <button type="submit" class="btn btn-primary"><?= $editProduct ? 'Update' : 'Add' ?> Product</button>
                        <?php if ($editProduct): ?><a href="products.php" class="btn btn-secondary">Cancel</a><?php endif; ?>
                    </form>
                </div>
            </div>
            <table class="table table-sm">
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
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header">Add Coupon</div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="save_coupon" value="1">
                        <div class="row g-2 mb-2">
                            <div class="col-6"><input type="text" name="code" class="form-control" placeholder="Code" required></div>
                            <div class="col-3"><select name="discount_type" class="form-select"><option value="percent">%</option><option value="fixed">₹</option></select></div>
                            <div class="col-3"><input type="number" step="0.01" name="discount_value" class="form-control" placeholder="Value" required></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><input type="number" step="0.01" name="min_order" class="form-control" placeholder="Min order (₹)"></div>
                            <div class="col-6"><input type="number" name="max_uses" class="form-control" placeholder="Max uses (0=unlimited)"></div>
                        </div>
                        <label class="form-check"><input type="checkbox" name="is_active" checked> Active</label>
                        <button type="submit" class="btn btn-primary d-block mt-2">Add Coupon</button>
                    </form>
                </div>
            </div>
            <table class="table table-sm mt-3">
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
    <?php endif; ?>
</div>
</body>
</html>
