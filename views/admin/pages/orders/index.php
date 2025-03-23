<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Check authentication
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: /views/admin/auth/login.php');
    exit();
}

$pageTitle = "Quản Lý Đơn Hàng";
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/menu.php';
?>

<style>
    .order-items {
        max-height: 150px;
        overflow-y: auto;
    }
    
    .status-badge {
        text-transform: capitalize;
        padding: 5px 8px;
        font-size: 0.8rem;
        font-weight: 500;
        border-radius: 5px;
    }
    
    .pending { background-color: #ffab7b; color: #663c00; }
    .processing { background-color: #81b0ff; color: #002159; }
    .shipping { background-color: #90e4c5; color: #00513a; }
    .completed { background-color: #7ce7ac; color: #006638; }
    .cancelled { background-color: #ff8389; color: #6b0007; }
    .refunded { background-color: #b3b3cc; color: #333366; }
    
    .swal2-container {
        z-index: 9999 !important;
    }
    
    .swal2-toast-shown .swal2-container {
        right: 1rem;
        top: 1rem;
    }

    .highlighted-row {
        background-color: rgba(255, 220, 40, 0.15);
    }

    .new-order {
        position: relative;
    }

    .new-order::after {
        content: "Mới";
        position: absolute;
        top: 0;
        right: 0;
        background-color: #ff3e1d;
        color: white;
        font-size: 10px;
        padding: 1px 5px;
        border-radius: 3px;
    }

    .order-date {
        white-space: nowrap;
    }

    .hover-actions {
        visibility: hidden;
        opacity: 0;
        transition: visibility 0s, opacity 0.2s linear;
    }

    tr:hover .hover-actions {
        visibility: visible;
        opacity: 1;
    }

    .btn-filter-active {
        background-color: #e7f2ff;
        border-color: #699bff;
        color: #3a70d6;
    }

    .filter-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        font-size: 10px;
        padding: 2px 5px;
    }

    .dashboard-summary {
        margin-bottom: 1.5rem;
    }

    .summary-card {
        border-radius: 0.5rem;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        transition: transform 0.2s;
    }

    .summary-card:hover {
        transform: translateY(-3px);
    }

    .quick-filters {
        display: flex;
        gap: 10px;
        margin-bottom: 15px;
        flex-wrap: wrap;
    }

    .quick-filter-btn {
        white-space: nowrap;
    }

    .custom-tooltip {
        position: relative;
        display: inline-block;
    }

    .custom-tooltip .tooltip-text {
        visibility: hidden;
        width: 200px;
        background-color: #2c3e50;
        color: #fff;
        text-align: center;
        border-radius: 6px;
        padding: 5px;
        position: absolute;
        z-index: 1;
        bottom: 125%;
        left: 50%;
        margin-left: -100px;
        opacity: 0;
        transition: opacity 0.3s;
    }

    .custom-tooltip:hover .tooltip-text {
        visibility: visible;
        opacity: 1;
    }

    .action-icon {
        font-size: 1.2rem;
    }

    .dropdown-menu {
        z-index: 1999 !important;
        position: fixed !important;
    }

    .table td {
        position: relative;
    }

    .btn-icon {
        width: 32px;
        height: 32px;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .action-buttons {
        position: relative;
        display: flex;
        justify-content: flex-start;
    }

    .table-responsive {
        overflow-x: visible !important;
        overflow-y: visible !important;
    }

    /* Payment status badges */
    .payment-badge {
        text-transform: capitalize;
        font-size: 0.75rem;
        font-weight: 500;
        border-radius: 4px;
        padding: 3px 8px;
        transition: all 0.2s;
    }
    
    .payment-badge:hover {
        transform: translateY(-2px);
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .payment-pending { background-color: #ffe0b2; color: #7a4500; }
    .payment-pending_confirmation { background-color: #b2dfdb; color: #004d40; }
    .payment-paid { background-color: #c8e6c9; color: #1b5e20; }
    .payment-failed { background-color: #ffcdd2; color: #b71c1c; }
    .payment-refunded { background-color: #d1c4e9; color: #4527a0; }
    .payment-partially_refunded { background-color: #e1bee7; color: #6a1b9a; }
    
    /* Modal styling for payment info */
    .payment-info-section {
        background-color: #f8f9fa;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
    }
    
    .transaction-list {
        max-height: 300px;
        overflow-y: auto;
    }
    
    .transaction-item {
        padding: 12px;
        border-radius: 6px;
        margin-bottom: 8px;
        background-color: white;
        border-left: 4px solid #dee2e6;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    
    .transaction-success {
        border-left-color: #28a745;
    }
    
    .transaction-failed {
        border-left-color: #dc3545;
    }
    
    .transaction-refund {
        border-left-color: #6f42c1;
    }
</style>

<!-- Layout page -->
<div class="layout-page">
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/navbar.php'; ?>

    <!-- Content wrapper -->
    <div class="content-wrapper">
        <!-- Content -->
        <div class="container-xxl flex-grow-1 container-p-y">
            <!-- Dashboard Summary Stats -->
            <div class="row dashboard-summary">
                <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                    <div class="card summary-card bg-primary bg-opacity-10">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-1 text-nowrap">Đơn hàng theo bộ lọc</h5>
                                    <h3 class="mb-2 fw-bold" id="today-orders">0</h3>
                                    <small class="text-muted" id="today-orders-change"><i class="bx bx-calendar-check"></i> Theo bộ lọc</small>
                                </div>
                                <div class="avatar avatar-lg bg-primary bg-opacity-25 rounded">
                                    <i class="bx bx-shopping-bag text-primary fs-2"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                    <div class="card summary-card bg-success bg-opacity-10">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-1 text-nowrap">Doanh thu theo bộ lọc</h5>
                                    <h3 class="mb-2 fw-bold" id="today-revenue">0₫</h3>
                                    <small class="text-muted" id="today-revenue-change"><i class="bx bx-calendar-check"></i> Theo bộ lọc</small>
                                </div>
                                <div class="avatar avatar-lg bg-success bg-opacity-25 rounded">
                                    <i class="bx bx-money text-success fs-2"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                    <div class="card summary-card bg-warning bg-opacity-10">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-1 text-nowrap">Đơn chờ xử lý</h5>
                                    <h3 class="mb-2 fw-bold" id="pending-orders">0</h3>
                                    <small class="text-muted" id="pending-orders-change">0 đơn cần xử lý ngay</small>
                                </div>
                                <div class="avatar avatar-lg bg-warning bg-opacity-25 rounded">
                                    <i class="bx bx-time-five text-warning fs-2"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                    <div class="card summary-card bg-info bg-opacity-10">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-1 text-nowrap">Đơn hoàn thành</h5>
                                    <h3 class="mb-2 fw-bold" id="completed-orders">0</h3>
                                    <small class="text-muted" id="completed-orders-change">0% tỷ lệ hoàn thành</small>
                                </div>
                                <div class="avatar avatar-lg bg-info bg-opacity-25 rounded">
                                    <i class="bx bx-check-circle text-info fs-2"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <div class="d-flex align-items-center mb-2 mb-md-0">
                            <h5 class="mb-0 me-3">Quản Lý Đơn Hàng</h5>
                            <div id="bulkActions"></div>
                        </div>
                        <div>
                            <button type="button" class="btn btn-outline-secondary me-2" onclick="showDatabaseSchema()">
                                <i class="bx bx-code-alt me-1"></i> Debug
                            </button>
                            <button type="button" class="btn btn-outline-primary me-2" id="exportOrders">
                                <i class="bx bx-export me-1"></i> Xuất Excel
                            </button>
                            <button type="button" class="btn btn-primary" onclick="printInvoices()">
                                <i class="bx bx-printer me-1"></i> In Hóa Đơn
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Quick Filters -->
                    <div class="quick-filters">
                        <button class="btn btn-sm btn-outline-primary quick-filter-btn" onclick="applyQuickFilter('today')">
                            <i class="bx bx-calendar-alt me-1"></i> Hôm nay
                        </button>
                        <button class="btn btn-sm btn-outline-primary quick-filter-btn" onclick="applyQuickFilter('yesterday')">
                            <i class="bx bx-calendar me-1"></i> Hôm qua
                        </button>
                        <button class="btn btn-sm btn-outline-primary quick-filter-btn" onclick="applyQuickFilter('week')">
                            <i class="bx bx-calendar-week me-1"></i> Tuần này
                        </button>
                        <button class="btn btn-sm btn-outline-primary quick-filter-btn" onclick="applyQuickFilter('month')">
                            <i class="bx bx-calendar-check me-1"></i> Tháng này
                        </button>
                        <button class="btn btn-sm btn-outline-warning quick-filter-btn" onclick="applyStatusFilter('pending')">
                            <i class="bx bx-time-five me-1"></i> Chờ xử lý
                        </button>
                        <button class="btn btn-sm btn-outline-info quick-filter-btn" onclick="applyStatusFilter('processing')">
                            <i class="bx bx-cog me-1"></i> Đang xử lý
                        </button>
                        <button class="btn btn-sm btn-outline-info quick-filter-btn" onclick="applyStatusFilter('shipping')">
                            <i class="bx bx-package me-1"></i> Đang giao
                        </button>
                        <button class="btn btn-sm btn-outline-success quick-filter-btn" onclick="applyStatusFilter('completed')">
                            <i class="bx bx-check-circle me-1"></i> Hoàn thành
                        </button>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-8">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input type="text" class="form-control" id="searchInput" placeholder="Tìm theo mã đơn, tên khách hàng, email, số điện thoại...">
                                <button class="btn btn-outline-primary" type="button" onclick="loadOrders(1)">Tìm kiếm</button>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="position-relative">
                                <select class="form-select" id="statusFilter" onchange="loadOrders(1)">
                                    <option value="">Tất cả trạng thái</option>
                                    <option value="pending">Chờ xử lý</option>
                                    <option value="processing">Đang xử lý</option>
                                    <option value="shipping">Đang giao</option>
                                    <option value="completed">Hoàn thành</option>
                                    <option value="cancelled">Đã hủy</option>
                                    <option value="refunded">Hoàn tiền</option>
                                </select>
                                <span class="badge bg-danger filter-badge d-none" id="statusFilterBadge">!</span>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="pageSizeSelect" onchange="loadOrders(1)">
                                <option value="10">10 đơn/trang</option>
                                <option value="25">25 đơn/trang</option>
                                <option value="50">50 đơn/trang</option>
                                <option value="100">100 đơn/trang</option>
                            </select>
                        </div>
                        <!-- Thêm vào phần ngay sau các bộ lọc hiện có -->
                       
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text">Từ ngày</span>
                                <input type="date" class="form-control" id="dateFrom">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text">Đến ngày</span>
                                <input type="date" class="form-control" id="dateTo">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex">
                                <button class="btn btn-primary flex-grow-1 me-2" onclick="loadOrders(1)">Áp dụng bộ lọc</button>
                                <button class="btn btn-outline-secondary" onclick="resetFilters()">
                                    <i class="bx bx-reset"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Thêm input ẩn để lưu trạng thái thanh toán cho bộ lọc -->
                    <input type="hidden" id="paymentStatusFilter" value="">

                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="selectAll">
                                        </div>
                                    </th>
                                    <th width="10%">Mã đơn hàng</th>
                                    <th width="20%">Khách hàng</th>
                                    <th width="15%">Ngày đặt</th>
                                    <th width="15%">Tổng tiền</th>
                                    <th width="15%">Trạng thái</th>
                                    <th width="20%">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="ordersTable"></tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="row mt-4">
                        <div class="col-sm-12 col-md-5">
                            <div class="dataTables_info" id="pagination-info"></div>
                        </div>
                        <div class="col-sm-12 col-md-7">
                            <div class="dataTables_paginate paging_simple_numbers" id="pagination-controls">
                                <ul class="pagination justify-content-end"></ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Details Modal -->
            <div class="modal fade" id="orderModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Chi Tiết Đơn Hàng</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body" id="orderDetails">
                            <div class="row mb-3">
                                <div class="col-12">
                                    <div class="alert alert-primary d-flex align-items-center" role="alert" id="order-status-alert">
                                        <i class="bx bx-info-circle me-2 fs-4"></i>
                                        <div>
                                            Đơn hàng đang ở trạng thái <span class="fw-bold" id="current-status-text">đang xử lý</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="fw-semibold"><i class="bx bx-receipt text-primary me-1"></i> Thông Tin Đơn Hàng</h6>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Mã đơn hàng:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext fw-bold" id="detail-order-id"></p>
                                        </div>
                                    </div>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Ngày đặt:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-order-date"></p>
                                        </div>
                                    </div>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Phương thức:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-payment-method"></p>
                                        </div>
                                    </div>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Trạng thái TT:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-payment-status"></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fw-semibold"><i class="bx bx-user text-primary me-1"></i> Thông Tin Khách Hàng</h6>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Họ tên:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-customer-name"></p>
                                        </div>
                                    </div>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Email:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-customer-email"></p>
                                        </div>
                                    </div>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Số điện thoại:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-customer-phone"></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <h6 class="fw-semibold"><i class="bx bx-map text-primary me-1"></i> Địa Chỉ Giao Hàng</h6>
                                    <div class="card p-3" id="detail-shipping-address">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fw-semibold"><i class="bx bx-credit-card text-primary me-1"></i> Địa Chỉ Thanh Toán</h6>
                                    <div class="card p-3" id="detail-billing-address">
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-3">
                                <div class="col-12">
                                    <h6 class="fw-semibold"><i class="bx bx-package text-primary me-1"></i> Sản Phẩm Đã Mua</h6>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Sản phẩm</th>
                                                    <th>Biến thể</th>
                                                    <th>Đơn giá</th>
                                                    <th>Số lượng</th>
                                                    <th>Thành tiền</th>
                                                </tr>
                                            </thead>
                                            <tbody id="detail-order-items">
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <h6 class="fw-semibold"><i class="bx bx-message-square-detail text-primary me-1"></i> Ghi chú</h6>
                                    <textarea class="form-control" id="detail-order-notes" rows="4" readonly></textarea>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fw-semibold"><i class="bx bx-receipt text-primary me-1"></i> Tổng Thanh Toán</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <tbody>
                                                <tr>
                                                    <td>Tạm tính:</td>
                                                    <td class="text-end" id="detail-subtotal"></td>
                                                </tr>
                                                <tr>
                                                    <td>Phí vận chuyển:</td>
                                                    <td class="text-end" id="detail-shipping"></td>
                                                </tr>
                                                <tr>
                                                    <td>Thuế:</td>
                                                    <td class="text-end" id="detail-tax"></td>
                                                </tr>
                                                <tr>
                                                    <td>Giảm giá:</td>
                                                    <td class="text-end" id="detail-discount"></td>
                                                </tr>
                                                <tr>
                                                    <td class="fw-bold fs-6">Tổng cộng:</td>
                                                    <td class="text-end fw-bold fs-6" id="detail-total"></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col-md-12">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6 class="mb-0 fw-semibold"><i class="bx bx-transfer-alt text-primary me-1"></i> Cập Nhật Trạng Thái</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-8">
                                                    <select class="form-select" id="update-status">
                                                        <option value="pending">Chờ xử lý</option>
                                                        <option value="processing">Đang xử lý</option>
                                                        <option value="shipping">Đang giao hàng</option>
                                                        <option value="completed">Hoàn thành</option>
                                                        <option value="cancelled">Đã hủy</option>
                                                        <option value="refunded">Hoàn tiền</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <button type="button" class="btn btn-primary w-100" onclick="updateOrderStatus()">
                                                        <i class="bx bx-check me-1"></i> Cập nhật
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <div class="row w-100">
                                <div class="col-md-6 mb-2 mb-md-0">
                                    <button type="button" class="btn btn-outline-danger w-100" onclick="showCancelConfirmation()">
                                        <i class="bx bx-x-circle me-1"></i> Hủy đơn hàng
                                    </button>
                                </div>
                                <div class="col-md-6 d-flex gap-2">
                                    <button type="button" class="btn btn-secondary flex-fill" data-bs-dismiss="modal">Đóng</button>
                                    <button type="button" class="btn btn-primary flex-fill" onclick="printOrder()">
                                        <i class="bx bx-printer me-1"></i> In hóa đơn
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Details Modal -->
            <div class="modal fade" id="paymentModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Chi Tiết Thanh Toán</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body" id="paymentDetails">
                            <div class="row mb-3">
                                <div class="col-12">
                                    <div class="alert alert-primary d-flex align-items-center" role="alert" id="payment-status-alert">
                                        <i class="bx bx-info-circle me-2 fs-4"></i>
                                        <div>
                                            Trạng thái thanh toán: <span class="fw-bold" id="current-payment-status">đang xử lý</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <h6 class="fw-semibold"><i class="bx bx-receipt text-primary me-1"></i> Thông Tin Đơn Hàng</h6>
                                    <div class="mb-2 row">
                                        <label class="col-md-4 col-form-label">Mã đơn hàng:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext fw-bold" id="payment-order-id"></p>
                                        </div>
                                    </div>
                                    <div class="mb-2 row">
                                        <label class="col-md-4 col-form-label">Tổng tiền:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="payment-order-total"></p>
                                        </div>
                                    </div>
                                    <div class="mb-2 row">
                                        <label class="col-md-4 col-form-label">Ngày đặt:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="payment-order-date"></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fw-semibold"><i class="bx bx-credit-card text-primary me-1"></i> Thông Tin Thanh Toán</h6>
                                    <div class="mb-2 row">
                                        <label class="col-md-4 col-form-label">Phương thức:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="payment-method"></p>
                                        </div>
                                    </div>
                                    <div class="mb-2 row">
                                        <label class="col-md-4 col-form-label">Trạng thái TT:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="payment-status"></p>
                                        </div>
                                    </div>
                                    <div class="mb-2 row" id="payment-last-update-row">
                                        <label class="col-md-4 col-form-label">Cập nhật:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="payment-last-update"></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="transaction-list mb-4">
                                <h6 class="fw-semibold mb-3"><i class="bx bx-transfer-alt text-primary me-1"></i> Lịch sử giao dịch</h6>
                                <div id="transaction-history">
                                    <div class="text-center py-3">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Đang tải...</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4" id="bank-transfer-info" style="display:none;">
                                <h6 class="fw-semibold mb-3"><i class="bx bx-bank text-primary me-1"></i> Thông tin chuyển khoản</h6>
                                <div class="payment-info-section" id="bank-transfer-details">
                                </div>
                            </div>

                            <div class="row mt-4">
                                <div class="col-md-12">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6 class="mb-0 fw-semibold"><i class="bx bx-transfer-alt text-primary me-1"></i> Cập Nhật Trạng Thái Thanh Toán</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-8">
                                                    <select class="form-select" id="update-payment-status">
                                                        <option value="pending">Chờ thanh toán</option>
                                                        <option value="pending_confirmation">Chờ xác nhận</option>
                                                        <option value="paid">Đã thanh toán</option>
                                                        <option value="failed">Thanh toán thất bại</option>
                                                        <option value="refunded">Đã hoàn tiền</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <button type="button" class="btn btn-primary w-100" onclick="updatePaymentStatus()">
                                                        <i class="bx bx-check me-1"></i> Cập nhật
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <div class="row w-100">
                                <div class="col-md-6 mb-2 mb-md-0">
                                    <button type="button" class="btn btn-outline-danger w-100" id="btnRefundPayment" onclick="showRefundForm()">
                                        <i class="bx bx-revision me-1"></i> Hoàn tiền
                                    </button>
                                </div>
                                <div class="col-md-6 d-flex gap-2">
                                    <button type="button" class="btn btn-secondary flex-fill" data-bs-dismiss="modal">Đóng</button>
                                    <a href="#" id="btnViewAllPayments" class="btn btn-primary flex-fill" target="_blank">
                                        <i class="bx bx-list-ul me-1"></i> Quản lý thanh toán
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Refund Modal -->
            <div class="modal fade" id="refundModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Hoàn tiền đơn hàng</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form id="refundForm">
                                <input type="hidden" id="refund-order-id">
                                <input type="hidden" id="refund-transaction-id">
                                
                                <div class="mb-3">
                                    <label for="refund-amount" class="form-label">Số tiền hoàn lại</label>
                                    <div class="input-group">
                                        <input type="number" class="form-control" id="refund-amount" required min="0">
                                        <span class="input-group-text">VNĐ</span>
                                    </div>
                                    <div class="form-text">Số tiền hoàn lại không được vượt quá tổng tiền đơn hàng</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="refund-reason" class="form-label">Lý do hoàn tiền</label>
                                    <select class="form-select" id="refund-reason" required>
                                        <option value="">-- Chọn lý do --</option>
                                        <option value="customer_request">Theo yêu cầu khách hàng</option>
                                        <option value="out_of_stock">Hết hàng</option>
                                        <option value="shipping_error">Lỗi vận chuyển</option>
                                        <option value="wrong_item">Sản phẩm không đúng</option>
                                        <option value="damaged">Sản phẩm hư hỏng</option>
                                        <option value="other">Lý do khác</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3" id="other-reason-container" style="display:none;">
                                    <label for="other-reason" class="form-label">Lý do cụ thể</label>
                                    <textarea class="form-control" id="other-reason" rows="3"></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="admin-note" class="form-label">Ghi chú nội bộ</label>
                                    <textarea class="form-control" id="admin-note" rows="3"></textarea>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                            <button type="button" class="btn btn-danger" onclick="processRefund()">Xác nhận hoàn tiền</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/footer.php'; ?>
    </div>
</div>

<script>
// Add debounce function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Cải tiến hàm tải dữ liệu thống kê
function loadSummaryStats() {
    // Hiển thị trạng thái đang tải
    document.getElementById('today-orders').innerHTML = '<div class="spinner-border spinner-border-sm" role="status"></div>';
    document.getElementById('today-revenue').innerHTML = '<div class="spinner-border spinner-border-sm" role="status"></div>';
    document.getElementById('pending-orders').innerHTML = '<div class="spinner-border spinner-border-sm" role="status"></div>';
    document.getElementById('completed-orders').innerHTML = '<div class="spinner-border spinner-border-sm" role="status"></div>';
    
    // Lấy các tham số lọc hiện tại
    const search = document.getElementById('searchInput').value;
    const status = document.getElementById('statusFilter').value;
    const dateFrom = document.getElementById('dateFrom').value;
    const dateTo = document.getElementById('dateTo').value;
    
    // Gửi yêu cầu với các tham số lọc
    fetch(`/api/orders.php?action=summary&search=${encodeURIComponent(search)}&status=${status}&date_from=${dateFrom}&date_to=${dateTo}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.status === 'success') {
                console.log("Summary data:", data);
                updateSummaryCards(data, dateFrom, dateTo);
            } else {
                throw new Error(data.message || 'Không thể tải thống kê đơn hàng');
            }
        })
        .catch(error => {
            console.error('Lỗi tải thống kê:', error);
            // Nếu API không hoạt động, tạo thống kê từ dữ liệu bảng hiện tại
            generateSummaryFromTableData();
        });
}

// Cập nhật giao diện thẻ tóm tắt
function updateSummaryCards(data, dateFrom, dateTo) {
    // Cập nhật tiêu đề thẻ nếu có bộ lọc
    updateSummaryCardTitles(dateFrom, dateTo);
    
    // Cập nhật số đơn hàng
    document.getElementById('today-orders').textContent = data.filtered_orders || 0;
    document.getElementById('pending-orders').textContent = data.pending_orders || 0;
    document.getElementById('completed-orders').textContent = data.completed_orders || 0;
    
    // Định dạng doanh thu
    document.getElementById('today-revenue').textContent = formatCurrency(data.filtered_revenue || 0);
    
    // Cập nhật phần trăm và thông tin bổ sung
    document.getElementById('today-orders-change').innerHTML = 
        `<span class="text-muted">
            <i class="bx bx-calendar-check"></i> Theo bộ lọc
         </span>`;
    
    document.getElementById('today-revenue-change').innerHTML = 
        `<span class="text-muted">
            <i class="bx bx-calendar-check"></i> Theo bộ lọc
         </span>`;
    
    // Cập nhật thông tin đơn chờ xử lý
    document.getElementById('pending-orders-change').innerHTML = 
        `<span class="${data.urgent_orders > 0 ? 'text-warning' : 'text-muted'}">
            <i class="bx bx-time"></i> ${data.urgent_orders || 0}
         </span> đơn cần xử lý ngay`;
    
    // Tính tỷ lệ hoàn thành
    const completionRate = data.total_orders > 0 
        ? (data.completed_orders / data.total_orders * 100).toFixed(1) 
        : 0;
    
    document.getElementById('completed-orders-change').innerHTML = 
        `<span class="text-info">
            <i class="bx bx-pie-chart-alt"></i> ${completionRate}%
         </span> tỷ lệ hoàn thành`;
}

// Hàm mới: Cập nhật tiêu đề thẻ thống kê dựa trên bộ lọc
function updateSummaryCardTitles(dateFrom, dateTo) {
    const hasDateFilter = dateFrom || dateTo;
    const statusFilter = document.getElementById('statusFilter').value;
    const searchFilter = document.getElementById('searchInput').value;
    
    // Thẻ đơn hàng
    const orderCardTitle = document.querySelector('.dashboard-summary .col-lg-3:nth-child(1) h5.card-title');
    if (orderCardTitle) {
        orderCardTitle.textContent = hasDateFilter || statusFilter || searchFilter 
            ? "Đơn hàng theo bộ lọc" 
            : "Đơn hàng hôm nay";
    }
    
    // Thẻ doanh thu
    const revenueCardTitle = document.querySelector('.dashboard-summary .col-lg-3:nth-child(2) h5.card-title');
    if (revenueCardTitle) {
        revenueCardTitle.textContent = hasDateFilter || statusFilter || searchFilter 
            ? "Doanh thu theo bộ lọc" 
            : "Doanh thu hôm nay";
    }
}

// Tạo thống kê từ dữ liệu bảng hiện có - sửa để phản ánh dữ liệu đã lọc
function generateSummaryFromTableData() {
    console.log("Tạo thống kê từ dữ liệu bảng...");
    
    const rows = document.querySelectorAll('#ordersTable tr');
    const dateFrom = document.getElementById('dateFrom').value;
    const dateTo = document.getElementById('dateTo').value;
    
    // Đặt giá trị mặc định
    const summaryData = {
        filtered_orders: rows.length,
        filtered_revenue: 0,
        pending_orders: 0,
        completed_orders: 0,
        total_orders: rows.length,
        urgent_orders: 0
    };
    
    // Đếm đơn hàng theo trạng thái và doanh thu
    rows.forEach(row => {
        try {
            // Lấy trạng thái đơn hàng
            const statusCell = row.querySelector('td:nth-child(6)');
            if (statusCell) {
                const statusText = statusCell.textContent.toLowerCase();
                if (statusText.includes('chờ xử lý')) {
                    summaryData.pending_orders++;
                    summaryData.urgent_orders++;
                }
                if (statusText.includes('hoàn thành')) {
                    summaryData.completed_orders++;
                }
            }
            
            // Tính tổng doanh thu
            const amountCell = row.querySelector('td:nth-child(5)');
            if (amountCell) {
                const amountText = amountCell.querySelector('span').textContent;
                const amount = parseVietnameseCurrency(amountText);
                summaryData.filtered_revenue += amount;
            }
        } catch (e) {
            console.error("Lỗi khi phân tích dữ liệu đơn hàng:", e);
        }
    });
    
    // Cập nhật thẻ tóm tắt
    updateSummaryCards(summaryData, dateFrom, dateTo);
}

// Add error handling and debug code
function loadOrders(page = 1) {
    const search = document.getElementById('searchInput').value;
    const status = document.getElementById('statusFilter').value;
    const limit = document.getElementById('pageSizeSelect').value;
    const dateFrom = document.getElementById('dateFrom').value;
    const dateTo = document.getElementById('dateTo').value;
    
    // Show loading indicator
    document.getElementById('ordersTable').innerHTML = '<tr><td colspan="7" class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Đang tải...</span></div></td></tr>';
    
    fetch(`/api/orders.php?action=list&page=${page}&limit=${limit}&search=${encodeURIComponent(search)}&status=${status}&date_from=${dateFrom}&date_to=${dateTo}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`Lỗi HTTP! Trạng thái: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log("API Response:", data); // Debug the response
            
            if (data.status === 'success') {
                const tbody = document.getElementById('ordersTable');
                
                if (data.data && data.data.length > 0) {
                    tbody.innerHTML = data.data.map(order => {
                        // Kiểm tra đơn hàng trong ngày
                        const orderDate = new Date(order.created_at);
                        const isOrderToday = isToday(orderDate);
                        const rowClass = isOrderToday ? 'highlighted-row' : '';
                        const isNewClass = isOrderToday ? 'new-order' : '';
                        
                        // Translate status to Vietnamese
                        const statusText = {
                            'pending': 'Chờ xử lý',
                            'processing': 'Đang xử lý',
                            'shipping': 'Đang giao',
                            'completed': 'Hoàn thành',
                            'cancelled': 'Đã hủy',
                            'refunded': 'Hoàn tiền'
                        };
                        
                        // Translate payment status to Vietnamese
                        const paymentStatusText = {
                            'pending': 'Chưa thanh toán',
                            'paid': 'Đã thanh toán',
                            'failed': 'Thanh toán thất bại',
                            'refunded': 'Đã hoàn tiền'
                        };
                        
                        return `
                            <tr class="${rowClass} ${isNewClass}">
                                <td>
                                    <div class="form-check">
                                        <input class="form-check-input order-checkbox" type="checkbox" value="${order.order_id}">
                                    </div>
                                </td>
                                <td>
                                    <strong>#${order.order_number || order.order_code || order.order_id}</strong>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span>${order.customer_name || order.shipping_name || 'Không có tên'}</span>
                                        <small class="text-muted">${order.email || order.shipping_email || 'Không có email'}</small>
                                    </div>
                                </td>
                                <td class="order-date">
                                    <div class="d-flex flex-column">
                                        <span>${formatDate(order.created_at)}</span>
                                        <small class="text-muted">${formatTime(order.created_at)}</small>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="fw-semibold">${formatCurrency(order.total_amount || order.total)}</span>
                                        <small class="text-muted">${order.items_count || 0} sản phẩm</small>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <span class="badge ${order.status} status-badge">${statusText[order.status] || order.status}</span>
                                        <span class="badge payment-badge payment-${order.payment_status || 'pending'}" onclick="viewPaymentDetails(${order.order_id})" style="cursor: pointer;">
                                            ${paymentStatusText[order.payment_status] || order.payment_status || 'Chưa thanh toán'}
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex action-buttons">
                                        <button type="button" class="btn btn-icon btn-sm btn-primary me-2" 
                                                onclick="viewOrderDetails(${order.order_id})" title="Xem chi tiết">
                                            <i class="bx bx-show action-icon"></i>
                                        </button>
                                        <button type="button" class="btn btn-icon btn-sm btn-info me-2" 
                                                onclick="printSingleOrder(${order.order_id})" title="In hóa đơn">
                                            <i class="bx bx-printer action-icon"></i>
                                        </button>
                                        
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        `;
                    }).join('');
                } else {
                    // No orders found
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center">Không tìm thấy đơn hàng nào phù hợp với điều kiện tìm kiếm</td></tr>';
                }

                // Update pagination
                updatePagination(data.pagination);
                updateBulkActions();
            } else {
                throw new Error(data.message || 'Đã xảy ra lỗi không xác định');
            }
            
            // Khi đã tải xong đơn hàng, cập nhật lại thống kê dựa trên bộ lọc hiện tại
            loadSummaryStats();
        })
        .catch(error => {
            console.error("Lỗi khi tải đơn hàng:", error);
            document.getElementById('ordersTable').innerHTML = 
                `<tr><td colspan="7" class="text-center text-danger">
                    Lỗi tải đơn hàng: ${error.message}. Vui lòng thử lại hoặc liên hệ hỗ trợ.
                </td></tr>`;
            
            // Show error notification
            Swal.fire({
                icon: 'error',
                title: 'Lỗi Tải Đơn Hàng',
                text: error.message,
                footer: '<a href="javascript:void(0);" onclick="checkDatabaseConnection()">Kiểm tra kết nối cơ sở dữ liệu</a>'
            });
        });
}

// Add a function to check database connection
function checkDatabaseConnection() {
    fetch('/api/orders.php?action=check-connection')
        .then(response => response.json())
        .then(data => {
            Swal.fire({
                icon: data.status === 'success' ? 'success' : 'error',
                title: 'Database Connection',
                text: data.message
            });
        })
        .catch(error => {
            Swal.fire({
                icon: 'error',
                title: 'Connection Test Failed',
                text: error.message
            });
        });
}

// Cải tiến định dạng thời gian
function formatDate(dateString) {
    try {
        if (!dateString) return 'N/A';
        
        const date = new Date(dateString);
        if (isNaN(date.getTime())) return 'N/A';
        
        // Định dạng dd/mm/yyyy
        const day = date.getDate().toString().padStart(2, '0');
        const month = (date.getMonth() + 1).toString().padStart(2, '0');
        const year = date.getFullYear();
        
        return `${day}/${month}/${year}`;
    } catch (error) {
        console.error("Lỗi định dạng ngày:", error);
        return 'N/A';
    }
}

function formatTime(dateString) {
    try {
        if (!dateString) return 'N/A';
        
        const date = new Date(dateString);
        if (isNaN(date.getTime())) return 'N/A';
        
        // Định dạng hh:mm
        const hours = date.getHours().toString().padStart(2, '0');
        const minutes = date.getMinutes().toString().padStart(2, '0');
        
        return `${hours}:${minutes}`;
    } catch (error) {
        console.error("Lỗi định dạng giờ:", error);
        return 'N/A';
    }
}

function formatDateTime(dateString) {
    try {
        if (!dateString) return 'N/A';
        
        const date = new Date(dateString);
        if (isNaN(date.getTime())) return 'N/A';
        
        // Kết hợp ngày và giờ
        return `${formatDate(dateString)} ${formatTime(dateString)}`;
    } catch (error) {
        console.error("Lỗi định dạng ngày giờ:", error);
        return 'N/A';
    }
}

function formatCurrency(amount) {
    try {
        if (amount === null || amount === undefined) {
            return '0 đ';
        }
        return new Intl.NumberFormat('vi-VN', {
            style: 'currency',
            currency: 'VND'
        }).format(amount);
    } catch (error) {
        console.error("Error formatting currency:", error);
        return 'Error';
    }
}

// Update formatAddress function to handle errors
function formatAddress(address) {
    if (!address) return 'No address provided';
    
    try {
        if (typeof address === 'string') {
            address = JSON.parse(address);
        }
        
        let formattedAddress = '';
        if (address.name) formattedAddress += `<div>${address.name}</div>`;
        if (address.address_line1) formattedAddress += `<div>${address.address_line1}</div>`;
        if (address.address_line2) formattedAddress += `<div>${address.address_line2}</div>`;
        if (address.city && address.state) formattedAddress += `<div>${address.city}, ${address.state}</div>`;
        if (address.postal_code) formattedAddress += `<div>${address.postal_code}</div>`;
        if (address.country) formattedAddress += `<div>${address.country}</div>`;
        if (address.phone) formattedAddress += `<div>${address.phone}</div>`;
        
        return formattedAddress || 'No address details provided';
    } catch (error) {
        console.error("Error formatting address:", error, address);
        return 'Error formatting address';
    }
}

// View order details
function viewOrderDetails(orderId) {
    fetch(`/api/orders.php?action=detail&order_id=${orderId}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const order = data.data;
                
                // Fill order information
                document.getElementById('detail-order-id').textContent = `#${order.order_number}`;
                document.getElementById('detail-order-date').textContent = formatDateTime(order.created_at);
                document.getElementById('detail-payment-method').textContent = order.payment_method;
                document.getElementById('detail-payment-status').textContent = order.payment_status;

                // Fill customer information
                document.getElementById('detail-customer-name').textContent = order.customer_name;
                document.getElementById('detail-customer-email').textContent = order.email;
                document.getElementById('detail-customer-phone').textContent = order.phone;

                // Fill addresses
                document.getElementById('detail-shipping-address').innerHTML = formatAddress(order.shipping_address);
                document.getElementById('detail-billing-address').innerHTML = formatAddress(order.billing_address);

                // Fill order items
                document.getElementById('detail-order-items').innerHTML = order.items.map(item => `
                    <tr>
                        <td>${item.product_name}</td>
                        <td>${item.variant_name || '-'}</td>
                        <td>${formatCurrency(item.price)}</td>
                        <td>${item.quantity}</td>
                        <td>${formatCurrency(item.price * item.quantity)}</td>
                    </tr>
                `).join('');

                // Fill order notes
                document.getElementById('detail-order-notes').value = order.notes || 'No notes';

                // Fill order summary
                document.getElementById('detail-subtotal').textContent = formatCurrency(order.subtotal);
                document.getElementById('detail-shipping').textContent = formatCurrency(order.shipping_fee);
                document.getElementById('detail-tax').textContent = formatCurrency(order.tax);
                document.getElementById('detail-discount').textContent = formatCurrency(order.discount);
                document.getElementById('detail-total').textContent = formatCurrency(order.total_amount);

                // Set current status in dropdown
                document.getElementById('update-status').value = order.status;

                // Store order ID for update function
                document.getElementById('update-status').setAttribute('data-order-id', orderId);

                // Show modal
                new bootstrap.Modal(document.getElementById('orderModal')).show();
            }
        });
}

// Update order status
function updateOrderStatus() {
    const orderId = document.getElementById('update-status').getAttribute('data-order-id');
    const status = document.getElementById('update-status').value;
    
    updateOrderStatusRequest(orderId, status);
}

// Quick status update from dropdown
function updateOrderStatusQuick(orderId, status) {
    updateOrderStatusRequest(orderId, status);
}

// Common status update function
function updateOrderStatusRequest(orderId, status) {
    fetch('/api/orders.php?action=update-status', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ order_id: orderId, status: status })
    })
    .then(response => response.json())
    .then(result => {
        if (result.status === 'success') {
            loadOrders(getCurrentPage());
            
            Swal.fire({
                icon: 'success',
                title: 'Status Updated',
                text: result.message,
                timer: 1500,
                showConfirmButton: false
            });
            
            // Close modal if it's open
            const orderModal = bootstrap.Modal.getInstance(document.getElementById('orderModal'));
            if (orderModal) {
                orderModal.hide();
            }
        } else {
            throw new Error(result.message);
        }
    })
    .catch(error => {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: error.message
        });
    });
}

// Print single order invoice
function printSingleOrder(orderId) {
    window.open(`/views/admin/pages/orders/invoice.php?order_id=${orderId}`, '_blank');
}

// Print current order invoice
function printOrder() {
    const orderId = document.getElementById('update-status').getAttribute('data-order-id');
    printSingleOrder(orderId);
}

// Print selected orders
function printInvoices() {
    const selectedIds = Array.from(document.querySelectorAll('.order-checkbox:checked'))
        .map(checkbox => checkbox.value);
    
    if (selectedIds.length === 0) {
        Swal.fire({
            icon: 'info',
            title: 'No Orders Selected',
            text: 'Please select at least one order to print.',
        });
        return;
    }
    
    selectedIds.forEach(id => {
        printSingleOrder(id);
    });
}

// Cải tiến hàm áp dụng bộ lọc nhanh
function applyQuickFilter(filterType) {
    const today = new Date();
    const dateFrom = document.getElementById('dateFrom');
    const dateTo = document.getElementById('dateTo');
    
    // Reset status filter
    document.getElementById('statusFilter').value = '';
    
    switch(filterType) {
        case 'today':
            dateFrom.valueAsDate = today;
            dateTo.valueAsDate = today;
            break;
        case 'yesterday':
            const yesterday = new Date();
            yesterday.setDate(today.getDate() - 1);
            dateFrom.valueAsDate = yesterday;
            dateTo.valueAsDate = yesterday;
            break;
        case 'week':
            const startOfWeek = new Date(today);
            startOfWeek.setDate(today.getDate() - today.getDay()); // Đầu tuần (Chủ nhật)
            dateFrom.valueAsDate = startOfWeek;
            dateTo.valueAsDate = today;
            break;
        case 'month':
            const startOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
            dateFrom.valueAsDate = startOfMonth;
            dateTo.valueAsDate = today;
            break;
    }
    
    // Highlight active filter button
    document.querySelectorAll('.quick-filter-btn').forEach(btn => {
        btn.classList.remove('btn-filter-active');
    });
    event.target.closest('.quick-filter-btn').classList.add('btn-filter-active');
    
    // Load orders with new filter
    loadOrders(1);
}

// Cải tiến hàm áp dụng bộ lọc trạng thái
function applyStatusFilter(status) {
    document.getElementById('statusFilter').value = status;
    
    // Highlight active filter button
    document.querySelectorAll('.quick-filter-btn').forEach(btn => {
        btn.classList.remove('btn-filter-active');
    });
    event.target.closest('.quick-filter-btn').classList.add('btn-filter-active');
    
    // Show filter badge
    const badge = document.getElementById('statusFilterBadge');
    if (badge) {
        badge.classList.remove('d-none');
    }
    
    // Load orders with new filter
    loadOrders(1);
}

// Cải tiến hàm reset bộ lọc
function resetFilters() {
    // Reset search
    document.getElementById('searchInput').value = '';
    
    // Reset status filter
    document.getElementById('statusFilter').value = '';
    const badge = document.getElementById('statusFilterBadge');
    if (badge) {
        badge.classList.add('d-none');
    }
    
    // Reset date filter - set to last 30 days
    const today = new Date();
    const thirtyDaysAgo = new Date();
    thirtyDaysAgo.setDate(today.getDate() - 30);
    
    document.getElementById('dateFrom').valueAsDate = thirtyDaysAgo;
    document.getElementById('dateTo').valueAsDate = today;
    
    // Reset active filter button highlighting
    document.querySelectorAll('.quick-filter-btn').forEach(btn => {
        btn.classList.remove('btn-filter-active');
    });
    
    // Load orders with reset filters
    loadOrders(1);
    
    // Show toast notification
    Swal.fire({
        icon: 'info',
        title: 'Bộ lọc đã được đặt lại',
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000
    });
}

// Sửa chức năng xuất Excel
document.getElementById('exportOrders').addEventListener('click', function() {
    // Hiển thị thông báo đang xử lý
    Swal.fire({
        title: 'Đang chuẩn bị xuất file',
        html: 'Vui lòng đợi trong giây lát...',
        timerProgressBar: true,
        didOpen: () => {
            Swal.showLoading();
        },
        allowOutsideClick: false
    });
    
    const search = document.getElementById('searchInput').value;
    const status = document.getElementById('statusFilter').value;
    const dateFrom = document.getElementById('dateFrom').value;
    const dateTo = document.getElementById('dateTo').value;
    
    // Tạo URL với các tham số lọc
    const exportURL = `/api/orders.php?action=export&search=${encodeURIComponent(search)}&status=${status}&date_from=${dateFrom}&date_to=${dateTo}`;
    
    // Kiểm tra API trước khi mở URL
    fetch(exportURL, { method: 'HEAD' })
        .then(response => {
            if (!response.ok) {
                throw new Error('Có lỗi xảy ra khi chuẩn bị xuất file');
            }
            
            Swal.close();
            window.open(exportURL, '_blank');
        })
        .catch(error => {
            Swal.fire({
                icon: 'error',
                title: 'Lỗi xuất Excel',
                text: error.message
            });
        });
});

// Helper functions
function getCurrentPage() {
    const activePage = document.querySelector('.pagination .active a');
    return activePage ? parseInt(activePage.textContent) : 1;
}

function updatePagination(pagination) {
    // Update info
    const info = document.getElementById('pagination-info');
    const start = ((pagination.page - 1) * pagination.limit) + 1;
    const end = Math.min(start + pagination.limit - 1, pagination.total);
    info.textContent = `Hiển thị ${start} đến ${end} trên tổng số ${pagination.total} đơn hàng`;

    // Update controls
    const paginationEl = document.getElementById('pagination-controls').querySelector('ul');
    let html = '';

    // Previous button
    html += `
        <li class="page-item ${pagination.page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadOrders(${pagination.page - 1})" title="Trang trước">
                <i class="bx bx-chevrons-left"></i>
            </a>
        </li>
    `;

    // Page numbers
    for (let i = 1; i <= pagination.total_pages; i++) {
        if (
            i === 1 || 
            i === pagination.total_pages || 
            (i >= pagination.page - 2 && i <= pagination.page + 2)
        ) {
            html += `
                <li class="page-item ${i === pagination.page ? 'active' : ''}">
                    <a class="page-link" href="javascript:void(0);" onclick="loadOrders(${i})">${i}</a>
                </li>
            `;
        } else if (i === pagination.page - 3 || i === pagination.page + 3) {
            html += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
        }
    }

    // Next button
    html += `
        <li class="page-item ${pagination.page === pagination.total_pages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadOrders(${pagination.page + 1})" title="Trang sau">
                <i class="bx bx-chevrons-right"></i>
            </a>
        </li>
    `;

    paginationEl.innerHTML = html;
}

// Select all checkboxes
function toggleSelectAll() {
    const selectAllCheckbox = document.getElementById('selectAll');
    const orderCheckboxes = document.querySelectorAll('.order-checkbox');
    
    orderCheckboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
    });
    
    updateBulkActions();
}

// Update bulk actions display
function updateBulkActions() {
    const selectedCount = document.querySelectorAll('.order-checkbox:checked').length;
    const bulkActionsDiv = document.getElementById('bulkActions');
    
    if (selectedCount > 0) {
        bulkActionsDiv.innerHTML = `
            <div class="btn-group me-2">
                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                        data-bs-toggle="dropdown" aria-expanded="false">
                    Thao tác hàng loạt (${selectedCount})
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="javascript:void(0);" onclick="bulkUpdateStatus('pending')">
                        <i class="bx bx-time-five me-1"></i> Đánh dấu chờ xử lý</a>
                    </li>
                    <li><a class="dropdown-item" href="javascript:void(0);" onclick="bulkUpdateStatus('processing')">
                        <i class="bx bx-cog me-1"></i> Đánh dấu đang xử lý</a>
                    </li>
                    <li><a class="dropdown-item" href="javascript:void(0);" onclick="bulkUpdateStatus('shipping')">
                        <i class="bx bx-package me-1"></i> Đánh dấu đang giao</a>
                    </li>
                    <li><a class="dropdown-item" href="javascript:void(0);" onclick="bulkUpdateStatus('completed')">
                        <i class="bx bx-check-circle me-1"></i> Đánh dấu hoàn thành</a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="javascript:void(0);" onclick="bulkUpdateStatus('cancelled')">
                        <i class="bx bx-x-circle me-1"></i> Đánh dấu đã hủy</a>
                    </li>
                    <li><a class="dropdown-item" href="javascript:void(0);" onclick="bulkUpdateStatus('refunded')">
                        <i class="bx bx-revision me-1"></i> Đánh dấu hoàn tiền</a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="javascript:void(0);" onclick="printSelectedInvoices()">
                        <i class="bx bx-printer me-1"></i> In hóa đơn đã chọn</a>
                    </li>
                </ul>
            </div>
        `;
    } else {
        bulkActionsDiv.innerHTML = '';
    }
}

// Bulk update status
function bulkUpdateStatus(status) {
    const selectedIds = Array.from(document.querySelectorAll('.order-checkbox:checked'))
        .map(checkbox => checkbox.value);
    
    if (selectedIds.length === 0) return;
    
    // Translate status to Vietnamese for the confirmation message
    const statusText = {
        'pending': 'chờ xử lý',
        'processing': 'đang xử lý',
        'shipping': 'đang giao',
        'completed': 'hoàn thành',
        'cancelled': 'đã hủy',
        'refunded': 'hoàn tiền'
    };
    
    Swal.fire({
        title: 'Cập Nhật Trạng Thái Đơn Hàng',
        text: `Bạn có chắc chắn muốn đánh dấu ${selectedIds.length} đơn hàng đã chọn thành "${statusText[status]}"?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Đồng ý, cập nhật!',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            const updatePromises = selectedIds.map(id =>
                fetch('/api/orders.php?action=update-status', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ order_id: id, status: status })
                }).then(res => res.json())
            );

            Promise.all(updatePromises)
                .then(results => {
                    const successCount = results.filter(r => r.status === 'success').length;
                    const failCount = selectedIds.length - successCount;

                    loadOrders(getCurrentPage());
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Cập Nhật Thành Công',
                        text: `Đã cập nhật ${successCount} đơn hàng${failCount ? `, ${failCount} đơn thất bại` : ''}`,
                        timer: 2000,
                        showConfirmButton: false
                    });
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: 'Cập nhật trạng thái đơn hàng thất bại'
                    });
                });
        }
    });
}

// Function to print selected invoices
function printSelectedInvoices() {
    printInvoices(); // Reuse existing function
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Thiết lập event listeners
    document.getElementById('searchInput').addEventListener('input', debounce(() => loadOrders(1), 500));
    document.getElementById('statusFilter').addEventListener('change', () => loadOrders(1));
    document.getElementById('pageSizeSelect').addEventListener('change', () => loadOrders(1));
    document.getElementById('selectAll').addEventListener('change', toggleSelectAll);
    
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('order-checkbox')) {
            const allCheckboxes = document.querySelectorAll('.order-checkbox');
            const checkedCheckboxes = document.querySelectorAll('.order-checkbox:checked');
            document.getElementById('selectAll').checked = allCheckboxes.length === checkedCheckboxes.length;
            updateBulkActions();
        }
    });

    // Thiết lập phạm vi ngày mặc định (30 ngày gần nhất)
    const today = new Date();
    const thirtyDaysAgo = new Date();
    thirtyDaysAgo.setDate(today.getDate() - 30);
    
    document.getElementById('dateFrom').valueAsDate = thirtyDaysAgo;
    document.getElementById('dateTo').valueAsDate = today;

    // Tải dữ liệu ban đầu
    loadOrders(1);
    
    // Làm mới dữ liệu thống kê sau khi đơn hàng đã tải xong
    setTimeout(loadSummaryStats, 1000);
    
    // Thiết lập làm mới tự động cho thống kê tổng quan mỗi 5 phút
    setInterval(loadSummaryStats, 300000);
    
    // Sửa lỗi dropdown menu bị che khuất
    fixDropdownMenus();
});

// Sửa lỗi dropdown menu bị che khuất
function fixDropdownMenus() {
    document.addEventListener('shown.bs.dropdown', function(event) {
        const dropdown = event.target;
        const menu = dropdown.querySelector('.dropdown-menu');
        
        if (menu) {
            // Đặt z-index cao hơn
            menu.style.zIndex = "1999";
            
            // Điều chỉnh vị trí nếu bị che khuất
            const rect = menu.getBoundingClientRect();
            const windowHeight = window.innerHeight;
            
            if (rect.bottom > windowHeight) {
                menu.style.top = 'auto';
                menu.style.bottom = '100%';
            }
        }
    });
}

// Add a debug function to help diagnose issues
function showDatabaseSchema() {
    fetch('/api/orders.php?action=check-connection')
        .then(response => response.json())
        .then(data => {
            Swal.fire({
                title: 'Database Information',
                html: `<pre>${JSON.stringify(data, null, 2)}</pre>`,
                width: 800
            });
        })
        .catch(error => {
            Swal.fire({
                icon: 'error',
                title: 'Connection Error',
                text: error.message
            });
        });
}

// Add debug button to the card header
const cardHeader = document.querySelector('.card-header .d-flex:last-child');
const debugButton = document.createElement('button');
debugButton.className = 'btn btn-outline-secondary me-2';
debugButton.innerHTML = '<i class="bx bx-code-alt me-1"></i> Debug';
debugButton.onclick = showDatabaseSchema;
cardHeader.insertBefore(debugButton, cardHeader.firstChild);

// Hàm kiểm tra một ngày có phải là hôm nay
function isToday(date) {
    const today = new Date();
    return date.getDate() === today.getDate() &&
           date.getMonth() === today.getMonth() &&
           date.getFullYear() === today.getFullYear();
}

// Process refund
function processRefund() {
    const orderId = document.getElementById('refund-order-id').value;
    const transactionId = document.getElementById('refund-transaction-id').value;
    const amount = parseFloat(document.getElementById('refund-amount').value);
    const reasonSelect = document.getElementById('refund-reason');
    const reason = reasonSelect.value;
    const otherReason = document.getElementById('other-reason').value;
    const adminNote = document.getElementById('admin-note').value;
    
    // Validate inputs
    if (!amount || amount <= 0) {
        Swal.fire({
            icon: 'error',
            title: 'Lỗi',
            text: 'Vui lòng nhập số tiền hoàn hợp lệ',
        });
        return;
    }
    
    if (!reason) {
        Swal.fire({
            icon: 'error',
            title: 'Lỗi',
            text: 'Vui lòng chọn lý do hoàn tiền',
        });
        return;
    }
    
    if (reason === 'other' && !otherReason) {
        Swal.fire({
            icon: 'error',
            title: 'Lỗi',
            text: 'Vui lòng nhập lý do cụ thể',
        });
        return;
    }
    
    // Prepare refund reason text
    let reasonText = '';
    if (reason === 'other') {
        reasonText = otherReason;
    } else {
        reasonText = reasonSelect.options[reasonSelect.selectedIndex].text;
    }
    
    // Confirm before processing
    Swal.fire({
        title: 'Xác nhận hoàn tiền?',
        html: `
            <p>Bạn có chắc chắn muốn hoàn tiền cho đơn hàng này?</p>
            <ul class="text-start">
                <li><strong>Số tiền:</strong> ${formatCurrency(amount)}</li>
                <li><strong>Lý do:</strong> ${reasonText}</li>
            </ul>
            <p class="text-danger">Lưu ý: Thao tác này không thể hoàn tác!</p>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Xác nhận hoàn tiền',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Đang xử lý...',
                text: 'Vui lòng đợi trong giây lát',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Process refund request
            fetch('/api/payments.php?action=refund-transaction', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    transaction_id: transactionId,
                    refund_amount: amount,
                    reason: reasonText,
                    note: adminNote
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Hoàn tiền thành công',
                        text: 'Giao dịch hoàn tiền đã được xử lý thành công',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    
                    // Close both modals and reload orders
                    bootstrap.Modal.getInstance(document.getElementById('refundModal')).hide();
                    bootstrap.Modal.getInstance(document.getElementById('paymentModal')).hide();
                    loadOrders(getCurrentPage());
                } else {
                    throw new Error(data.message || 'Không thể xử lý hoàn tiền');
                }
            })
            .catch(error => {
                Swal.fire({
                    icon: 'error',
                    title: 'Lỗi',
                    text: error.message
                });
            });
        }
    });
}

// Show full receipt image
function showReceiptImage(imageUrl) {
    if (!imageUrl) return;
    
    Swal.fire({
        imageUrl: imageUrl,
        imageAlt: 'Biên lai thanh toán',
        width: 800,
        confirmButtonText: 'Đóng',
        imageHeight: 'auto'
    });
}

// Handle dynamic reason field
document.getElementById('refund-reason').addEventListener('change', function() {
    const otherReasonContainer = document.getElementById('other-reason-container');
    otherReasonContainer.style.display = this.value === 'other' ? 'block' : 'none';
});

// Auto-update payment methods in filter when available
document.addEventListener('DOMContentLoaded', function() {
    // Initially hide refund modal
    document.getElementById('refundModal').addEventListener('hidden.bs.modal', function() {
        // Reset form
        document.getElementById('refund-amount').value = '';
        document.getElementById('refund-reason').value = '';
        document.getElementById('other-reason').value = '';
        document.getElementById('admin-note').value = '';
        document.getElementById('other-reason-container').style.display = 'none';
    });
    
    // Add quick filters for payment status
    const filterContainer = document.querySelector('.quick-filters');
    if (filterContainer) {
        const paymentFilters = `
            <button class="btn btn-sm btn-outline-danger quick-filter-btn" onclick="applyPaymentStatusFilter('pending')">
                <i class="bx bx-time me-1"></i> Chưa thanh toán
            </button>
            <button class="btn btn-sm btn-outline-info quick-filter-btn" onclick="applyPaymentStatusFilter('pending_confirmation')">
                <i class="bx bx-check me-1"></i> Chờ xác nhận TT
            </button>
            <button class="btn btn-sm btn-outline-success quick-filter-btn" onclick="applyPaymentStatusFilter('paid')">
                <i class="bx bx-check-double me-1"></i> Đã thanh toán
            </button>
        `;
        filterContainer.innerHTML += paymentFilters;
    }
});

// Add payment status filter function
function applyPaymentStatusFilter(status) {
    // Save current payment status filter
    document.getElementById('paymentStatusFilter').value = status;
    
    // Highlight active filter button
    document.querySelectorAll('.quick-filter-btn').forEach(btn => {
        btn.classList.remove('btn-filter-active');
        if (btn.textContent.includes(status === 'pending' ? 'Chưa thanh toán' : 
            (status === 'pending_confirmation' ? 'Chờ xác nhận' : 'Đã thanh toán'))) {
            btn.classList.add('btn-filter-active');
        }
    });
    
    // Show filter badge
    const badge = document.getElementById('paymentStatusFilterBadge');
    if (badge) {
        badge.classList.remove('d-none');
    }
    
    // Load orders with new filter
    loadOrders(1);
}

// Modify loadOrders function to include payment status filter
const originalLoadOrders = loadOrders;
loadOrders = function(page = 1) {
    const search = document.getElementById('searchInput').value;
    const status = document.getElementById('statusFilter').value;
    const paymentStatus = document.getElementById('paymentStatusFilter') ? 
        document.getElementById('paymentStatusFilter').value : '';
    const limit = document.getElementById('pageSizeSelect').value;
    const dateFrom = document.getElementById('dateFrom').value;
    const dateTo = document.getElementById('dateTo').value;
    
    // Show loading indicator
    document.getElementById('ordersTable').innerHTML = '<tr><td colspan="7" class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Đang tải...</span></div></td></tr>';
    
    fetch(`/api/orders.php?action=list&page=${page}&limit=${limit}&search=${encodeURIComponent(search)}&status=${status}&payment_status=${paymentStatus}&date_from=${dateFrom}&date_to=${dateTo}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`Lỗi HTTP! Trạng thái: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log("API Response:", data);
            
            if (data.status === 'success') {
                const tbody = document.getElementById('ordersTable');
                
                if (data.data && data.data.length > 0) {
                    tbody.innerHTML = data.data.map(order => {
                        // Kiểm tra đơn hàng trong ngày
                        const orderDate = new Date(order.created_at);
                        const isOrderToday = isToday(orderDate);
                        const rowClass = isOrderToday ? 'highlighted-row' : '';
                        const isNewClass = isOrderToday ? 'new-order' : '';
                        
                        // Translate status to Vietnamese
                        const statusText = {
                            'pending': 'Chờ xử lý',
                            'processing': 'Đang xử lý',
                            'shipping': 'Đang giao',
                            'completed': 'Hoàn thành',
                            'cancelled': 'Đã hủy',
                            'refunded': 'Hoàn tiền'
                        };
                        
                        // Translate payment status to Vietnamese
                        const paymentStatusText = {
                            'pending': '<i class="bx bx-time text-warning payment-method-icon"></i> Chờ thanh toán',
                            'pending_confirmation': '<i class="bx bx-check text-info payment-method-icon"></i> Chờ xác nhận',
                            'paid': '<i class="bx bx-check-double text-success payment-method-icon"></i> Đã thanh toán',
                            'failed': '<i class="bx bx-x-circle text-danger payment-method-icon"></i> Thanh toán thất bại',
                            'refunded': '<i class="bx bx-revision text-secondary payment-method-icon"></i> Hoàn tiền',
                            'partially_refunded': '<i class="bx bx-revision text-info payment-method-icon"></i> Hoàn tiền một phần'
                        };
                        
                        // Payment method icons
                        const paymentMethodIcons = {
                            'bank_transfer': '<i class="bx bx-bank payment-method-icon"></i>',
                            'vnpay': '<i class="bx bx-credit-card payment-method-icon"></i>',
                            'cod': '<i class="bx bx-money payment-method-icon"></i>',
                            'paypal': '<i class="bx bxl-paypal payment-method-icon"></i>',
                            'momo': '<i class="bx bx-wallet payment-method-icon"></i>'
                        };
                        
                        // Thêm điều kiện để kiểm tra trạng thái thanh toán trễ hạn
                        const isPaymentOverdue = (order.payment_status === 'pending') && 
                            ((new Date() - new Date(order.created_at)) > (24 * 60 * 60 * 1000));
                        
                        const paymentClass = isPaymentOverdue ? 'payment-overdue' : '';
                        
                        return `
                            <tr class="${rowClass} ${isNewClass}">
                                <td>
                                    <div class="form-check">
                                        <input class="form-check-input order-checkbox" type="checkbox" value="${order.order_id}">
                                    </div>
                                </td>
                                <td>
                                    <strong>#${order.order_number || order.order_code || order.order_id}</strong>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span>${order.customer_name || order.shipping_name || 'Không có tên'}</span>
                                        <small class="text-muted">${order.email || order.shipping_email || 'Không có email'}</small>
                                    </div>
                                </td>
                                <td class="order-date">
                                    <div class="d-flex flex-column">
                                        <span>${formatDate(order.created_at)}</span>
                                        <small class="text-muted">${formatTime(order.created_at)}</small>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="fw-semibold">${formatCurrency(order.total_amount || order.total)}</span>
                                        <small class="text-muted">${order.items_count || 0} sản phẩm</small>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <span class="badge ${order.status} status-badge">${statusText[order.status] || order.status}</span>
                                        <span class="badge payment-badge payment-${order.payment_status || 'pending'} ${paymentClass}" 
                                              onclick="viewPaymentDetails(${order.order_id})" style="cursor: pointer;">
                                            ${paymentStatusText[order.payment_status] || order.payment_status || 'Chưa thanh toán'}
                                        </span>
                                        <small class="text-muted d-flex align-items-center">
                                            ${paymentMethodIcons[order.payment_method] || ''}
                                            ${order.payment_method || 'N/A'}
                                        </small>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex action-buttons">
                                        <button type="button" class="btn btn-icon btn-sm btn-primary me-2" 
                                                onclick="viewOrderDetails(${order.order_id})" title="Xem chi tiết">
                                            <i class="bx bx-show action-icon"></i>
                                        </button>
                                        <div class="btn-group me-2">
                                            <button type="button" class="btn btn-icon btn-sm btn-info dropdown-toggle" 
                                                    data-bs-toggle="dropdown" aria-expanded="false" title="Trạng thái">
                                                <i class="bx bx-transfer-alt action-icon"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="javascript:void(0);" onclick="updateOrderStatusQuick(${order.order_id}, 'pending')">
                                                    <i class="bx bx-time-five text-warning me-1"></i> Chờ xử lý</a>
                                                </li>
                                                <li><a class="dropdown-item" href="javascript:void(0);" onclick="updateOrderStatusQuick(${order.order_id}, 'processing')">
                                                    <i class="bx bx-cog text-info me-1"></i> Đang xử lý</a>
                                                </li>
                                                <li><a class="dropdown-item" href="javascript:void(0);" onclick="updateOrderStatusQuick(${order.order_id}, 'shipping')">
                                                    <i class="bx bx-package text-primary me-1"></i> Đang giao</a>
                                                </li>
                                                <li><a class="dropdown-item" href="javascript:void(0);" onclick="updateOrderStatusQuick(${order.order_id}, 'completed')">
                                                    <i class="bx bx-check-circle text-success me-1"></i> Hoàn thành</a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item" href="javascript:void(0);" onclick="updateOrderStatusQuick(${order.order_id}, 'cancelled')">
                                                    <i class="bx bx-x-circle text-danger me-1"></i> Đã hủy</a>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-icon btn-sm btn-secondary dropdown-toggle" 
                                                    data-bs-toggle="dropdown" aria-expanded="false" title="Thao tác">
                                                <i class="bx bx-dots-vertical-rounded action-icon"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="javascript:void(0);" onclick="printSingleOrder(${order.order_id})">
                                                    <i class="bx bx-printer text-primary me-1"></i> In hóa đơn</a>
                                                </li>
                                                <li><a class="dropdown-item" href="javascript:void(0);" onclick="viewPaymentDetails(${order.order_id})">
                                                    <i class="bx bx-credit-card text-info me-1"></i> Thanh toán</a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item" href="javascript:void(0);" onclick="duplicateOrder(${order.order_id})">
                                                    <i class="bx bx-duplicate text-success me-1"></i> Tạo đơn tương tự</a>
                                                </li>
                                                ${(order.status !== 'cancelled' && order.status !== 'refunded') ? `
                                                <li><a class="dropdown-item text-danger" href="javascript:void(0);" onclick="showCancelConfirmation(${order.order_id})">
                                                    <i class="bx bx-trash me-1"></i> Hủy đơn hàng</a>
                                                </li>
                                                ` : ''}
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        `;
                    }).join('');
                } else {
                    // No orders found
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center">Không tìm thấy đơn hàng nào phù hợp với điều kiện tìm kiếm</td></tr>';
                }

                // Update pagination
                updatePagination(data.pagination);
                updateBulkActions();
            } else {
                throw new Error(data.message || 'Đã xảy ra lỗi không xác định');
            }
            
            // Khi đã tải xong đơn hàng, cập nhật lại thống kê dựa trên bộ lọc hiện tại
            loadSummaryStats();
        })
        .catch(error => {
            console.error("Lỗi khi tải đơn hàng:", error);
            document.getElementById('ordersTable').innerHTML = 
                `<tr><td colspan="7" class="text-center text-danger">
                    Lỗi tải đơn hàng: ${error.message}. Vui lòng thử lại hoặc liên hệ hỗ trợ.
                </td></tr>`;
            
            // Show error notification
            Swal.fire({
                icon: 'error',
                title: 'Lỗi Tải Đơn Hàng',
                text: error.message,
                footer: '<a href="javascript:void(0);" onclick="checkDatabaseConnection()">Kiểm tra kết nối cơ sở dữ liệu</a>'
            });
        });
};

// Thêm hàm để sao chép đơn hàng
function duplicateOrder(orderId) {
    Swal.fire({
        title: 'Xác nhận tạo đơn tương tự?',
        text: "Bạn có chắc chắn muốn tạo một đơn hàng mới với cùng thông tin sản phẩm?",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Xác nhận',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`/api/orders.php?action=duplicate&order_id=${orderId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Đã tạo đơn hàng mới',
                            text: `Đơn hàng mới #${data.order_code} đã được tạo thành công.`,
                            confirmButtonText: 'Xem đơn mới',
                            showCancelButton: true,
                            cancelButtonText: 'Đóng'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                viewOrderDetails(data.order_id);
                            }
                            loadOrders(getCurrentPage());
                        });
                    } else {
                        throw new Error(data.message || 'Không thể tạo đơn hàng mới');
                    }
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: error.message
                    });
                });
        }
    });
}

