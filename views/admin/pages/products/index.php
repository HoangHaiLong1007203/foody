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

$pageTitle = "Quản lý Sản phẩm";
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/menu.php';
?>

<style>
    .product-image {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 4px;
    }
    
    .image-preview {
        max-width: 100%;
        max-height: 150px;
        object-fit: contain;
    }
    
    .variant-row {
        background-color: rgba(0,0,0,.03);
    }
    
    .swal2-container {
        z-index: 9999 !important;
    }
    
    .table > :not(caption) > * > * {
        padding: 1rem 0.75rem;
    }
    
    .table td {
        vertical-align: middle;
    }
    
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
                            <h5 class="mb-0">Danh sách sản phẩm</h5>
                        </div>
                        <div class="col-md-8 text-end">
                            <div id="bulkActions" class="d-inline-block me-2"></div>
                            <a href="/views/admin/pages/products/form.php" class="btn btn-primary">
                                <i class="bx bx-plus me-1"></i> Thêm sản phẩm
                            </a>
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
                                       placeholder="Tìm theo tên, SKU...">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="categoryFilter">
                                <option value="">Tất cả danh mục</option>
                            </select>
                        </div>
                        <div class="col-md-2" style="display: none;">
                            <select class="form-select" id="brandFilter">
                                <option value="">Tất cả thương hiệu</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="statusFilter">
                                <option value="">Tất cả trạng thái</option>
                                <option value="active">Đang bán</option>
                                <option value="inactive">Tạm ẩn</option>
                                <option value="out_of_stock">Hết hàng</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="pageSizeSelect">
                                <option value="10">10 sản phẩm</option>
                                <option value="25">25 sản phẩm</option>
                                <option value="50">50 sản phẩm</option>
                                <option value="100">100 sản phẩm</option>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <button class="btn btn-outline-primary w-100" onclick="loadProducts(1)">
                                <i class="bx bx-filter-alt"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Products table -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="selectAll">
                                        </div>
                                    </th>
                                    <th width="40%">Thông tin sản phẩm</th>
                                    <th width="15%">Danh mục</th>
                                    <th width="10%">Tồn kho</th>
                                    <th width="15%">Giá bán</th>
                                    <th width="15%">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="productsTable"></tbody>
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

// Load filters
async function loadFilters() {
    try {
        const response = await fetch('/api/products.php?action=get-filters');
        const data = await response.json();
        
            if (data.status === 'success') {
                // Load categories
            const categories = data.data.categories.map(cat => 
                `<option value="${cat.category_id}">${'- '.repeat(cat.level)}${cat.name}</option>`
                ).join('');
            document.getElementById('categoryFilter').innerHTML += categories;

                // Load brands
            const brands = data.data.brands.map(brand => 
                    `<option value="${brand.brand_id}">${brand.name}</option>`
                ).join('');
            document.getElementById('brandFilter').innerHTML += brands;
        }
    } catch (error) {
        console.error('Error loading filters:', error);
        showAlert('error', 'Không thể tải bộ lọc');
    }
}

// Load products
async function loadProducts(page = 1) {
    try {
        showLoading();
        
    const search = document.getElementById('searchInput').value;
    const category = document.getElementById('categoryFilter').value;
    const brand = document.getElementById('brandFilter').value;
    const status = document.getElementById('statusFilter').value;
    const limit = document.getElementById('pageSizeSelect').value;
    
    const queryParams = new URLSearchParams({
            action: 'list',
        page,
        limit,
        search,
        category,
        brand,
        status
    });
    
        const response = await fetch(`/api/products.php?${queryParams}`);
        const data = await response.json();
        
            if (data.status === 'success') {
            renderProducts(data.data);
            updatePagination(data.pagination);
        }
    } catch (error) {
        console.error('Error loading products:', error);
        showAlert('error', 'Không thể tải danh sách sản phẩm');
    } finally {
        hideLoading();
    }
}

