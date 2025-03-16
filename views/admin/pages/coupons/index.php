<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: /views/admin/auth/login.php');
    exit();
}

$pageTitle = "Quản Lý Mã Giảm Giá";
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/menu.php';
?>

<style>
    .status-badge {
        text-transform: capitalize;
        padding: 5px 8px;
        font-size: 0.8rem;
        font-weight: 500;
        border-radius: 5px;
    }
    
    .active { background-color: #7ce7ac; color: #006638; }
    .inactive { background-color: #b3b3cc; color: #333366; }
    .expired { background-color: #ff8389; color: #6b0007; }
    
    .dropdown-menu {
        z-index: 1999 !important;
        position: fixed !important;
    }
    
    .date-badge {
        border-radius: 4px;
        padding: 2px 5px;
        font-size: 0.75rem;
        background-color: #f8f9fa;
        color: #6c757d;
    }
    
    .form-switch .form-check-input {
        width: 2.5em;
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
    
    .coupon-preview {
        background-color: #f5f5f5;
        border: 1px dashed #ccc;
        border-radius: 5px;
        padding: 15px;
        margin: 15px 0;
        position: relative;
    }
    
    .coupon-preview::before {
        content: "Xem trước mã giảm giá";
        position: absolute;
        top: -10px;
        left: 10px;
        background-color: white;
        padding: 0 5px;
        font-size: 12px;
        color: #666;
    }
    
    .copy-btn {
        cursor: pointer;
    }
</style>

<!-- Layout page -->
<div class="layout-page">
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/navbar.php'; ?>

    <!-- Content wrapper -->
    <div class="content-wrapper">
        <!-- Content -->
        <div class="container-xxl flex-grow-1 container-p-y">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Quản Lý Mã Giảm Giá</h5>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#couponModal" onclick="resetCouponForm()">
                        <i class="bx bx-plus me-1"></i> Thêm Mã Giảm Giá
                    </button>
                </div>

                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input type="text" class="form-control" id="searchInput" placeholder="Tìm theo mã, giá trị, trạng thái...">
                                <button class="btn btn-outline-primary" type="button" onclick="loadCoupons(1)">Tìm kiếm</button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="statusFilter" onchange="loadCoupons(1)">
                                <option value="">Tất cả trạng thái</option>
                                <option value="active">Đang hoạt động</option>
                                <option value="inactive">Không hoạt động</option>
                                <option value="expired">Đã hết hạn</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="typeFilter" onchange="loadCoupons(1)">
                                <option value="">Tất cả loại</option>
                                <option value="fixed">Giảm số tiền</option>
                                <option value="percentage">Giảm phần trăm</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="15%">Mã</th>
                                    <th width="15%">Loại</th>
                                    <th width="15%">Giá trị</th>
                                    <th width="20%">Thời gian</th>
                                    <th width="15%">Lượt sử dụng</th>
                                    <th width="10%">Trạng thái</th>
                                    <th width="10%">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="couponsTable">
                                <!-- Dữ liệu sẽ được load bằng JavaScript -->
                            </tbody>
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

            <!-- Coupon Modal -->
            <div class="modal fade" id="couponModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="couponModalTitle">Thêm Mã Giảm Giá</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form id="couponForm">
                                <input type="hidden" id="coupon_id" name="coupon_id" value="">
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="code">Mã giảm giá <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="code" name="code" required placeholder="Ví dụ: SALE10, SUMMER2023">
                                            <button class="btn btn-outline-primary" type="button" onclick="generateCouponCode()">
                                                <i class="bx bx-refresh"></i> Tạo mã
                                            </button>
                                        </div>
                                        <div class="form-text">Mã giảm giá phải là duy nhất, chỉ bao gồm chữ cái và số.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="type">Loại giảm giá <span class="text-danger">*</span></label>
                                        <select class="form-select" id="type" name="type" required onchange="updateFormBasedOnType()">
                                            <option value="fixed">Giảm số tiền</option>
                                            <option value="percentage">Giảm phần trăm</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="value">Giá trị <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="value" name="value" required min="0" step="1000" placeholder="Giá trị giảm giá">
                                            <span class="input-group-text" id="valueType">VNĐ</span>
                                        </div>
                                        <div class="form-text" id="valueHelp">Nhập số tiền giảm trực tiếp.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="min_order_amount">Đơn hàng tối thiểu</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="min_order_amount" name="min_order_amount" min="0" step="1000" placeholder="Không giới hạn">
                                            <span class="input-group-text">VNĐ</span>
                                        </div>
                                        <div class="form-text">Để trống nếu không yêu cầu giá trị đơn hàng tối thiểu.</div>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="max_discount_amount">Giảm tối đa</label>
                                        <div class="input-group">
                                            <input type="number" class="form-control" id="max_discount_amount" name="max_discount_amount" min="0" step="1000" placeholder="Không giới hạn">
                                            <span class="input-group-text">VNĐ</span>
                                        </div>
                                        <div class="form-text">Chỉ áp dụng cho mã giảm phần trăm. Để trống nếu không giới hạn.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="usage_limit">Giới hạn sử dụng</label>
                                        <input type="number" class="form-control" id="usage_limit" name="usage_limit" min="0" step="1" placeholder="Không giới hạn">
                                        <div class="form-text">Số lần mã có thể được sử dụng. Để trống nếu không giới hạn.</div>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="start_date">Ngày bắt đầu <span class="text-danger">*</span></label>
                                        <input type="datetime-local" class="form-control" id="start_date" name="start_date" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="end_date">Ngày kết thúc <span class="text-danger">*</span></label>
                                        <input type="datetime-local" class="form-control" id="end_date" name="end_date" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label" for="status">Trạng thái</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="active">Hoạt động</option>
                                        <option value="inactive">Không hoạt động</option>
                                    </select>
                                </div>
                                
                                <div class="coupon-preview">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <h5 id="preview-code" class="mb-1">SAMPLE10</h5>
                                            <p id="preview-description" class="mb-0">Giảm 10.000đ cho đơn hàng từ 100.000đ</p>
                                            <small id="preview-dates" class="text-muted">Có hiệu lực từ 01/01/2023 đến 31/01/2023</small>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <span id="preview-value" class="badge bg-primary mb-2">10.000đ</span>
                                            <br>
                                            <span id="preview-status" class="badge active">Đang hoạt động</span>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                            <button type="button" class="btn btn-primary" onclick="saveCoupon()">Lưu</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/footer.php'; ?>
    </div>
</div>

<script>
// Biến toàn cục
let currentPage = 1;
const couponModal = new bootstrap.Modal(document.getElementById('couponModal'));

// Tải danh sách mã giảm giá
function loadCoupons(page = 1) {
    const search = document.getElementById('searchInput').value;
    const status = document.getElementById('statusFilter').value;
    const type = document.getElementById('typeFilter').value;
    
    // Hiển thị trạng thái đang tải
    document.getElementById('couponsTable').innerHTML = '<tr><td colspan="7" class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Đang tải...</span></div></td></tr>';
    
    fetch(`/api/coupons.php?action=list&page=${page}&search=${encodeURIComponent(search)}&status=${status}&type=${type}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.status === 'success') {
                const tbody = document.getElementById('couponsTable');
                
                if (data.data && data.data.length > 0) {
                    tbody.innerHTML = data.data.map(coupon => {
                        // Định dạng trạng thái
                        const statusText = {
                            'active': 'Hoạt động',
                            'inactive': 'Không hoạt động',
                            'expired': 'Đã hết hạn'
                        };
                        
                        // Định dạng loại giảm giá
                        const typeText = {
                            'fixed': 'Giảm tiền',
                            'percentage': 'Giảm %'
                        };
                        
                        // Định dạng giá trị
                        const formattedValue = coupon.type === 'percentage' 
                            ? `${coupon.value}%` 
                            : formatCurrency(coupon.value);
                        
                        // Định dạng thời gian
                        const startDate = formatDate(coupon.start_date);
                        const endDate = formatDate(coupon.end_date);
                        
                        // Định dạng lượt sử dụng
                        const usageText = coupon.usage_limit 
                            ? `${coupon.used_count} / ${coupon.usage_limit}` 
                            : `${coupon.used_count} / ∞`;
                        
                        return `
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <strong>${coupon.code}</strong>
                                        <i class="bx bx-copy ms-2 copy-btn" onclick="copyToClipboard('${coupon.code}')" title="Sao chép mã"></i>
                                    </div>
                                </td>
                                <td>${typeText[coupon.type]}</td>
                                <td>
                                    <span class="fw-semibold">${formattedValue}</span>
                                    ${coupon.min_order_amount ? `<div><small class="text-muted">Đơn tối thiểu: ${formatCurrency(coupon.min_order_amount)}</small></div>` : ''}
                                    ${coupon.max_discount_amount ? `<div><small class="text-muted">Giảm tối đa: ${formatCurrency(coupon.max_discount_amount)}</small></div>` : ''}
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <div><span class="date-badge"><i class="bx bx-calendar-plus"></i> ${startDate}</span></div>
                                        <div class="mt-1"><span class="date-badge"><i class="bx bx-calendar-x"></i> ${endDate}</span></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="progress" style="height: 6px; margin-top: 8px;">
                                        <div class="progress-bar" role="progressbar" style="width: ${calculateUsagePercentage(coupon.used_count, coupon.usage_limit)}%"></div>
                                    </div>
                                    <small class="mt-1 d-block">${usageText}</small>
                                </td>
                                <td>
                                    <span class="badge ${coupon.status} status-badge">${statusText[coupon.status]}</span>
                                </td>
                                <td>
                                    <div class="d-flex action-buttons">
                                        <button type="button" class="btn btn-icon btn-sm btn-primary me-2" 
                                                onclick="editCoupon(${coupon.coupon_id})" title="Chỉnh sửa">
                                            <i class="bx bx-edit"></i>
                                        </button>
                                        <div class="dropdown">
                                            <button type="button" class="btn btn-icon btn-sm btn-secondary dropdown-toggle hide-arrow" 
                                                    data-bs-toggle="dropdown" title="Thao tác khác">
                                                <i class="bx bx-dots-vertical-rounded"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-end">
                                                <a class="dropdown-item" href="javascript:void(0);" 
                                                   onclick="toggleCouponStatus(${coupon.coupon_id}, '${coupon.status === 'active' ? 'inactive' : 'active'}')">
                                                    <i class="bx ${coupon.status === 'active' ? 'bx-power-off' : 'bx-check-circle'} me-1"></i> 
                                                    ${coupon.status === 'active' ? 'Vô hiệu hóa' : 'Kích hoạt'}
                                                </a>
                                                <a class="dropdown-item" href="javascript:void(0);" 
                                                   onclick="duplicateCoupon(${coupon.coupon_id})">
                                                    <i class="bx bx-copy me-1"></i> Nhân bản
                                                </a>
                                                <div class="dropdown-divider"></div>
                                                <a class="dropdown-item text-danger" href="javascript:void(0);" 
                                                   onclick="deleteCoupon(${coupon.coupon_id})">
                                                    <i class="bx bx-trash me-1"></i> Xóa
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        `;
                    }).join('');
                } else {
                    // Không tìm thấy mã giảm giá
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center">Không tìm thấy mã giảm giá nào phù hợp với điều kiện tìm kiếm</td></tr>';
                }

                // Cập nhật phân trang
                updatePagination(data.pagination);
                currentPage = page;
            } else {
                throw new Error(data.message || 'Đã xảy ra lỗi không xác định');
            }
        })
        .catch(error => {
            console.error("Lỗi khi tải mã giảm giá:", error);
            document.getElementById('couponsTable').innerHTML = 
                `<tr><td colspan="7" class="text-center text-danger">
                    Lỗi tải mã giảm giá: ${error.message}. Vui lòng thử lại hoặc liên hệ hỗ trợ.
                </td></tr>`;
        });
}

// Cập nhật phân trang
function updatePagination(pagination) {
    // Cập nhật thông tin
    const info = document.getElementById('pagination-info');
    const start = ((pagination.page - 1) * pagination.limit) + 1;
    const end = Math.min(start + pagination.limit - 1, pagination.total);
    info.textContent = `Hiển thị ${start} đến ${end} trên tổng số ${pagination.total} mã giảm giá`;

    // Cập nhật điều khiển phân trang
    const paginationEl = document.getElementById('pagination-controls').querySelector('ul');
    let html = '';

    // Nút trước
    html += `
        <li class="page-item ${pagination.page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadCoupons(${pagination.page - 1})">
                <i class="bx bx-chevrons-left"></i>
            </a>
        </li>
    `;

    // Số trang
    for (let i = 1; i <= pagination.total_pages; i++) {
        if (
            i === 1 || 
            i === pagination.total_pages || 
            (i >= pagination.page - 2 && i <= pagination.page + 2)
        ) {
            html += `
                <li class="page-item ${i === pagination.page ? 'active' : ''}">
                    <a class="page-link" href="javascript:void(0);" onclick="loadCoupons(${i})">${i}</a>
                </li>
            `;
        } else if (i === pagination.page - 3 || i === pagination.page + 3) {
            html += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
        }
    }

    // Nút sau
    html += `
        <li class="page-item ${pagination.page === pagination.total_pages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadCoupons(${pagination.page + 1})">
                <i class="bx bx-chevrons-right"></i>
            </a>
        </li>
    `;

    paginationEl.innerHTML = html;
}

// Định dạng tiền tệ
function formatCurrency(amount) {
    if (amount === null || amount === undefined) {
        return '0 đ';
    }
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND',
        maximumFractionDigits: 0
    }).format(amount);
}

// Định dạng ngày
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

// Tính phần trăm sử dụng
function calculateUsagePercentage(used, limit) {
    if (!limit || limit === 0) return (used > 0) ? 100 : 0;
    return Math.min(100, (used / limit) * 100);
}

// Sao chép mã giảm giá vào clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        Swal.fire({
            icon: 'success',
            title: 'Đã sao chép',
            text: `Mã "${text}" đã được sao chép vào clipboard`,
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 2000
        });
    }).catch(err => {
        console.error('Không thể sao chép: ', err);
    });
}

// Reset form mã giảm giá
function resetCouponForm() {
    document.getElementById('couponModalTitle').textContent = 'Thêm Mã Giảm Giá';
    document.getElementById('couponForm').reset();
    document.getElementById('coupon_id').value = '';
    
    // Đặt ngày mặc định
    const now = new Date();
    const tomorrow = new Date(now);
    tomorrow.setDate(now.getDate() + 7);
    
    document.getElementById('start_date').value = formatDateTimeForInput(now);
    document.getElementById('end_date').value = formatDateTimeForInput(tomorrow);
    
    // Cập nhật giao diện dựa trên loại
    updateFormBasedOnType();
    
    // Cập nhật xem trước
    updateCouponPreview();
}

// Định dạng datetime cho input
function formatDateTimeForInput(date) {
    const year = date.getFullYear();
    const month = (date.getMonth() + 1).toString().padStart(2, '0');
    const day = date.getDate().toString().padStart(2, '0');
    const hours = date.getHours().toString().padStart(2, '0');
    const minutes = date.getMinutes().toString().padStart(2, '0');
    
    return `${year}-${month}-${day}T${hours}:${minutes}`;
}

// Tạo mã giảm giá ngẫu nhiên
function generateCouponCode() {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    let code = '';
    for (let i = 0; i < 8; i++) {
        code += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.getElementById('code').value = code;
    updateCouponPreview();
}

// Cập nhật form dựa trên loại giảm giá
function updateFormBasedOnType() {
    const type = document.getElementById('type').value;
    const valueInput = document.getElementById('value');
    const valueType = document.getElementById('valueType');
    const valueHelp = document.getElementById('valueHelp');
    const maxDiscountRow = document.getElementById('max_discount_amount').parentElement;
    
    if (type === 'percentage') {
        valueInput.min = 1;
        valueInput.max = 100;
        valueInput.step = 1;
        valueType.textContent = '%';
        valueHelp.textContent = 'Nhập phần trăm giảm giá (1-100).';
        maxDiscountRow.style.opacity = '1';
    } else { // fixed
        valueInput.min = 1000;
        valueInput.max = '';
        valueInput.step = 1000;
        valueType.textContent = 'VNĐ';
        valueHelp.textContent = 'Nhập số tiền giảm trực tiếp.';
        maxDiscountRow.style.opacity = '0.5';
    }
    
    // Cập nhật xem trước
    updateCouponPreview();
}

// Cập nhật xem trước mã giảm giá
function updateCouponPreview() {
    const code = document.getElementById('code').value || 'SAMPLE10';
    const type = document.getElementById('type').value;
    const value = document.getElementById('value').value || 0;
    const minOrderAmount = document.getElementById('min_order_amount').value;
    const maxDiscountAmount = document.getElementById('max_discount_amount').value;
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    const status = document.getElementById('status').value;
    
    // Cập nhật mã
    document.getElementById('preview-code').textContent = code;
    
    // Cập nhật mô tả
    let description = '';
    if (type === 'percentage') {
        description = `Giảm ${value}% cho đơn hàng`;
        if (maxDiscountAmount) {
            description += ` (tối đa ${formatCurrency(maxDiscountAmount)})`;
        }
    } else {
        description = `Giảm ${formatCurrency(value)} cho đơn hàng`;
    }
    
    if (minOrderAmount) {
        description += ` từ ${formatCurrency(minOrderAmount)}`;
    }
    document.getElementById('preview-description').textContent = description;
    
    // Cập nhật thời gian
    let dateText = 'Chưa thiết lập thời gian';
    if (startDate && endDate) {
        const formattedStartDate = formatDate(startDate);
        const formattedEndDate = formatDate(endDate);
        dateText = `Có hiệu lực từ ${formattedStartDate} đến ${formattedEndDate}`;
    }
    document.getElementById('preview-dates').textContent = dateText;
    
    // Cập nhật giá trị
    const formattedValue = type === 'percentage' ? `${value}%` : formatCurrency(value);
    document.getElementById('preview-value').textContent = formattedValue;
    
    // Cập nhật trạng thái
    const statusElement = document.getElementById('preview-status');
    statusElement.textContent = status === 'active' ? 'Đang hoạt động' : 'Không hoạt động';
    statusElement.className = `badge ${status}`;
}

// Lưu mã giảm giá
function saveCoupon() {
    const form = document.getElementById('couponForm');
    
    // Kiểm tra hợp lệ
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    // Lấy dữ liệu từ form
    const couponData = {
        coupon_id: document.getElementById('coupon_id').value,
        code: document.getElementById('code').value,
        type: document.getElementById('type').value,
        value: document.getElementById('value').value,
        min_order_amount: document.getElementById('min_order_amount').value || null,
        max_discount_amount: document.getElementById('max_discount_amount').value || null,
        start_date: document.getElementById('start_date').value,
        end_date: document.getElementById('end_date').value,
        usage_limit: document.getElementById('usage_limit').value || null,
        status: document.getElementById('status').value
    };
    
    // Hiển thị loading
    Swal.fire({
        title: 'Đang xử lý...',
        text: 'Vui lòng đợi trong giây lát',
        allowOutsideClick: false,
        showConfirmButton: false,
        willOpen: () => {
            Swal.showLoading();
        }
    });
    
    // Gửi request
    fetch('/api/coupons.php?action=save', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(couponData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            // Đóng modal
            couponModal.hide();
            
            // Hiển thị thông báo thành công
            Swal.fire({
                icon: 'success',
                title: 'Thành công',
                text: data.message,
                timer: 1500,
                showConfirmButton: false
            });
            
            // Tải lại danh sách
            loadCoupons(currentPage);
        } else {
            throw new Error(data.message || 'Đã xảy ra lỗi không xác định');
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

// Chỉnh sửa mã giảm giá
function editCoupon(couponId) {
    fetch(`/api/coupons.php?action=detail&coupon_id=${couponId}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('couponModalTitle').textContent = 'Chỉnh Sửa Mã Giảm Giá';
                
                const coupon = data.data;
                document.getElementById('coupon_id').value = coupon.coupon_id;
                document.getElementById('code').value = coupon.code;
                document.getElementById('type').value = coupon.type;
                document.getElementById('value').value = coupon.value;
                document.getElementById('min_order_amount').value = coupon.min_order_amount || '';
                document.getElementById('max_discount_amount').value = coupon.max_discount_amount || '';
                document.getElementById('start_date').value = formatDateTimeForInput(new Date(coupon.start_date));
                document.getElementById('end_date').value = formatDateTimeForInput(new Date(coupon.end_date));
                document.getElementById('usage_limit').value = coupon.usage_limit || '';
                document.getElementById('status').value = coupon.status;
                
                // Cập nhật giao diện dựa trên loại
                updateFormBasedOnType();
                
                // Cập nhật xem trước
                updateCouponPreview();
                
                // Hiển thị modal
                couponModal.show();
            } else {
                throw new Error(data.message || 'Không thể tải thông tin mã giảm giá');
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

// Thay đổi trạng thái mã giảm giá
function toggleCouponStatus(couponId, newStatus) {
    Swal.fire({
        title: `${newStatus === 'active' ? 'Kích hoạt' : 'Vô hiệu hóa'} mã giảm giá`,
        text: `Bạn có chắc chắn muốn ${newStatus === 'active' ? 'kích hoạt' : 'vô hiệu hóa'} mã giảm giá này không?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Xác nhận',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('/api/coupons.php?action=update-status', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ 
                    coupon_id: couponId, 
                    status: newStatus 
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    loadCoupons(currentPage);
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Thành công',
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                } else {
                    throw new Error(data.message);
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

// Nhân bản mã giảm giá
function duplicateCoupon(couponId) {
    fetch(`/api/coupons.php?action=detail&coupon_id=${couponId}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('couponModalTitle').textContent = 'Nhân Bản Mã Giảm Giá';
                
                const coupon = data.data;
                document.getElementById('coupon_id').value = ''; // Đặt ID về rỗng để tạo mới
                
                // Tạo mã mới bằng cách thêm COPY vào mã cũ
                const newCode = `COPY-${coupon.code}-${Math.floor(Math.random() * 1000)}`;
                document.getElementById('code').value = newCode;
                
                document.getElementById('type').value = coupon.type;
                document.getElementById('value').value = coupon.value;
                document.getElementById('min_order_amount').value = coupon.min_order_amount || '';
                document.getElementById('max_discount_amount').value = coupon.max_discount_amount || '';
                
                // Đặt ngày bắt đầu là ngày hiện tại
                const now = new Date();
                const oneWeekLater = new Date(now);
                oneWeekLater.setDate(now.getDate() + 7);
                
                document.getElementById('start_date').value = formatDateTimeForInput(now);
                document.getElementById('end_date').value = formatDateTimeForInput(oneWeekLater);
                
                document.getElementById('usage_limit').value = coupon.usage_limit || '';
                document.getElementById('status').value = 'inactive'; // Mặc định tạo ở trạng thái không hoạt động
                
                // Cập nhật giao diện dựa trên loại
                updateFormBasedOnType();
                
                // Cập nhật xem trước
                updateCouponPreview();
                
                // Hiển thị modal
                couponModal.show();
            } else {
                throw new Error(data.message || 'Không thể tải thông tin mã giảm giá');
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

// Xóa mã giảm giá
function deleteCoupon(couponId) {
    Swal.fire({
        title: 'Xóa mã giảm giá',
        text: 'Bạn có chắc chắn muốn xóa mã giảm giá này không? Hành động này không thể hoàn tác!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Xóa',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('/api/coupons.php?action=delete', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ coupon_id: couponId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    loadCoupons(currentPage);
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Đã xóa',
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                } else {
                    throw new Error(data.message);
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

// Thêm listener khi thay đổi nội dung form để cập nhật xem trước
document.addEventListener('DOMContentLoaded', function() {
    // Listener cho tìm kiếm
    document.getElementById('searchInput').addEventListener('input', debounce(() => loadCoupons(1), 500));
    
    // Listener cho form
    const formElements = document.querySelectorAll('#couponForm input, #couponForm select');
    formElements.forEach(element => {
        element.addEventListener('input', updateCouponPreview);
        element.addEventListener('change', updateCouponPreview);
    });
    
    // Tải danh sách mã giảm giá khi trang được tải
    loadCoupons(1);
    
    // Thiết lập ngày mặc định cho form
    resetCouponForm();
});

// Hàm debounce để tránh gọi quá nhiều request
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
</script> 