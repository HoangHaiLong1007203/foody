<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kiểm tra đăng nhập và quyền
if (!isset($_SESSION['admin_user_id']) || !isset($_SESSION['admin_role'])) {
    header('Location: /views/admin/pages/auth/login.php');
    exit();
}

if ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'staff') {
    header('Location: /views/admin/pages/auth/login.php?error=unauthorized');
    exit();
}

try {
    $pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';
} catch(Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

$pageTitle = isset($_GET['id']) ? "Chỉnh sửa sản phẩm" : "Thêm sản phẩm mới";
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/menu.php';
?>

<style>
.nav-tabs .nav-link {
    padding: 1rem 1.5rem;
    font-weight: 500;
}
.tab-content {
    padding: 1.5rem;
    background: #fff;
    border: 1px solid #dee2e6;
    border-top: 0;
}
.image-preview {
    width: 150px;
    height: 150px;
    object-fit: cover;
    border-radius: 4px;
    border: 1px solid #dee2e6;
}
.variant-table th {
    background: #f8f9fa;
}
.required:after {
    content: " *";
    color: #dc3545;
}
.ck-editor__editable {
    min-height: 200px !important;
}
.ck-editor__editable_inline {
    padding: 0 10px !important;
}
.ck.ck-editor {
    width: 100%;
    margin-bottom: 1rem;
}
.ck.ck-toolbar {
    z-index: 1 !important;
}
</style>

<!-- Thêm vào phần head -->
<script src="https://cdn.ckeditor.com/ckeditor5/40.1.0/classic/ckeditor.js"></script>

<!-- Layout page -->
<div class="layout-page">
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/navbar.php'; ?>

    <!-- Content wrapper -->
    <div class="content-wrapper">
        <!-- Content -->
        <div class="container-xxl flex-grow-1 container-p-y">
            <form id="productForm" enctype="multipart/form-data">
                <input type="hidden" name="product_id" value="<?php echo $_GET['id'] ?? ''; ?>">
                
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><?php echo $pageTitle; ?></h5>
                        <div>
                            <button type="button" class="btn btn-secondary me-2" onclick="history.back()">
                                <i class="bx bx-arrow-back me-1"></i> Quay lại
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="bx bx-save me-1"></i> Lưu sản phẩm
                            </button>
                        </div>
                    </div>

                    <div class="card-body">
                        <!-- Tabs navigation -->
                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" data-bs-toggle="tab" href="#basic-info">
                                    <i class="bx bx-info-circle me-1"></i> Thông tin cơ bản
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#pricing">
                                    <i class="bx bx-dollar-circle me-1"></i> Giá & Kho hàng
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#images">
                                    <i class="bx bx-images me-1"></i> Hình ảnh
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#variants">
                                    <i class="bx bx-list-plus me-1"></i> Biến thể
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#description">
                                    <i class="bx bx-text me-1"></i> Mô tả sản phẩm
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#shipping">
                                    <i class="bx bx-package me-1"></i> Vận chuyển
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-bs-toggle="tab" href="#seo">
                                    <i class="bx bx-search-alt me-1"></i> SEO
                                </a>
                            </li>
                        </ul>

                        <!-- Tabs content -->
                        <div class="tab-content">
                            <!-- Basic Info Tab -->
                            <div class="tab-pane fade show active" id="basic-info">
                                <div class="row g-3">
                                    <div class="col-md-8">
                                        <div class="card">
                                            <div class="card-body">
                                                <div class="mb-3">
                                                    <label class="form-label required">Tên sản phẩm</label>
                                                    <input type="text" class="form-control" name="name" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Slug</label>
                                                    <input type="text" class="form-control" name="slug">
                                                    <small class="text-muted">Để trống sẽ tự động tạo từ tên</small>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">SKU</label>
                                                    <input type="text" class="form-control" name="sku">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card mb-3">
                                            <div class="card-body">
                                                <div class="mb-3">
                                                    <label class="form-label required">Danh mục</label>
                                                    <select class="form-select" name="category_id" required>
                                                        <option value="">Chọn danh mục</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Thương hiệu</label>
                                                    <select class="form-select" name="brand_id">
                                                        <option value="">Chọn thương hiệu</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label required">Trạng thái</label>
                                                    <select class="form-select" name="status" required>
                                                        <option value="active">Đang bán</option>
                                                        <option value="inactive">Tạm ẩn</option>
                                                        <option value="out_of_stock">Hết hàng</option>
                                                    </select>
                                                </div>
                                                <div class="form-check mb-3">
                                                    <input type="checkbox" class="form-check-input" name="is_featured" id="is_featured">
                                                    <label class="form-check-label" for="is_featured">Sản phẩm nổi bật</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Pricing Tab -->
                            <div class="tab-pane fade" id="pricing">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="card mb-3">
                                            <div class="card-header">
                                                <h6 class="mb-0">Thông tin giá</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="mb-3">
                                                    <label class="form-label required">Giá bán</label>
                                                    <input type="number" class="form-control" name="price" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Giá gốc</label>
                                                    <input type="number" class="form-control" name="cost_price">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Giá khuyến mãi</label>
                                                    <input type="number" class="form-control" name="sale_price">
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label class="form-label">Bắt đầu khuyến mãi</label>
                                                            <input type="datetime-local" class="form-control" name="sale_start_date">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label class="form-label">Kết thúc khuyến mãi</label>
                                                            <input type="datetime-local" class="form-control" name="sale_end_date">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card mb-3">
                                            <div class="card-header">
                                                <h6 class="mb-0">Quản lý kho</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="mb-3">
                                                    <label class="form-label required">Số lượng tồn kho</label>
                                                    <input type="number" class="form-control" name="stock" required>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Images Tab -->
                            <div class="tab-pane fade" id="images">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label d-block">Hình ảnh sản phẩm</label>
                                            <input type="file" class="form-control mb-2" id="productImages" 
                                                   multiple accept="image/*" name="images[]">
                                            <small class="text-muted">Có thể chọn nhiều ảnh, ảnh đầu tiên sẽ là ảnh chính</small>
                                            <div id="imagePreviewContainer" class="d-flex flex-wrap gap-2 mt-2"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Variants Tab -->
                            <div class="tab-pane fade" id="variants">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <h6>Thuộc tính sản phẩm</h6>
                                                    <p class="text-muted">Thêm các thuộc tính để tạo biến thể sản phẩm (như Màu sắc, Kích thước...)</p>
                                                    
                                                    <div id="attributeContainer">
                                                        <!-- Attribute sets will be added here -->
                                                    </div>
                                                    
                                                    <button type="button" class="btn btn-outline-primary mt-2" onclick="addAttributeSet()">
                                                        <i class="bx bx-plus"></i> Thêm thuộc tính
                                                    </button>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <h6>Tạo biến thể</h6>
                                                    <div class="mb-3">
                                                        <button type="button" class="btn btn-primary mb-2" onclick="generateVariants()">
                                                            <i class="bx bx-refresh"></i> Tạo biến thể từ thuộc tính
                                                        </button>
                                                        <button type="button" class="btn btn-outline-secondary mb-2 ms-2" onclick="addManualVariant()">
                                                            <i class="bx bx-plus"></i> Thêm biến thể thủ công
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <hr>
                                        
                                        <h6>Danh sách biến thể</h6>
                                        <div class="table-responsive">
                                            <table class="table table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th width="30%">Tên biến thể</th>
                                                        <th>Thuộc tính</th>
                                                        <th>SKU</th>
                                                        <th>Giá bán</th>
                                                        <th>Giá KM</th>
                                                        <th>Tồn kho</th>
                                                        <th>Thao tác</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="variantTableBody"></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Description Tab -->
                            <div class="tab-pane fade" id="description">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="mb-4">
                                            <label class="form-label">Mô tả ngắn</label>
                                            <textarea class="form-control" name="short_description" rows="3"></textarea>
                                            <small class="text-muted">Hiển thị ở trang danh sách sản phẩm</small>
                                        </div>
                                        <div class="mb-4">
                                            <label class="form-label">Mô tả chi tiết</label>
                                            <textarea class="form-control" name="description" id="description-editor"></textarea>
                                        </div>
                                        <div class="mb-4">
                                            <label class="form-label">Thông số kỹ thuật</label>
                                            <textarea class="form-control" name="specifications" id="specifications-editor"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Shipping Tab -->
                            <div class="tab-pane fade" id="shipping">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">Khối lượng (gram)</label>
                                                    <input type="number" class="form-control" name="weight">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">Kích thước (cm)</label>
                                                    <div class="row">
                                                        <div class="col">
                                                            <input type="number" class="form-control" name="length" placeholder="Dài">
                                                        </div>
                                                        <div class="col">
                                                            <input type="number" class="form-control" name="width" placeholder="Rộng">
                                                        </div>
                                                        <div class="col">
                                                            <input type="number" class="form-control" name="height" placeholder="Cao">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- SEO Tab -->
                            <div class="tab-pane fade" id="seo">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label">Meta Title</label>
                                            <input type="text" class="form-control" name="meta_title">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Meta Description</label>
                                            <textarea class="form-control" name="meta_description" rows="3"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            
        </div>
        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/footer.php'; ?>
    </div>
    
</div>


<script>
    
// Thay thế đoạn script khởi tạo CKEditor cũ bằng đoạn mới này
let editors = {};

// Hàm hủy CKEditor khi chuyển tab
function destroyEditor(editorName) {
    if (editors[editorName]) {
        editors[editorName].destroy()
            .then(() => {
                editors[editorName] = null;
            })
            .catch(error => {
                console.error(`Error destroying ${editorName}:`, error);
            });
    }
}

// Hàm khởi tạo CKEditor
function initEditor(elementId, config = {}) {
    if (editors[elementId]) return;

    const defaultConfig = {
        toolbar: {
            items: [
                'undo', 'redo',
                '|', 'heading',
                '|', 'bold', 'italic',
                '|', 'bulletedList', 'numberedList',
                '|', 'insertTable',
                '|', 'sourceEditing'
            ]
        },
        language: 'vi',
        table: {
            contentToolbar: [
                'tableColumn',
                'tableRow',
                'mergeTableCells'
            ]
        }
    };

    const finalConfig = { ...defaultConfig, ...config };

    ClassicEditor
        .create(document.querySelector(`#${elementId}`), finalConfig)
        .then(editor => {
            editors[elementId] = editor;
        })
        .catch(error => {
            console.error(`Error initializing ${elementId}:`, error);
        });
}

// Xử lý sự kiện chuyển tab
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('a[data-bs-toggle="tab"]').forEach(tab => {
        tab.addEventListener('shown.bs.tab', function(e) {
            const targetId = e.target.getAttribute('href');
            
            // Khởi tạo editor khi vào tab mô tả
            if (targetId === '#description') {
                // Khởi tạo editor cho mô tả chi tiết
                initEditor('description-editor', {
                    toolbar: {
                        items: [
                            'undo', 'redo',
                            '|', 'heading',
                            '|', 'bold', 'italic',
                            '|', 'link', 'uploadImage',
                            '|', 'bulletedList', 'numberedList',
                            '|', 'insertTable',
                            '|', 'sourceEditing'
                        ]
                    }
                });
                
                // Khởi tạo editor cho thông số kỹ thuật
                initEditor('specifications-editor');
            }
        });
    });

    // Load dữ liệu sản phẩm
    loadProductData();
});

