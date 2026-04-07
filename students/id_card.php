<?php
ob_start();
include_once("include/config.php");

if (empty($_SESSION['username'])) {
    header("location:index.php");
    exit;
}

$userid = (int) ($_SESSION['userid'] ?? 0);

$ac_query = mysqli_query($conn, "SELECT * FROM students WHERE id = $userid");
$ac = mysqli_fetch_array($ac_query);
if (!$ac) {
    header("location:logout.php");
    exit;
}

$cen_query = mysqli_query($conn, "SELECT * FROM center WHERE id = " . (int) $ac['centerid']);
$cen = mysqli_fetch_array($cen_query);

$cou_query = mysqli_query($conn, "SELECT * FROM course WHERE id = " . (int) $ac['courseid']);
$cou = mysqli_fetch_array($cou_query);

$hasPhoto = !empty($ac['photo']);
$photoPath = $hasPhoto ? "../simg/header/" . $ac['photo'] : '';
?>

<?php include('include/header.php'); ?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <h4 class="mb-2 text-primary">Student Identity Card</h4>
        <div>
            <a href="profile.php" class="btn btn-outline-primary btn-sm">Update Photo</a>
            <?php if ($ac['status'] == '1' && $hasPhoto) { ?>
                <button class="btn btn-primary btn-sm" onclick="window.print();">Print ID Card</button>
            <?php } ?>
        </div>
    </div>

    <?php if (!$hasPhoto) { ?>
        <div class="alert alert-warning">
            <strong>Photo required:</strong> You must upload your profile photo before ID card download/print.
            <a href="profile.php" class="btn btn-warning btn-sm ml-2">Upload Photo</a>
        </div>
    <?php } ?>

    <div class="id-card-wrap">
        <div class="id-card-modern">
            <div class="id-card-head">
                <img src="../images/logo.webp" alt="IRME Logo" class="id-logo" width="200" height="54">
                <div>
                    <h5 class="mb-1">INSTITUTE OF RURAL MEDICAL EDUCATION</h5>
                    <small>Official Student Identity Card</small>
                </div>
            </div>
            <div class="id-body">
                <div class="id-details">
                    <p><span>Reg. No.</span><strong><?= htmlspecialchars($ac['username']); ?></strong></p>
                    <p><span>Name</span><strong><?= htmlspecialchars($ac['name']); ?></strong></p>
                    <p><span>DOB</span><strong><?= !empty($ac['age']) ? htmlspecialchars(date('d-m-Y', strtotime($ac['age']))) : 'N/A'; ?></strong></p>
                    <p><span>Course</span><strong><?= htmlspecialchars($cou['coursename'] ?? 'N/A'); ?></strong></p>
                    <p><span>Center</span><strong><?= htmlspecialchars($cen['traningpartner'] ?? 'N/A'); ?></strong></p>
                    <p><span>Session</span><strong><?= htmlspecialchars($ac['session'] ? $ac['session'] : date('Y', strtotime($ac['created']))); ?></strong></p>
                    <p><span>Status</span><strong class="<?= $ac['status'] ? 'active' : 'inactive'; ?>"><?= $ac['status'] ? 'Active' : 'Not Active'; ?></strong></p>
                </div>
                <div class="id-photo">
                    <?php if ($hasPhoto) { ?>
                        <img src="<?= htmlspecialchars($photoPath); ?>" alt="Student Photo" class="student-photo">
                    <?php } else { ?>
                        <div class="photo-placeholder">
                            <div class="ph-icon">👤</div>
                            <div class="ph-text">Photo Missing</div>
                            <a href="profile.php" class="ph-link">Upload Image</a>
                        </div>
                    <?php } ?>
                </div>
            </div>
            <div class="id-foot">
                <span>This card is valid only with active IRME enrollment status.</span>
                <img src="images/auth.jpeg" alt="Auth Seal & Sign">
            </div>
        </div>
    </div>
</div>

<?php include('include/footer.php'); ?>

<style>
    .id-card-wrap { display: flex; justify-content: center; }
    .id-card-modern {
        width: 820px;
        background: #fff;
        border-radius: 14px;
        border: 1px solid #dce4f2;
        box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        overflow: hidden;
    }
    .id-card-head {
        background: linear-gradient(90deg, #0f4ea7, #1e6dd8);
        color: #fff;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .id-logo { height: 52px; width: auto; background: #fff; border-radius: 6px; padding: 4px; }
    .id-body { display: flex; justify-content: space-between; gap: 20px; padding: 20px; }
    .id-details { flex: 1; }
    .id-details p { display: flex; justify-content: space-between; border-bottom: 1px dashed #d6deee; margin-bottom: 10px; padding-bottom: 6px; }
    .id-details span { color: #3e4d66; font-weight: 600; }
    .id-details strong { color: #0f2d57; font-weight: 700; text-align: right; max-width: 60%; }
    .id-photo { width: 210px; min-height: 250px; border: 2px solid #d6deee; border-radius: 10px; overflow: hidden; background: #f8faff; }
    .student-photo { width: 100%; height: 100%; object-fit: cover; }
    .photo-placeholder { height: 100%; display: flex; align-items: center; justify-content: center; flex-direction: column; color: #5a6b86; }
    .ph-icon { font-size: 44px; margin-bottom: 8px; }
    .ph-text { font-size: 14px; margin-bottom: 6px; font-weight: 600; }
    .ph-link { font-size: 13px; color: #0f4ea7; font-weight: 600; text-decoration: underline; }
    .id-foot {
        border-top: 1px solid #e7ecf7;
        padding: 12px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        color: #4b5f80;
        font-size: 12px;
    }
    .id-foot img { height: 48px; width: auto; }
    .active { color: #067647; }
    .inactive { color: #b42318; }
    @media print {
        .btn, nav, footer, .alert, .navbar { display: none !important; }
        .id-card-modern { box-shadow: none; border: 1px solid #bbb; }
    }
    @media (max-width: 991px) {
        .id-card-modern { width: 100%; }
        .id-body { flex-direction: column; }
        .id-photo { width: 100%; height: 280px; }
    }
</style>
