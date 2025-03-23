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

$pageTitle = "Quản lý Giá vận chuyển";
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
</style>

<!-- Layout page -->
<div class="layout-page">
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/navbar.php'; ?>

    <!-- Content wrapper -->
    <div class="content-wrapper">
        <!-- Content -->
        <div class="container-xxl flex-grow-1 container-p-y">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center row">
                        <div class="col-md-4">
                            <h5 class="mb-0">Danh sách giá vận chuyển</h5>
                        </div>
                        <div class="col-md-8 text-end">
                            <div id="bulkActions" class="d-inline-block me-2"></div>
                            <button type="button" class="btn btn-primary" onclick="openShippingRateModal()">
                                <i class="bx bx-plus me-1"></i> Thêm giá vận chuyển
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Filters -->
                    <div class="row mb-4 g-3">
                        <div class="col-md-3">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input type="text" class="form-control" id="searchInput" 
                                       placeholder="Tìm theo tên, khu vực...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="methodFilter">
                                <option value="">Tất cả phương thức</option>
                                <!-- Will be populated by JS -->
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="statusFilter">
                                <option value="">Tất cả trạng thái</option>
                                <option value="active">Đang áp dụng</option>
                                <option value="inactive">Tạm ngưng</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="pageSizeSelect">
                                <option value="10">10 mục</option>
                                <option value="25">25 mục</option>
                                <option value="50">50 mục</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-outline-primary w-100" onclick="loadShippingRates(1)">
                                <i class="bx bx-filter-alt"></i> Lọc
                            </button>
                        </div>
                    </div>

                    <!-- Quick filters -->
                    <div class="mb-3">
                        <span class="me-2">Lọc nhanh:</span>
                        <button type="button" class="btn btn-sm btn-outline-primary me-2" onclick="quickFilter('all')">
                            Tất cả
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success me-2" onclick="quickFilter('active')">
                            Đang áp dụng
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary me-2" onclick="quickFilter('inactive')">
                            Tạm ngưng
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-info" onclick="quickFilter('free')">
                            Miễn phí vận chuyển
                        </button>
                    </div>

                    <!-- Shipping rates table -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="selectAll">
                                        </div>
                                    </th>
                                    <th width="20%">Tên</th>
                                    <th width="15%">Phương thức</th>
                                    <th width="15%">Khu vực</th>
                                    <th width="15%">Giá vận chuyển</th>
                                    <th width="15%">Điều kiện</th>
                                    <th width="7%">Trạng thái</th>
                                    <th width="8%">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="shippingRatesTable"></tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="row mt-4">
                        <div class="col-sm-12 col-md-5">
                            <div class="dataTables_info" id="pagination-info"></div>
                        </div>
                        <div class="col-sm-12 col-md-7">
                            <div class="dataTables_paginate paging_simple_numbers">
                                <ul class="pagination justify-content-end" id="pagination"></ul>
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

<!-- Shipping Rate Modal -->
<div class="modal fade" id="shippingRateModal" tabindex="-1" aria-labelledby="modalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Thêm giá vận chuyển mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <form id="shippingRateForm">
                    <input type="hidden" id="shippingRateId" name="id">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Phương thức vận chuyển <span class="text-danger">*</span></label>
                            <select class="form-select" id="shippingMethodId" name="shipping_method_id" required>
                                <option value="">-- Chọn phương thức --</option>
                                <!-- Will be populated by JS -->
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tên phương thức vận chuyển <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="shippingRateName" name="name" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Giá vận chuyển (VNĐ) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="shippingRateValue" name="rate" 
                                   min="0" step="1000" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Giá trị đơn hàng tối thiểu (VNĐ)</label>
                            <input type="number" class="form-control" id="minOrderAmount" name="min_order_amount" 
                                   min="0" step="1000" placeholder="0 = không giới hạn">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Trọng lượng tối đa (gram)</label>
                            <input type="number" class="form-control" id="maxWeight" name="max_weight" 
                                   min="0" step="100" placeholder="0 = không giới hạn">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Điều kiện áp dụng thêm</label>
                        <textarea class="form-control" id="shippingRateConditions" name="conditions" rows="3"
                                  placeholder="Các điều kiện khác nếu có (VD: Không áp dụng cho hàng cồng kềnh)"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Trạng thái</label>
                        <select class="form-select" id="shippingRateStatus" name="status">
                            <option value="active">Đang áp dụng</option>
                            <option value="inactive">Tạm ngưng</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-primary" onclick="saveShippingRate()">Lưu</button>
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