// Thêm style để fix chiều cao editor
const style = document.createElement('style');
style.textContent = `
    .ck-editor__editable {
        min-height: 300px !important;
    }
    .ck-editor__editable_inline {
        padding: 0 10px !important;
    }
    .ck.ck-editor {
        width: 100%;
    }
    .ck.ck-toolbar {
        z-index: 1 !important;
    }
`;
document.head.appendChild(style);

// Xử lý preview hình ảnh
document.getElementById('productImages').addEventListener('change', function(e) {
    const container = document.getElementById('imagePreviewContainer');
    container.innerHTML = '';
    
    Array.from(e.target.files).forEach(file => {
        const reader = new FileReader();
        reader.onload = function(e) {
            container.innerHTML += `
                <div class="position-relative">
                    <img src="${e.target.result}" class="image-preview">
                    <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0"
                            onclick="this.parentElement.remove()">
                        <i class="bx bx-x"></i>
                    </button>
                </div>
            `;
        }
        reader.readAsDataURL(file);
    });
});

// Khởi tạo mảng để lưu trữ các thuộc tính
let productAttributes = [];

// Hàm thêm một bộ thuộc tính mới
function addAttributeSet() {
    const attributeId = Date.now();
    const attributeSetHtml = `
        <div class="card mb-2 attribute-set" data-attribute-id="${attributeId}">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="form-group mb-0 flex-grow-1 me-2">
                        <input type="text" class="form-control attribute-name" 
                               placeholder="Tên thuộc tính (VD: Màu sắc, Kích thước)" 
                               required>
                    </div>
                    <button type="button" class="btn btn-danger btn-sm" 
                            onclick="removeAttributeSet(${attributeId})">
                        <i class="bx bx-trash"></i>
                    </button>
                </div>
                
                <div class="attribute-values-container">
                    <div class="d-flex mb-2">
                        <input type="text" class="form-control attribute-value me-2" 
                               placeholder="Giá trị thuộc tính (VD: Đỏ, XL)" required>
                        <button type="button" class="btn btn-outline-danger btn-sm" 
                                onclick="this.closest('.d-flex').remove()">
                            <i class="bx bx-x"></i>
                        </button>
                    </div>
                </div>
                
                <button type="button" class="btn btn-outline-secondary btn-sm" 
                        onclick="addAttributeValue(${attributeId})">
                    <i class="bx bx-plus"></i> Thêm giá trị
                </button>
            </div>
        </div>
    `;
    
    document.getElementById('attributeContainer').insertAdjacentHTML('beforeend', attributeSetHtml);
}