// Render products table
function renderProducts(products) {
    const tbody = document.getElementById('productsTable');
    tbody.innerHTML = products.map(product => {
        // Xử lý hiển thị biến thể
        let variantInfo = '';
        
        if (product.variants && product.variants.length > 0) {
            // Đếm số lượng biến thể
            const variantCount = product.variants.length;
            
            // Lấy thông tin biến thể đầu tiên để hiển thị mẫu
            const firstVariant = product.variants[0];
            let attributeText = '';
            
            // Xử lý thuộc tính từ JSON
            if (firstVariant.attributes) {
                try {
                    // Parse JSON nếu là string
                    let attributes = firstVariant.attributes;
                    if (typeof attributes === 'string') {
                        attributes = JSON.parse(attributes);
                    }
                    
                    // Kiểm tra nếu không phải null và là object
                    if (attributes && typeof attributes === 'object') {
                        // Tạo text hiển thị từ các thuộc tính
                        attributeText = Object.entries(attributes)
                            .filter(([_, value]) => value !== null && value !== undefined && value !== '')
                            .map(([key, value]) => `${key}: ${value}`)
                            .join(', ');
                    }
                } catch (e) {
                    console.error('Error parsing variant attributes', e);
                    // Nếu lỗi parse, hiển thị dạng string
                    attributeText = typeof firstVariant.attributes === 'string' ? 
                        firstVariant.attributes : 'Thuộc tính không hợp lệ';
                }
            }
            
            // Tạo HTML cho thông tin biến thể
            variantInfo = `<span class="badge bg-info ms-1">${variantCount} biến thể</span>`;
            if (attributeText) {
                variantInfo += `<br><small class="text-muted">${attributeText}</small>`;
            }
        }
        
        return `
        <tr>
            <td>
                <div class="form-check">
                    <input class="form-check-input product-checkbox" type="checkbox" value="${product.product_id}">
                </div>
            </td>
            <td>
                <div class="d-flex align-items-center">
                    <img src="${product.primary_image || '/assets/img/no-image.png'}" 
                         class="product-image me-3" alt="${product.name}">
                    <div>
                        <h6 class="mb-0">${product.name}</h6>
                        <small class="text-muted">SKU: ${product.sku || 'N/A'}</small>
                        <div class="mt-1">
                            <span class="badge bg-${getStatusBadge(product.status)}">
                                ${getStatusText(product.status)}
                            </span>
                            ${product.is_featured ? '<span class="badge bg-warning ms-1">Nổi bật</span>' : ''}
                            ${variantInfo}
                        </div>
                    </div>
                </div>
            </td>
            <td>
                ${product.category_name || 'Chưa phân loại'}<br>
                <small class="text-muted">${product.brand_name || 'Không có'}</small>
            </td>
            <td>
                <div class="d-flex flex-column">
                    <span class="fw-semibold">${product.stock}</span>
                    <small class="text-muted">trong kho</small>
                </div>
            </td>
            <td>
                <div class="d-flex flex-column">
                    <span class="fw-semibold">${formatPrice(product.price)}</span>
                    ${product.sale_price ? 
                        `<small class="text-danger">${formatPrice(product.sale_price)}</small>` : ''}
                </div>
            </td>
            <td>
                <button class="btn btn-sm ${product.status === 'active' ? 'btn-success' : 'btn-secondary'} me-1" 
                        onclick="toggleStatus(${product.product_id}, this)">
                    <i class="bx ${product.status === 'active' ? 'bx-check' : 'bx-x'}"></i>
                </button>
                <a href="/views/admin/pages/products/form.php?id=${product.product_id}" 
                   class="btn btn-sm btn-primary me-1">
                    <i class="bx bx-edit"></i>
                </a>
                <button class="btn btn-sm btn-danger" onclick="deleteProduct(${product.product_id})">
                    <i class="bx bx-trash"></i>
                </button>
            </td>
        </tr>
        `;
    }).join('') || '<tr><td colspan="6" class="text-center">Không có sản phẩm nào</td></tr>';

    updateBulkActions();
}

// Helper functions
function getStatusBadge(status) {
    const badges = {
        'active': 'success',
        'inactive': 'secondary',
        'out_of_stock': 'danger'
    };
    return badges[status] || 'secondary';
}

function getStatusText(status) {
    const texts = {
        'active': 'Đang bán',
        'inactive': 'Tạm ẩn',
        'out_of_stock': 'Hết hàng'
    };
    return texts[status] || status;
}

function formatPrice(price) {
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND'
    }).format(price);
}

// Update pagination
function updatePagination(pagination) {
    // Update info text
    const start = ((pagination.page - 1) * pagination.limit) + 1;
    const end = Math.min(start + pagination.limit - 1, pagination.total);
    document.getElementById('pagination-info').textContent = 
        `Hiển thị ${start} đến ${end} trong tổng số ${pagination.total} sản phẩm`;

    // Update pagination controls
    const paginationEl = document.getElementById('pagination');
    let html = '';

    // Previous button
    html += `
        <li class="page-item ${pagination.page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadProducts(${pagination.page - 1})">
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
                    <a class="page-link" href="javascript:void(0);" onclick="loadProducts(${i})">${i}</a>
                </li>
            `;
        } else if (i === pagination.page - 3 || i === pagination.page + 3) {
            html += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
        }
    }

    // Next button
    html += `
        <li class="page-item ${pagination.page === pagination.total_pages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadProducts(${pagination.page + 1})">
                <i class="bx bx-chevrons-right"></i>
            </a>
        </li>
    `;

    paginationEl.innerHTML = html;
}