// Populate shipping method dropdown in modal
async function loadShippingMethods() {
    try {
        const response = await fetch('/api/shipping_rates.php?action=get-methods');
        const data = await response.json();
        
        if (data.status === 'success') {
            // Check if elements exist before trying to modify them
            const methodSelect = document.getElementById('methodFilter');
            const methodDropdown = document.getElementById('shippingMethodId');
            
            // Only proceed if the elements exist
            if (methodSelect) {
                methodSelect.innerHTML = '<option value="">Tất cả phương thức</option>';
                
                data.data.forEach(method => {
                    methodSelect.innerHTML += `
                        <option value="${method.shipping_method_id}">${method.name}</option>
                    `;
                });
            }
            
            // Only proceed if the element exists
            if (methodDropdown) {
                methodDropdown.innerHTML = '<option value="">-- Chọn phương thức --</option>';
                
                data.data.forEach(method => {
                    methodDropdown.innerHTML += `
                        <option value="${method.shipping_method_id}">${method.name} (${method.code})</option>
                    `;
                });
            }
        }
    } catch (error) {
        console.error('Error loading shipping methods:', error);
        showAlert('error', 'Không thể tải danh sách phương thức vận chuyển');
    }
}

// Load shipping rates
async function loadShippingRates(page = 1) {
    try {
        showLoading();
        
        // Add null checks for all input elements
        const searchInput = document.getElementById('searchInput');
        const methodFilter = document.getElementById('methodFilter');
        const statusFilter = document.getElementById('statusFilter');
        const pageSizeSelect = document.getElementById('pageSizeSelect');
        
        // Use default values if elements don't exist
        const search = searchInput ? searchInput.value : '';
        const method = methodFilter ? methodFilter.value : '';
        const status = statusFilter ? statusFilter.value : '';
        const limit = pageSizeSelect ? pageSizeSelect.value : 10;
        
        const queryParams = new URLSearchParams({
            action: 'list',
            page,
            limit,
            search,
            method,
            status
        });
        
        const response = await fetch(`/api/shipping_rates.php?${queryParams}`);
        const data = await response.json();
        
        if (data.status === 'success') {
            renderShippingRates(data.data);
            updatePagination(data.pagination);
        }
    } catch (error) {
        console.error('Error loading shipping rates:', error);
        showAlert('error', 'Không thể tải danh sách giá vận chuyển');
    } finally {
        hideLoading();
    }
}