// Hàm xóa một bộ thuộc tính
function removeAttributeSet(attributeId) {
    const element = document.querySelector(`.attribute-set[data-attribute-id="${attributeId}"]`);
    if (element) {
        element.remove();
    }
}

// Hàm thêm giá trị thuộc tính
function addAttributeValue(attributeId) {
    const container = document.querySelector(`.attribute-set[data-attribute-id="${attributeId}"] .attribute-values-container`);
    if (container) {
        const valueHtml = `
            <div class="d-flex mb-2">
                <input type="text" class="form-control attribute-value me-2" 
                       placeholder="Giá trị thuộc tính (VD: Đỏ, XL)" required>
                <button type="button" class="btn btn-outline-danger btn-sm" 
                        onclick="this.closest('.d-flex').remove()">
                    <i class="bx bx-x"></i>
                </button>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', valueHtml);
    }
}

// Hàm thu thập thuộc tính từ UI
function collectAttributes() {
    const attributes = [];
    document.querySelectorAll('.attribute-set').forEach(attributeSet => {
        const nameInput = attributeSet.querySelector('.attribute-name');
        if (!nameInput || !nameInput.value.trim()) return;
        
        const name = nameInput.value.trim();
        const values = [];
        
        attributeSet.querySelectorAll('.attribute-value').forEach(valueInput => {
            if (valueInput.value.trim()) {
                values.push(valueInput.value.trim());
            }
        });
        
        if (values.length > 0) {
            attributes.push({
                name: name,
                values: values
            });
        }
    });
    
    return attributes;
}

// Hàm sinh ra các tổ hợp từ thuộc tính
function generateCombinations(arrays) {
    if (arrays.length === 0) return [[]];
    
    const result = [];
    const restCombinations = generateCombinations(arrays.slice(1));
    
    for (const item of arrays[0]) {
        for (const combination of restCombinations) {
            result.push([item, ...combination]);
        }
    }
    
    return result;
}

// Hàm tạo biến thể từ các thuộc tính
function generateVariants() {
    // Thu thập tất cả thuộc tính
    const attributes = collectAttributes();
    
    if (attributes.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Thiếu thuộc tính',
            text: 'Vui lòng thêm ít nhất một thuộc tính và giá trị để tạo biến thể.'
        });
        return;
    }
    
    // Lưu lại thuộc tính đã thu thập
    productAttributes = attributes;
    
    // Chuẩn bị dữ liệu để tạo tổ hợp
    const attributeValues = attributes.map(attr => attr.values);
    
    // Tạo tổ hợp
    const combinations = generateCombinations(attributeValues);
    
    // Xác nhận tạo biến thể
    Swal.fire({
        title: 'Tạo biến thể',
        text: `Bạn sắp tạo ${combinations.length} biến thể cho sản phẩm. Tiếp tục?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Tạo',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            // Tạo các biến thể
            const tbody = document.getElementById('variantTableBody');
            
            // Lấy các giá trị mặc định từ sản phẩm chính
            const basePrice = document.querySelector('[name="price"]').value || 0;
            const baseSalePrice = document.querySelector('[name="sale_price"]').value || '';
            const baseStock = document.querySelector('[name="stock"]').value || 0;
            const baseSku = document.querySelector('[name="sku"]').value || '';
            
            // Xóa các biến thể hiện tại nếu có
            tbody.innerHTML = '';
            
            // Thêm từng biến thể
            combinations.forEach(combination => {
                // Tạo tên biến thể
                const attributeNames = attributes.map((attr, index) => 
                    `${attr.name}: ${combination[index]}`).join(', ');
                
                // Tạo SKU phụ
                const skuSuffix = combination.join('-').replace(/\s+/g, '');
                const variantSku = baseSku ? `${baseSku}-${skuSuffix}` : '';
                
                // Tạo biến thể
                addVariantToTable({
                    name: document.querySelector('[name="name"]').value,
                    attributes: attributeNames,
                    attributesData: combination.map((value, index) => ({
                        name: attributes[index].name,
                        value: value
                    })),
                    sku: variantSku,
                    price: basePrice,
                    sale_price: baseSalePrice,
                    stock: baseStock
                });
            });
            
            Swal.fire({
                icon: 'success',
                title: 'Đã tạo biến thể',
                text: `Đã tạo ${combinations.length} biến thể cho sản phẩm.`
            });
        }
    });
}