// Thêm chức năng xem báo cáo thanh toán
function viewPaymentReports() {
    window.location.href = '/views/admin/pages/payments/reports.php';
}

// Hàm hỗ trợ thêm cho bộ lọc trạng thái thanh toán
function resetPaymentFilter() {
    if (document.getElementById('paymentStatusFilter')) {
        document.getElementById('paymentStatusFilter').value = '';
    }
    
    // Remove highlighting from payment filter buttons
    document.querySelectorAll('.quick-filter-btn').forEach(btn => {
        if (btn.textContent.includes('Chưa thanh toán') || 
            btn.textContent.includes('Chờ xác nhận') || 
            btn.textContent.includes('Đã thanh toán')) {
            btn.classList.remove('btn-filter-active');
        }
    });
    
    // Hide payment filter badge
    const badge = document.getElementById('paymentStatusFilterBadge');
    if (badge) {
        badge.classList.add('d-none');
    }
}

// Hook into existing reset filters function
const originalResetFilters = resetFilters;
resetFilters = function() {
    // Call original function
    originalResetFilters();
    
    // Add our payment filter reset
    resetPaymentFilter();
};

// Thêm hàm viewPaymentDetails vào trước các hàm JavaScript khác
function viewPaymentDetails(orderId) {
    // Hiển thị trạng thái đang tải
    Swal.fire({
        title: 'Đang tải...',
        text: 'Vui lòng đợi trong giây lát',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
    
    // Lấy thông tin thanh toán của đơn hàng
    fetch(`/api/orders.php?action=payment-details&order_id=${orderId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            // Đóng thông báo đang tải
            Swal.close();
            
            if (data.status === 'success') {
                const { order, transactions, bankTransfer, refunds } = data.data;
                
                // Đảm bảo các đối tượng tồn tại trước khi truy cập thuộc tính
                if (!order) {
                    throw new Error('Dữ liệu đơn hàng không hợp lệ');
                }
                
                // Cập nhật thông tin đơn hàng trong modal
                document.getElementById('payment-order-id').textContent = `#${order.order_code || order.order_id}`;
                document.getElementById('payment-order-total').textContent = formatCurrency(order.total || 0);
                document.getElementById('payment-order-date').textContent = formatDateTime(order.created_at);
                
                // Cập nhật thông tin thanh toán
                document.getElementById('payment-method').textContent = formatPaymentMethodName(order.payment_method);
                document.getElementById('payment-status').innerHTML = formatPaymentStatus(order.payment_status);
                
                // Cập nhật select cho trạng thái thanh toán
                const statusSelect = document.getElementById('update-payment-status');
                statusSelect.value = order.payment_status || 'pending';
                statusSelect.setAttribute('data-order-id', order.order_id);
                
                // Cập nhật trạng thái alert
                updatePaymentStatusAlert(order.payment_status);
                
                // Hiển thị lịch sử giao dịch
                const transactionHistory = document.getElementById('transaction-history');
                if (transactions && transactions.length > 0) {
                    let transactionHtml = '';
                    transactions.forEach(transaction => {
                        // Xác định class cho trạng thái giao dịch
                        let statusClass = 'transaction-item';
                        let statusIcon = 'bx-question-mark';
                        
                        if (transaction.status === 'success') {
                            statusClass += ' transaction-success';
                            statusIcon = 'bx-check-circle';
                        } else if (transaction.status === 'failed') {
                            statusClass += ' transaction-failed';
                            statusIcon = 'bx-x-circle';
                        } else if (parseFloat(transaction.amount) < 0) {
                            statusClass += ' transaction-refund';
                            statusIcon = 'bx-revision';
                        }
                        
                        // Xác định nội dung giao dịch
                        const isRefund = parseFloat(transaction.amount) < 0;
                        const amount = Math.abs(parseFloat(transaction.amount || 0));
                        const transactionType = isRefund ? 'Hoàn tiền' : 'Thanh toán';
                        
                        transactionHtml += `
                            <div class="${statusClass}">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div>
                                        <i class="bx ${statusIcon} me-1"></i>
                                        <strong>${transactionType} ${formatCurrency(amount)}</strong>
                                    </div>
                                    <span class="text-muted">${formatDateTime(transaction.transaction_date)}</span>
                                </div>
                                <div class="mb-2">
                                    <small class="text-muted me-3">
                                        <i class="bx bx-credit-card me-1"></i> 
                                        ${formatPaymentMethodName(transaction.payment_method)}
                                    </small>
                                    <small class="text-muted me-3">
                                        <i class="bx bx-hash me-1"></i> 
                                        ${transaction.provider_transaction_id || 'N/A'}
                                    </small>
                                </div>
                                ${transaction.response_message ? `
                                <div class="text-muted small">
                                    <i class="bx bx-info-circle me-1"></i> 
                                    ${transaction.response_message}
                                </div>
                                ` : ''}
                            </div>
                        `;
                    });
                    
                    transactionHistory.innerHTML = transactionHtml;
                } else {
                    transactionHistory.innerHTML = `
                        <div class="alert alert-info mb-0">
                            <i class="bx bx-info-circle me-1"></i> 
                            Không có giao dịch nào cho đơn hàng này
                        </div>
                    `;
                }
                
                // Hiển thị thông tin chuyển khoản nếu có
                const bankTransferInfo = document.getElementById('bank-transfer-info');
                const bankTransferDetails = document.getElementById('bank-transfer-details');
                
                if (bankTransferInfo && bankTransferDetails) {
                    if (bankTransfer && order.payment_method === 'bank_transfer') {
                        // Định dạng trạng thái chuyển khoản
                        let statusBadge = '';
                        switch (bankTransfer.status) {
                            case 'pending':
                                statusBadge = '<span class="badge bg-warning">Chờ xác nhận</span>';
                                break;
                            case 'approved':
                                statusBadge = '<span class="badge bg-success">Đã xác nhận</span>';
                                break;
                            case 'rejected':
                                statusBadge = '<span class="badge bg-danger">Đã từ chối</span>';
                                break;
                            default:
                                statusBadge = `<span class="badge bg-secondary">${bankTransfer.status}</span>`;
                        }
                        
                        // Hiển thị thông tin chuyển khoản
                        bankTransferDetails.innerHTML = `
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-2">
                                        <small class="text-muted d-block">Số tiền chuyển:</small>
                                        <div class="fw-bold">${formatCurrency(bankTransfer.transfer_amount)}</div>
                                    </div>
                                    <div class="mb-2">
                                        <small class="text-muted d-block">Ngày chuyển khoản:</small>
                                        <div>${formatDate(bankTransfer.transfer_date)}</div>
                                    </div>
                                    <div class="mb-2">
                                        <small class="text-muted d-block">Tài khoản chuyển:</small>
                                        <div>${bankTransfer.bank_account || 'N/A'}</div>
                                    </div>
                                    <div class="mb-2">
                                        <small class="text-muted d-block">Trạng thái:</small>
                                        <div>${statusBadge}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-2">
                                        <small class="text-muted d-block">Ghi chú của khách hàng:</small>
                                        <div>${bankTransfer.customer_note || 'Không có ghi chú'}</div>
                                    </div>
                                    ${bankTransfer.admin_note ? `
                                    <div class="mb-2">
                                        <small class="text-muted d-block">Ghi chú của quản trị viên:</small>
                                        <div>${bankTransfer.admin_note}</div>
                                    </div>
                                    ` : ''}
                                    ${bankTransfer.receipt_image ? `
                                    <div class="mb-2">
                                        <small class="text-muted d-block">Ảnh biên lai:</small>
                                        <div class="mt-1">
                                            <img src="${bankTransfer.receipt_image}" class="img-thumbnail receipt-thumbnail" 
                                                onclick="showReceiptImage('${bankTransfer.receipt_image}')" 
                                                alt="Biên lai chuyển khoản" style="cursor: pointer;">
                                        </div>
                                    </div>
                                    ` : ''}
                                </div>
                            </div>
                        `;
                        
                        bankTransferInfo.style.display = 'block';
                    } else {
                        bankTransferInfo.style.display = 'none';
                    }
                }
                
                // Cập nhật nút hoàn tiền: chỉ hiển thị nếu đã thanh toán
                const btnRefundPayment = document.getElementById('btnRefundPayment');
                if (btnRefundPayment) {
                    btnRefundPayment.style.display = 
                        (order.payment_status === 'paid') ? 'block' : 'none';
                    btnRefundPayment.setAttribute('data-order-id', order.order_id);
                }
                
                // Cập nhật link đến trang quản lý thanh toán
                const btnViewAllPayments = document.getElementById('btnViewAllPayments');
                if (btnViewAllPayments) {
                    btnViewAllPayments.href = `/views/admin/pages/payments/index.php?order=${order.order_code || order.order_id}`;
                }
                
                // Hiển thị modal
                const paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
                paymentModal.show();
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Lỗi',
                    text: data.message || 'Không thể tải thông tin thanh toán',
                });
            }
        })
        .catch(error => {
            console.error('Error fetching payment details:', error);
            Swal.fire({
                icon: 'error',
                title: 'Lỗi',
                text: 'Đã xảy ra lỗi khi tải thông tin thanh toán: ' + error.message,
            });
        });
}