// Render shipping rates table
function renderShippingRates(shippingRates) {
    const tbody = document.getElementById('shippingRatesTable');
    if (!tbody) {
        console.error('Could not find shipping rates table element');
        return;
    }
    
    if (!shippingRates || shippingRates.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center">Không có dữ liệu</td></tr>';
        return;
    }
    
    // Group by shipping method
    const methodGroups = {};
    shippingRates.forEach(rate => {
        const methodId = rate.shipping_method_id || 'unknown';
        if (!methodGroups[methodId]) {
            methodGroups[methodId] = {
                method_name: rate.method_name || 'Không xác định',
                method_code: rate.method_code || '',
                rates: []
            };
        }
        methodGroups[methodId].rates.push(rate);
    });
    
    let html = '';
    
    // Render each method group
    Object.keys(methodGroups).forEach(methodId => {
        const group = methodGroups[methodId];
        
        // Add a method header row
        html += `
        <tr class="bg-light">
            <td colspan="8">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong>${group.method_name}</strong> 
                        ${group.method_code ? `<small class="text-muted">(${group.method_code})</small>` : ''}
                    </div>
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-primary me-1" 
                                onclick="addRateForMethod(${methodId})">
                            <i class="bx bx-plus"></i> Thêm giá cho phương thức này
                        </button>
                    </div>
                </div>
            </td>
        </tr>`;
        
        // Render rates for this method
        group.rates.forEach((rate, index) => {
            html += `
            <tr>
                <td>
                    <div class="form-check">
                        <input class="form-check-input rate-checkbox" type="checkbox" value="${rate.rate_id}">
                    </div>
                </td>
                <td>
                    <div class="fw-semibold">${rate.name}</div>
                </td>
                <td>${rate.method_name || 'N/A'}</td>
                <td>${rate.region || 'Tất cả'}</td>
                <td>
                    <div class="fw-semibold">${formatPrice(rate.rate)}</div>
                    ${rate.min_order_amount ? `<small class="text-muted">Đơn tối thiểu: ${formatPrice(rate.min_order_amount)}</small><br>` : ''}
                    ${rate.max_weight ? `<small class="text-muted">Trọng lượng tối đa: ${rate.max_weight}g</small>` : ''}
                </td>
                <td>
                    <small>${rate.conditions || 'Không có'}</small>
                </td>
                <td>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" 
                               id="status-${rate.rate_id}" ${rate.status === 'active' ? 'checked' : ''}
                               onchange="quickToggleStatus(${rate.rate_id}, this)">
                        <label class="form-check-label" for="status-${rate.rate_id}">
                            <span class="badge bg-${rate.status === 'active' ? 'success' : 'secondary'}">
                                ${rate.status === 'active' ? 'Đang áp dụng' : 'Tạm ngưng'}
                            </span>
                        </label>
                    </div>
                </td>
                <td>
                    <div class="d-flex">
                        <a href="/views/admin/pages/shipping/form.php?id=${rate.rate_id}" 
                           class="btn btn-sm btn-icon btn-primary me-1" title="Chỉnh sửa">
                            <i class="bx bx-edit-alt"></i>
                        </a>
                        <button type="button" class="btn btn-sm btn-icon btn-danger" 
                                onclick="deleteShippingRate(${rate.rate_id})" title="Xóa">
                            <i class="bx bx-trash"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-icon btn-info ms-1" 
                                onclick="duplicateShippingRate(${rate.rate_id})" title="Sao chép">
                            <i class="bx bx-duplicate"></i>
                        </button>
                    </div>
                </td>
            </tr>
            `;
        });
    });
    
    tbody.innerHTML = html;
    updateBulkActions();
}

// Update pagination
function updatePagination(pagination) {
    const paginationInfo = document.getElementById('pagination-info');
    const paginationEl = document.getElementById('pagination');
    
    if (!paginationInfo || !paginationEl) {
        console.error('Could not find pagination elements');
        return;
    }
    
    // Update info text
    const start = ((pagination.page - 1) * pagination.limit) + 1;
    const end = Math.min(start + pagination.limit - 1, pagination.total);
    paginationInfo.textContent = `Hiển thị ${start} đến ${end} trong tổng số ${pagination.total} mục`;

    // Update pagination controls
    let html = '';

    // Previous button
    html += `
        <li class="page-item ${pagination.page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadShippingRates(${pagination.page - 1})">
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
                    <a class="page-link" href="javascript:void(0);" onclick="loadShippingRates(${i})">${i}</a>
                </li>
            `;
        } else if (i === pagination.page - 3 || i === pagination.page + 3) {
            html += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
        }
    }

    // Next button
    html += `
        <li class="page-item ${pagination.page === pagination.total_pages || pagination.total_pages === 0 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadShippingRates(${pagination.page + 1})">
                <i class="bx bx-chevrons-right"></i>
            </a>
        </li>
    `;

    paginationEl.innerHTML = html;
}

// Open shipping rate modal for adding new
function openShippingRateModal() {
    document.getElementById('modalTitle').textContent = 'Thêm giá vận chuyển mới';
    
    const form = document.getElementById('shippingRateForm');
    if (form) {
        form.reset();
        
        const rateIdField = document.getElementById('shippingRateId');
        if (rateIdField) {
            rateIdField.value = '';
        }
    }
    
    const modalElement = document.getElementById('shippingRateModal');
    if (modalElement) {
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
        
        // Set focus to first form element after modal is shown
        modalElement.addEventListener('shown.bs.modal', function() {
            const firstInput = modalElement.querySelector('input, select, textarea');
            if (firstInput) {
                firstInput.focus();
            }
        }, { once: true });
    }
}

