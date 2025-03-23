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

// Kiểm tra role - chỉ admin mới có quyền quản lý thanh toán
if ($_SESSION['admin_role'] !== 'admin') {
    header('Location: /views/admin/pages/auth/login.php?error=unauthorized');
    exit();
}

$pageTitle = "Quản lý Thanh toán";
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/menu.php';
?>

<style>
    .payment-badge {
        padding: 0.35rem 0.5rem;
        font-size: 0.75rem;
        font-weight: 500;
        border-radius: 0.25rem;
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
    
    .nav-pills .nav-link.active {
        background-color: #696cff;
        color: #fff;
    }
    
    .bank-logo {
        width: 60px;
        height: 60px;
        object-fit: contain;
    }
    
    .table > :not(caption) > * > * {
        padding: 1rem 0.75rem;
    }
    
    .table td {
        vertical-align: middle;
    }
</style>

<!-- Layout page -->
<div class="layout-page">
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/navbar.php'; ?>

    <!-- Content wrapper -->
    <div class="content-wrapper">
        <!-- Content -->
        <div class="container-xxl flex-grow-1 container-p-y">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Quản lý Thanh toán</h5>
                </div>
                <div class="card-body">
                    <ul class="nav nav-pills mb-4" id="paymentTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="transactions-tab" data-bs-toggle="tab" 
                                    data-bs-target="#transactions" type="button" role="tab">
                                <i class="bx bx-transfer me-1"></i>Giao dịch
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="refunds-tab" data-bs-toggle="tab" 
                                    data-bs-target="#refunds" type="button" role="tab">
                                <i class="bx bx-undo me-1"></i>Hoàn tiền
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="bank-accounts-tab" data-bs-toggle="tab" 
                                    data-bs-target="#bank-accounts" type="button" role="tab">
                                <i class="bx bx-credit-card me-1"></i>Tài khoản ngân hàng
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="payment-methods-tab" data-bs-toggle="tab" 
                                    data-bs-target="#payment-methods" type="button" role="tab">
                                <i class="bx bx-cog me-1"></i>Phương thức thanh toán
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- 1. Transactions Tab -->
                        <div class="tab-pane fade show active" id="transactions" role="tabpanel">
                            <div class="row mb-4 g-3">
                                <div class="col-md-3">
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                                        <input type="text" class="form-control" id="transactionSearchInput" 
                                               placeholder="Tìm theo mã, đơn hàng...">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <select class="form-select" id="transactionStatusFilter">
                                        <option value="">Tất cả trạng thái</option>
                                        <option value="completed">Hoàn thành</option>
                                        <option value="pending">Đang xử lý</option>
                                        <option value="failed">Thất bại</option>
                                        <option value="refunded">Đã hoàn tiền</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select class="form-select" id="paymentMethodFilter">
                                        <option value="">Tất cả phương thức</option>
                                        <option value="bank_transfer">Chuyển khoản</option>
                                        <option value="vnpay">VNPay</option>
                                        <option value="momo">MoMo</option>
                                        <option value="cod">COD</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="date" class="form-control" id="transactionStartDate">
                                </div>
                                <div class="col-md-2">
                                    <input type="date" class="form-control" id="transactionEndDate">
                                </div>
                                <div class="col-md-1">
                                    <button class="btn btn-outline-primary w-100" onclick="loadTransactions(1)">
                                        <i class="bx bx-filter-alt"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th width="15%">Mã giao dịch</th>
                                            <th width="15%">Đơn hàng</th>
                                            <th width="15%">Phương thức</th>
                                            <th width="15%">Số tiền</th>
                                            <th width="15%">Trạng thái</th>
                                            <th width="15%">Thời gian</th>
                                            <th width="10%">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody id="transactionsTable"></tbody>
                                </table>
                            </div>

                            <!-- Pagination for transactions -->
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

                        <!-- 2. Refunds Tab -->
                        <div class="tab-pane fade" id="refunds" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="mb-0">Danh sách hoàn tiền</h5>
                            </div>

                            <div class="row mb-4 g-3">
                                <div class="col-md-3">
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                                        <input type="text" class="form-control" id="refundSearchInput" 
                                               placeholder="Tìm theo mã, đơn hàng...">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <select class="form-select" id="refundStatusFilter">
                                        <option value="">Tất cả trạng thái</option>
                                        <option value="pending">Đang xử lý</option>
                                        <option value="completed">Hoàn thành</option>
                                        <option value="rejected">Từ chối</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="date" class="form-control" id="refundStartDate">
                                </div>
                                <div class="col-md-2">
                                    <input type="date" class="form-control" id="refundEndDate">
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-outline-primary" onclick="loadRefunds(1)">
                                        <i class="bx bx-filter-alt me-1"></i> Lọc
                                    </button>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Mã hoàn tiền</th>
                                            <th>Đơn hàng</th>
                                            <th>Giao dịch gốc</th>
                                            <th>Số tiền</th>
                                            <th>Lý do</th>
                                            <th>Trạng thái</th>
                                            <th>Thời gian</th>
                                            <th>Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody id="refundsTable"></tbody>
                                </table>
                            </div>

                            <!-- Pagination for refunds -->
                            <div class="row mt-4">
                                <div class="col-sm-12 col-md-5">
                                    <div class="dataTables_info" id="refunds-pagination-info"></div>
                                </div>
                                <div class="col-sm-12 col-md-7">
                                    <div class="dataTables_paginate paging_simple_numbers">
                                        <ul class="pagination justify-content-end" id="refunds-pagination"></ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Bank Accounts Tab -->
                        <div class="tab-pane fade" id="bank-accounts" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="mb-0">Tài khoản ngân hàng</h5>
                                <button class="btn btn-primary" onclick="showBankAccountModal()">
                                    <i class="bx bx-plus me-1"></i> Thêm tài khoản
                                </button>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th width="5%">#</th>
                                            <th width="10%">Ngân hàng</th>
                                            <th width="20%">Tên ngân hàng</th>
                                            <th width="15%">Chủ tài khoản</th>
                                            <th width="15%">Số tài khoản</th>
                                            <th width="10%">Chi nhánh</th>
                                            <th width="10%">Trạng thái</th>
                                            <th width="15%">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody id="bankAccountsTable"></tbody>
                                </table>
                            </div>
                        </div>

                        <!-- 4. Payment Methods Tab -->
                        <div class="tab-pane fade" id="payment-methods" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h5 class="mb-0">Quản lý phương thức thanh toán</h5>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th width="5%">#</th>
                                            <th width="15%">Phương thức</th>
                                            <th width="35%">Mô tả</th>
                                            <th width="10%">Phí</th>
                                            <th width="15%">Trạng thái</th>
                                            <th width="20%">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody id="paymentMethodsTable"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- / Content -->

        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/footer.php'; ?>

        <!-- Loading backdrop -->
        <div class="content-backdrop fade"></div>
    </div>
</div>

<!-- Bank Account Modal -->
<div class="modal fade" id="bankAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bankAccountModalTitle">Thêm tài khoản ngân hàng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="bankAccountForm">
                    <input type="hidden" id="bank_account_id" name="bank_account_id">
                    <div class="mb-3">
                        <label class="form-label">Ngân hàng</label>
                        <select class="form-select" id="bank_id" name="bank_id" required>
                            <option value="">Chọn ngân hàng</option>
                            <!-- Danh sách ngân hàng sẽ được load bằng JavaScript -->
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Chủ tài khoản</label>
                        <input type="text" class="form-control" id="account_name" name="account_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Số tài khoản</label>
                        <input type="text" class="form-control" id="account_number" name="account_number" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Chi nhánh</label>
                        <input type="text" class="form-control" id="branch" name="branch">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Trạng thái</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="status" name="status" checked>
                            <label class="form-check-label">Kích hoạt</label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" onclick="saveBankAccount()">Lưu</button>
            </div>
        </div>
    </div>
</div>

<!-- Payment Method Modal -->
<div class="modal fade" id="paymentMethodModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="paymentMethodModalTitle">Cài đặt phương thức thanh toán</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="paymentMethodForm">
                    <input type="hidden" id="payment_method_id" name="payment_method_id">
                    <div class="mb-3">
                        <label class="form-label">Phương thức</label>
                        <input type="text" class="form-control" id="method_name" name="method_name" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mô tả</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phí giao dịch (%)</label>
                        <input type="number" class="form-control" id="fee" name="fee" min="0" max="100" step="0.01">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Thứ tự hiển thị</label>
                        <input type="number" class="form-control" id="sort_order" name="sort_order" min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Trạng thái</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="method_status" name="method_status" checked>
                            <label class="form-check-label">Kích hoạt</label>
                        </div>
                    </div>
                    <div id="methodSettingsArea">
                        <!-- Cài đặt động cho mỗi phương thức thanh toán -->
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" onclick="savePaymentMethod()">Lưu</button>
            </div>
        </div>
    </div>
</div>

<!-- Transaction detail modal -->
<div class="modal fade" id="transactionDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Chi tiết giao dịch</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="transactionDetail"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" id="createRefundBtn">Tạo hoàn tiền</button>
            </div>
        </div>
    </div>
</div>

<!-- Refund modal -->
<div class="modal fade" id="refundModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="refundModalTitle">Tạo yêu cầu hoàn tiền</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="refundForm">
                    <input type="hidden" id="transaction_id" name="transaction_id">
                    <input type="hidden" id="order_id" name="order_id">
                    
                    <div class="mb-3">
                        <label class="form-label">Số tiền hoàn</label>
                        <input type="text" class="form-control" id="refund_amount" name="refund_amount" required>
                        <div class="form-text">Tối đa: <span id="maxRefundAmount">0</span></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lý do hoàn tiền</label>
                        <select class="form-select" id="reason_type" name="reason_type">
                            <option value="customer_requested">Khách hàng yêu cầu</option>
                            <option value="duplicate_payment">Thanh toán trùng lặp</option>
                            <option value="fraudulent">Giao dịch gian lận</option>
                            <option value="order_cancelled">Đơn hàng bị hủy</option>
                            <option value="other">Khác</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Ghi chú</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" onclick="processRefund()">Xác nhận hoàn tiền</button>
            </div>
        </div>
    </div>
</div>

<script>
// Debounce function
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

// Format price to VND
function formatPrice(price) {
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND'
    }).format(price);
}