// Hàm thêm biến thể thủ công
function addManualVariant() {
    addVariantToTable({
        name: document.querySelector('[name="name"]').value,
        attributes: '',
        attributesData: [],
        sku: '',
        price: document.querySelector('[name="price"]').value || 0,
        sale_price: document.querySelector('[name="sale_price"]').value || '',
        stock: document.querySelector('[name="stock"]').value || 0
    });
}

// Hàm thêm biến thể vào bảng
function addVariantToTable(variant) {
    const tbody = document.getElementById('variantTableBody');
    const variantId = Date.now();
    
    // Tạo JSON chuỗi từ attributesData
    const attributesJson = JSON.stringify(variant.attributesData);
    
    const row = document.createElement('tr');
    row.setAttribute('data-variant-id', variantId);
    row.innerHTML = `
        <td>
            <input type="text" class="form-control" name="variants[name][]" 
                   value="${variant.name || ''}" required>
            <input type="hidden" name="variants[attributes_json][]" value='${attributesJson}'>
        </td>
        <td>
            <input type="text" class="form-control" name="variants[attributes][]" 
                   value="${variant.attributes || ''}">
        </td>
        <td>
            <input type="text" class="form-control" name="variants[sku][]" 
                   value="${variant.sku || ''}">
        </td>
        <td>
            <input type="number" class="form-control" name="variants[price][]" 
                   value="${variant.price || 0}" required min="0">
        </td>
        <td>
            <input type="number" class="form-control" name="variants[sale_price][]" 
                   value="${variant.sale_price || ''}" min="0">
        </td>
        <td>
            <input type="number" class="form-control" name="variants[stock][]" 
                   value="${variant.stock || 0}" required min="0">
        </td>
        <td>
            <button type="button" class="btn btn-danger btn-sm" 
                    onclick="this.closest('tr').remove()">
                <i class="bx bx-trash"></i>
            </button>
        </td>
    `;
    
    tbody.appendChild(row);
}