// Edit shipping rate
async function editShippingRate(id) {
    try {
        showLoading();
        
        const response = await fetch(`/api/shipping_rates.php?action=get&id=${id}`);
        const result = await response.json();
        
        if (result.status === 'success') {
            const data = result.data;
            
            document.getElementById('modalTitle').textContent = 'Chỉnh sửa giá vận chuyển';
            document.getElementById('shippingRateId').value = data.rate_id;
            document.getElementById('shippingRateName').value = data.name;
            document.getElementById('shippingRateRegion').value = data.region || '';
            document.getElementById('shippingRateValue').value = data.rate;
            document.getElementById('minOrderAmount').value = data.min_order_amount || '';
            document.getElementById('maxWeight').value = data.max_weight || '';
            document.getElementById('shippingRateConditions').value = data.conditions || '';
            document.getElementById('shippingRateStatus').value = data.status;
            
            const modal = new bootstrap.Modal(document.getElementById('shippingRateModal'));
            modal.show();
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể tải thông tin giá vận chuyển');
    } finally {
        hideLoading();
    }
}

// Save shipping rate
async function saveShippingRate() {
    const form = document.getElementById('shippingRateForm');
    
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    try {
        showLoading();
        
        const formData = new FormData(form);
        
        const response = await fetch('/api/shipping_rates.php?action=save', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.status === 'success') {
            showAlert('success', result.message);
            const modal = bootstrap.Modal.getInstance(document.getElementById('shippingRateModal'));
            modal.hide();
            loadShippingRates(getCurrentPage());
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể lưu giá vận chuyển');
    } finally {
        hideLoading();
    }
}

// Delete shipping rate
function deleteShippingRate(id) {
    Swal.fire({
        title: 'Xác nhận xóa',
        text: 'Bạn có chắc chắn muốn xóa giá vận chuyển này?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Xóa',
        cancelButtonText: 'Hủy'
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                showLoading();
                
                const response = await fetch('/api/shipping_rates.php?action=delete', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ rate_id: id })
                });
                
                const data = await response.json();
                
                if (data.status === 'success') {
                    showAlert('success', data.message);
                    loadShippingRates(getCurrentPage());
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                showAlert('error', error.message || 'Không thể xóa giá vận chuyển');
            } finally {
                hideLoading();
            }
        }
    });
}

// Bulk actions
function updateBulkActions() {
    const selectedCount = document.querySelectorAll('.rate-checkbox:checked').length;
    const bulkActions = document.getElementById('bulkActions');
    
    if (!bulkActions) {
        return;
    }
    
    if (selectedCount > 0) {
        bulkActions.innerHTML = `
            <div class="btn-group me-2">
                <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    Thao tác hàng loạt (${selectedCount} mục)
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="javascript:void(0);" onclick="activateSelectedRates()">
                        <i class="bx bx-check me-1"></i> Kích hoạt
                    </a></li>
                    <li><a class="dropdown-item" href="javascript:void(0);" onclick="deactivateSelectedRates()">
                        <i class="bx bx-x me-1"></i> Tạm ngưng
                    </a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="javascript:void(0);" onclick="deleteSelectedRates()">
                        <i class="bx bx-trash me-1"></i> Xóa 
                    </a></li>
                </ul>
            </div>
        `;
    } else {
        bulkActions.innerHTML = '';
    }
}

// Activate multiple shipping rates
async function activateSelectedRates() {
    const selectedRates = Array.from(document.querySelectorAll('.rate-checkbox:checked'))
        .map(checkbox => parseInt(checkbox.value));
    
    if (selectedRates.length === 0) return;

    updateBulkRateStatus(selectedRates, 'active', 'kích hoạt');
}

// Deactivate multiple shipping rates
async function deactivateSelectedRates() {
    const selectedRates = Array.from(document.querySelectorAll('.rate-checkbox:checked'))
        .map(checkbox => parseInt(checkbox.value));
    
    if (selectedRates.length === 0) return;

    updateBulkRateStatus(selectedRates, 'inactive', 'tạm ngưng');
}