// Hàm format tên phương thức thanh toán
function formatPaymentMethodName(method) {
    const methodMap = {
        'bank_transfer': 'Chuyển khoản ngân hàng',
        'vnpay': 'VNPay',
        'cod': 'Thanh toán khi nhận hàng (COD)',
        'momo': 'Ví MoMo',
        'paypal': 'PayPal',
        'manual': 'Thanh toán thủ công'
    };
    
    return methodMap[method] || method || 'Không xác định';
}

// Hàm format trạng thái thanh toán
function formatPaymentStatus(status) {
    if (!status) return '<span class="badge payment-badge payment-pending">Chờ thanh toán</span>';
    
    const statusMap = {
        'pending': '<span class="badge payment-badge payment-pending">Chờ thanh toán</span>',
        'pending_confirmation': '<span class="badge payment-badge payment-pending_confirmation">Chờ xác nhận</span>',
        'paid': '<span class="badge payment-badge payment-paid">Đã thanh toán</span>',
        'failed': '<span class="badge payment-badge payment-failed">Thanh toán thất bại</span>',
        'refunded': '<span class="badge payment-badge payment-refunded">Đã hoàn tiền</span>',
        'partially_refunded': '<span class="badge payment-badge payment-partially_refunded">Hoàn tiền một phần</span>'
    };
    
    return statusMap[status] || `<span class="badge payment-badge">${status}</span>`;
}