// Format date time
function formatDateTime(datetime) {
    if (!datetime) return '';
    const date = new Date(datetime);
    return date.toLocaleString('vi-VN', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Get status badge for transactions
function getTransactionStatusBadge(status) {
    const badges = {
        'completed': 'success',
        'pending': 'warning',
        'failed': 'danger',
        'refunded': 'info'
    };
    return badges[status] || 'secondary';
}

// Get status text for transactions
function getTransactionStatusText(status) {
    const texts = {
        'completed': 'Hoàn thành',
        'pending': 'Đang xử lý',
        'failed': 'Thất bại',
        'refunded': 'Đã hoàn tiền'
    };
    return texts[status] || status;
}

// Get status badge for refunds
function getRefundStatusBadge(status) {
    const badges = {
        'completed': 'success',
        'pending': 'warning',
        'rejected': 'danger'
    };
    return badges[status] || 'secondary';
}

// Get status text for refunds
function getRefundStatusText(status) {
    const texts = {
        'completed': 'Hoàn thành',
        'pending': 'Đang xử lý',
        'rejected': 'Từ chối'
    };
    return texts[status] || status;
}

// Get payment method text
function getPaymentMethodText(method) {
    const methods = {
        'bank_transfer': 'Chuyển khoản',
        'vnpay': 'VNPay',
        'momo': 'MoMo',
        'cod': 'Thanh toán khi nhận hàng'
    };
    return methods[method] || method;
}

// Show loading
function showLoading() {
    document.querySelector('.content-backdrop').classList.add('show');
}

// Hide loading
function hideLoading() {
    document.querySelector('.content-backdrop').classList.remove('show');
}

// Show alert message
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

// Load transactions
async function loadTransactions(page = 1) {
    try {
        showLoading();
        
        const search = document.getElementById('transactionSearchInput').value;
        const status = document.getElementById('transactionStatusFilter').value;
        const method = document.getElementById('paymentMethodFilter').value;
        const startDate = document.getElementById('transactionStartDate').value;
        const endDate = document.getElementById('transactionEndDate').value;
        
        const queryParams = new URLSearchParams({
            action: 'list-transactions',
            page,
            limit: 10,
            search,
            status,
            method,
            start_date: startDate,
            end_date: endDate
        });
        
        const response = await fetch(`/api/payments.php?${queryParams}`);
        const data = await response.json();
        
        if (data.status === 'success') {
            renderTransactions(data.data);
            updatePagination(data.pagination, 'transactions');
        }
    } catch (error) {
        console.error('Error loading transactions:', error);
        showAlert('error', 'Không thể tải danh sách giao dịch');
    } finally {
        hideLoading();
    }
}

// Render transactions table
function renderTransactions(transactions) {
    const tbody = document.getElementById('transactionsTable');
    tbody.innerHTML = transactions.map(transaction => {
        return `
        <tr>
            <td>
                <div class="d-flex flex-column">
                    <span class="fw-semibold">${transaction.transaction_code}</span>
                    <small class="text-muted">${transaction.reference_code || ''}</small>
                </div>
            </td>
            <td>
                <a href="/views/admin/pages/orders/form.php?id=${transaction.order_id}" 
                   class="text-primary fw-semibold">#${transaction.order_id}</a>
            </td>
            <td>
                <span>${getPaymentMethodText(transaction.payment_method)}</span>
            </td>
            <td>
                <span class="fw-semibold">${formatPrice(transaction.amount)}</span>
            </td>
            <td>
                <span class="badge bg-${getTransactionStatusBadge(transaction.status)}">
                    ${getTransactionStatusText(transaction.status)}
                </span>
            </td>
            <td>
                <span>${formatDateTime(transaction.created_at)}</span>
            </td>
            <td>
                <button class="btn btn-sm btn-outline-primary" 
                        onclick="viewTransactionDetail(${transaction.transaction_id})">
                    <i class="bx bx-detail"></i>
                </button>
                ${transaction.status === 'completed' ? `
                <button class="btn btn-sm btn-outline-warning" 
                        onclick="showRefundModal(${transaction.transaction_id}, ${transaction.order_id}, ${transaction.amount})">
                    <i class="bx bx-undo"></i>
                </button>` : ''}
            </td>
        </tr>
        `;
    }).join('') || '<tr><td colspan="7" class="text-center">Không có giao dịch nào</td></tr>';
}

// Load refunds
async function loadRefunds(page = 1) {
    try {
        showLoading();
        
        const search = document.getElementById('refundSearchInput').value;
        const status = document.getElementById('refundStatusFilter').value;
        const startDate = document.getElementById('refundStartDate').value;
        const endDate = document.getElementById('refundEndDate').value;
        
        const queryParams = new URLSearchParams({
            action: 'list-refunds',
            page,
            limit: 10,
            search,
            status,
            start_date: startDate,
            end_date: endDate
        });
        
        const response = await fetch(`/api/payments.php?${queryParams}`);
        const data = await response.json();
        
        if (data.status === 'success') {
            renderRefunds(data.data);
            updatePagination(data.pagination, 'refunds');
        }
    } catch (error) {
        console.error('Error loading refunds:', error);
        showAlert('error', 'Không thể tải danh sách hoàn tiền');
    } finally {
        hideLoading();
    }
}

// Render refunds table
function renderRefunds(refunds) {
    const tbody = document.getElementById('refundsTable');
    tbody.innerHTML = refunds.map(refund => {
        return `
        <tr>
            <td>
                <span class="fw-semibold">${refund.refund_code}</span>
            </td>
            <td>
                <a href="/views/admin/pages/orders/form.php?id=${refund.order_id}" 
                   class="text-primary fw-semibold">#${refund.order_id}</a>
            </td>
            <td>
                <span>${refund.transaction_code}</span>
            </td>
            <td>
                <span class="fw-semibold">${formatPrice(refund.amount)}</span>
            </td>
            <td>
                <span>${refund.reason}</span>
            </td>
            <td>
                <span class="badge bg-${getRefundStatusBadge(refund.status)}">
                    ${getRefundStatusText(refund.status)}
                </span>
            </td>
            <td>
                <span>${formatDateTime(refund.created_at)}</span>
            </td>
            <td>
                <button class="btn btn-sm btn-outline-primary" 
                        onclick="viewRefundDetail(${refund.refund_id})">
                    <i class="bx bx-detail"></i>
                </button>
                ${refund.status === 'pending' ? `
                <button class="btn btn-sm btn-outline-success" 
                        onclick="updateRefundStatus(${refund.refund_id}, 'completed')">
                    <i class="bx bx-check"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger" 
                        onclick="updateRefundStatus(${refund.refund_id}, 'rejected')">
                    <i class="bx bx-x"></i>
                </button>` : ''}
            </td>
        </tr>
        `;
    }).join('') || '<tr><td colspan="8" class="text-center">Không có hoàn tiền nào</td></tr>';
}

// Load bank accounts
async function loadBankAccounts() {
    try {
        showLoading();
        
        const response = await fetch('/api/payments.php?action=list-bank-accounts');
        const data = await response.json();
        
        if (data.status === 'success') {
            renderBankAccounts(data.data);
            
            // Cập nhật select box trong modal
            const bankSelect = document.getElementById('bank_id');
            bankSelect.innerHTML = '<option value="">Chọn ngân hàng</option>' + 
                data.banks.map(bank => `<option value="${bank.bank_id}">${bank.name}</option>`).join('');
        }
    } catch (error) {
        console.error('Error loading bank accounts:', error);
        showAlert('error', 'Không thể tải danh sách tài khoản ngân hàng');
    } finally {
        hideLoading();
    }
}

// Render bank accounts table
function renderBankAccounts(accounts) {
    const tbody = document.getElementById('bankAccountsTable');
    tbody.innerHTML = accounts.map((account, index) => {
        return `
        <tr>
            <td>${index + 1}</td>
            <td>
                <img src="${account.bank_logo}" alt="${account.bank_name}" class="bank-logo">
            </td>
            <td>${account.bank_name}</td>
            <td>${account.account_name}</td>
            <td>${account.account_number}</td>
            <td>${account.branch || 'N/A'}</td>
            <td>
                <span class="badge bg-${account.status === 'active' ? 'success' : 'secondary'}">
                    ${account.status === 'active' ? 'Đang sử dụng' : 'Tạm ẩn'}
                </span>
            </td>
            <td>
                <button class="btn btn-sm btn-primary" 
                        onclick="editBankAccount(${account.bank_account_id})">
                    <i class="bx bx-edit"></i>
                </button>
                <button class="btn btn-sm ${account.status === 'active' ? 'btn-secondary' : 'btn-success'}" 
                        onclick="toggleBankAccountStatus(${account.bank_account_id})">
                    <i class="bx ${account.status === 'active' ? 'bx-x' : 'bx-check'}"></i>
                </button>
                <button class="btn btn-sm btn-danger" 
                        onclick="deleteBankAccount(${account.bank_account_id})">
                    <i class="bx bx-trash"></i>
                </button>
            </td>
        </tr>
        `;
    }).join('') || '<tr><td colspan="8" class="text-center">Không có tài khoản ngân hàng nào</td></tr>';
}

// Load payment methods
async function loadPaymentMethods() {
    try {
        showLoading();
        
        const response = await fetch('/api/payments.php?action=list-payment-methods');
        const data = await response.json();
        
        if (data.status === 'success') {
            renderPaymentMethods(data.data);
        }
    } catch (error) {
        console.error('Error loading payment methods:', error);
        showAlert('error', 'Không thể tải danh sách phương thức thanh toán');
    } finally {
        hideLoading();
    }
}

// Render payment methods table
function renderPaymentMethods(methods) {
    const tbody = document.getElementById('paymentMethodsTable');
    tbody.innerHTML = methods.map((method, index) => {
        return `
        <tr>
            <td>${index + 1}</td>
            <td>
                <div class="d-flex align-items-center">
                    ${method.icon ? `<img src="${method.icon}" alt="${method.name}" width="30" class="me-2">` : ''}
                    <span>${method.name}</span>
                </div>
            </td>
            <td>${method.description || 'Không có mô tả'}</td>
            <td>${method.fee ? method.fee + '%' : 'Miễn phí'}</td>
            <td>
                <span class="badge bg-${method.status === 'active' ? 'success' : 'secondary'}">
                    ${method.status === 'active' ? 'Kích hoạt' : 'Vô hiệu'}
                </span>
            </td>
            <td>
                <button class="btn btn-sm btn-primary" 
                        onclick="editPaymentMethod(${method.payment_method_id})">
                    <i class="bx bx-edit"></i>
                </button>
                <button class="btn btn-sm ${method.status === 'active' ? 'btn-secondary' : 'btn-success'}" 
                        onclick="togglePaymentMethodStatus(${method.payment_method_id})">
                    <i class="bx ${method.status === 'active' ? 'bx-x' : 'bx-check'}"></i>
                </button>
            </td>
        </tr>
        `;
    }).join('') || '<tr><td colspan="6" class="text-center">Không có phương thức thanh toán nào</td></tr>';
}

// View transaction detail
async function viewTransactionDetail(transactionId) {
    try {
        showLoading();
        
        const response = await fetch(`/api/payments.php?action=get-transaction&id=${transactionId}`);
        const data = await response.json();
        
        if (data.status === 'success') {
            const transaction = data.data;
            let detailHTML = `
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Mã giao dịch:</strong> ${transaction.transaction_code}</p>
                        <p><strong>Đơn hàng:</strong> <a href="/views/admin/pages/orders/form.php?id=${transaction.order_id}">#${transaction.order_id}</a></p>
                        <p><strong>Phương thức:</strong> ${getPaymentMethodText(transaction.payment_method)}</p>
                        <p><strong>Số tiền:</strong> ${formatPrice(transaction.amount)}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Trạng thái:</strong> 
                            <span class="badge bg-${getTransactionStatusBadge(transaction.status)}">
                                ${getTransactionStatusText(transaction.status)}
                            </span>
                        </p>
                        <p><strong>Thời gian:</strong> ${formatDateTime(transaction.created_at)}</p>
                        <p><strong>Cập nhật:</strong> ${formatDateTime(transaction.updated_at)}</p>
                        <p><strong>Ghi chú:</strong> ${transaction.notes || 'Không có'}</p>
                    </div>
                </div>
            `;
            
            // Thêm thông tin chi tiết theo phương thức thanh toán
            if (transaction.payment_data) {
                let paymentData;
                try {
                    paymentData = typeof transaction.payment_data === 'string' 
                        ? JSON.parse(transaction.payment_data) 
                        : transaction.payment_data;
                    
                    detailHTML += '<hr><h6>Thông tin thanh toán</h6><div class="table-responsive"><table class="table table-bordered">';
                    
                    for (const [key, value] of Object.entries(paymentData)) {
                        if (value !== null && value !== undefined) {
                            const formattedKey = key
                                .replace(/_/g, ' ')
                                .replace(/\b\w/g, l => l.toUpperCase());
                            
                            detailHTML += `<tr><td width="40%">${formattedKey}</td><td>${value}</td></tr>`;
                        }
                    }
                    
                    detailHTML += '</table></div>';
                } catch (e) {
                    detailHTML += `<hr><h6>Thông tin thanh toán</h6><p>${transaction.payment_data}</p>`;
                }
            }
            
            // Nếu đã có hoàn tiền, hiển thị thông tin
            if (transaction.refunds && transaction.refunds.length > 0) {
                detailHTML += '<hr><h6>Lịch sử hoàn tiền</h6><div class="table-responsive"><table class="table table-bordered">';
                detailHTML += '<thead><tr><th>Mã hoàn tiền</th><th>Số tiền</th><th>Trạng thái</th><th>Thời gian</th></tr></thead>';
                detailHTML += '<tbody>';
                
                transaction.refunds.forEach(refund => {
                    detailHTML += `
                        <tr>
                            <td>${refund.refund_code}</td>
                            <td>${formatPrice(refund.amount)}</td>
                            <td>
                                <span class="badge bg-${getRefundStatusBadge(refund.status)}">
                                    ${getRefundStatusText(refund.status)}
                                </span>
                            </td>
                            <td>${formatDateTime(refund.created_at)}</td>
                        </tr>
                    `;
                });
                
                detailHTML += '</tbody></table></div>';
            }
            
            document.getElementById('transactionDetail').innerHTML = detailHTML;
            
            // Hiển thị hoặc ẩn nút hoàn tiền dựa trên trạng thái
            const createRefundBtn = document.getElementById('createRefundBtn');
            createRefundBtn.style.display = transaction.status === 'completed' && !transaction.is_fully_refunded ? 'block' : 'none';
            createRefundBtn.onclick = () => showRefundModal(transaction.transaction_id, transaction.order_id, transaction.refundable_amount);
            
            const modal = new bootstrap.Modal(document.getElementById('transactionDetailModal'));
            modal.show();
        }
    } catch (error) {
        console.error('Error loading transaction detail:', error);
        showAlert('error', 'Không thể tải chi tiết giao dịch');
    } finally {
        hideLoading();
    }
}

// View refund detail
async function viewRefundDetail(refundId) {
    try {
        showLoading();
        
        const response = await fetch(`/api/payments.php?action=get-refund&id=${refundId}`);
        const data = await response.json();
        
        if (data.status === 'success') {
            const refund = data.data;
            let detailHTML = `
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Mã hoàn tiền:</strong> ${refund.refund_code}</p>
                        <p><strong>Đơn hàng:</strong> <a href="/views/admin/pages/orders/form.php?id=${refund.order_id}">#${refund.order_id}</a></p>
                        <p><strong>Giao dịch gốc:</strong> ${refund.transaction_code}</p>
                        <p><strong>Số tiền:</strong> ${formatPrice(refund.amount)}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Trạng thái:</strong> 
                            <span class="badge bg-${getRefundStatusBadge(refund.status)}">
                                ${getRefundStatusText(refund.status)}
                            </span>
                        </p>
                        <p><strong>Lý do:</strong> ${refund.reason}</p>
                        <p><strong>Thời gian:</strong> ${formatDateTime(refund.created_at)}</p>
                        <p><strong>Cập nhật:</strong> ${formatDateTime(refund.updated_at)}</p>
                    </div>
                </div>
                
                <hr>
                <h6>Ghi chú</h6>
                <p>${refund.notes || 'Không có ghi chú'}</p>
            `;
            
            // Thêm lịch sử hoàn tiền
            if (refund.history && refund.history.length > 0) {
                detailHTML += '<hr><h6>Lịch sử cập nhật</h6><div class="table-responsive"><table class="table table-bordered">';
                detailHTML += '<thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Hành động</th><th>Ghi chú</th></tr></thead>';
                detailHTML += '<tbody>';
                
                refund.history.forEach(item => {
                    detailHTML += `
                        <tr>
                            <td>${formatDateTime(item.created_at)}</td>
                            <td>${item.user_name}</td>
                            <td>${item.action}</td>
                            <td>${item.notes || ''}</td>
                        </tr>
                    `;
                });
                
                detailHTML += '</tbody></table></div>';
            }
            
            const modal = new bootstrap.Modal(document.getElementById('refundDetailModal'));
            document.getElementById('refundDetail').innerHTML = detailHTML;
            modal.show();
        }
    } catch (error) {
        console.error('Error loading refund detail:', error);
        showAlert('error', 'Không thể tải chi tiết hoàn tiền');
    } finally {
        hideLoading();
    }
}

// Show refund modal
function showRefundModal(transactionId, orderId, maxAmount) {
    document.getElementById('transaction_id').value = transactionId;
    document.getElementById('order_id').value = orderId;
    document.getElementById('maxRefundAmount').textContent = formatPrice(maxAmount);
    document.getElementById('refund_amount').value = maxAmount;
    
    const modal = new bootstrap.Modal(document.getElementById('refundModal'));
    modal.show();
}

// Process refund
async function processRefund() {
    try {
        const form = document.getElementById('refundForm');
        const formData = new FormData(form);
        
        showLoading();
        
        const response = await fetch('/api/payments.php?action=create-refund', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            showAlert('success', data.message);
            bootstrap.Modal.getInstance(document.getElementById('refundModal')).hide();
            bootstrap.Modal.getInstance(document.getElementById('transactionDetailModal')).hide();
            loadRefunds(1);
            loadTransactions(getCurrentPage('transactions'));
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        console.error('Error processing refund:', error);
        showAlert('error', error.message || 'Không thể xử lý hoàn tiền');
    } finally {
        hideLoading();
    }
}

// Update refund status
async function updateRefundStatus(refundId, status) {
    try {
        const confirmResult = await Swal.fire({
            title: 'Xác nhận',
            text: status === 'completed' ? 
                'Xác nhận hoàn tiền thành công?' : 
                'Xác nhận từ chối yêu cầu hoàn tiền?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: status === 'completed' ? '#3085d6' : '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Xác nhận',
            cancelButtonText: 'Hủy'
        });
        
        if (confirmResult.isConfirmed) {
            showLoading();
            
            const response = await fetch('/api/payments.php?action=update-refund-status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    refund_id: refundId,
                    status: status
                })
            });
            
            const data = await response.json();
            
            if (data.status === 'success') {
                showAlert('success', data.message);
                loadRefunds(getCurrentPage('refunds'));
            } else {
                throw new Error(data.message);
            }
        }
    } catch (error) {
        console.error('Error updating refund status:', error);
        showAlert('error', error.message || 'Không thể cập nhật trạng thái hoàn tiền');
    } finally {
        hideLoading();
    }
}