// Update status for multiple shipping rates
async function updateBulkRateStatus(rateIds, status, actionText) {
    try {
        const result = await Swal.fire({
            title: `Xác nhận ${actionText}`,
            text: `Bạn có chắc chắn muốn ${actionText} ${rateIds.length} giá vận chuyển đã chọn?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: status === 'active' ? '#28a745' : '#6c757d',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Đồng ý',
            cancelButtonText: 'Hủy'
        });

        if (result.isConfirmed) {
            showLoading();

            const response = await fetch('/api/shipping_rates.php?action=bulk-update-status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    rate_ids: rateIds,
                    status: status
                })
            });

            const data = await response.json();

            if (data.status === 'success') {
                showAlert('success', data.message || `Đã ${actionText} thành công các giá vận chuyển được chọn`);
                loadShippingRates(getCurrentPage());
            } else {
                throw new Error(data.message);
            }
        }
    } catch (error) {
        showAlert('error', error.message || `Không thể ${actionText} các giá vận chuyển đã chọn`);
    } finally {
        hideLoading();
    }
}

// Delete multiple shipping rates
async function deleteSelectedRates() {
    const selectedRates = Array.from(document.querySelectorAll('.rate-checkbox:checked'))
        .map(checkbox => parseInt(checkbox.value));
    
    if (selectedRates.length === 0) return;

    try {
        const result = await Swal.fire({
            title: 'Xác nhận xóa',
            text: `Bạn có chắc chắn muốn xóa ${selectedRates.length} giá vận chuyển đã chọn?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Xóa',
            cancelButtonText: 'Hủy'
        });

        if (result.isConfirmed) {
            showLoading();

            const response = await fetch('/api/shipping_rates.php?action=bulk-delete', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    rate_ids: selectedRates
                })
            });

            const data = await response.json();

            if (data.status === 'success') {
                showAlert('success', data.message);
                document.getElementById('selectAll').checked = false;
                loadShippingRates(getCurrentPage());
            } else {
                throw new Error(data.message);
            }
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể xóa các giá vận chuyển đã chọn');
    } finally {
        hideLoading();
    }
}

// Quick toggle status with switch
async function quickToggleStatus(id, checkbox) {
    try {
        showLoading();
        
        const response = await fetch('/api/shipping_rates.php?action=toggle-status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ rate_id: id })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            // Update the badge without reloading the whole table
            const badge = checkbox.nextElementSibling.querySelector('.badge');
            if (badge) {
                const isActive = checkbox.checked;
                badge.className = `badge bg-${isActive ? 'success' : 'secondary'}`;
                badge.textContent = isActive ? 'Đang áp dụng' : 'Tạm ngưng';
            }
            
            showAlert('success', data.message);
        } else {
            // Revert the checkbox if the update failed
            checkbox.checked = !checkbox.checked;
            throw new Error(data.message);
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể cập nhật trạng thái');
    } finally {
        hideLoading();
    }
}

// Add new rate for a specific shipping method
function addRateForMethod(methodId) {
    const form = document.getElementById('shippingRateForm');
    if (form) {
        form.reset();
        
        const methodSelect = document.getElementById('shippingMethodId');
        if (methodSelect) {
            methodSelect.value = methodId;
        }
        
        document.getElementById('modalTitle').textContent = 'Thêm giá vận chuyển mới';
        document.getElementById('shippingRateId').value = '';
        
        const modal = new bootstrap.Modal(document.getElementById('shippingRateModal'));
        modal.show();
    }
}

// Duplicate a shipping rate
async function duplicateShippingRate(id) {
    try {
        showLoading();
        
        const response = await fetch(`/api/shipping_rates.php?action=get&id=${id}`);
        const result = await response.json();
        
        if (result.status === 'success') {
            const data = result.data;
            
            document.getElementById('modalTitle').textContent = 'Sao chép giá vận chuyển';
            document.getElementById('shippingRateId').value = ''; // New record
            
            // Pre-fill form with original data except for ID
            document.getElementById('shippingMethodId').value = data.shipping_method_id;
            document.getElementById('shippingRateName').value = `${data.name} (Bản sao)`;
            document.getElementById('shippingRateRegion').value = data.region || '';
            document.getElementById('shippingRateValue').value = data.rate;
            document.getElementById('minOrderAmount').value = data.min_order_amount || '';
            document.getElementById('maxWeight').value = data.max_weight || '';
            document.getElementById('shippingRateConditions').value = data.conditions || '';
            document.getElementById('shippingRateStatus').value = data.status;
            
            const modal = new bootstrap.Modal(document.getElementById('shippingRateModal'));
            modal.show();
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể tải thông tin giá vận chuyển');
    } finally {
        hideLoading();
    }
}

// Helper functions
function getCurrentPage() {
    const activePage = document.querySelector('.pagination .active a');
    return activePage ? parseInt(activePage.textContent) : 1;
}

function formatPrice(price) {
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND'
    }).format(price);
}

