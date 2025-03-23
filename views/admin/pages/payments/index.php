<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
} catch(Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Kiểm tra đăng nhập và quyền
if (!isset($_SESSION['admin_user_id']) || !isset($_SESSION['admin_role'])) {
    header('Location: /views/admin/pages/auth/login.php');
    exit();
}

// Kiểm tra role
if ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'staff') {
    header('Location: /views/admin/pages/auth/login.php?error=unauthorized');
    exit();
}

$pageTitle = "Quản lý Thanh toán";
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/menu.php';
?>

<style>
    .status-badge {
        padding: 0.35rem 0.5rem;
        font-size: 0.75rem;
        font-weight: 500;
        border-radius: 0.25rem;
    }
    
    .tab-pane {
        padding-top: 1.5rem;
    }
    
    .bank-account-card {
        position: relative;
        border: 1px solid #ddd;
        border-radius: 0.5rem;
        padding: 1rem;
        margin-bottom: 1.5rem;
    }
    
    .bank-account-card.default {
        border-color: #696cff;
        background-color: rgba(105, 108, 255, 0.08);
    }
    
    .default-badge {
        position: absolute;
        top: 0;
        right: 0;
        background-color: #696cff;
        color: white;
        padding: 0.25rem 0.5rem;
        border-top-right-radius: 0.5rem;
        font-size: 0.75rem;
    }
    
    .qr-image {
        max-width: 100%;
        max-height: 200px;
        object-fit: contain;
    }
    
    .content-backdrop {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(67, 89, 113, 0.5);
        z-index: 999;
        display: none;
    }
    
    .content-backdrop.show {
        display: block;
    }
    
    /* Thêm style cho các trạng thái đơn hàng */
    .order-status-pending {
        background-color: #ffab00;
        color: #fff;
    }
    
    .order-status-processing {
        background-color: #00cfdd;
        color: #fff;
    }
    
    .order-status-shipping {
        background-color: #696cff;
        color: #fff;
    }
    
    .order-status-completed {
        background-color: #71dd37;
        color: #fff;
    }
    
    .order-status-cancelled {
        background-color: #ff3e1d;
        color: #fff;
    }
    
    /* Thêm vào phần style */
    .card.border {
        border: 1px solid rgba(0, 0, 0, 0.125) !important;
    }
    
    .card-header.bg-light {
        background-color: rgba(0, 0, 0, 0.03) !important;
    }
    
    .table th {
        background-color: rgba(0, 0, 0, 0.02);
    }
    
    /* Style cho các trạng thái thanh toán */
    .badge.bg-warning {
        background-color: #ffab00 !important;
        color: #fff;
    }
    
    .badge.bg-success {
        background-color: #71dd37 !important;
        color: #fff;
    }
    
    .badge.bg-danger {
        background-color: #ff3e1d !important;
        color: #fff;
    }
    
    .badge.bg-info {
        background-color: #03c3ec !important;
        color: #fff;
    }
    
    .badge.bg-primary {
        background-color: #696cff !important;
        color: #fff;
    }
    
    .badge.bg-secondary {
        background-color: #8592a3 !important;
        color: #fff;
    }
</style>