// Hàm hiển thị ảnh biên lai thanh toán đầy đủ
function showReceiptImage(imageUrl) {
    if (!imageUrl) return;
    
    Swal.fire({
        imageUrl: imageUrl,
        imageAlt: 'Biên lai thanh toán',
        width: 800,
        confirmButtonText: 'Đóng',
        imageHeight: 'auto'
    });
}

// Hàm cập nhật alert trạng thái thanh toán
function updatePaymentStatusAlert(status) {
    const alertEl = document.getElementById('payment-status-alert');
    const statusTextEl = document.getElementById('current-payment-status');
    
    if (!alertEl || !statusTextEl) return;
    
    // Xóa các class alert hiện tại
    alertEl.classList.remove('alert-primary', 'alert-warning', 'alert-success', 'alert-danger', 'alert-info', 'alert-secondary');
    
    // Thiết lập thông tin mặc định
    let statusText = 'chờ thanh toán';
    let alertClass = 'alert-warning';
    let icon = 'bx-time';
    
    // Xác định thông tin dựa theo trạng thái
    switch(status) {
        case 'pending':
            statusText = 'chờ thanh toán';
            alertClass = 'alert-warning';
            icon = 'bx-time';
            break;
        case 'pending_confirmation':
            statusText = 'chờ xác nhận';
            alertClass = 'alert-info';
            icon = 'bx-check';
            break;
        case 'paid':
            statusText = 'đã thanh toán';
            alertClass = 'alert-success';
            icon = 'bx-check-double';
            break;
        case 'failed':
            statusText = 'thanh toán thất bại';
            alertClass = 'alert-danger';
            icon = 'bx-x-circle';
            break;
        case 'refunded':
            statusText = 'đã hoàn tiền';
            alertClass = 'alert-secondary';
            icon = 'bx-revision';
            break;
        case 'partially_refunded':
            statusText = 'hoàn tiền một phần';
            alertClass = 'alert-info';
            icon = 'bx-revision';
            break;
    }
    
    // Cập nhật các phần tử
    statusTextEl.textContent = statusText;
    alertEl.classList.add(alertClass);
    
    // Tìm và cập nhật icon
    const iconEl = alertEl.querySelector('i');
    if (iconEl) {
        iconEl.className = `bx ${icon} me-2 fs-4`;
    }
}

