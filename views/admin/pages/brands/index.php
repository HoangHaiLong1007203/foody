<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Check authentication
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: /views/admin/auth/login.php');
    exit();
}

$pageTitle = "Brands Management";
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/menu.php';
?>

<style>
    #logo_preview img {
        max-width: 100%;
        max-height: 100px;
        object-fit: contain;
    }
    
    /* Add these new styles */
    .swal2-container {
        z-index: 9999 !important;
    }
    
    .swal2-toast-shown .swal2-container {
        right: 1rem;
        top: 1rem;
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
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <h5 class="mb-0 me-3">Manage Brands</h5>
                            <div id="bulkActions"></div>
                        </div>
                        <button type="button" class="btn btn-primary" onclick="resetForm()" data-bs-toggle="modal" data-bs-target="#brandModal">
                            <i class="bx bx-plus me-1"></i> Add Brand
                        </button>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input type="text" class="form-control" id="searchInput" placeholder="Search brands...">
                                <button class="btn btn-outline-primary" type="button" onclick="loadBrands(1)">Search</button>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="pageSizeSelect" onchange="loadBrands(1)">
                                <option value="10">10 per page</option>
                                <option value="25">25 per page</option>
                                <option value="50">50 per page</option>
                                <option value="100">100 per page</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="selectAll">
                                        </div>
                                    </th>
                                    <th width="45%">Brand Details</th>
                                    <th width="15%">Total Products</th>
                                    <th width="20%">Total Earnings</th>
                                    <th width="15%">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="brandsTable"></tbody>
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

            <!-- Brand Modal -->
            <div class="modal fade" id="brandModal" tabindex="-1">
                <div class="modal-dialog">
                    <form id="brandForm" class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Brand Details</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="brand_id">
                            <div class="mb-3">
                                <label class="form-label">Brand Name</label>
                                <input type="text" class="form-control" id="name" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" id="description" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Website</label>
                                <input type="url" class="form-control" id="website" placeholder="https://">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Logo</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="logo_url" readonly>
                                    <input type="file" class="d-none" id="logo_upload" accept="image/*">
                                    <button class="btn btn-outline-primary" type="button" onclick="document.getElementById('logo_upload').click()">
                                        <i class="bx bx-upload"></i>
                                    </button>
                                    <button class="btn btn-outline-secondary" type="button" onclick="previewLogo()">
                                        <i class="bx bx-show"></i>
                                    </button>
                                </div>
                                <div id="logo_preview" class="mt-2 d-none">
                                    <img src="" class="img-thumbnail">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" id="status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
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
        timeout = setTimeout(later, wait);s
    };
}

// Load brands function
function loadBrands(page = 1) {
    const search = document.getElementById('searchInput').value;
    const limit = document.getElementById('pageSizeSelect').value;
    
    fetch(`/api/brands.php?action=list&page=${page}&limit=${limit}&search=${encodeURIComponent(search)}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const tbody = document.getElementById('brandsTable');
                tbody.innerHTML = data.data.map(brand => `
                    <tr>
                        <td>
                            <div class="form-check">
                                <input class="form-check-input brand-checkbox" type="checkbox" value="${brand.brand_id}">
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                    ${brand.logo_url ? 
                                        `<img src="${brand.logo_url}" class="rounded" style="width: 50px; height: 50px; object-fit: contain;">` : 
                                        `<div class="rounded bg-light text-center" style="width: 50px; height: 50px; line-height: 50px;">
                                            <i class="bx bx-buildings text-secondary"></i>
                                        </div>`
                                    }
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-0">${brand.name}</h6>
                                    <small class="text-muted">${brand.description || ''}</small>
                                    ${brand.website ? 
                                        `<br><a href="${brand.website}" target="_blank" class="text-muted small">${brand.website}</a>` : 
                                        ''
                                    }
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-column">
                                <span class="fw-semibold">${brand.product_count || 0}</span>
                                <small class="text-muted">Sản phẩm</small>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-column">
                                <span class="fw-semibold">${formatCurrency(brand.total_earnings || 0)}</span>
                                <small class="text-muted">Doanh thu</small>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex">
                                <button type="button" 
                                        class="btn btn-icon btn-sm ${brand.status === 'active' ? 'btn-success' : 'btn-secondary'} me-2" 
                                        onclick="toggleStatus(${brand.brand_id}, this)"
                                        title="${brand.status === 'active' ? 'Đang hiện' : 'Đang ẩn'}">
                                    <i class="bx ${brand.status === 'active' ? 'bx-check' : 'bx-x'}"></i>
                                </button>
                                <button type="button" class="btn btn-icon btn-sm btn-primary me-2" 
                                        onclick='editBrand(${JSON.stringify(brand)})'>
                                    <i class="bx bx-edit"></i>
                                </button>
                                <button type="button" class="btn btn-icon btn-sm btn-danger" 
                                        onclick="deleteBrand(${brand.brand_id})">
                                    <i class="bx bx-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `).join('');

                // Update pagination
                updatePagination(data.pagination);
            }
        });
}