<!-- Layout page -->
<div class="layout-page">
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/navbar.php'; ?>

    <!-- Content wrapper -->
    <div class="content-wrapper">
        <!-- Content -->
        <div class="container-xxl flex-grow-1 container-p-y">
            <!-- Tabs -->
            <div class="card mb-4">
                <div class="card-body">
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" id="transactions-tab" data-bs-toggle="tab" 
                                data-bs-target="#transactions" type="button" role="tab" 
                                aria-controls="transactions" aria-selected="true">
                                <i class="bx bx-transfer me-1"></i> Giao dịch thanh toán
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" id="transfers-tab" data-bs-toggle="tab" 
                                data-bs-target="#transfers" type="button" role="tab" 
                                aria-controls="transfers" aria-selected="false">
                                <i class="bx bx-check-shield me-1"></i> Xác nhận chuyển khoản
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" id="vnpay-tab" data-bs-toggle="tab" 
                                data-bs-target="#vnpay" type="button" role="tab" 
                                aria-controls="vnpay" aria-selected="false">
                                <i class="bx bx-credit-card-front me-1"></i> VNPay
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" id="bank-accounts-tab" data-bs-toggle="tab" 
                                data-bs-target="#bank-accounts" type="button" role="tab" 
                                aria-controls="bank-accounts" aria-selected="false">
                                <i class="bx bx-bank me-1"></i> Tài khoản ngân hàng
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Giao dịch thanh toán tab -->
                        <div class="tab-pane fade show active" id="transactions" role="tabpanel" aria-labelledby="transactions-tab">
                            <!-- Filters for transactions -->
                            <div class="row mb-4 g-3">
                                <div class="col-md-3">
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                                        <input type="text" class="form-control" id="transactionSearchInput" 
                                               placeholder="Tìm mã đơn, ID giao dịch...">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <select class="form-select" id="transactionStatusFilter">
                                        <option value="">Tất cả trạng thái</option>
                                        <option value="success">Thành công</option>
                                        <option value="pending">Đang xử lý</option>
                                        <option value="failed">Thất bại</option>
                                        <option value="refunded">Đã hoàn tiền</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select class="form-select" id="transactionProviderFilter">
                                        <option value="">Tất cả nhà cung cấp</option>
                                        <option value="vnpay">VNPay</option>
                                        <option value="momo">MoMo</option>
                                        <option value="zalopay">ZaloPay</option>
                                        <option value="bank_transfer">Chuyển khoản</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="date" class="form-control" id="transactionDateFrom" placeholder="Từ ngày">
                                </div>
                                <div class="col-md-2">
                                    <input type="date" class="form-control" id="transactionDateTo" placeholder="Đến ngày">
                                </div>
                                <div class="col-md-1">
                                    <button class="btn btn-outline-primary w-100" onclick="loadTransactions(1)">
                                        <i class="bx bx-filter-alt"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Transactions table -->
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th width="5%">ID</th>
                                            <th width="15%">Mã đơn hàng</th>
                                            <th width="20%">Khách hàng</th>
                                            <th width="15%">Phương thức</th>
                                            <th width="15%">Số tiền</th>
                                            <th width="15%">Trạng thái</th>
                                            <th width="15%">Thời gian</th>
                                        </tr>
                                    </thead>
                                    <tbody id="transactionsTable"></tbody>
                                </table>
                            </div>

                            <!-- Transactions Pagination -->
                            <div class="row mt-4">
                                <div class="col-sm-12 col-md-5">
                                    <div class="dataTables_info" id="transactions-pagination-info"></div>
                                </div>
                                <div class="col-sm-12 col-md-7">
                                    <div class="dataTables_paginate paging_simple_numbers">
                                        <ul class="pagination justify-content-end" id="transactions-pagination"></ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Xác nhận chuyển khoản tab -->
                        <div class="tab-pane fade" id="transfers" role="tabpanel" aria-labelledby="transfers-tab">
                            <!-- Filters for transfers -->
                            <div class="row mb-4 g-3">
                                <div class="col-md-3">
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                                        <input type="text" class="form-control" id="transferSearchInput" 
                                               placeholder="Tìm mã đơn, người gửi...">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <select class="form-select" id="transferStatusFilter">
                                        <option value="">Tất cả trạng thái</option>
                                        <option value="pending">Chờ xác nhận</option>
                                        <option value="approved">Đã xác nhận</option>
                                        <option value="rejected">Đã từ chối</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="date" class="form-control" id="transferDateFrom" placeholder="Từ ngày">
                                </div>
                                <div class="col-md-2">
                                    <input type="date" class="form-control" id="transferDateTo" placeholder="Đến ngày">
                                </div>
                                <div class="col-md-1">
                                    <button class="btn btn-outline-primary w-100" onclick="loadBankTransfers(1)">
                                        <i class="bx bx-filter-alt"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Transfers table -->
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th width="5%">ID</th>
                                            <th width="15%">Mã đơn hàng</th>
                                            <th width="15%">Khách hàng</th>
                                            <th width="15%">Ngân hàng</th>
                                            <th width="15%">Số tiền</th>
                                            <th width="15%">Trạng thái</th>
                                            <th width="20%">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody id="transfersTable"></tbody>
                                </table>
                            </div>

                            <!-- Transfers Pagination -->
                            <div class="row mt-4">
                                <div class="col-sm-12 col-md-5">
                                    <div class="dataTables_info" id="transfers-pagination-info"></div>
                                </div>
                                <div class="col-sm-12 col-md-7">
                                    <div class="dataTables_paginate paging_simple_numbers">
                                        <ul class="pagination justify-content-end" id="transfers-pagination"></ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tab VNPay -->
                        <div class="tab-pane fade" id="vnpay" role="tabpanel">
                            <div class="card">
                                <div class="card-body">
                                    <div class="row mb-3">
                                        <div class="col-md-8">
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                                <input type="text" class="form-control" id="vnpaySearchInput" placeholder="Tìm kiếm theo mã đơn hàng, mã giao dịch...">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="d-flex">
                                                <select class="form-select me-2" id="vnpayStatusFilter">
                                                    <option value="">Tất cả trạng thái</option>
                                                    <option value="success">Thành công</option>
                                                    <option value="failed">Thất bại</option>
                                                    <option value="pending">Đang xử lý</option>
                                                </select>
                                                <button class="btn btn-primary" onclick="syncVnPayTransactions()">
                                                    <i class="bx bx-sync me-1"></i> Đồng bộ
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <div class="input-group">
                                                <span class="input-group-text">Từ ngày</span>
                                                <input type="date" class="form-control" id="vnpayDateFrom">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="input-group">
                                                <span class="input-group-text">Đến ngày</span>
                                                <input type="date" class="form-control" id="vnpayDateTo">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <button class="btn btn-primary w-100" onclick="loadVnPayTransactions(1)">
                                                <i class="bx bx-filter-alt me-1"></i> Lọc giao dịch
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Mã giao dịch</th>
                                                    <th>Mã đơn hàng</th>
                                                    <th>Khách hàng</th>
                                                    <th>Số tiền</th>
                                                    <th>Ngân hàng</th>
                                                    <th>Thời gian</th>
                                                    <th>Trạng thái</th>
                                                    <th>Thao tác</th>
                                                </tr>
                                            </thead>
                                            <tbody id="vnpayTransactionsTable">
                                                <!-- Dữ liệu sẽ được load bằng JavaScript -->
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <!-- Pagination -->
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <div id="vnpayPaginationInfo">Hiển thị 0-0 trên tổng số 0</div>
                                        <div>
                                            <ul class="pagination" id="vnpayPagination">
                                                <!-- Phân trang sẽ được tạo bằng JavaScript -->
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tài khoản ngân hàng tab -->
                        <div class="tab-pane fade" id="bank-accounts" role="tabpanel" aria-labelledby="bank-accounts-tab">
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <button class="btn btn-primary">
                                        <i class="bx bx-plus me-1"></i> Thêm tài khoản ngân hàng
                                    </button>
                                </div>
                            </div>

                            <div class="row" id="bankAccountsContainer">
                                <!-- Bank accounts will be loaded here -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- / Content -->

        <!-- Bank Account Modal -->
        <div class="modal fade" id="bankAccountModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="bankAccountModalTitle">Thêm tài khoản ngân hàng</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="bankAccountForm">
                            <input type="hidden" id="accountId" value="0">
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="bankName">Tên ngân hàng <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="bankName" name="bank_name" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="branch">Chi nhánh</label>
                                    <input type="text" class="form-control" id="branch" name="branch">
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="accountNumber">Số tài khoản <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="accountNumber" name="account_number" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="accountHolder">Chủ tài khoản <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="accountHolder" name="account_holder" required>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="qrImage">Hình ảnh mã QR</label>
                                    <input type="file" class="form-control" id="qrImage" accept="image/*">
                                    <div id="qrImagePreview" class="mt-2"></div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" for="status">Trạng thái</label>
                                        <select class="form-select" id="status" name="status">
                                            <option value="active">Hoạt động</option>
                                            <option value="inactive">Tạm khóa</option>
                                        </select>
                                    </div>
                                    <div class="form-check mt-4">
                                        <input class="form-check-input" type="checkbox" id="isDefault" name="is_default">
                                        <label class="form-check-label" for="isDefault">
                                            Đặt làm tài khoản mặc định
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="button" class="btn btn-primary" onclick="saveBankAccount()">Lưu tài khoản</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transaction Detail Modal -->
        <div class="modal fade" id="transactionDetailModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Chi tiết giao dịch thanh toán</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="transactionDetailContent">
                        <!-- Transaction details will be loaded here -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transfer Verification Modal -->
        <div class="modal fade" id="transferVerificationModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Xác nhận chuyển khoản</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="transferDetailContent">
                            <!-- Transfer details will be loaded here -->
                        </div>
                        
                        <div class="card mt-3">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="bx bx-transfer-alt me-1"></i> Cập nhật trạng thái</h6>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="orderStatusSelect" class="form-label">Trạng thái đơn hàng</label>
                                        <select class="form-select" id="orderStatusSelect">
                                            <option value="">Giữ nguyên trạng thái</option>
                                            <option value="pending">Chờ xử lý</option>
                                            <option value="processing">Đang xử lý</option>
                                            <option value="shipping">Đang giao hàng</option>
                                            <option value="completed">Hoàn thành</option>
                                            <option value="cancelled">Đã hủy</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="paymentStatusSelect" class="form-label">Trạng thái thanh toán</label>
                                        <select class="form-select" id="paymentStatusSelect">
                                            <option value="">Giữ nguyên trạng thái</option>
                                            <option value="pending">Chưa thanh toán</option>
                                            <option value="paid">Đã thanh toán</option>
                                            <option value="failed">Thanh toán thất bại</option>
                                            <option value="refunded">Đã hoàn tiền</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="adminNote" class="form-label">Ghi chú của Admin</label>
                                    <textarea class="form-control" id="adminNote" rows="3"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>
                        <button type="button" class="btn btn-danger" onclick="updateTransferStatus('rejected')">Từ chối</button>
                        <button type="button" class="btn btn-warning" onclick="updateTransferStatus('pending')">Hủy xác nhận</button>
                        <button type="button" class="btn btn-success" onclick="updateTransferStatus('approved')">Xác nhận</button>
                    </div>
                </div>
            </div>
        </div>

        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/footer.php'; ?>

        <!-- Loading backdrop -->
        <div class="content-backdrop fade"></div>
    </div>
</div>

<script>
// Biến toàn cục
let currentTransferId = 0;
let qrImageBase64 = '';

// Biến để lưu thông tin giao dịch VNPay đang xem
let currentVnpayTransaction = null;

// Hàm debounce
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

// Helper functions
function showLoading() {
    document.querySelector('.content-backdrop').classList.add('show');
}

function hideLoading() {
    document.querySelector('.content-backdrop').classList.remove('show');
}

function showAlert(icon, text) {
    Swal.fire({
        icon: icon,
        title: icon === 'success' ? 'Thành công' : 'Lỗi',
        text: text,
        showConfirmButton: false,
        timer: 2000,
        position: 'top-end',
        toast: true
    });
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    
    const date = new Date(dateString);
    return date.toLocaleDateString('vi-VN', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function formatPrice(price) {
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND'
    }).format(price);
}

function getStatusBadge(status) {
    const badges = {
        'success': 'success',
        'pending': 'warning',
        'failed': 'danger',
        'refunded': 'info',
        'partial_refund': 'secondary',
        'approved': 'success',
        'rejected': 'danger'
    };
    return badges[status] || 'secondary';
}

