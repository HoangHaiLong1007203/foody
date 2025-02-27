<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Check authentication
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: /views/admin/auth/login.php');
    exit();
}

$pageTitle = "Categories Management";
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
            

            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center">
                            <h5 class="mb-0 me-3">Manage Categories</h5>
                            <div id="bulkActions"></div>
                        </div>
                        <button type="button" class="btn btn-primary" onclick="resetForm()" data-bs-toggle="modal" data-bs-target="#categoryModal">
                            <i class="bx bx-plus me-1"></i> Add Category
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input type="text" 
                                       class="form-control" 
                                       id="searchInput" 
                                       placeholder="Search categories..."
                                       value="">
                                <button class="btn btn-outline-primary" type="button" onclick="loadCategories(1)">Search</button>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="pageSizeSelect" onchange="loadCategories(1)">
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
                                            <input class="form-check-input" type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                                        </div>
                                    </th>
                                    <th width="45%">Category Details</th>
                                    <th width="15%">Total Products</th>
                                    <th width="20%">Total Earnings</th>
                                    <th width="15%">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="categoriesTable"></tbody>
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

            <!-- Category Modal -->
            <div class="modal fade" id="categoryModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <form id="categoryForm" class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Category Details</h5>
                            <button type="button" class="btn btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="category_id">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Category Name</label>
                                    <input type="text" class="form-control" id="name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Parent Category</label>
                                    <select class="form-select" id="parent_id">
                                        <option value="">None</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" id="description" rows="3"></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Image</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="image_url" readonly>
                                        <input type="file" class="d-none" id="image_upload" accept="image/*">
                                        <button class="btn btn-outline-primary" type="button" onclick="document.getElementById('image_upload').click()">
                                            <i class="bx bx-upload"></i>
                                        </button>
                                        <button class="btn btn-outline-secondary" type="button" onclick="previewImage()">
                                            <i class="bx bx-show"></i>
                                        </button>
                                    </div>
                                    <div id="image_preview" class="mt-2 d-none">
                                        <img src="" class="img-thumbnail" style="max-height: 100px">
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Position</label>
                                    <input type="number" class="form-control" id="position" value="0">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Status</label>
                                    <select class="form-select" id="status">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Featured Category</label>
                                    <select class="form-select" id="is_featured">
                                        <option value="0">Not Featured</option>
                                        <option value="1">Featured</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Meta Title</label>
                                <input type="text" class="form-control" id="meta_title">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Meta Description</label>
                                <textarea class="form-control" id="meta_description" rows="2"></textarea>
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
// Add these functions before loadCategories()
function toggleStatus(id, currentStatus) {
    const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
    
    fetch('/api/categories.php?action=update', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            category_id: id,
            status: newStatus
        })
    })
    .then(response => response.json())
    .then(result => {
        if (result.status === 'success') {
            loadCategories(getCurrentPage());
            
            // Show toast notification
            Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 1500,
                timerProgressBar: true
            }).fire({
                icon: 'success',
                title: `Status changed to ${newStatus}`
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

// Add helper function to get current page
function getCurrentPage() {
    const activePage = document.querySelector('.pagination .active a');
    return activePage ? parseInt(activePage.textContent) : 1;
}

function toggleFeatured(id, currentValue) {
    fetch('/api/categories.php?action=update', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            category_id: id,
            is_featured: currentValue ? 0 : 1
        })
    })
    .then(response => response.json())
    .then(result => {
        if (result.status === 'success') {
            loadCategories();
        }
    });
}

// Add debounce function for search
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