// Sửa lại hàm addVariant() cũ bằng hàm mới
function addVariant() {
    addManualVariant();
}

// Cập nhật xử lý form để lấy biến thể dạng JSON
document.getElementById('productForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    try {
        const formData = new FormData(this);
        
        // Lấy dữ liệu từ CKEditor
        if (editors['description-editor']) {
            formData.set('description', editors['description-editor'].getData());
        }
        if (editors['specifications-editor']) {
            formData.set('specifications', editors['specifications-editor'].getData());
        }
        
        // Lưu các biến thể dưới dạng JSON
        const variants = [];
        const variantRows = document.querySelectorAll('#variantTableBody tr');
        
        variantRows.forEach(row => {
            const attributesJsonField = row.querySelector('[name="variants[attributes_json][]"]');
            let attributesData = [];
            
            if (attributesJsonField && attributesJsonField.value) {
                try {
                    attributesData = JSON.parse(attributesJsonField.value);
                } catch (e) {
                    console.error('Invalid JSON in attributes_json:', e);
                }
            }
            
            variants.push({
                name: row.querySelector('[name="variants[name][]"]').value,
                sku: row.querySelector('[name="variants[sku][]"]').value,
                price: row.querySelector('[name="variants[price][]"]').value,
                sale_price: row.querySelector('[name="variants[sale_price][]"]').value || null,
                stock: row.querySelector('[name="variants[stock][]"]').value,
                attributes: row.querySelector('[name="variants[attributes][]"]').value,
                attributes_data: attributesData
            });
        });
        
        // Thêm variants vào formData dưới dạng JSON string
        formData.set('variants_json', JSON.stringify(variants));
        
        const response = await fetch('/api/products.php?action=save', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();
        
        if (result.status === 'success') {
            Swal.fire({
                icon: 'success',
                title: 'Thành công',
                text: result.message,
                showConfirmButton: false,
                timer: 1500
            }).then(() => {
                window.location.href = '/views/admin/pages/products/';
            });
        } else {
            throw new Error(result.message);
        }
    } catch (error) {
        Swal.fire({
            icon: 'error',
            title: 'Lỗi',
            text: error.message
        });
    }
});