function showLoading() {
    const backdrop = document.querySelector('.content-backdrop');
    if (backdrop) {
        backdrop.classList.add('show');
    }
}

function hideLoading() {
    const backdrop = document.querySelector('.content-backdrop');
    if (backdrop) {
        backdrop.classList.remove('show');
    }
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

// Quick filter function
function quickFilter(type) {
    const statusFilter = document.getElementById('statusFilter');
    const methodFilter = document.getElementById('methodFilter');
    
    // Reset filters first
    if (statusFilter) statusFilter.value = '';
    if (methodFilter) methodFilter.value = '';
    
    // Apply specific filter
    switch(type) {
        case 'active':
            if (statusFilter) statusFilter.value = 'active';
            break;
        case 'inactive':
            if (statusFilter) statusFilter.value = 'inactive';
            break;
        case 'free':
            // Assuming method ID 3 is for free shipping as in your SQL
            if (methodFilter) methodFilter.value = '3';
            break;
        case 'all':
        default:
            // Keep filters reset
            break;
    }
    
    // Load shipping rates with the new filters
    loadShippingRates(1);
    
    // Update active filter UI
    document.querySelectorAll('.btn-outline-primary, .btn-outline-success, .btn-outline-secondary, .btn-outline-info')
        .forEach(btn => {
            btn.classList.remove('active');
        });
    
    const activeButton = document.querySelector(`.btn-outline-${
        type === 'active' ? 'success' : 
        type === 'inactive' ? 'secondary' : 
        type === 'free' ? 'info' : 'primary'
    }`);
    
    if (activeButton) {
        activeButton.classList.add('active');
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    // Improve modal accessibility
    const shippingRateModal = document.getElementById('shippingRateModal');
    if (shippingRateModal) {
        // Fix for modals to work better with screen readers
        shippingRateModal.addEventListener('show.bs.modal', function () {
            // Remove aria-hidden from all elements inside the modal
            this.querySelectorAll('[aria-hidden="true"]').forEach(el => {
                el.removeAttribute('aria-hidden');
            });
        });
        
        // Trap focus inside modal when open
        shippingRateModal.addEventListener('shown.bs.modal', function () {
            // Focus the first form element
            const firstInput = this.querySelector('input:not([type="hidden"]), select, textarea');
            if (firstInput) {
                firstInput.focus();
            }
        });
    }
    
    // Load data only after DOM is fully loaded
    loadShippingMethods();
    loadShippingRates(1);

    // Add other event listeners...
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', debounce(() => loadShippingRates(1), 500));
    }
    
    const selectAll = document.getElementById('selectAll');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.rate-checkbox');
            checkboxes.forEach(checkbox => checkbox.checked = this.checked);
            updateBulkActions();
        });
    }

    // Add filter change listeners with null checks
    ['methodFilter', 'statusFilter', 'pageSizeSelect'].forEach(id => {
        const element = document.getElementById(id);
        if (element) {
            element.addEventListener('change', () => loadShippingRates(1));
        }
    });

    // Add checkbox delegation with null check
    const shippingRatesTable = document.getElementById('shippingRatesTable');
    if (shippingRatesTable) {
        shippingRatesTable.addEventListener('change', function(e) {
            if (e.target.classList.contains('rate-checkbox')) {
                updateBulkActions();
            }
        });
    }
});
</script>