// Show bank account modal
function showBankAccountModal(bankAccountId = null) {
    const form = document.getElementById('bankAccountForm');
    form.reset();
    
    document.getElementById('bankAccountModalTitle').textContent = 
        bankAccountId ? 'Cập nhật tài khoản ngân hàng' : 'Thêm tài khoản ngân hàng';
    
    if (bankAccountId) {
        // Load và điền thông tin tài khoản
        loadBankAccountDetail(bankAccountId);
    } else {
        document.getElementById('bank_account_id').value = '';
    }
    
    const modal = new bootstrap.Modal(document.getElementById('bankAccountModal'));
    modal.show();
}

// Load bank account detail
async function loadBankAccountDetail(bankAccountId) {
    try {
        showLoading();
        
        const response = await fetch(`/api/payments.php?action=get-bank-account&id=${bankAccountId}`);
        const data = await response.json();
        
        if (data.status === 'success') {
            const account = data.data;
            
            document.getElementById('bank_account_id').value = account.bank_account_id;
            document.getElementById('bank_id').value = account.bank_id;
            document.getElementById('account_name').value = account.account_name;
            document.getElementById('account_number').value = account.account_number;
            document.getElementById('branch').value = account.branch || '';
            document.getElementById('status').checked = account.status === 'active';
        }
    } catch (error) {
        console.error('Error loading bank account:', error);
        showAlert('error', 'Không thể tải thông tin tài khoản ngân hàng');
    } finally {
        hideLoading();
    }
}