// Cập nhật cách tải biến thể khi sửa sản phẩm
async function loadProductVariants(variants) {
    if (!Array.isArray(variants) || variants.length === 0) return;
    
    const variantTableBody = document.getElementById('variantTableBody');
    variantTableBody.innerHTML = '';
    
    variants.forEach(variant => {
        let attributesData = [];
        
        // Nếu variant có thuộc tính dạng JSON, parse nó
        if (variant.attributes && typeof variant.attributes === 'string') {
            try {
                // Thử parse thuộc tính nếu là JSON string
                const parsedAttrs = JSON.parse(variant.attributes);
                if (typeof parsedAttrs === 'object') {
                    // Convert từ object sang array cho format mới
                    attributesData = Object.entries(parsedAttrs).map(([name, value]) => ({ 
                        name, 
                        value 
                    }));
                }
            } catch (e) {
                // Nếu không phải JSON, để nguyên giá trị string
                console.log('Attribute is not in JSON format:', e);
            }
        }
        
        // Tạo string để hiển thị thuộc tính
        let attributesDisplay = '';
        if (attributesData.length > 0) {
            attributesDisplay = attributesData.map(attr => `${attr.name}: ${attr.value}`).join(', ');
        } else if (variant.attributes) {
            attributesDisplay = variant.attributes;
        }
        
        addVariantToTable({
            name: variant.name || '',
            attributes: attributesDisplay,
            attributesData: attributesData,
            sku: variant.sku || '',
            price: variant.price || 0,
            sale_price: variant.sale_price || '',
            stock: variant.stock || 0
        });
    });
}