// Hàm kiểm tra phần tử tồn tại trước khi sử dụng
function safeGetElement(id) {
    const element = document.getElementById(id);
    if (!element) {
        console.warn(`Element with id '${id}' not found`);
    }
    return element;
}

// Thêm hàm để xử lý các định dạng
function formatDate(dateString) {
    if (!dateString) return 'N/A';
    
    try {
        const date = new Date(dateString);
        if (isNaN(date.getTime())) return dateString;
        
        return date.toLocaleDateString('vi-VN');
    } catch (error) {
        console.error('Error formatting date:', error);
        return dateString || 'N/A';
    }
}

function formatDateTime(dateString) {
    if (!dateString) return 'N/A';
    
    try {
        const date = new Date(dateString);
        if (isNaN(date.getTime())) return dateString;
        
        return date.toLocaleDateString('vi-VN') + ' ' + 
               date.toLocaleTimeString('vi-VN', {hour: '2-digit', minute:'2-digit'});
    } catch (error) {
        console.error('Error formatting datetime:', error);
        return dateString || 'N/A';
    }
}

// Thêm debug để ghi log các hoạt động của API
window.addEventListener('error', function(e) {
    console.error('Global error caught:', e.error);
    
    // Hiển thị thông báo lỗi cho người dùng
    if (!document.querySelector('.swal2-container')) {
        Swal.fire({
            icon: 'error',
            title: 'Lỗi',
            text: 'Đã xảy ra lỗi: ' + (e.error ? e.error.message : 'Không xác định'),
            footer: '<a href="javascript:void(0)" onclick="showDebugInfo()">Xem thông tin debug</a>'
        });
    }
});