// Save bank account
async function saveBankAccount() {
    try {
        const form = document.getElementById('bankAccountForm');
        
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }
        
        const formData = new FormData(form);
        formData.append('status', document.getElementById('status').checked ? 'active' : 'inactive');
        
        showLoading();
        
        const response = await fetch('/api/payments.php?action=save-bank-account', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            showAlert('success', data.message);
            bootstrap.Modal.getInstance(document.getElementById('bankAccountModal')).hide();
            loadBankAccounts();
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        console.error('Error saving bank account:', error);
        showAlert('error', error.message || 'Không thể lưu tài khoản ngân hàng');
    } finally {
        hideLoading();
    }
}

// Edit bank account
function editBankAccount(bankAccountId) {
    showBankAccountModal(bankAccountId);
}

// Toggle bank account status
async function toggleBankAccountStatus(bankAccountId) {
    try {
        showLoading();
        
        const response = await fetch('/api/payments.php?action=toggle-bank-account-status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                bank_account_id: bankAccountId
            })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            showAlert('success', data.message);
            loadBankAccounts();
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        console.error('Error toggling bank account status:', error);
        showAlert('error', error.message || 'Không thể cập nhật trạng thái tài khoản');
    } finally {
        hideLoading();
    }
}

// Delete bank account
async function deleteBankAccount(bankAccountId) {
    try {
        const confirmResult = await Swal.fire({
            title: 'Xác nhận xóa',
            text: 'Bạn có chắc chắn muốn xóa tài khoản ngân hàng này?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Xóa',
            cancelButtonText: 'Hủy'
        });
        
        if (confirmResult.isConfirmed) {
            showLoading();
            
            const response = await fetch('/api/payments.php?action=delete-bank-account', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    bank_account_id: bankAccountId
                })
            });
            
            const data = await response.json();
            
            if (data.status === 'success') {
                showAlert('success', data.message);
                loadBankAccounts();
            } else {
                throw new Error(data.message);
            }
        }
    } catch (error) {
        console.error('Error deleting bank account:', error);
        showAlert('error', error.message || 'Không thể xóa tài khoản ngân hàng');
    } finally {
        hideLoading();
    }
}

