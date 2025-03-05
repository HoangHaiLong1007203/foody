<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Check authentication
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: /views/admin/auth/login.php');
    exit();
}

$pageTitle = "Products Management";
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/menu.php';
?>

<style>
    .product-image {
        width: 60px;
        height: 60px;
        object-fit: cover;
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
                            <h5 class="mb-0 me-3">Manage Products</h5>
                            <div id="bulkActions"></div>
                        </div>
                        <button type="button" class="btn btn-primary" onclick="resetForm()" data-bs-toggle="modal" data-bs-target="#productModal">
                            <i class="bx bx-plus me-1"></i> Add Product
                        </button>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input type="text" class="form-control" id="searchInput" placeholder="Search products...">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="categoryFilter">
                                <option value="">All Categories</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="brandFilter">
                                <option value="">All Brands</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="statusFilter">
                                <option value="">All Status</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="out_of_stock">Out of Stock</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="pageSizeSelect">
                                <option value="10">10 per page</option>
                                <option value="25">25 per page</option>
                                <option value="50">50 per page</option>
                                <option value="100">100 per page</option>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <button class="btn btn-outline-primary w-100" onclick="loadProducts(1)">
                                Filter
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="selectAll">
                                        </div>
                                    </th>
                                    <th width="40%">Product Details</th>
                                    <th width="15%">Category</th>
                                    <th width="10%">Stock</th>
                                    <th width="15%">Price</th>
                                    <th width="15%">Actions</th>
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
                            <div class="dataTables_paginate paging_simple_numbers" id="pagination-controls">
                                <ul class="pagination justify-content-end"></ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Product Modal -->
            <div class="modal fade" id="productModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <form id="productForm" class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Product Details</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="product_id">
                            
                            <!-- Basic Info -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Product Name</label>
                                    <input type="text" class="form-control" id="name" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">SKU</label>
                                    <input type="text" class="form-control" id="sku">
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Category</label>
                                    <select class="form-select" id="category_id" required>
                                        <option value="">Select Category</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Brand</label>
                                    <select class="form-select" id="brand_id">
                                        <option value="">Select Brand</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Pricing -->
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Regular Price</label>
                                    <input type="number" class="form-control" id="price" step="0.01" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Sale Price</label>
                                    <input type="number" class="form-control" id="sale_price" step="0.01">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Cost Price</label>
                                    <input type="number" class="form-control" id="cost_price" step="0.01">
                                </div>
                            </div>

                            <!-- Stock -->
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Stock Quantity</label>
                                    <input type="number" class="form-control" id="stock" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Status</label>
                                    <select class="form-select" id="status">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                        <option value="out_of_stock">Out of Stock</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Featured</label>
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" id="is_featured">
                                        <label class="form-check-label">Mark as Featured</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Description -->
                            <div class="mb-3">
                                <label class="form-label">Short Description</label>
                                <textarea class="form-control" id="short_description" rows="2"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Full Description</label>
                                <textarea class="form-control" id="description" rows="3"></textarea>
                            </div>

                            <!-- Images -->
                            <div class="mb-3">
                                <label class="form-label">Product Images</label>
                                <div class="input-group">
                                    <input type="file" class="form-control" id="image_upload" accept="image/*" multiple>
                                    <button class="btn btn-outline-primary" type="button" onclick="uploadImages()">
                                        <i class="bx bx-upload"></i> Upload
                                    </button>
                                </div>
                                <div id="image_preview" class="row mt-2"></div>
                            </div>

                            <!-- Variants -->
                            <div class="mb-3">
                                <label class="form-label d-flex justify-content-between">
                                    <span>Product Variants</span>
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addVariantRow()">
                                        <i class="bx bx-plus"></i> Add Variant
                                    </button>
                                </label>
                                <div id="variants_container"></div>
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

// Load filters (categories and brands)
function loadFilters() {
    fetch('/api/products.php?action=get-filters')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                // Load categories
                const categorySelect = document.getElementById('categoryFilter');
                const modalCategorySelect = document.getElementById('category_id');
                const categoryOptions = data.data.categories.map(category => 
                    `<option value="${category.category_id}">
                        ${'- '.repeat(category.level)}${category.name}
                    </option>`
                ).join('');
                
                categorySelect.innerHTML = '<option value="">All Categories</option>' + categoryOptions;
                modalCategorySelect.innerHTML = '<option value="">Select Category</option>' + categoryOptions;

                // Load brands
                const brandSelect = document.getElementById('brandFilter');
                const modalBrandSelect = document.getElementById('brand_id');
                const brandOptions = data.data.brands.map(brand => 
                    `<option value="${brand.brand_id}">${brand.name}</option>`
                ).join('');
                
                brandSelect.innerHTML = '<option value="">All Brands</option>' + brandOptions;
                modalBrandSelect.innerHTML = '<option value="">Select Brand</option>' + brandOptions;
            }
        });
}