function showDebugInfo() {
    Swal.fire({
        title: 'Thông tin Debug',
        html: `<pre style="text-align:left;max-height:400px;overflow-y:auto">User Agent: ${navigator.userAgent}</pre>`,
        width: 800
    });
}

// Thêm vào phần JavaScript của file index.php
function updatePaymentStatus() {
    const orderId = document.getElementById('update-payment-status').getAttribute('data-order-id');
    const status = document.getElementById('update-payment-status').value;
    
    if (!orderId) {
        Swal.fire({
            icon: 'error',
            title: 'Lỗi',
            text: 'Không tìm thấy ID đơn hàng'
        });
        return;
    }
    
    Swal.fire({
        title: 'Xác nhận cập nhật?',
        text: `Bạn có chắc chắn muốn cập nhật trạng thái thanh toán thành "${status}"?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Xác nhận',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            // Hiển thị loading
            Swal.fire({
                title: 'Đang xử lý...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            fetch('/api/orders.php?action=update-payment-status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    order_id: orderId,
                    payment_status: status
                })
            })
            .then(response => {
                // Kiểm tra xem response có phải là JSON hay không
                const contentType = response.headers.get('content-type');
                if (contentType && contentType.includes('application/json')) {
                    return response.json().then(data => {
                        if (!response.ok) {
                            return Promise.reject(data);
                        }
                        return data;
                    });
                } else {
                    // Nếu không phải JSON, đọc dưới dạng text
                    return response.text().then(text => {
                        return Promise.reject({
                            status: 'error',
                            message: 'Server returned non-JSON response',
                            details: text.substring(0, 200) + '...' // Chỉ hiển thị 200 ký tự đầu tiên
                        });
                    });
                }
            })
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Cập nhật thành công',
                        text: data.message || 'Trạng thái thanh toán đã được cập nhật',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    
                    // Đóng modal và làm mới danh sách đơn hàng
                    setTimeout(() => {
                        const paymentModal = bootstrap.Modal.getInstance(document.getElementById('paymentModal'));
                        if (paymentModal) {
                            paymentModal.hide();
                        }
                        loadOrders(getCurrentPage());
                    }, 1500);
                } else {
                    throw new Error(data.message || 'Không thể cập nhật trạng thái thanh toán');
                }
            })
            .catch(error => {
                console.error('Error updating payment status:', error);
                
                let errorMessage = 'Đã xảy ra lỗi khi cập nhật trạng thái thanh toán';
                if (error.message) {
                    errorMessage = error.message;
                } else if (typeof error === 'string') {
                    errorMessage = error;
                } else if (error.details) {
                    errorMessage += ': ' + error.details;
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Lỗi',
                    text: errorMessage,
                    footer: '<a href="javascript:void(0)" onclick="showDebugConsole()">Xem thông tin debug</a>'
                });
            });
        }
    });
}

// Thêm hàm debug để giúp phát hiện lỗi
function showDebugConsole() {
    Swal.fire({
        title: 'Debug Console',
        html: `
            <div style="text-align: left; height: 300px; overflow-y: auto; background: #f0f0f0; padding: 10px; font-family: monospace;">
                <p>Nhấn F12 để mở Developer Console của trình duyệt để xem lỗi chi tiết.</p>
                <p>Các bước kiểm tra:</p>
                <ol>
                    <li>Kiểm tra file error log của PHP</li>
                    <li>Kiểm tra cấu trúc bảng dữ liệu</li>
                    <li>Kiểm tra quyền truy cập cơ sở dữ liệu</li>
                </ol>
            </div>
        `,
        width: 600,
        confirmButtonText: 'Đóng'
    });
}
</script> 