// Reset form
function resetForm() {
    document.getElementById('brandForm').reset();
    document.getElementById('brand_id').value = '';
    document.getElementById('logo_preview').classList.add('d-none');
    document.getElementById('logo_url').value = '';
}

// Edit brand
function editBrand(brand) {
    document.getElementById('brand_id').value = brand.brand_id;
    document.getElementById('name').value = brand.name;
    document.getElementById('website').value = brand.website || '';
    document.getElementById('description').value = brand.description || '';
    document.getElementById('logo_url').value = brand.logo_url || '';
    document.getElementById('status').value = brand.status;
    
    if (brand.logo_url) {
        document.getElementById('logo_preview').classList.remove('d-none');
        document.querySelector('#logo_preview img').src = brand.logo_url;
    } else {
        document.getElementById('logo_preview').classList.add('d-none');
    }
    
    new bootstrap.Modal(document.getElementById('brandModal')).show();
}

// Toggle status
async function toggleStatus(brandId, button) {
    try {
        const response = await fetch('/api/brands.php?action=toggle-status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ brand_id: brandId })
        });
        
        const data = await response.json();
        
        if (data.status === 'success') {
            const isActive = button.classList.contains('btn-secondary');
            button.classList.remove(isActive ? 'btn-secondary' : 'btn-success');
            button.classList.add(isActive ? 'btn-success' : 'btn-secondary');
            button.querySelector('i').classList.remove(isActive ? 'bx-x' : 'bx-check');
            button.querySelector('i').classList.add(isActive ? 'bx-check' : 'bx-x');
            button.title = isActive ? 'Đang hiện' : 'Đang ẩn';
            
            showAlert('success', 'Cập nhật trạng thái thành công');
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        showAlert('error', error.message);
    }
}

// Delete brand
function deleteBrand(id) {
    Swal.fire({
        title: 'Xóa thương hiệu',
        text: 'Thương hiệu sẽ bị xóa vĩnh viễn và không thể khôi phục. Bạn có chắc chắn muốn xóa?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Xóa vĩnh viễn',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('/api/brands.php?action=delete', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ brand_id: id })
            })
            .then(response => response.json())
            .then(result => {
                if (result.status === 'success') {
                    loadBrands(getCurrentPage());
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted!',
                        text: result.message,
                        timer: 1500,
                        showConfirmButton: false,
                        customClass: {
                            container: 'position-fixed'
                        },
                        style: 'z-index: 9999'
                    });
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
    });
}

// Handle form submission
document.getElementById('brandForm').onsubmit = function(e) {
    e.preventDefault();
    
    const brandId = document.getElementById('brand_id').value;
    const formData = {
        name: document.getElementById('name').value,
        website: document.getElementById('website').value,
        description: document.getElementById('description').value,
        logo_url: document.getElementById('logo_url').value,
        status: document.getElementById('status').value
    };

    if (brandId) {
        formData.brand_id = brandId;
    }

    fetch('/api/brands.php?action=' + (brandId ? 'update' : 'create'), {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(result => {
        if (result.status === 'success') {
            bootstrap.Modal.getInstance(document.getElementById('brandModal')).hide();
            loadBrands(getCurrentPage());
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: result.message,
                timer: 1500,
                showConfirmButton: false,
                customClass: {
                    container: 'position-fixed'
                },
                style: 'z-index: 9999'
            });
        }
    })
    .catch(error => {
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: error.message
        });
    });
};

// Handle logo upload
function handleLogoUpload(event) {
    const file = event.target.files[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('file', file);

    fetch('/api/upload.php?type=brands', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.status === 'success') {
            document.getElementById('logo_url').value = result.url;
            document.querySelector('#logo_preview img').src = result.url;
            document.getElementById('logo_preview').classList.remove('d-none');
        }
    })
    .catch(error => {
        Swal.fire({
            icon: 'error',
            title: 'Upload Failed',
            text: error.message
        });
    });
}