function getStatusText(status) {
    const texts = {
        'success': 'Thành công',
        'pending': 'Đang xử lý',
        'failed': 'Thất bại',
        'refunded': 'Đã hoàn tiền',
        'partial_refund': 'Hoàn tiền một phần',
        'approved': 'Đã xác nhận',
        'rejected': 'Đã từ chối'
    };
    return texts[status] || status;
}

function getOrderStatusBadge(status) {
    const badges = {
        'pending': 'warning',
        'processing': 'info',
        'shipping': 'primary', 
        'completed': 'success',
        'cancelled': 'danger'
    };
    return badges[status] || 'secondary';
}

function getOrderStatusText(status) {
    const texts = {
        'pending': 'Chờ xử lý',
        'processing': 'Đang xử lý',
        'shipping': 'Đang giao hàng',
        'completed': 'Hoàn thành',
        'cancelled': 'Đã hủy'
    };
    return texts[status] || status;
}

// Load giao dịch thanh toán
async function loadTransactions(page = 1) {
    try {
        showLoading();
        
        const search = document.getElementById('transactionSearchInput').value;
        const status = document.getElementById('transactionStatusFilter').value;
        const provider = document.getElementById('transactionProviderFilter').value;
        const dateFrom = document.getElementById('transactionDateFrom').value;
        const dateTo = document.getElementById('transactionDateTo').value;
        
        const queryParams = new URLSearchParams({
            action: 'list-transactions',
            page,
            limit: 10,
            search,
            status,
            provider,
            date_from: dateFrom,
            date_to: dateTo
        });
        
        const response = await fetch(`/api/payments.php?${queryParams}`);
        const data = await response.json();
        
        if (data.status === 'success') {
            renderTransactions(data.data);
            updateTransactionPagination(data.pagination);
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể tải danh sách giao dịch');
    } finally {
        hideLoading();
    }
}

// Render danh sách giao dịch
function renderTransactions(transactions) {
    const tbody = document.getElementById('transactionsTable');
    
    if (transactions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center">Không có giao dịch nào</td></tr>';
        return;
    }
    
    tbody.innerHTML = transactions.map(trans => {
        const customerName = trans.first_name && trans.last_name 
            ? `${trans.first_name} ${trans.last_name}` 
            : (trans.username || 'Không xác định');
            
        return `
        <tr style="cursor: pointer;" onclick="showTransactionDetail(${trans.transaction_id})">
            <td>${trans.transaction_id}</td>
            <td>${trans.order_code || 'N/A'}</td>
            <td>
                <div class="d-flex flex-column">
                    <span>${customerName}</span>
                    <small class="text-muted">${trans.email || 'N/A'}</small>
                </div>
            </td>
            <td>
                <div class="d-flex flex-column">
                    <span class="text-capitalize">${trans.provider || 'N/A'}</span>
                    <small class="text-muted">${trans.payment_method || 'N/A'}</small>
                </div>
            </td>
            <td>${formatPrice(trans.amount)}</td>
            <td>
                <span class="badge bg-${getStatusBadge(trans.status)} status-badge">
                    ${getStatusText(trans.status)}
                </span>
            </td>
            <td>${formatDate(trans.transaction_date)}</td>
        </tr>
        `;
    }).join('');
}

// Cập nhật phân trang cho giao dịch
function updateTransactionPagination(pagination) {
    // Update info text
    const start = ((pagination.page - 1) * pagination.limit) + 1;
    const end = Math.min(start + pagination.limit - 1, pagination.total);
    document.getElementById('transactions-pagination-info').textContent = 
        `Hiển thị ${start} đến ${end} trong tổng số ${pagination.total} giao dịch`;

    // Update pagination controls
    const paginationEl = document.getElementById('transactions-pagination');
    let html = '';

    // Previous button
    html += `
        <li class="page-item ${pagination.page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadTransactions(${pagination.page - 1})">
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
                    <a class="page-link" href="javascript:void(0);" onclick="loadTransactions(${i})">${i}</a>
                </li>
            `;
        } else if (i === pagination.page - 3 || i === pagination.page + 3) {
            html += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
        }
    }

    // Next button
    html += `
        <li class="page-item ${pagination.page === pagination.total_pages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadTransactions(${pagination.page + 1})">
                <i class="bx bx-chevrons-right"></i>
            </a>
        </li>
    `;

    paginationEl.innerHTML = html;
}