// Load products
function loadProducts(page = 1) {
    const search = document.getElementById('searchInput').value;
    const category = document.getElementById('categoryFilter').value;
    const brand = document.getElementById('brandFilter').value;
    const status = document.getElementById('statusFilter').value;
    const limit = document.getElementById('pageSizeSelect').value;
    
    const queryParams = new URLSearchParams({
        page,
        limit,
        search,
        category,
        brand,
        status
    });
    
    fetch(`/api/products.php?action=list&${queryParams}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const tbody = document.getElementById('productsTable');
                tbody.innerHTML = data.data.map(product => `
                    <tr>
                        <td>
                            <div class="form-check">
                                <input class="form-check-input product-checkbox" type="checkbox" value="${product.product_id}">
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                    ${product.images.length ? 
                                        `<img src="${product.images[0]}" class="product-image rounded">` : 
                                        `<div class="rounded bg-light text-center" style="width: 60px; height: 60px; line-height: 60px;">
                                            <i class="bx bx-camera text-secondary"></i>
                                        </div>`
                                    }
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-0">${product.name}</h6>
                                    <small class="text-muted">SKU: ${product.sku || 'N/A'}</small>
                                    ${product.variant_count > 0 ? 
                                        `<div class="mt-1">
                                            <span class="badge bg-info">${product.variant_count} variants</span>
                                        </div>` : ''
                                    }
                                    <div class="mt-1">
                                        <span class="badge bg-${getStatusBadgeColor(product.status)}">
                                            ${product.status}
                                        </span>
                                        ${product.is_featured ? 
                                            '<span class="badge bg-warning ms-1">Featured</span>' : ''
                                        }
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-column">
                                <span>${product.category_name || 'Uncategorized'}</span>
                                <small class="text-muted">${product.brand_name || 'No Brand'}</small>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-column">
                                <span class="fw-semibold">${product.stock}</span>
                                <small class="text-muted">in stock</small>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-column">
                                <span class="fw-semibold">$${parseFloat(product.price).toLocaleString()}</span>
                                ${product.sale_price ? 
                                    `<small class="text-danger">Sale: $${parseFloat(product.sale_price).toLocaleString()}</small>` : ''
                                }
                            </div>
                        </td>
                        <td>
                            <div class="d-flex">
                                <button type="button" class="btn btn-icon btn-sm btn-primary me-2" onclick='editProduct(${JSON.stringify(product)})'>
                                    <i class="bx bx-edit"></i>
                                </button>
                                <button type="button" class="btn btn-icon btn-sm btn-danger" onclick="deleteProduct(${product.product_id})">
                                    <i class="bx bx-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `).join('');

                updatePagination(data.pagination);
            }
        });
}

// Reset form
function resetForm() {
    document.getElementById('productForm').reset();
    document.getElementById('product_id').value = '';
    document.getElementById('image_preview').innerHTML = '';
    document.getElementById('variants_container').innerHTML = '';
}

// Edit product
function editProduct(product) {
    document.getElementById('product_id').value = product.product_id;
    document.getElementById('name').value = product.name;
    document.getElementById('sku').value = product.sku || '';
    document.getElementById('category_id').value = product.category_id || '';
    document.getElementById('brand_id').value = product.brand_id || '';
    document.getElementById('price').value = product.price;
    document.getElementById('sale_price').value = product.sale_price || '';
    document.getElementById('cost_price').value = product.cost_price || '';
    document.getElementById('stock').value = product.stock;
    document.getElementById('status').value = product.status;
    document.getElementById('is_featured').checked = product.is_featured;
    document.getElementById('short_description').value = product.short_description || '';
    document.getElementById('description').value = product.description || '';
    
    // Load images
    const imagePreview = document.getElementById('image_preview');
    imagePreview.innerHTML = product.images.map((url, index) => `
        <div class="col-md-3 mb-2">
            <div class="position-relative">
                <img src="${url}" class="img-thumbnail image-preview">
                <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0" 
                        onclick="removeImage(${index})">
                    <i class="bx bx-x"></i>
                </button>
            </div>
        </div>
    `).join('');

    // Load variants
    const variantsContainer = document.getElementById('variants_container');
    variantsContainer.innerHTML = '';
    if (product.variants) {
        product.variants.forEach(variant => addVariantRow(variant));
    }
    
    new bootstrap.Modal(document.getElementById('productModal')).show();
}