// Delete product
function deleteProduct(id) {
    Swal.fire({
        title: 'Xác nhận xóa',
        text: 'Sản phẩm sẽ bị xóa vĩnh viễn và không thể khôi phục. Bạn có chắc chắn muốn xóa?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Xóa vĩnh viễn',
        cancelButtonText: 'Hủy'
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                showLoading();
                
                const response = await fetch('/api/products.php?action=delete', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ product_id: id })
                });
                
                const data = await response.json();
                
                if (data.status === 'success') {
                    showAlert('success', data.message);
                    loadProducts(getCurrentPage());
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                showAlert('error', error.message || 'Không thể xóa sản phẩm');
            } finally {
                hideLoading();
            }
        }
    });
}

// Bulk actions
function updateBulkActions() {
    const selectedCount = document.querySelectorAll('.product-checkbox:checked').length;
    const bulkActions = document.getElementById('bulkActions');
    
    if (selectedCount > 0) {
        bulkActions.innerHTML = `
            <button type="button" class="btn btn-danger" onclick="deleteSelectedProducts()">
                <i class="bx bx-trash me-1"></i> Xóa ${selectedCount} sản phẩm
            </button>
        `;
    } else {
        bulkActions.innerHTML = '';
    }
}

// Delete multiple products
async function deleteSelectedProducts() {
    const selectedProducts = Array.from(document.querySelectorAll('.product-checkbox:checked'))
        .map(checkbox => checkbox.value);
    
    if (selectedProducts.length === 0) return;

    try {
        const result = await Swal.fire({
            title: 'Xác nhận xóa',
            text: `Bạn có chắc chắn muốn xóa ${selectedProducts.length} sản phẩm đã chọn?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Xóa',
            cancelButtonText: 'Hủy'
        });

        if (result.isConfirmed) {
            showLoading();

            const response = await fetch('/api/products.php?action=bulk-delete', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    product_ids: selectedProducts
                })
            });

            const data = await response.json();

            if (data.status === 'success') {
                showAlert('success', data.message);
                document.getElementById('selectAll').checked = false;
                loadProducts(getCurrentPage());
            } else {
                throw new Error(data.message);
            }
        }
    } catch (error) {
        showAlert('error', error.message || 'Không thể xóa sản phẩm');
    } finally {
        hideLoading();
    }
}

// Helper functions
function getCurrentPage() {
    const activePage = document.querySelector('.pagination .active a');
    return activePage ? parseInt(activePage.textContent) : 1;
}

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

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    loadFilters();
    loadProducts(1);

    // Add event listeners
    document.getElementById('searchInput').addEventListener('input', 
        debounce(() => loadProducts(1), 500)
    );
    
    document.getElementById('selectAll').addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.product-checkbox');
        checkboxes.forEach(checkbox => checkbox.checked = this.checked);
        updateBulkActions();
    });

    // Add filter change listeners
    ['categoryFilter', 'brandFilter', 'statusFilter', 'pageSizeSelect'].forEach(id => {
        document.getElementById(id).addEventListener('change', () => loadProducts(1));
    });

    // Add checkbox delegation
    document.getElementById('productsTable').addEventListener('change', function(e) {
        if (e.target.classList.contains('product-checkbox')) {
            updateBulkActions();
        }
    });
});

// Toggle status
async function toggleStatus(productId, button) {
    try {
        showLoading();
        
        const response = await fetch('/api/products.php?action=toggle-status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ product_id: productId })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            // Cập nhật giao diện nút
            const isActive = button.classList.contains('btn-secondary');
            button.classList.remove(isActive ? 'btn-secondary' : 'btn-success');
            button.classList.add(isActive ? 'btn-success' : 'btn-secondary');
            button.querySelector('i').classList.remove(isActive ? 'bx-x' : 'bx-check');
            button.querySelector('i').classList.add(isActive ? 'bx-check' : 'bx-x');
            
            showAlert('success', data.message);
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        showAlert('error', error.message);
    } finally {
        hideLoading();
    }
}
</script>