// Hiển thị chi tiết giao dịch
async function showTransactionDetail(transactionId) {
    try {
        showLoading();
        
        const response = await fetch(`/api/payments.php?action=get-transaction&id=${transactionId}`);
        const data = await response.json();
        
        if (data.status === 'success') {
            const transaction = data.data;
            const customerName = transaction.first_name && transaction.last_name 
                ? `${transaction.first_name} ${transaction.last_name}` 
                : (transaction.username || 'Không xác định');
                
            const modalContent = document.getElementById('transactionDetailContent');
            
            modalContent.innerHTML = `
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="mb-1">Thông tin giao dịch</h6>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <tr>
                                    <th>Mã giao dịch</th>
                                    <td>${transaction.transaction_id}</td>
                                </tr>
                                <tr>
                                    <th>Nhà cung cấp</th>
                                    <td class="text-capitalize">${transaction.provider || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Mã giao dịch đối tác</th>
                                    <td>${transaction.provider_transaction_id || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Phương thức</th>
                                    <td>${transaction.payment_method || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Ngân hàng</th>
                                    <td>${transaction.bank_code || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Số tiền</th>
                                    <td>${formatPrice(transaction.amount)}</td>
                                </tr>
                                <tr>
                                    <th>Trạng thái</th>
                                    <td>
                                        <span class="badge bg-${getStatusBadge(transaction.status)} status-badge">
                                            ${getStatusText(transaction.status)}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Thời gian</th>
                                    <td>${formatDate(transaction.transaction_date)}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <h6 class="mb-1">Thông tin đơn hàng & khách hàng</h6>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <tr>
                                    <th>Mã đơn hàng</th>
                                    <td>${transaction.order_code || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Trạng thái đơn</th>
                                    <td>${transaction.order_status || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Tổng tiền đơn</th>
                                    <td>${transaction.order_total ? formatPrice(transaction.order_total) : 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Khách hàng</th>
                                    <td>${customerName}</td>
                                </tr>
                                <tr>
                                    <th>Email</th>
                                    <td>${transaction.email || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Tài khoản</th>
                                    <td>${transaction.username || 'N/A'}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                ${
                    transaction.response_message ? 
                    `<div class="row">
                        <div class="col-12">
                            <h6 class="mb-1">Thông tin bổ sung</h6>
                            <div class="alert alert-light">
                                ${transaction.response_message}
                            </div>
                        </div>
                     </div>` : ''
                }
                ${
                    transaction.raw_response ? 
                    `<div class="row">
                        <div class="col-12">
                            <h6 class="mb-1">Dữ liệu phản hồi từ cổng thanh toán</h6>
                            <pre class="bg-light p-3 rounded" style="max-height: 200px; overflow: auto;">${transaction.raw_response}</pre>
                        </div>
                     </div>` : ''
                }
            `;
            
            // Show modal
            const transactionModal = new bootstrap.Modal(document.getElementById('transactionDetailModal'));
            transactionModal.show();
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể tải thông tin giao dịch');
    } finally {
        hideLoading();
    }
}

// Load danh sách xác nhận chuyển khoản
async function loadBankTransfers(page = 1) {
    try {
        showLoading();
        
        const search = document.getElementById('transferSearchInput').value;
        const status = document.getElementById('transferStatusFilter').value;
        const dateFrom = document.getElementById('transferDateFrom').value;
        const dateTo = document.getElementById('transferDateTo').value;
        
        const queryParams = new URLSearchParams({
            action: 'list-bank-transfers',
            page,
            limit: 10,
            search,
            status,
            date_from: dateFrom,
            date_to: dateTo
        });
        
        const response = await fetch(`/api/payments.php?${queryParams}`);
        const data = await response.json();
        
        if (data.status === 'success') {
            renderBankTransfers(data.data);
            updateBankTransferPagination(data.pagination);
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể tải danh sách xác nhận chuyển khoản');
    } finally {
        hideLoading();
    }
}

// Render danh sách xác nhận chuyển khoản
function renderBankTransfers(transfers) {
    const tbody = document.getElementById('transfersTable');
    
    if (transfers.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center">Không có yêu cầu xác nhận chuyển khoản nào</td></tr>';
        return;
    }
    
    tbody.innerHTML = transfers.map(transfer => {
        const customerName = transfer.first_name && transfer.last_name 
            ? `${transfer.first_name} ${transfer.last_name}` 
            : (transfer.username || 'Không xác định');
            
        // Determine action buttons based on status
        let actionButtons = '';
        if (transfer.status === 'pending') {
            actionButtons = `
                <button type="button" class="btn btn-sm btn-primary" onclick="showTransferDetail(${transfer.confirmation_id})">
                    <i class="bx bx-check-double"></i> Xác nhận
                </button>
            `;
        } else {
            actionButtons = `
                <button type="button" class="btn btn-sm btn-info" onclick="showTransferDetail(${transfer.confirmation_id}, true)">
                    <i class="bx bx-info-circle"></i> Xem
                </button>
                <button type="button" class="btn btn-sm btn-warning" onclick="showTransferDetail(${transfer.confirmation_id}, false)">
                    <i class="bx bx-edit"></i> Sửa
                </button>
            `;
        }
            
        return `
        <tr>
            <td>${transfer.confirmation_id}</td>
            <td>
                <a href="/views/admin/pages/orders/detail.php?id=${transfer.order_id}" target="_blank">
                    ${transfer.order_code || 'N/A'}
                </a>
            </td>
            <td>
                <div class="d-flex flex-column">
                    <span>${customerName}</span>
                    <small class="text-muted">${transfer.email || 'N/A'}</small>
                </div>
            </td>
            <td>${transfer.bank_account || 'N/A'}</td>
            <td>${formatPrice(transfer.transfer_amount)}</td>
            <td>
                <span class="badge bg-${getStatusBadge(transfer.status)} status-badge">
                    ${getStatusText(transfer.status)}
                </span>
            </td>
            <td>
                ${actionButtons}
            </td>
        </tr>
        `;
    }).join('');
}

// Cập nhật phân trang cho bank transfers
function updateBankTransferPagination(pagination) {
    // Update info text
    const start = ((pagination.page - 1) * pagination.limit) + 1;
    const end = Math.min(start + pagination.limit - 1, pagination.total);
    document.getElementById('transfers-pagination-info').textContent = 
        `Hiển thị ${start} đến ${end} trong tổng số ${pagination.total} xác nhận chuyển khoản`;

    // Update pagination controls
    const paginationEl = document.getElementById('transfers-pagination');
    let html = '';

    // Previous button
    html += `
        <li class="page-item ${pagination.page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadBankTransfers(${pagination.page - 1})">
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
                    <a class="page-link" href="javascript:void(0);" onclick="loadBankTransfers(${i})">${i}</a>
                </li>
            `;
        } else if (i === pagination.page - 3 || i === pagination.page + 3) {
            html += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
        }
    }

    // Next button
    html += `
        <li class="page-item ${pagination.page === pagination.total_pages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadBankTransfers(${pagination.page + 1})">
                <i class="bx bx-chevrons-right"></i>
            </a>
        </li>
    `;

    paginationEl.innerHTML = html;
}