// Edit payment method
async function editPaymentMethod(paymentMethodId) {
    try {
        showLoading();
        
        const response = await fetch(`/api/payments.php?action=get-payment-method&id=${paymentMethodId}`);
        const data = await response.json();
        
        if (data.status === 'success') {
            const method = data.data;
            
            document.getElementById('payment_method_id').value = method.payment_method_id;
            document.getElementById('method_name').value = method.name;
            document.getElementById('description').value = method.description || '';
            document.getElementById('fee').value = method.fee || 0;
            document.getElementById('sort_order').value = method.sort_order || 0;
            document.getElementById('method_status').checked = method.status === 'active';
            
            // Hiển thị các cài đặt phương thức thanh toán cụ thể
            const settingsArea = document.getElementById('methodSettingsArea');
            settingsArea.innerHTML = '';
            
            if (method.settings) {
                let settings;
                try {
                    settings = typeof method.settings === 'string' 
                        ? JSON.parse(method.settings) 
                        : method.settings;
                } catch (e) {
                    settings = {};
                }
                
                if (method.code === 'vnpay') {
                    settingsArea.innerHTML = `
                        <h6 class="mb-3 mt-4">Cài đặt VNPay</h6>
                        <div class="mb-3">
                            <label class="form-label">Terminal ID (TMN Code)</label>
                            <input type="text" class="form-control" name="settings[tmn_code]" 
                                   value="${settings.tmn_code || ''}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Secret Key</label>
                            <input type="text" class="form-control" name="settings[secret_key]" 
                                   value="${settings.secret_key || ''}">
                        </div>
                    `;
                } else if (method.code === 'momo') {
                    settingsArea.innerHTML = `
                        <h6 class="mb-3 mt-4">Cài đặt MoMo</h6>
                        <div class="mb-3">
                            <label class="form-label">Partner Code</label>
                            <input type="text" class="form-control" name="settings[partner_code]" 
                                   value="${settings.partner_code || ''}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Access Key</label>
                            <input type="text" class="form-control" name="settings[access_key]" 
                                   value="${settings.access_key || ''}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Secret Key</label>
                            <input type="text" class="form-control" name="settings[secret_key]" 
                                   value="${settings.secret_key || ''}">
                        </div>
                    `;
                }
            }
            
            const modal = new bootstrap.Modal(document.getElementById('paymentMethodModal'));
            modal.show();
        }
    } catch (error) {
        console.error('Error loading payment method:', error);
        showAlert('error', 'Không thể tải thông tin phương thức thanh toán');
    } finally {
        hideLoading();
    }
}