// Update loadCategories function
function loadCategories(page = 1) {
    const search = document.getElementById('searchInput').value;
    const limit = document.getElementById('pageSizeSelect').value;
    
    fetch(`/api/categories.php?action=list&page=${page}&limit=${limit}&search=${encodeURIComponent(search)}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                // Update table body
                const tbody = document.getElementById('categoriesTable');
                tbody.innerHTML = data.data.map(category => `
                    <tr>
                        <td>
                            <div class="form-check">
                                <input class="form-check-input category-checkbox" type="checkbox" value="${category.category_id}">
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                    ${category.image_url ? 
                                        `<img src="${category.image_url}" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">` : 
                                        `<div class="rounded bg-light text-center" style="width: 50px; height: 50px; line-height: 50px;">
                                            <i class="bx bx-image text-secondary"></i>
                                        </div>`
                                    }
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-0">${category.name}</h6>
                                    <small class="text-muted">${category.parent_name || 'No parent'}</small>
                                    <div class="mt-1">
                                        <span class="badge bg-${category.status === 'active' ? 'success' : 'secondary'} me-1">
                                            ${category.status}
                                        </span>
                                        ${category.is_featured == 1 ? 
                                            '<span class="badge bg-warning">Featured</span>' : 
                                            ''
                                        }
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-column">
                                <span class="fw-semibold">${category.product_count || 0}</span>
                                <small class="text-muted">Products</small>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-column">
                                <span class="fw-semibold">$${(category.total_earnings || 0).toLocaleString()}</span>
                                <small class="text-muted">Revenue</small>
                            </div>
                        </td>
                        <td>
                            <div class="dropdown">
                                <button type="button" class="btn btn-sm btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                                    <i class="bx bx-dots-vertical-rounded"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center" href="javascript:void(0);" onclick='editCategory(${JSON.stringify(category)})'>
                                            <i class="bx bx-edit-alt me-2"></i> Edit
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center text-danger" href="javascript:void(0);" onclick="deleteCategory(${category.category_id})">
                                            <i class="bx bx-trash me-2"></i> Delete
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                `).join('');

                // Update pagination info
                const info = document.getElementById('pagination-info');
                const start = ((data.pagination.page - 1) * data.pagination.limit) + 1;
                const end = Math.min(start + data.pagination.limit - 1, data.pagination.total);
                info.textContent = `Showing ${start} to ${end} of ${data.pagination.total} entries`;

                // Update pagination controls
                const pagination = document.getElementById('pagination-controls').querySelector('ul');
                let paginationHtml = '';

                // Previous button
                paginationHtml += `
                    <li class="page-item ${data.pagination.page === 1 ? 'disabled' : ''}">
                        <a class="page-link" href="javascript:void(0);" onclick="loadCategories(${data.pagination.page - 1})">
                            <i class="bx bx-chevrons-left"></i>
                        </a>
                    </li>
                `;

                // Page numbers
                for (let i = 1; i <= data.pagination.total_pages; i++) {
                    if (
                        i === 1 || 
                        i === data.pagination.total_pages || 
                        (i >= data.pagination.page - 2 && i <= data.pagination.page + 2)
                    ) {
                        paginationHtml += `
                            <li class="page-item ${i === data.pagination.page ? 'active' : ''}">
                                <a class="page-link" href="javascript:void(0);" onclick="loadCategories(${i})">${i}</a>
                            </li>
                        `;
                    } else if (
                        i === data.pagination.page - 3 || 
                        i === data.pagination.page + 3
                    ) {
                        paginationHtml += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
                    }
                }

                // Next button
                paginationHtml += `
                    <li class="page-item ${data.pagination.page === data.pagination.total_pages ? 'disabled' : ''}">
                        <a class="page-link" href="javascript:void(0);" onclick="loadCategories(${data.pagination.page + 1})">
                            <i class="bx bx-chevrons-right"></i>
                        </a>
                    </li>
                `;

                pagination.innerHTML = paginationHtml;

                // Update parent category dropdown
                updateParentDropdown(data.data);
            }
        });
}

// Add search input event listener with debounce
document.getElementById('searchInput').addEventListener('input', debounce(() => {
    loadCategories(1);
}, 500));

function resetForm() {
    document.getElementById('categoryForm').reset();
    document.getElementById('category_id').value = '';
    document.getElementById('image_preview').classList.add('d-none');
}

function editCategory(category) {
    document.getElementById('category_id').value = category.category_id;
    document.getElementById('name').value = category.name;
    document.getElementById('description').value = category.description || '';
    document.getElementById('image_url').value = category.image_url || '';
    document.getElementById('parent_id').value = category.parent_id || '';
    document.getElementById('position').value = category.position || 0;
    document.getElementById('is_featured').value = category.is_featured ? 1 : 0;
    document.getElementById('status').value = category.status;
    document.getElementById('meta_title').value = category.meta_title || '';
    document.getElementById('meta_description').value = category.meta_description || '';
    
    if (category.image_url) {
        document.getElementById('image_preview').classList.remove('d-none');
        document.querySelector('#image_preview img').src = category.image_url;
    } else {
        document.getElementById('image_preview').classList.add('d-none');
    }
    
    new bootstrap.Modal(document.getElementById('categoryModal')).show();
}

// In the categoryForm onsubmit handler
document.getElementById('categoryForm').onsubmit = function(e) {
    e.preventDefault();
    
    const data = {
        name: document.getElementById('name').value,
        description: document.getElementById('description').value,
        image_url: document.getElementById('image_url').value,
        parent_id: document.getElementById('parent_id').value || null,
        position: document.getElementById('position').value,
        is_featured: document.getElementById('is_featured').value,
        status: document.getElementById('status').value,
        meta_title: document.getElementById('meta_title').value,
        meta_description: document.getElementById('meta_description').value
    };

    const id = document.getElementById('category_id').value;
    if (id) data.category_id = id;

    fetch(`/api/categories.php?action=${id ? 'update' : 'create'}`, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.status === 'success') {
            bootstrap.Modal.getInstance(document.getElementById('categoryModal')).hide();
            loadCategories();
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: result.message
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

// Add to your existing script section
// Image upload handling
function handleImageUpload(event) {
    const file = event.target.files[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('image', file);

    fetch('/api/upload.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.status === 'success') {
            document.getElementById('image_url').value = result.url;
            document.querySelector('#image_preview img').src = result.url;
            document.getElementById('image_preview').classList.remove('d-none');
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

// Preview image
function previewImage() {
    const url = document.getElementById('image_url').value;
    const preview = document.getElementById('image_preview');
    const img = preview.querySelector('img');
    
    if (url) {
        img.src = url;
        preview.classList.remove('d-none');
    } else {
        preview.classList.add('d-none');
    }
}

// Quick status toggle
function toggleStatus(id, isActive) {
    fetch('/api/categories.php?action=update', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            category_id: id,
            status: isActive ? 'active' : 'inactive'
        })
    })
    .then(response => response.json())
    .then(result => {
        if (result.status === 'success') {
            loadCategories(getCurrentPage());
            Swal.fire({
                icon: 'success',
                title: 'Status Updated',
                text: result.message,
                timer: 1000,
                showConfirmButton: false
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

// Replace the deleteCategory function
function deleteCategory(id) {
    if (typeof Swal === 'undefined') {
        if (confirm('Are you sure you want to delete this category?')) {
            performDelete(id);
        }
        return;
    }
    
    Swal.fire({
        title: 'Delete Category',
        text: 'Are you sure you want to delete this category?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            performDelete(id);
        }
    });
}

function performDelete(id) {
    fetch('/api/categories.php?action=delete', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            category_id: id
        })
    })
    .then(response => response.json())
    .then(result => {
        if (result.status === 'success') {
            loadCategories(getCurrentPage());
            
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Deleted!',
                    text: result.message,
                    timer: 1500,
                    showConfirmButton: false
                });
            } else {
                alert('Category deleted successfully');
            }
        } else {
            throw new Error(result.message);
        }
    })
    .catch(error => {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message
            });
        } else {
            alert('Error: ' + error.message);
        }
    });
}

// Add event listener for image upload
document.getElementById('image_upload').addEventListener('change', handleImageUpload);

// Initial load
loadCategories(1);

function updateParentDropdown(categories) {
    const parentSelect = document.getElementById('parent_id');
    const currentId = document.getElementById('category_id').value;
    
    // Clear current options
    parentSelect.innerHTML = '<option value="">None</option>';
    
    // Add categories except the current one and its children
    categories.forEach(category => {
        if (category.category_id != currentId) {
            parentSelect.innerHTML += `
                <option value="${category.category_id}">${category.name}</option>
            `;
        }
    });
}

// Add this after your existing event listeners
const debouncedSearch = debounce(() => {
    loadCategories(1);
}, 500);

document.getElementById('searchInput').addEventListener('input', debouncedSearch);
document.getElementById('pageSizeSelect').addEventListener('change', () => loadCategories(1));

// Add bulk delete button to the card header
function updateBulkActions() {
    const selectedCount = document.querySelectorAll('.category-checkbox:checked').length;
    let bulkActionsHtml = '';
    
    if (selectedCount > 0) {
        bulkActionsHtml = `
            <button type="button" class="btn btn-danger me-2" onclick="bulkDelete()">
                <i class="bx bx-trash me-1"></i> Delete Selected (${selectedCount})
            </button>
        `;
    }
    
    document.getElementById('bulkActions').innerHTML = bulkActionsHtml;
}

// Add this function for bulk delete
function bulkDelete() {
    const selectedIds = Array.from(document.querySelectorAll('.category-checkbox:checked'))
        .map(checkbox => checkbox.value);
    
    if (!selectedIds.length) return;
    
    Swal.fire({
        title: 'Delete Categories',
        text: `Are you sure you want to delete ${selectedIds.length} selected categories?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete them!'
    }).then((result) => {
        if (result.isConfirmed) {
            Promise.all(selectedIds.map(id => 
                fetch('/api/categories.php?action=delete', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ category_id: id })
                }).then(res => res.json())
            ))
            .then(results => {
                const success = results.filter(r => r.status === 'success').length;
                const failed = results.length - success;
                
                loadCategories(getCurrentPage());
                document.getElementById('selectAll').checked = false;
                updateBulkActions();
                
                Swal.fire({
                    icon: success ? 'success' : 'info',
                    title: 'Delete Complete',
                    text: `Successfully deleted ${success} categories${failed ? `, ${failed} failed` : ''}`,
                    timer: 2000,
                    showConfirmButton: false
                });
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

// Modify the toggleSelectAll function
function toggleSelectAll() {
    const selectAllCheckbox = document.getElementById('selectAll');
    const categoryCheckboxes = document.querySelectorAll('.category-checkbox');
    
    categoryCheckboxes.forEach(checkbox => {
        checkbox.checked = selectAllCheckbox.checked;
    });
    
    updateBulkActions();
}

// Add click event listener for individual checkboxes
document.addEventListener('change', function(e) {
    if (e.target.classList.contains('category-checkbox')) {
        updateBulkActions();
    }
});
</script>

<!-- Add this CSS to fix dropdown menu and button styles -->
<style>
.table-responsive {
    overflow-x: visible !important;
}
.dropdown-menu {
    z-index: 1021;
    min-width: 8rem;
}
.dropdown-item {
    padding: 0.5rem 1rem;
    cursor: pointer;
}
.dropdown-item i {
    font-size: 1.1rem;
}
.dropdown-item:active,
.dropdown-item:focus {
    background-color: #eee;
    color: inherit;
}
.dropdown-item.text-danger:hover {
    background-color: #fee;
}
.btn-icon {
    padding: 0.5rem;
    line-height: 1;
    border-radius: 0.375rem;
}
.table td {
    vertical-align: middle;
}
</style>