// Hiển thị chi tiết xác nhận chuyển khoản
async function showTransferDetail(confirmationId, readOnly = false) {
    try {
        currentTransferId = confirmationId;
        let currentOrderId = 0;
        showLoading();
        
        // Lấy dữ liệu chi tiết từ API
        const response = await fetch(`/api/payments.php?action=get-bank-transfer&id=${confirmationId}`);
        const data = await response.json();
        
        if (data.status !== 'success') {
            throw new Error(data.message || 'Không thể tải thông tin chuyển khoản');
        }
        
        const transfer = data.data;
        currentOrderId = transfer.order_id;
        const customerName = transfer.first_name && transfer.last_name 
            ? `${transfer.first_name} ${transfer.last_name}` 
            : (transfer.username || 'Không xác định');
        
        // Lấy thông tin đơn hàng để hiển thị đầy đủ hơn
        const orderResponse = await fetch(`/api/orders.php?action=detail&order_id=${transfer.order_id}`);
        const orderData = await orderResponse.json();
        const order = orderData.status === 'success' ? orderData.data : null;
        
        // Render nội dung modal
        const modalContent = document.getElementById('transferDetailContent');
        
        modalContent.innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <div class="card border mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="bx bx-receipt text-primary me-1"></i> Thông tin chuyển khoản</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered mb-0">
                                <tr>
                                    <th width="40%">Mã xác nhận</th>
                                    <td>${transfer.confirmation_id}</td>
                                </tr>
                                <tr>
                                    <th>Mã đơn hàng</th>
                                    <td>
                                        <a href="/views/admin/pages/orders/detail.php?id=${transfer.order_id}" target="_blank" class="text-primary fw-bold">
                                            ${transfer.order_code || 'N/A'}
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Trạng thái đơn hàng</th>
                                    <td>
                                        <span class="badge bg-${getOrderStatusBadge(transfer.order_status)}">
                                            ${getOrderStatusText(transfer.order_status)}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Trạng thái thanh toán</th>
                                    <td>
                                        <span class="badge bg-${getPaymentStatusBadge(transfer.payment_status)}">
                                            ${getPaymentStatusText(transfer.payment_status)}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Số tiền đơn hàng</th>
                                    <td>${formatPrice(transfer.order_total)}</td>
                                </tr>
                                <tr>
                                    <th>Số tiền chuyển</th>
                                    <td>${formatPrice(transfer.transfer_amount)}</td>
                                </tr>
                                <tr>
                                    <th>Ngân hàng</th>
                                    <td>${transfer.bank_account || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Trạng thái</th>
                                    <td>
                                        <span class="badge bg-${getStatusBadge(transfer.status)}">
                                            ${getStatusText(transfer.status)}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Thời gian chuyển</th>
                                    <td>${formatDate(transfer.transfer_date)}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="bx bx-user text-primary me-1"></i> Thông tin khách hàng</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered mb-0">
                                <tr>
                                    <th width="40%">Tên khách hàng</th>
                                    <td>${customerName}</td>
                                </tr>
                                <tr>
                                    <th>Email</th>
                                    <td>${transfer.email || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Số điện thoại</th>
                                    <td>${transfer.customer_phone || order?.phone || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Tài khoản</th>
                                    <td>${transfer.username || 'N/A'}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="card border mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="bx bx-image text-primary me-1"></i> Biên lai chuyển khoản</h6>
                        </div>
                        <div class="card-body text-center">
                            ${transfer.receipt_image 
                                ? `<img src="${transfer.receipt_image}" class="img-fluid" style="max-height: 300px;" alt="Biên lai chuyển khoản">`
                                : `<div class="alert alert-warning">Không có biên lai chuyển khoản</div>`
                            }
                        </div>
                    </div>
                </div>
            </div>
            
            ${transfer.admin_note && transfer.status !== 'pending' ? `
            <div class="row">
                <div class="col-12">
                    <div class="alert alert-info">
                        <h6 class="mb-1"><i class="bx bx-info-circle me-1"></i> Ghi chú của Admin</h6>
                        <p class="mb-0">${transfer.admin_note}</p>
                    </div>
                </div>
            </div>
            ` : ''}
        `;
        
        // Ẩn nút xác nhận/từ chối nếu đang ở chế độ chỉ đọc
        const modal = document.getElementById('transferVerificationModal');
        const approveBtn = modal.querySelector('.btn-success');
        const rejectBtn = modal.querySelector('.btn-danger');
        const cancelBtn = modal.querySelector('.btn-warning');
        const statusContainer = modal.querySelector('.card.mt-3');
        
        // Cập nhật giá trị mặc định cho select box trạng thái đơn hàng và thanh toán
        const orderStatusSelect = document.getElementById('orderStatusSelect');
        const paymentStatusSelect = document.getElementById('paymentStatusSelect');
        orderStatusSelect.value = "";
        paymentStatusSelect.value = "";
        
        if (readOnly) {
            approveBtn.style.display = 'none';
            rejectBtn.style.display = 'none';
            cancelBtn.style.display = 'none';
            statusContainer.style.display = 'none';
        } else {
            approveBtn.style.display = 'inline-block';
            rejectBtn.style.display = 'inline-block';
            // Chỉ hiển thị nút Hủy xác nhận nếu trạng thái không phải là 'pending'
            cancelBtn.style.display = transfer.status !== 'pending' ? 'inline-block' : 'none';
            statusContainer.style.display = 'block';
        }
        
        // Lưu trữ ID đơn hàng hiện tại vào data attribute
        modal.setAttribute('data-order-id', currentOrderId);
        modal.setAttribute('data-payment-status', transfer.payment_status || 'pending');
        modal.setAttribute('data-order-status', transfer.order_status || 'pending');
        
        // Hiển thị modal
        const transferModal = new bootstrap.Modal(document.getElementById('transferVerificationModal'));
        transferModal.show();
    } catch (error) {
        showAlert('error', error.message || 'Không thể tải thông tin chuyển khoản');
    } finally {
        hideLoading();
    }
}

// Cập nhật trạng thái xác nhận chuyển khoản
async function updateTransferStatus(status) {
    try {
        if (!currentTransferId) {
            throw new Error('Không có thông tin xác nhận chuyển khoản');
        }
        
        showLoading();
        
        const adminNote = document.getElementById('adminNote').value;
        const modal = document.getElementById('transferVerificationModal');
        const orderId = modal.getAttribute('data-order-id');
        const orderStatus = document.getElementById('orderStatusSelect').value;
        const paymentStatus = document.getElementById('paymentStatusSelect').value;
        
        // Cập nhật trạng thái chuyển khoản
        const response = await fetch('/api/payments.php?action=update-bank-transfer', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                confirmation_id: currentTransferId,
                status,
                admin_note: adminNote,
                order_status: orderStatus // Gửi trạng thái đơn hàng mới
            })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            // Nếu có cập nhật trạng thái thanh toán
            if (paymentStatus && orderId) {
                try {
                    await updatePaymentStatus(orderId, paymentStatus);
                } catch (error) {
                    console.error('Lỗi khi cập nhật trạng thái thanh toán:', error);
                }
            }
            
            // Đóng modal
            const transferModal = bootstrap.Modal.getInstance(document.getElementById('transferVerificationModal'));
            transferModal.hide();
            
            // Hiển thị thông báo thành công
            showAlert('success', data.message);
            
            // Tải lại danh sách
            loadBankTransfers(1);
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể cập nhật trạng thái xác nhận chuyển khoản');
    } finally {
        hideLoading();
    }
}

// Cập nhật trạng thái thanh toán
async function updatePaymentStatus(orderId, paymentStatus) {
    if (!orderId || !paymentStatus) return;
    
    try {
        const response = await fetch('/api/orders.php?action=update-payment-status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                order_id: orderId,
                payment_status: paymentStatus,
                note: 'Cập nhật từ trang quản lý thanh toán',
                update_order_status: true
            })
        });
        
        const data = await response.json();
        
        if (data.status !== 'success') {
            throw new Error(data.message || 'Không thể cập nhật trạng thái thanh toán đơn hàng');
        }
        
        return true;
    } catch (error) {
        console.error('Lỗi cập nhật trạng thái thanh toán:', error);
        throw error;
    }
}

// Thêm các hàm hỗ trợ hiển thị trạng thái thanh toán
function getPaymentStatusBadge(status) {
    const badges = {
        'pending': 'warning',
        'paid': 'success',
        'failed': 'danger',
        'refunded': 'info'
    };
    return badges[status] || 'secondary';
}

function getPaymentStatusText(status) {
    const texts = {
        'pending': 'Chưa thanh toán',
        'paid': 'Đã thanh toán',
        'failed': 'Thanh toán thất bại',
        'refunded': 'Đã hoàn tiền'
    };
    return texts[status] || status;
}

// Load tài khoản ngân hàng
async function loadBankAccounts() {
    try {
        showLoading();
        
        const response = await fetch('/api/payments.php?action=list-bank-accounts');
        const data = await response.json();
        
        if (data.status === 'success') {
            renderBankAccounts(data.data);
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể tải danh sách tài khoản ngân hàng');
    } finally {
        hideLoading();
    }
}

// Render danh sách tài khoản ngân hàng
function renderBankAccounts(accounts) {
    const container = document.getElementById('bankAccountsContainer');
    
    if (accounts.length === 0) {
        container.innerHTML = `
            <div class="col-12">
                <div class="alert alert-info">
                    Chưa có tài khoản ngân hàng nào. Vui lòng thêm tài khoản mới.
                </div>
            </div>
        `;
        return;
    }
    
    container.innerHTML = accounts.map(account => {
        const isDefault = account.is_default == 1;
        const isActive = account.status === 'active';
        
        return `
        <div class="col-md-6 col-lg-4">
            <div class="bank-account-card ${isDefault ? 'default' : ''}">
                ${isDefault ? '<div class="default-badge">Mặc định</div>' : ''}
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">${account.bank_name}</h5>
                    <span class="badge bg-${isActive ? 'success' : 'secondary'} status-badge">
                        ${isActive ? 'Hoạt động' : 'Tạm khóa'}
                    </span>
                </div>
                
                <div class="mb-3">
                    <div class="d-flex justify-content-between">
                        <small class="text-muted">Số tài khoản:</small>
                        <strong>${account.account_number}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <small class="text-muted">Chủ tài khoản:</small>
                        <span>${account.account_holder}</span>
                    </div>
                    ${account.branch ? `
                    <div class="d-flex justify-content-between">
                        <small class="text-muted">Chi nhánh:</small>
                        <span>${account.branch}</span>
                    </div>
                    ` : ''}
                </div>
                
                ${account.qr_image ? `
                <div class="text-center mb-3">
                    <img src="${account.qr_image}" class="qr-image" alt="QR Code">
                </div>
                ` : ''}
                
                <div class="btn-group w-100">
                    <button type="button" class="btn btn-sm btn-primary" onclick="editBankAccount(${account.account_id})">
                        <i class="bx bx-edit"></i> Sửa
                    </button>
                    
                    ${!isDefault ? `
                    <button type="button" class="btn btn-sm btn-danger" onclick="deleteBankAccount(${account.account_id})">
                        <i class="bx bx-trash"></i> Xóa
                    </button>
                    ` : ''}
                    
                    ${!isDefault ? `
                    <button type="button" class="btn btn-sm btn-info" onclick="setDefaultBankAccount(${account.account_id})">
                        <i class="bx bx-check-double"></i> Đặt mặc định
                    </button>
                    ` : ''}
                </div>
            </div>
        </div>
        `;
    }).join('');
}

// Hiển thị modal thêm/sửa tài khoản ngân hàng
function showBankAccountModal(accountId = 0) {
    // Reset form
    document.getElementById('bankAccountForm').reset();
    document.getElementById('accountId').value = 0;
    document.getElementById('qrImagePreview').innerHTML = '';
    qrImageBase64 = '';
    
    // Đổi tiêu đề modal
    document.getElementById('bankAccountModalTitle').textContent = 
        accountId ? 'Sửa tài khoản ngân hàng' : 'Thêm tài khoản ngân hàng';
    
    // Nếu là sửa, load dữ liệu tài khoản
    if (accountId) {
        try {
            showLoading();
            
            fetch(`/api/payments.php?action=get-bank-account&id=${accountId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        const account = data.data;
                        
                        document.getElementById('accountId').value = account.account_id;
                        document.getElementById('bankName').value = account.bank_name;
                        document.getElementById('branch').value = account.branch || '';
                        document.getElementById('accountNumber').value = account.account_number;
                        document.getElementById('accountHolder').value = account.account_holder;
                        document.getElementById('status').value = account.status;
                        document.getElementById('isDefault').checked = account.is_default == 1;
                        
                        if (account.qr_image) {
                            document.getElementById('qrImagePreview').innerHTML = `
                                <img src="${account.qr_image}" class="img-thumbnail" style="max-height: 150px;" alt="QR Image">
                            `;
                            qrImageBase64 = account.qr_image;
                        }
                        hideLoading();
                    } else {
                        throw new Error(data.message);
                    }
                })
                .catch(error => {
                    hideLoading();
                    showAlert('error', error.message || 'Không thể tải thông tin tài khoản ngân hàng');
                });
        } catch (error) {
            hideLoading();
            showAlert('error', error.message || 'Không thể tải thông tin tài khoản ngân hàng');
        }
    }
    
    // Hiển thị modal
    const bankAccountModal = new bootstrap.Modal(document.getElementById('bankAccountModal'));
    bankAccountModal.show();
}