// Save payment method
async function savePaymentMethod() {
    try {
        const form = document.getElementById('paymentMethodForm');
        const formData = new FormData(form);
        formData.append('status', document.getElementById('method_status').checked ? 'active' : 'inactive');
        
        showLoading();
        
        const response = await fetch('/api/payments.php?action=save-payment-method', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            showAlert('success', data.message);
            bootstrap.Modal.getInstance(document.getElementById('paymentMethodModal')).hide();
            loadPaymentMethods();
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        console.error('Error saving payment method:', error);
        showAlert('error', error.message || 'Không thể lưu phương thức thanh toán');
    } finally {
        hideLoading();
    }
}

// Toggle payment method status
async function togglePaymentMethodStatus(paymentMethodId) {
    try {
        showLoading();
        
        const response = await fetch('/api/payments.php?action=toggle-payment-method-status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                payment_method_id: paymentMethodId
            })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            showAlert('success', data.message);
            loadPaymentMethods();
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        console.error('Error toggling payment method status:', error);
        showAlert('error', error.message || 'Không thể cập nhật trạng thái phương thức thanh toán');
    } finally {
        hideLoading();
    }
}

// Update pagination
function updatePagination(pagination, prefix) {
    // Update info text
    const start = ((pagination.page - 1) * pagination.limit) + 1;
    const end = Math.min(start + pagination.limit - 1, pagination.total);
    document.getElementById(`${prefix}-pagination-info`).textContent = 
        `Hiển thị ${start} đến ${end} trong tổng số ${pagination.total} bản ghi`;

    // Update pagination controls
    const paginationEl = document.getElementById(`${prefix}-pagination`);
    let html = '';

    // Previous button
    html += `
        <li class="page-item ${pagination.page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="load${prefix.charAt(0).toUpperCase() + prefix.slice(1)}(${pagination.page - 1})">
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
                    <a class="page-link" href="javascript:void(0);" onclick="load${prefix.charAt(0).toUpperCase() + prefix.slice(1)}(${i})">${i}</a>
                </li>
            `;
        } else if (i === pagination.page - 3 || i === pagination.page + 3) {
            html += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
        }
    }

    // Next button
    html += `
        <li class="page-item ${pagination.page === pagination.total_pages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="load${prefix.charAt(0).toUpperCase() + prefix.slice(1)}(${pagination.page + 1})">
                <i class="bx bx-chevrons-right"></i>
            </a>
        </li>
    `;

    paginationEl.innerHTML = html;
}