// Add variant row
function addVariantRow(data = null) {
    const container = document.getElementById('variants_container');
    const rowId = Date.now();
    
    container.insertAdjacentHTML('beforeend', `
        <div class="row mb-2 variant-row p-2" id="variant-${rowId}">
            <div class="col-md-3">
                <input type="text" class="form-control" placeholder="Variant Name" 
                       value="${data ? data.name : ''}" name="variant_name">
            </div>
            <div class="col-md-2">
                <input type="text" class="form-control" placeholder="SKU" 
                       value="${data ? data.sku : ''}" name="variant_sku">
            </div>
            <div class="col-md-2">
                <input type="number" class="form-control" placeholder="Price Adj." 
                       value="${data ? data.price_adjustment : '0'}" name="variant_price">
            </div>
            <div class="col-md-2">
                <input type="number" class="form-control" placeholder="Stock" 
                       value="${data ? data.stock : '0'}" name="variant_stock">
            </div>
            <div class="col-md-3">
                <button type="button" class="btn btn-sm btn-danger" onclick="removeVariant(${rowId})">
                    <i class="bx bx-trash"></i>
                </button>
            </div>
        </div>
    `);
}

// Remove variant
function removeVariant(rowId) {
    document.getElementById(`variant-${rowId}`).remove();
}

// Handle image upload
function uploadImages() {
    const files = document.getElementById('image_upload').files;
    if (!files.length) return;

    const formData = new FormData();
    Array.from(files).forEach(file => {
        formData.append('files[]', file);
    });

    fetch('/api/upload.php?type=products', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.status === 'success') {
            const imagePreview = document.getElementById('image_preview');
            result.urls.forEach(url => {
                const index = imagePreview.children.length;
                imagePreview.insertAdjacentHTML('beforeend', `
                    <div class="col-md-3 mb-2">
                        <div class="position-relative">
                            <img src="${url}" class="img-thumbnail image-preview">
                            <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0" 
                                    onclick="removeImage(${index})">
                                <i class="bx bx-x"></i>
                            </button>
                        </div>
                    </div>
                `);
            });
        }
    });
}

// Remove image
function removeImage(index) {
    const imagePreview = document.getElementById('image_preview');
    imagePreview.children[index].remove();
}

// Delete product
function deleteProduct(id) {
    Swal.fire({
        title: 'Delete Product',
        text: 'Are you sure you want to delete this product?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('/api/products.php?action=delete', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ product_id: id })
            })
            .then(response => response.json())
            .then(result => {
                if (result.status === 'success') {
                    loadProducts(getCurrentPage());
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted!',
                        text: result.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            });
        }
    });
}

// Handle form submission
document.getElementById('productForm').onsubmit = function(e) {
    e.preventDefault();
    
    const productId = document.getElementById('product_id').value;
    const formData = {
        name: document.getElementById('name').value,
        sku: document.getElementById('sku').value,
        category_id: document.getElementById('category_id').value,
        brand_id: document.getElementById('brand_id').value,
        price: document.getElementById('price').value,
        sale_price: document.getElementById('sale_price').value,
        cost_price: document.getElementById('cost_price').value,
        stock: document.getElementById('stock').value,
        status: document.getElementById('status').value,
        is_featured: document.getElementById('is_featured').checked,
        short_description: document.getElementById('short_description').value,
        description: document.getElementById('description').value,
        images: Array.from(document.getElementById('image_preview').children).map(
            div => div.querySelector('img').src
        ),
        variants: Array.from(document.getElementById('variants_container').children).map(row => ({
            name: row.querySelector('[name="variant_name"]').value,
            sku: row.querySelector('[name="variant_sku"]').value,
            price_adjustment: row.querySelector('[name="variant_price"]').value,
            stock: row.querySelector('[name="variant_stock"]').value
        }))
    };

    if (productId) {
        formData.product_id = productId;
    }

    fetch('/api/products.php?action=' + (productId ? 'update' : 'create'), {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(result => {
        if (result.status === 'success') {
            bootstrap.Modal.getInstance(document.getElementById('productModal')).hide();
            loadProducts(getCurrentPage());
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: result.message,
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
};

// Helper functions
function getStatusBadgeColor(status) {
    switch(status) {
        case 'active': return 'success';
        case 'inactive': return 'secondary';
        case 'out_of_stock': return 'danger';
        default: return 'secondary';
    }
}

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

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    loadFilters();
    loadProducts(1);

    // Add event listeners
    document.getElementById('searchInput').addEventListener('input', 
        debounce(() => loadProducts(1), 500)
    );
});
</script>