// Sửa tài khoản ngân hàng
function editBankAccount(accountId) {
    showBankAccountModal(accountId);
}

// Xử lý upload hình ảnh QR
document.getElementById('qrImage').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;
    
    if (!file.type.match('image.*')) {
        showAlert('error', 'Vui lòng chọn file hình ảnh');
        return;
    }
    
    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('qrImagePreview').innerHTML = `
            <img src="${e.target.result}" class="img-thumbnail" style="max-height: 150px;" alt="QR Image">
        `;
        qrImageBase64 = e.target.result;
    };
    reader.readAsDataURL(file);
});

// Lưu tài khoản ngân hàng
async function saveBankAccount() {
    try {
        const form = document.getElementById('bankAccountForm');
        
        // Kiểm tra validate
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }
        
        showLoading();
        
        const accountId = document.getElementById('accountId').value;
        const bankName = document.getElementById('bankName').value;
        const branch = document.getElementById('branch').value;
        const accountNumber = document.getElementById('accountNumber').value;
        const accountHolder = document.getElementById('accountHolder').value;
        const status = document.getElementById('status').value;
        const isDefault = document.getElementById('isDefault').checked ? 1 : 0;
        
        const response = await fetch('/api/payments.php?action=save-bank-account', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                account_id: accountId,
                bank_name: bankName,
                branch: branch,
                account_number: accountNumber,
                account_holder: accountHolder,
                qr_image: qrImageBase64,
                status: status,
                is_default: isDefault
            })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            // Đóng modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('bankAccountModal'));
            modal.hide();
            
            // Hiển thị thông báo thành công
            showAlert('success', data.message);
            
            // Tải lại danh sách
            loadBankAccounts();
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể lưu tài khoản ngân hàng');
    } finally {
        hideLoading();
    }
}

// Xóa tài khoản ngân hàng
async function deleteBankAccount(accountId) {
    try {
        const result = await Swal.fire({
            title: 'Xác nhận xóa',
            text: 'Bạn có chắc chắn muốn xóa tài khoản ngân hàng này?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Xóa',
            cancelButtonText: 'Hủy'
        });
        
        if (result.isConfirmed) {
            showLoading();
            
            const response = await fetch('/api/payments.php?action=delete-bank-account', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    account_id: accountId
                })
            });
            
            const data = await response.json();
            
            if (data.status === 'success') {
                showAlert('success', data.message);
                
                // Tải lại danh sách
                loadBankAccounts();
            } else {
                throw new Error(data.message);
            }
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể xóa tài khoản ngân hàng');
    } finally {
        hideLoading();
    }
}

// Đặt tài khoản mặc định
async function setDefaultBankAccount(accountId) {
    try {
        showLoading();
        
        const response = await fetch('/api/payments.php?action=set-default-bank-account', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                account_id: accountId
            })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            showAlert('success', data.message);
            
            // Tải lại danh sách
            loadBankAccounts();
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể đặt tài khoản mặc định');
    } finally {
        hideLoading();
    }
}

// Thêm hàm kiểm tra dữ liệu ban đầu khi không có bản ghi nào
function initEmptyData() {
    // Kiểm tra xem đã có dữ liệu tài khoản ngân hàng nào chưa
    fetch('/api/payments.php?action=list-bank-accounts')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success' && (!data.data || data.data.length === 0)) {
                // Nếu chưa có tài khoản ngân hàng nào, tạo một tài khoản mặc định
                fetch('/api/payments.php?action=save-bank-account', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        bank_name: 'Vietcombank',
                        account_number: '1234567890',
                        account_holder: 'CÔNG TY CP WEBSALER',
                        branch: 'Chi nhánh Hà Nội',
                        is_default: 1,
                        status: 'active'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        console.log('Đã tạo tài khoản ngân hàng mặc định');
                        loadBankAccounts();
                    }
                })
                .catch(error => console.error('Lỗi khi tạo tài khoản ngân hàng:', error));
            }
        })
        .catch(error => console.error('Lỗi khi kiểm tra tài khoản ngân hàng:', error));
}

// Cập nhật hàm initialize để gọi hàm kiểm tra dữ liệu ban đầu
document.addEventListener('DOMContentLoaded', function() {
    // Kiểm tra và khởi tạo dữ liệu ban đầu nếu cần
    initEmptyData();
    
    // Load dữ liệu tab mặc định (transactions)
    loadTransactions(1);
    
    // Add event listeners cho tab
    document.querySelectorAll('.nav-link').forEach(tab => {
        tab.addEventListener('click', function(e) {
            const target = this.getAttribute('data-bs-target');
            
            if (target === '#transactions') {
                loadTransactions(1);
            } else if (target === '#transfers') {
                loadBankTransfers(1);
            } else if (target === '#bank-accounts') {
                loadBankAccounts();
            }
        });
    });
    
    // Add event listeners for search inputs
    document.getElementById('transactionSearchInput').addEventListener('input', 
        debounce(() => loadTransactions(1), 500)
    );
    
    document.getElementById('transferSearchInput').addEventListener('input', 
        debounce(() => loadBankTransfers(1), 500)
    );
    
    // Add filter change listeners for transactions
    ['transactionStatusFilter', 'transactionProviderFilter', 'transactionDateFrom', 'transactionDateTo'].forEach(id => {
        document.getElementById(id).addEventListener('change', () => loadTransactions(1));
    });
    
    // Add filter change listeners for transfers
    ['transferStatusFilter', 'transferDateFrom', 'transferDateTo'].forEach(id => {
        document.getElementById(id).addEventListener('change', () => loadBankTransfers(1));
    });
    
    // Thêm sự kiện cho nút thêm tài khoản ngân hàng
    document.querySelector('button.btn-primary').addEventListener('click', function() {
        showBankAccountModal();
    });
});