// Preview logo
function previewLogo() {
    const url = document.getElementById('logo_url').value;
    if (url) {
        document.querySelector('#logo_preview img').src = url;
        document.getElementById('logo_preview').classList.remove('d-none');
    }
}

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
    info.textContent = `Showing ${start} to ${end} of ${pagination.total} entries`;

    // Update controls
    const paginationEl = document.getElementById('pagination-controls').querySelector('ul');
    let html = '';

    // Previous button
    html += `
        <li class="page-item ${pagination.page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadBrands(${pagination.page - 1})">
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
                    <a class="page-link" href="javascript:void(0);" onclick="loadBrands(${i})">${i}</a>
                </li>
            `;
        } else if (i === pagination.page - 3 || i === pagination.page + 3) {
            html += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
        }
    }

    // Next button
    html += `
        <li class="page-item ${pagination.page === pagination.total_pages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadBrands(${pagination.page + 1})">
                <i class="bx bx-chevrons-right"></i>
            </a>
        </li>
    `;

    paginationEl.innerHTML = html;
}

// Event listeners
document.getElementById('logo_upload').addEventListener('change', handleLogoUpload);
document.getElementById('searchInput').addEventListener('input', debounce(() => loadBrands(1), 500));
document.getElementById('pageSizeSelect').addEventListener('change', () => loadBrands(1));

// Initial load
loadBrands(1);

// Add this at the end of your script section
document.addEventListener('DOMContentLoaded', function() {
    // Check if all required elements exist
    const requiredElements = [
        'searchInput',
        'pageSizeSelect',
        'brandsTable',
        'pagination-info',
        'pagination-controls',
        'brandModal',
        'brandForm',
        'logo_upload'
    ];

    const missingElements = requiredElements.filter(id => !document.getElementById(id));
    if (missingElements.length > 0) {
        console.error('Missing required elements:', missingElements);
        return;
    }

    // Initialize event listeners
    document.getElementById('logo_upload').addEventListener('change', handleLogoUpload);
    document.getElementById('searchInput').addEventListener('input', debounce(() => loadBrands(1), 500));
    document.getElementById('pageSizeSelect').addEventListener('change', () => loadBrands(1));

    // Initial load
    loadBrands(1);
});

// Add these functions after your existing functions
function toggleSelectAll() {
    const selectAllCheckbox = document.getElementById('selectAll');
    const brandCheckboxes = document.querySelectorAll('.brand-checkbox');
    
    brandCheckboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
    });
    
    updateBulkActions();
}

function updateBulkActions() {
    const selectedCount = document.querySelectorAll('.brand-checkbox:checked').length;
    const bulkActionsDiv = document.getElementById('bulkActions');
    
    if (selectedCount > 0) {
        bulkActionsDiv.innerHTML = `
            <button type="button" class="btn btn-danger" onclick="bulkDelete()">
                <i class="bx bx-trash me-1"></i> Delete Selected (${selectedCount})
            </button>
        `;
    } else {
        bulkActionsDiv.innerHTML = '';
    }
}

function bulkDelete() {
    const selectedIds = Array.from(document.querySelectorAll('.brand-checkbox:checked'))
        .map(checkbox => checkbox.value);
    
    if (!selectedIds.length) return;
    
    Swal.fire({
        title: 'Delete Brands',
        text: `Are you sure you want to delete ${selectedIds.length} selected brands?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete them!'
    }).then((result) => {
        if (result.isConfirmed) {
            const deletePromises = selectedIds.map(id =>
                fetch('/api/brands.php?action=delete', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ brand_id: id })
                }).then(res => res.json())
            );

            Promise.all(deletePromises)
                .then(results => {
                    const successCount = results.filter(r => r.status === 'success').length;
                    const failCount = selectedIds.length - successCount;

                    loadBrands(getCurrentPage());
                    document.getElementById('selectAll').checked = false;
                    updateBulkActions();

                    Swal.fire({
                        icon: successCount ? 'success' : 'info',
                        title: 'Deletion Complete',
                        text: `Successfully deleted ${successCount} brands${failCount ? `, ${failCount} failed` : ''}`,
                        timer: 2000,
                        showConfirmButton: false
                    });
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to delete brands'
                    });
                });
        }
    });
}

// Add these event listeners to your existing listeners
document.getElementById('selectAll').addEventListener('change', toggleSelectAll);
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('brand-checkbox')) {
        const allCheckboxes = document.querySelectorAll('.brand-checkbox');
        const checkedCheckboxes = document.querySelectorAll('.brand-checkbox:checked');
        document.getElementById('selectAll').checked = allCheckboxes.length === checkedCheckboxes.length;
        updateBulkActions();
    }
});

// Thêm hàm formatCurrency
function formatCurrency(amount) {
    return new Intl.NumberFormat('vi-VN', {
        style: 'currency',
        currency: 'VND'
    }).format(amount);
}

// Thêm hàm showAlert
function showAlert(type, message) {
    Swal.fire({
        icon: type,
        title: type.charAt(0).toUpperCase() + type.slice(1),
        text: message,
        timer: 2000,
        showConfirmButton: false
    });
}
</script>
</div>