// Get current page from active pagination
function getCurrentPage(prefix) {
    const activePage = document.querySelector(`#${prefix}-pagination .active a`);
    return activePage ? parseInt(activePage.textContent) : 1;
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    // Tải dữ liệu ban đầu
    loadTransactions(1);
    
    // Add event listeners for tabs
    document.getElementById('transactions-tab').addEventListener('click', () => {
        loadTransactions(1);
    });
    
    document.getElementById('refunds-tab').addEventListener('click', () => {
        loadRefunds(1);
    });
    
    document.getElementById('bank-accounts-tab').addEventListener('click', () => {
        loadBankAccounts();
    });
    
    document.getElementById('payment-methods-tab').addEventListener('click', () => {
        loadPaymentMethods();
    });
    
    // Debounce search input for transactions
    document.getElementById('transactionSearchInput').addEventListener('input', 
        debounce(() => loadTransactions(1), 500)
    );
    
    // Debounce search input for refunds
    document.getElementById('refundSearchInput').addEventListener('input', 
        debounce(() => loadRefunds(1), 500)
    );
    
    // Add transaction filter listeners
    ['transactionStatusFilter', 'paymentMethodFilter'].forEach(id => {
        document.getElementById(id).addEventListener('change', () => loadTransactions(1));
    });
    
    // Add refund filter listeners
    ['refundStatusFilter'].forEach(id => {
        document.getElementById(id).addEventListener('change', () => loadRefunds(1));
    });
    
    // Add date filter listeners for transactions
    ['transactionStartDate', 'transactionEndDate'].forEach(id => {
        document.getElementById(id).addEventListener('change', () => loadTransactions(1));
    });
    
    // Add date filter listeners for refunds
    ['refundStartDate', 'refundEndDate'].forEach(id => {
        document.getElementById(id).addEventListener('change', () => loadRefunds(1));
    });
    
    // Format currency input for refund amount
    const refundAmountInput = document.getElementById('refund_amount');
    if (refundAmountInput) {
        refundAmountInput.addEventListener('input', function(e) {
            // Xóa tất cả các ký tự không phải số
            let value = this.value.replace(/[^\d]/g, '');
            
            // Định dạng số có dấu phân cách hàng nghìn
            if (value.length > 0) {
                value = parseInt(value).toLocaleString('vi-VN');
            }
            
            this.value = value;
        });
        
        // Khi submit, convert về số nguyên
        document.getElementById('refundForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const value = refundAmountInput.value.replace(/[^\d]/g, '');
            refundAmountInput.value = value;
        });
    }
});
</script>