// Cập nhật trạng thái đơn hàng
async function updateOrderStatus(orderId, status) {
    try {
        if (!orderId || !status) return;
        
        const response = await fetch('/api/orders.php?action=update-status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                order_id: orderId,
                status: status
            })
        });
        
        const data = await response.json();
        
        if (data.status !== 'success') {
            throw new Error(data.message || 'Không thể cập nhật trạng thái đơn hàng');
        }
        
        // Không hiển thị thông báo riêng vì chúng ta sẽ hiển thị thông báo chung sau khi xác nhận chuyển khoản
    } catch (error) {
        console.error('Lỗi cập nhật trạng thái đơn hàng:', error);
        // Ghi log lỗi nhưng không hiện thông báo để tránh nhầm lẫn với thông báo chính
    }
}

// Load danh sách giao dịch VNPay
async function loadVnPayTransactions(page = 1) {
    try {
        showLoading();
        
        const search = document.getElementById('vnpaySearchInput').value;
        const status = document.getElementById('vnpayStatusFilter').value;
        const dateFrom = document.getElementById('vnpayDateFrom').value;
        const dateTo = document.getElementById('vnpayDateTo').value;
        const limit = 10;
        
        // Gọi API để lấy danh sách giao dịch VNPay
        const response = await fetch(`/api/payments.php?action=list-transactions&page=${page}&limit=${limit}&search=${encodeURIComponent(search)}&status=${status}&provider=vnpay&date_from=${dateFrom}&date_to=${dateTo}`);
        const data = await response.json();
        
        if (data.status !== 'success') {
            throw new Error(data.message || 'Không thể tải danh sách giao dịch VNPay');
        }
        
        // Render bảng
        const tbody = document.getElementById('vnpayTransactionsTable');
        
        if (!data.data || data.data.length === 0) {
            tbody.innerHTML = `<tr><td colspan="8" class="text-center">Không có giao dịch VNPay nào</td></tr>`;
        } else {
            tbody.innerHTML = data.data.map(transaction => {
                const statusBadge = {
                    'success': 'bg-success',
                    'failed': 'bg-danger',
                    'pending': 'bg-warning',
                    'refunded': 'bg-info',
                    'partial_refund': 'bg-info'
                };
                
                const statusText = {
                    'success': 'Thành công',
                    'failed': 'Thất bại',
                    'pending': 'Đang xử lý',
                    'refunded': 'Đã hoàn tiền',
                    'partial_refund': 'Hoàn tiền một phần'
                };
                
                return `
                    <tr>
                        <td>${transaction.provider_transaction_id || 'N/A'}</td>
                        <td><a href="/views/admin/pages/orders/detail.php?id=${transaction.order_id}" target="_blank">${transaction.order_code || 'N/A'}</a></td>
                        <td>
                            <div class="d-flex flex-column">
                                <span>${transaction.first_name && transaction.last_name ? `${transaction.first_name} ${transaction.last_name}` : transaction.username || 'N/A'}</span>
                                <small class="text-muted">${transaction.email || 'N/A'}</small>
                            </div>
                        </td>
                        <td>${formatPrice(transaction.amount)}</td>
                        <td>${transaction.bank_code || 'N/A'}</td>
                        <td>${formatDate(transaction.transaction_date)}</td>
                        <td><span class="badge ${statusBadge[transaction.status] || 'bg-secondary'}">${statusText[transaction.status] || transaction.status}</span></td>
                        <td>
                            <button type="button" class="btn btn-sm btn-info" onclick="showVnPayDetail(${transaction.transaction_id})">
                                <i class="bx bx-info-circle"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }
        
        // Cập nhật phân trang
        updateVnPayPagination(data.pagination);
        
    } catch (error) {
        showAlert('error', error.message || 'Không thể tải danh sách giao dịch VNPay');
    } finally {
        hideLoading();
    }
}

// Hiển thị chi tiết giao dịch VNPay
async function showVnPayDetail(transactionId) {
    try {
        showLoading();
        
        // Gọi API để lấy chi tiết giao dịch
        const response = await fetch(`/api/payments.php?action=get-transaction&id=${transactionId}`);
        const data = await response.json();
        
        if (data.status !== 'success') {
            throw new Error(data.message || 'Không thể tải chi tiết giao dịch VNPay');
        }
        
        const transaction = data.data;
        currentVnpayTransaction = transaction;
        
        // Parse rawResponse để hiển thị chi tiết giao dịch
        let rawData = {};
        if (transaction.raw_response) {
            try {
                rawData = JSON.parse(transaction.raw_response);
            } catch (e) {
                console.error('Lỗi parse raw_response:', e);
                rawData = {};
            }
        }
        
        // Render nội dung modal
        const modalContent = document.getElementById('vnpayDetailContent');
        
        modalContent.innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <div class="card border mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="bx bx-receipt text-primary me-1"></i> Thông tin giao dịch</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered mb-0">
                                <tr>
                                    <th width="40%">Mã giao dịch VNPay</th>
                                    <td>${transaction.provider_transaction_id || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Mã đơn hàng</th>
                                    <td>
                                        <a href="/views/admin/pages/orders/detail.php?id=${transaction.order_id}" target="_blank" class="text-primary fw-bold">
                                            ${transaction.order_code || 'N/A'}
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Trạng thái đơn hàng</th>
                                    <td>
                                        <span class="badge bg-${getOrderStatusBadge(transaction.order_status)}">
                                            ${getOrderStatusText(transaction.order_status)}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Trạng thái thanh toán</th>
                                    <td>
                                        <span class="badge bg-${getPaymentStatusBadge(transaction.payment_status)}">
                                            ${getPaymentStatusText(transaction.payment_status)}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Số tiền</th>
                                    <td>${formatPrice(transaction.amount)}</td>
                                </tr>
                                <tr>
                                    <th>Ngân hàng</th>
                                    <td>${transaction.bank_code || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Thời gian giao dịch</th>
                                    <td>${formatDate(transaction.transaction_date)}</td>
                                </tr>
                                <tr>
                                    <th>Trạng thái giao dịch</th>
                                    <td>
                                        <span class="badge ${transaction.status === 'success' ? 'bg-success' : (transaction.status === 'failed' ? 'bg-danger' : 'bg-warning')}">
                                            ${transaction.status === 'success' ? 'Thành công' : (transaction.status === 'failed' ? 'Thất bại' : 'Đang xử lý')}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="bx bx-user text-primary me-1"></i> Thông tin khách hàng</h6>
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered mb-0">
                                <tr>
                                    <th width="40%">Tên khách hàng</th>
                                    <td>${transaction.first_name && transaction.last_name ? `${transaction.first_name} ${transaction.last_name}` : transaction.username || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Email</th>
                                    <td>${transaction.email || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <th>Tài khoản</th>
                                    <td>${transaction.username || 'N/A'}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <div class="card border mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="bx bx-code-alt text-primary me-1"></i> Dữ liệu giao dịch</h6>
                        </div>
                        <div class="card-body">
                            <pre class="bg-light p-3 rounded">${formatJsonPretty(rawData)}</pre>
                        </div>
                    </div>
                </div>
            </div>
            
            ${transaction.response_message ? `
            <div class="row">
                <div class="col-12">
                    <div class="alert alert-info">
                        <h6 class="mb-1"><i class="bx bx-info-circle me-1"></i> Ghi chú giao dịch</h6>
                        <p class="mb-0">${transaction.response_message}</p>
                    </div>
                </div>
            </div>
            ` : ''}
        `;
        
        // Đặt giá trị mặc định cho các select box
        document.getElementById('vnpayOrderStatusSelect').value = '';
        document.getElementById('vnpayPaymentStatusSelect').value = '';
        document.getElementById('vnpayAdminNote').value = '';
        
        // Lưu trữ thông tin đơn hàng vào data attribute của modal
        const modal = document.getElementById('vnpayDetailModal');
        modal.setAttribute('data-order-id', transaction.order_id);
        modal.setAttribute('data-order-code', transaction.order_code);
        modal.setAttribute('data-transaction-id', transaction.transaction_id);
        
        // Hiển thị modal
        const vnpayModal = new bootstrap.Modal(document.getElementById('vnpayDetailModal'));
        vnpayModal.show();
        
    } catch (error) {
        showAlert('error', error.message || 'Không thể tải chi tiết giao dịch VNPay');
    } finally {
        hideLoading();
    }
}

// Cập nhật thông tin giao dịch VNPay
async function updateVnPayTransaction() {
    try {
        showLoading();
        
        const modal = document.getElementById('vnpayDetailModal');
        const orderId = modal.getAttribute('data-order-id');
        const orderCode = modal.getAttribute('data-order-code');
        const transactionId = modal.getAttribute('data-transaction-id');
        const orderStatus = document.getElementById('vnpayOrderStatusSelect').value;
        const paymentStatus = document.getElementById('vnpayPaymentStatusSelect').value;
        const adminNote = document.getElementById('vnpayAdminNote').value;
        
        if (!currentVnpayTransaction || !currentVnpayTransaction.raw_response) {
            throw new Error('Không có dữ liệu giao dịch để cập nhật');
        }
        
        // Parse dữ liệu giao dịch
        let transactionData;
        try {
            if (typeof currentVnpayTransaction.raw_response === 'string') {
                transactionData = JSON.parse(currentVnpayTransaction.raw_response);
            } else {
                transactionData = currentVnpayTransaction.raw_response;
            }
        } catch (e) {
            console.error('Lỗi parse dữ liệu giao dịch:', e);
            transactionData = {};
        }
        
        // Cập nhật giao dịch VNPay
        const response = await fetch('/api/payments.php?action=sync-vnpay-transaction', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                order_code: orderCode,
                transaction_data: transactionData,
                admin_note: adminNote,
                update_order_status: !!orderStatus,
                order_status: orderStatus
            })
        });
        
        const result = await response.json();
        
        if (result.status !== 'success') {
            throw new Error(result.message || 'Không thể cập nhật giao dịch VNPay');
        }
        
        // Nếu có cập nhật trạng thái thanh toán
        if (paymentStatus) {
            try {
                await updatePaymentStatus(orderId, paymentStatus);
            } catch (error) {
                console.error('Lỗi khi cập nhật trạng thái thanh toán:', error);
                // Tiếp tục nhưng ghi nhật ký lỗi
            }
        }
        
        // Đóng modal
        const vnpayModal = bootstrap.Modal.getInstance(document.getElementById('vnpayDetailModal'));
        vnpayModal.hide();
        
        // Hiển thị thông báo thành công
        showAlert('success', 'Đã cập nhật thông tin giao dịch VNPay thành công');
        
        // Tải lại danh sách
        loadVnPayTransactions(1);
        
    } catch (error) {
        showAlert('error', error.message || 'Không thể cập nhật giao dịch VNPay');
    } finally {
        hideLoading();
    }
}

