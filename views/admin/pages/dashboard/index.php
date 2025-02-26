<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);


try {
    $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
} catch(Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Check authentication
if (!isset($_SESSION['admin_user_id']) || !isset($_SESSION['admin_role'])) {
    header('Location: /views/admin/pages/auth/login.php');
    exit();
}

// Kiểm tra role
if ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'staff') {
    header('Location: /views/admin/pages/auth/login.php?error=unauthorized');
    exit();
}

// Verify session token
$stmt = $pdo->prepare("
    SELECT * FROM Sessions 
    WHERE user_id = ? 
    AND token = ? 
    AND (last_activity > DATE_SUB(NOW(), INTERVAL 2 HOUR))
");
$stmt->execute([$_SESSION['admin_user_id'], $_SESSION['admin_session_token']]);
if (!$stmt->fetch()) {
    session_destroy();
    header('Location: /views/admin/pages/auth/login.php?error=session_expired');
    exit();
}

// Update last activity
$stmt = $pdo->prepare("UPDATE Sessions SET last_activity = NOW() WHERE token = ?");
$stmt->execute([$_SESSION['admin_session_token']]);

$pageTitle = "Dashboard";
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/menu.php';
?>

<!-- Layout page -->
<div class="layout-page">
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/navbar.php'; ?>

    <!-- Content wrapper -->
    <div class="content-wrapper">
        <!-- Content -->
        <div class="container-xxl flex-grow-1 container-p-y">
            <div class="row">
                <?php 
                $statsFile = $_SERVER['DOCUMENT_ROOT'] . '/contents/dashboard/stats.php';
                if (file_exists($statsFile)) {
                    include_once $statsFile;
                } else {
                    echo '<div class="alert alert-danger">Stats file not found</div>';
                }
                ?>
            </div>
        </div>
        <!-- / Content -->

        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/footer.php'; ?>
    </div>
    <!-- / Content wrapper -->
</div>
<!-- / Layout page -->