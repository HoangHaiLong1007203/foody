<?php
session_start();
require_once('../config/database.php');

// Check if user is NOT logged in
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: login.php');
    exit();
}

// Fix paths to use admin/layouts instead of layouts
require_once __DIR__ . '/layouts/header.php';
require_once __DIR__ . '/layouts/menu.php';  // Changed from sidebar.php to menu.php based on your layout structure
?>

<div class="layout-page">
    <?php require_once __DIR__ . '/layouts/navbar.php'; ?>

    <div class="content-wrapper">
        <!-- Content -->
        <div class="container-xxl flex-grow-1 container-p-y">
            <!-- Dashboard Cards -->
            <div class="row">
                <div class="col-lg-3 col-md-6 col-6 mb-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="card-title d-flex align-items-start justify-content-between">
                                <div class="avatar flex-shrink-0">
                                    <i class="bx bx-cart text-primary"></i>
                                </div>
                            </div>
                            <span class="fw-semibold d-block mb-1">Total Orders</span>
                            <h3 class="card-title mb-2">0</h3>
                            <small class="text-success fw-semibold"><i class="bx bx-up-arrow-alt"></i> +0%</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-6 col-6 mb-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="card-title d-flex align-items-start justify-content-between">
                                <div class="avatar flex-shrink-0">
                                    <i class="bx bx-dollar text-success"></i>
                                </div>
                            </div>
                            <span class="fw-semibold d-block mb-1">Revenue</span>
                            <h3 class="card-title mb-2">$0</h3>
                            <small class="text-success fw-semibold"><i class="bx bx-up-arrow-alt"></i> +0%</small>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-6 mb-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="card-title d-flex align-items-start justify-content-between">
                                <div class="avatar flex-shrink-0">
                                    <i class="bx bx-user text-info"></i>
                                </div>
                            </div>
                            <span class="fw-semibold d-block mb-1">Total Users</span>
                            <h3 class="card-title mb-2">0</h3>
                            <small class="text-success fw-semibold"><i class="bx bx-up-arrow-alt"></i> +0%</small>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-6 mb-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="card-title d-flex align-items-start justify-content-between">
                                <div class="avatar flex-shrink-0">
                                    <i class="bx bx-package text-warning"></i>
                                </div>
                            </div>
                            <span class="fw-semibold d-block mb-1">Total Products</span>
                            <h3 class="card-title mb-2">0</h3>
                            <small class="text-success fw-semibold"><i class="bx bx-up-arrow-alt"></i> +0%</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- / Content -->

        <?php require_once __DIR__ . '/layouts/footer.php'; ?>
    </div>
</div>