// Đồng bộ lại tất cả giao dịch VNPay
function syncVnPayTransactions() {
    // Hiển thị modal xác nhận
    Swal.fire({
        title: 'Đồng bộ giao dịch VNPay',
        text: 'Bạn có chắc chắn muốn đồng bộ lại toàn bộ giao dịch VNPay?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Đồng bộ',
        cancelButtonText: 'Hủy',
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33'
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                showLoading();
                
                // Gọi API để đồng bộ giao dịch
                const response = await fetch('/api/payments.php?action=sync-all-vnpay-transactions', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        limit: 100, // Giới hạn số lượng giao dịch cần đồng bộ
                        days: 30 // Giới hạn thời gian giao dịch (30 ngày gần nhất)
                    })
                });
                
                const result = await response.json();
                
                if (result.status !== 'success') {
                    throw new Error(result.message || 'Không thể đồng bộ giao dịch VNPay');
                }
                
                // Hiển thị thông báo thành công
                showAlert('success', `Đã đồng bộ ${result.synced_count || 0} giao dịch VNPay thành công`);
                
                // Tải lại danh sách
                loadVnPayTransactions(1);
                
            } catch (error) {
                showAlert('error', error.message || 'Không thể đồng bộ giao dịch VNPay');
            } finally {
                hideLoading();
            }
        }
    });
}

// Cập nhật phân trang VNPay
function updateVnPayPagination(pagination) {
    // Cập nhật thông tin phân trang
    const info = document.getElementById('vnpayPaginationInfo');
    const start = ((pagination.page - 1) * pagination.limit) + 1;
    const end = Math.min(start + pagination.limit - 1, pagination.total);
    info.textContent = `Hiển thị ${start} đến ${end} trên tổng số ${pagination.total} giao dịch`;
    
    // Cập nhật phân trang
    const paginationEl = document.getElementById('vnpayPagination');
    let html = '';
    
    // Nút Previous
    html += `
        <li class="page-item ${pagination.page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadVnPayTransactions(${pagination.page - 1})">
                <i class="bx bx-chevron-left"></i>
            </a>
        </li>
    `;
    
    // Các trang
    let startPage = Math.max(1, pagination.page - 2);
    let endPage = Math.min(pagination.total_pages, pagination.page + 2);
    
    // Luôn hiển thị trang đầu
    if (startPage > 1) {
        html += `
            <li class="page-item">
                <a class="page-link" href="javascript:void(0);" onclick="loadVnPayTransactions(1)">1</a>
            </li>
        `;
        
        if (startPage > 2) {
            html += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
        }
    }
    
    // Các trang giữa
    for (let i = startPage; i <= endPage; i++) {
        html += `
            <li class="page-item ${i === pagination.page ? 'active' : ''}">
                <a class="page-link" href="javascript:void(0);" onclick="loadVnPayTransactions(${i})">${i}</a>
            </li>
        `;
    }
    
    // Luôn hiển thị trang cuối
    if (endPage < pagination.total_pages) {
        if (endPage < pagination.total_pages - 1) {
            html += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
        }
        
        html += `
            <li class="page-item">
                <a class="page-link" href="javascript:void(0);" onclick="loadVnPayTransactions(${pagination.total_pages})">${pagination.total_pages}</a>
            </li>
        `;
    }
    
    // Nút Next
    html += `
        <li class="page-item ${pagination.page === pagination.total_pages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadVnPayTransactions(${pagination.page + 1})">
                <i class="bx bx-chevron-right"></i>
            </a>
        </li>
    `;
    
    paginationEl.innerHTML = html;
}

// Format JSON cho dễ đọc
function formatJsonPretty(json) {
    try {
        if (typeof json === 'string') {
            json = JSON.parse(json);
        }
        return JSON.stringify(json, null, 2);
    } catch (e) {
        console.error('Lỗi format JSON:', e);
        return JSON.stringify(json);
    }
}

// Khởi tạo các sự kiện khi trang được tải
document.addEventListener('DOMContentLoaded', function() {
    // Thêm event listeners cho tab VNPay
    document.querySelector('button[data-bs-target="#vnpay-tab"]').addEventListener('click', function() {
        // Tải dữ liệu VNPay khi tab được chọn
        loadVnPayTransactions(1);
    });
    
    // Thêm event listener cho input tìm kiếm VNPay
    document.getElementById('vnpaySearchInput').addEventListener('input', debounce(() => loadVnPayTransactions(1), 500));
    
    // Thêm event listener cho dropdown trạng thái VNPay
    document.getElementById('vnpayStatusFilter').addEventListener('change', () => loadVnPayTransactions(1));
    
    // Thiết lập ngày mặc định cho bộ lọc VNPay
    const today = new Date();
    const thirtyDaysAgo = new Date();
    thirtyDaysAgo.setDate(today.getDate() - 30);
    
    document.getElementById('vnpayDateFrom').valueAsDate = thirtyDaysAgo;
    document.getElementById('vnpayDateTo').valueAsDate = today;
});
</script>