// Cập nhật hàm loadProductData để sử dụng hàm loadProductVariants mới
async function loadProductData() {
    const urlParams = new URLSearchParams(window.location.search);
    const productId = urlParams.get('id');
    
    if (!productId) return;
    
    try {
        ProductForm.showLoading();
        
        const response = await fetch(`/api/products.php?action=get&id=${productId}`);
        const contentType = response.headers.get('content-type');
        
        if (!response.ok) {
            if (contentType && contentType.includes('application/json')) {
                const errorData = await response.json();
                throw new Error(errorData.message || 'Không thể tải thông tin sản phẩm');
            } else {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
        }
        
        if (!contentType || !contentType.includes('application/json')) {
            throw new Error('Invalid response format');
        }
        
        const result = await response.json();
        
        if (result.status === 'success' && result.data) {
            const product = result.data;
            
            // Fill form data
            Object.keys(product).forEach(key => {
                if (typeof product[key] === 'undefined' || product[key] === null) return;
                
                const input = document.querySelector(`[name="${key}"]`);
                if (!input) return;
                
                if (input.type === 'checkbox') {
                    input.checked = Boolean(parseInt(product[key]));
                } else if (input.type === 'select-one') {
                    if (product[key]) input.value = product[key];
                } else {
                    input.value = product[key];
                }
            });

            // Load variants if exists
            if (Array.isArray(product.variants)) {
                loadProductVariants(product.variants);
            }
            
            // Load images if exists
            if (Array.isArray(product.images)) {
                const container = document.getElementById('imagePreviewContainer');
                if (container) {
                    container.innerHTML = product.images.map(image => `
                        <div class="position-relative">
                            <img src="${image.image_url}" class="image-preview" alt="Product image">
                            <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0"
                                    onclick="ProductForm.deleteImage(${image.image_id}, this)">
                                <i class="bx bx-x"></i>
                            </button>
                        </div>
                    `).join('');
                }
            }
        } else {
            throw new Error(result.message || 'Dữ liệu không hợp lệ');
        }
    } catch (error) {
        console.error('Error loading product:', error);
        Swal.fire({
            icon: 'error',
            title: 'Lỗi',
            text: error.message || 'Không thể tải thông tin sản phẩm'
        });
    } finally {
        ProductForm.hideLoading();
    }
}

// Thêm các hàm utility
const ProductForm = {
    // Hiển thị loading
    showLoading() {
        const backdrop = document.querySelector('.content-backdrop');
        if (backdrop) backdrop.classList.add('show');
    },

    // Ẩn loading
    hideLoading() {
        const backdrop = document.querySelector('.content-backdrop');
        if (backdrop) backdrop.classList.remove('show');
    },

    // Hiển thị thông báo
    showAlert(type, message) {
        Swal.fire({
            icon: type,
            title: type === 'success' ? 'Thành công' : 'Lỗi',
            text: message,
            showConfirmButton: false,
            timer: 1500
        });
    },

    // Khởi tạo form
    async init() {
        await this.loadFilters();
        await loadProductData();
        this.initEventListeners();
    },

    // Load danh mục và thương hiệu
    async loadFilters() {
        try {
            const response = await fetch('/api/products.php?action=get-filters');
            const data = await response.json();
            
            if (data.status === 'success') {
                // Load categories
                const categorySelect = document.querySelector('[name="category_id"]');
                const categories = data.data.categories.map(cat => 
                    `<option value="${cat.category_id}">${'- '.repeat(cat.level)}${cat.name}</option>`
                ).join('');
                if (categorySelect) categorySelect.innerHTML += categories;

                // Load brands
                const brandSelect = document.querySelector('[name="brand_id"]');
                const brands = data.data.brands.map(brand => 
                    `<option value="${brand.brand_id}">${brand.name}</option>`
                ).join('');
                if (brandSelect) brandSelect.innerHTML += brands;
            }
        } catch (error) {
            this.showAlert('error', 'Không thể tải danh mục và thương hiệu');
        }
    },

    // Xử lý xóa ảnh
    async deleteImage(imageId, element) {
        try {
            const result = await Swal.fire({
                title: 'Xác nhận xóa',
                text: 'Bạn có chắc chắn muốn xóa ảnh này?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Xóa',
                cancelButtonText: 'Hủy'
            });

            if (result.isConfirmed) {
                this.showLoading();
                const formData = new FormData();
                formData.append('image_id', imageId);

                const response = await fetch('/api/products.php?action=delete-image', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                if (data.status === 'success') {
                    element.closest('.position-relative').remove();
                    this.showAlert('success', 'Xóa ảnh thành công');
                } else {
                    throw new Error(data.message);
                }
            }
        } catch (error) {
            this.showAlert('error', error.message);
        } finally {
            this.hideLoading();
        }
    },

    // Submit form
    async submitForm(formElement) {
        try {
            this.showLoading();
            const formData = new FormData(formElement);
            
            // Lấy dữ liệu từ CKEditor
            if (editors['description-editor']) {
                formData.set('description', editors['description-editor'].getData());
            }
            if (editors['specifications-editor']) {
                formData.set('specifications', editors['specifications-editor'].getData());
            }

            // Xử lý variants trước khi gửi
            const variants = [];
            const variantRows = document.querySelectorAll('#variantTableBody tr');
            variantRows.forEach(row => {
                variants.push({
                    name: row.querySelector('[name="variants[name][]"]').value,
                    sku: row.querySelector('[name="variants[sku][]"]').value,
                    price: row.querySelector('[name="variants[price][]"]').value,
                    sale_price: row.querySelector('[name="variants[sale_price][]"]').value || null,
                    stock: row.querySelector('[name="variants[stock][]"]').value,
                    attributes: row.querySelector('[name="variants[attributes][]"]').value
                });
            });
            
            // Thêm variants vào formData dưới dạng JSON string
            formData.set('variants', JSON.stringify(variants));

            const response = await fetch('/api/products.php?action=save', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            if (result.status === 'success') {
                await Swal.fire({
                    icon: 'success',
                    title: 'Thành công',
                    text: result.message,
                    showConfirmButton: false,
                    timer: 1500
                });
                window.location.href = '/views/admin/pages/products/';
            } else {
                throw new Error(result.message || 'Có lỗi xảy ra khi lưu sản phẩm');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('error', error.message);
        } finally {
            this.hideLoading();
        }
    },

    // Khởi tạo các event listeners
    initEventListeners() {
        // Form submit
        const form = document.getElementById('productForm');
        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitForm(e.target);
            });
        }

        // Image preview
        const imageInput = document.getElementById('productImages');
        if (imageInput) {
            imageInput.addEventListener('change', this.handleImagePreview);
        }

        // Tab switching for CKEditor
        document.querySelectorAll('a[data-bs-toggle="tab"]').forEach(tab => {
            tab.addEventListener('shown.bs.tab', (e) => {
                const targetId = e.target.getAttribute('href');
                if (targetId === '#description') {
                    this.initEditors();
                }
            });
        });
    },

    // Xử lý preview ảnh
    handleImagePreview(e) {
        const container = document.getElementById('imagePreviewContainer');
        if (!container) return;
        
        container.innerHTML = '';
        Array.from(e.target.files).forEach(file => {
            const reader = new FileReader();
            reader.onload = (e) => {
                container.innerHTML += `
                    <div class="position-relative">
                        <img src="${e.target.result}" class="image-preview">
                        <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0"
                                onclick="this.parentElement.remove()">
                            <i class="bx bx-x"></i>
                        </button>
                    </div>
                `;
            };
            reader.readAsDataURL(file);
        });
    },

    // Khởi tạo CKEditor
    initEditors() {
        const editorConfig = {
            description: {
                toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', 'insertTable', 'sourceEditing']
            },
            specifications: {
                toolbar: ['heading', '|', 'bold', 'italic', 'bulletedList', 'numberedList', 'insertTable']
            }
        };

        ['description-editor', 'specifications-editor'].forEach(editorId => {
            if (!editors[editorId]) {
                this.initEditor(editorId, editorConfig[editorId.split('-')[0]]);
            }
        });
    }
};

// Khởi tạo khi trang đã load
document.addEventListener('DOMContentLoaded', () => {
    ProductForm.init();
});
</script>

