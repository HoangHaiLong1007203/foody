<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: /views/admin/auth/login.php');
    exit();
}

$pageTitle = "Quản Lý Danh Mục Bài Viết";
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
    .inactive { background-color: #ff8389; color: #6b0007; }
    
    .thumbnail-preview {
        width: 80px;
        height: 50px;
        object-fit: cover;
        border-radius: 4px;
    }
    
    .thumbnail-upload-wrapper {
        position: relative;
        width: 100%;
        aspect-ratio: 16/9;
        background-color: #f5f5f5;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px dashed #ddd;
        border-radius: 4px;
        overflow: hidden;
        cursor: pointer;
        margin-bottom: 15px;
    }
    
    .thumbnail-upload-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        position: absolute;
        top: 0;
        left: 0;
    }
    
    .thumbnail-upload-wrapper .upload-placeholder {
        text-align: center;
        color: #777;
        z-index: 1;
    }
    
    .thumbnail-upload-wrapper .upload-placeholder i {
        font-size: 3rem;
        margin-bottom: 10px;
        display: block;
    }
    
    .thumbnail-upload-wrapper:hover {
        background-color: #eee;
    }
    
    .dropdown-menu {
        z-index: 1999 !important;
        position: fixed !important;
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
    
    .categories-tree {
        list-style: none;
        padding-left: 0;
    }
    
    .categories-tree ul {
        list-style: none;
        padding-left: 2rem;
    }
    
    .categories-tree li {
        margin-bottom: 0.5rem;
    }
    
    .category-item {
        display: flex;
        align-items: center;
        padding: 0.5rem;
        border-radius: 4px;
        transition: background-color 0.2s;
    }
    
    .category-item:hover {
        background-color: #f5f5f5;
    }
    
    .category-name {
        flex-grow: 1;
        font-weight: 500;
    }
    
    .category-count {
        background-color: #e7f2ff;
        color: #0057b7;
        padding: 2px 6px;
        border-radius: 10px;
        font-size: 0.7rem;
        margin-right: 1rem;
    }
    
    .category-level-1 { margin-left: 0; }
    .category-level-2 { margin-left: 2rem; }
    .category-level-3 { margin-left: 4rem; }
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
                    <h5 class="mb-0">Quản Lý Danh Mục Bài Viết</h5>
                    <div>
                        <a href="/views/admin/pages/posts/index.php" class="btn btn-outline-secondary me-2">
                            <i class="bx bx-arrow-back me-1"></i> Quay lại bài viết
                        </a>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal" onclick="resetCategoryForm()">
                            <i class="bx bx-plus me-1"></i> Thêm danh mục
                        </button>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="input-group mb-4">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input type="text" class="form-control" id="searchInput" placeholder="Tìm kiếm danh mục...">
                                <button class="btn btn-outline-primary" type="button" onclick="filterCategories()">Tìm kiếm</button>
                            </div>
                            
                            <div class="categories-container">
                                <ul class="categories-tree" id="categoriesTree">
                                    <!-- Dữ liệu danh mục sẽ được load bằng JavaScript -->
                                    <li class="text-center py-5">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Đang tải...</span>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card mb-4">
                                <div class="card-header d-flex justify-content-between">
                                    <h6 class="mb-0">Thống kê danh mục</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6 mb-4">
                                            <div class="card shadow-none bg-primary bg-opacity-10">
                                                <div class="card-body">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <div class="avatar avatar-sm me-2 bg-primary bg-opacity-25">
                                                            <i class="bx bx-category text-primary"></i>
                                                        </div>
                                                        <span>Tổng danh mục</span>
                                                    </div>
                                                    <h3 class="mb-0" id="totalCategories">0</h3>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-6 mb-4">
                                            <div class="card shadow-none bg-success bg-opacity-10">
                                                <div class="card-body">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <div class="avatar avatar-sm me-2 bg-success bg-opacity-25">
                                                            <i class="bx bx-news text-success"></i>
                                                        </div>
                                                        <span>Tổng bài viết</span>
                                                    </div>
                                                    <h3 class="mb-0" id="totalPosts">0</h3>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <h6 class="mb-3">Danh mục nổi bật</h6>
                                    <div id="topCategories">
                                        <div class="text-center py-4">
                                            <div class="spinner-border spinner-border-sm text-primary" role="status">
                                                <span class="visually-hidden">Đang tải...</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Category Modal -->
            <div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="categoryModalTitle">Thêm Danh Mục</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form id="categoryForm">
                                <input type="hidden" id="category_id" name="category_id" value="">
                                
                                <div class="mb-3">
                                    <label class="form-label" for="name">Tên danh mục <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label" for="slug">Slug</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="slug" name="slug" placeholder="Để trống sẽ tự động tạo từ tên">
                                        <button class="btn btn-outline-primary" type="button" onclick="generateCategorySlug()">
                                            <i class="bx bx-refresh"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">URL thân thiện của danh mục, ví dụ: "ten-danh-muc"</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label" for="parent_id">Danh mục cha</label>
                                    <select class="form-select" id="parent_id" name="parent_id">
                                        <option value="">Không có (Danh mục gốc)</option>
                                        <!-- Danh sách danh mục cha sẽ được load bằng JavaScript -->
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label" for="description">Mô tả</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label" for="image">Hình ảnh</label>
                                    <div class="thumbnail-upload-wrapper" onclick="document.getElementById('image').click()">
                                        <div class="upload-placeholder" id="category-image-placeholder">
                                            <i class="bx bx-image-add"></i>
                                            <div>Nhấp để tải lên hình ảnh</div>
                                        </div>
                                        <img src="" id="category-image-preview" style="display: none;">
                                        <input type="file" id="image" name="image" style="display: none;" accept="image/*" onchange="previewCategoryImage(this)">
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="meta_title">Meta Title</label>
                                        <input type="text" class="form-control" id="meta_title" name="meta_title">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="position">Vị trí</label>
                                        <input type="number" class="form-control" id="position" name="position" min="0" value="0">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label" for="meta_description">Meta Description</label>
                                    <textarea class="form-control" id="meta_description" name="meta_description" rows="2"></textarea>
                                </div>
                                
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured">
                                    <label class="form-check-label" for="is_featured">Đánh dấu là danh mục nổi bật</label>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label" for="status">Trạng thái</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="active">Hoạt động</option>
                                        <option value="inactive">Không hoạt động</option>
                                    </select>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                            <button type="button" class="btn btn-primary" onclick="saveCategory()">Lưu</button>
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
const categoryModal = new bootstrap.Modal(document.getElementById('categoryModal'));
let categories = []; // Lưu danh sách tất cả danh mục

// Tải danh sách danh mục
function loadCategories() {
    fetch('/api/posts.php?action=categories')
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.status === 'success') {
                categories = data.data;
                
                // Tính toán level cho mỗi danh mục
                const categoryMap = {};
                categories.forEach(cat => {
                    cat.level = 0; // Mặc định level = 0
                    categoryMap[cat.category_id] = cat;
                });
                
                // Cập nhật level dựa trên parent_id
                categories.forEach(cat => {
                    if (cat.parent_id && categoryMap[cat.parent_id]) {
                        cat.level = categoryMap[cat.parent_id].level + 1;
                    }
                });
                
                // Cập nhật danh sách danh mục
                renderCategoriesTree();
                
                // Cập nhật danh sách danh mục cha trong form
                updateParentCategoriesSelect();
                
                // Cập nhật thống kê
                if (data.statistics) {
                    updateCategoryStatistics(data.statistics);
                }
            } else {
                throw new Error(data.message || 'Đã xảy ra lỗi không xác định');
            }
        })
        .catch(error => {
            console.error("Lỗi khi tải danh mục:", error);
            document.getElementById('categoriesTree').innerHTML = 
                `<li class="text-center py-3 text-danger">
                    Lỗi tải danh mục: ${error.message}. Vui lòng thử lại.
                </li>`;
        });
}

// Hiển thị danh mục dạng cây
function renderCategoriesTree() {
    const rootCategories = categories.filter(cat => !cat.parent_id);
    let html = '';
    
    if (rootCategories.length === 0) {
        html = '<li class="text-center py-3">Chưa có danh mục nào, hãy tạo danh mục mới</li>';
    } else {
        rootCategories.forEach(category => {
            html += renderCategoryItem(category);
        });
    }
    
    document.getElementById('categoriesTree').innerHTML = html;
}

// Hiển thị một mục danh mục
function renderCategoryItem(category) {
    const childCategories = categories.filter(cat => cat.parent_id === category.category_id);
    
    let html = `
        <li>
            <div class="category-item">
                <div class="category-name">${category.name}</div>
                <span class="category-count">${category.post_count || 0}</span>
                <div class="d-flex action-buttons">
                    <button type="button" class="btn btn-icon btn-sm btn-primary me-2" 
                            onclick="editCategory(${category.category_id})" title="Chỉnh sửa">
                        <i class="bx bx-edit"></i>
                    </button>
                    <div class="dropdown">
                        <button type="button" class="btn btn-icon btn-sm btn-secondary dropdown-toggle hide-arrow" 
                                data-bs-toggle="dropdown" title="Thao tác khác">
                            <i class="bx bx-dots-vertical-rounded"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">
                            <a class="dropdown-item" href="javascript:void(0);" 
                               onclick="toggleCategoryStatus(${category.category_id}, '${category.status === 'active' ? 'inactive' : 'active'}')">
                                <i class="bx ${category.status === 'active' ? 'bx-hide' : 'bx-show'} me-1"></i> 
                                ${category.status === 'active' ? 'Ẩn danh mục' : 'Hiện danh mục'}
                            </a>
                            <a class="dropdown-item" href="/blog/category/${category.slug}" target="_blank">
                                <i class="bx bx-link-external me-1"></i> Xem trên website
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item text-danger" href="javascript:void(0);" 
                               onclick="deleteCategory(${category.category_id})">
                                <i class="bx bx-trash me-1"></i> Xóa
                            </a>
                        </div>
                    </div>
                </div>
            </div>
    `;
    
    if (childCategories.length > 0) {
        html += '<ul>';
        childCategories.forEach(childCategory => {
            html += renderCategoryItem(childCategory);
        });
        html += '</ul>';
    }
    
    html += '</li>';
    return html;
}

// Cập nhật select danh mục cha
function updateParentCategoriesSelect() {
    const selectElement = document.getElementById('parent_id');
    const currentCategoryId = document.getElementById('category_id').value;
    
    // Xóa tất cả option trừ option đầu tiên
    while (selectElement.options.length > 1) {
        selectElement.remove(1);
    }
    
    // Thêm danh mục vào select
    categories.forEach(category => {
        // Không hiển thị danh mục hiện tại trong danh sách cha
        if (category.category_id != currentCategoryId) {
            const option = document.createElement('option');
            option.value = category.category_id;
            option.textContent = category.name;
            
            // Nếu là danh mục con, thêm khoảng trắng phía trước để phân biệt
            if (category.level > 0) {
                option.textContent = '⟹ '.repeat(category.level) + category.name;
            }
            
            selectElement.appendChild(option);
        }
    });
}

// Cập nhật thống kê danh mục
function updateCategoryStatistics(statistics) {
    document.getElementById('totalCategories').textContent = statistics.total_categories || 0;
    document.getElementById('totalPosts').textContent = statistics.total_posts || 0;
    
    // Cập nhật danh sách danh mục nổi bật
    let topCategoriesHtml = '';
    if (statistics.top_categories && statistics.top_categories.length > 0) {
        statistics.top_categories.forEach(category => {
            topCategoriesHtml += `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <i class="bx bx-category-alt text-primary me-1"></i>
                        ${category.name}
                    </div>
                    <div>
                        <span class="badge bg-label-primary">${category.post_count} bài viết</span>
                    </div>
                </div>
            `;
        });
    } else {
        topCategoriesHtml = '<p class="text-muted text-center">Không có dữ liệu</p>';
    }
    
    document.getElementById('topCategories').innerHTML = topCategoriesHtml;
}

// Xem trước ảnh danh mục
function previewCategoryImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const preview = document.getElementById('category-image-preview');
            const placeholder = document.getElementById('category-image-placeholder');
            
            preview.src = e.target.result;
            preview.style.display = 'block';
            placeholder.style.display = 'none';
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Reset form danh mục
function resetCategoryForm() {
    document.getElementById('categoryModalTitle').textContent = 'Thêm Danh Mục';
    document.getElementById('categoryForm').reset();
    document.getElementById('category_id').value = '';
    
    // Reset ảnh
    document.getElementById('category-image-preview').style.display = 'none';
    document.getElementById('category-image-placeholder').style.display = 'block';
    
    // Cập nhật danh sách danh mục cha
    updateParentCategoriesSelect();
}

// Tạo slug từ tên danh mục
function generateCategorySlug() {
    const name = document.getElementById('name').value;
    
    if (!name) {
        Swal.fire({
            icon: 'warning',
            title: 'Cần có tên danh mục',
            text: 'Vui lòng nhập tên danh mục trước khi tạo slug',
            timer: 2000,
            showConfirmButton: false
        });
        return;
    }
    
    // Chuyển đổi tiếng Việt sang không dấu và tạo slug
    let slug = name
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/đ/g, "d")
        .replace(/Đ/g, "D")
        .replace(/[^a-z0-9\s]/g, "")
        .replace(/\s+/g, "-");
    
    document.getElementById('slug').value = slug;
}

// Lưu danh mục
function saveCategory() {
    const form = document.getElementById('categoryForm');
    
    // Kiểm tra hợp lệ
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    // Tạo FormData object để xử lý cả dữ liệu và file
    const formData = new FormData(form);
    
    // Nếu không có slug, tự động tạo từ tên
    if (!formData.get('slug').trim()) {
        generateCategorySlug();
        formData.set('slug', document.getElementById('slug').value);
    }
    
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
    fetch('/api/posts.php?action=save-category', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            // Đóng modal
            categoryModal.hide();
            
            // Hiển thị thông báo thành công
            Swal.fire({
                icon: 'success',
                title: 'Thành công',
                text: data.message,
                timer: 1500,
                showConfirmButton: false
            });
            
            // Tải lại danh sách
            loadCategories();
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

// Chỉnh sửa danh mục
function editCategory(categoryId) {
    const category = categories.find(cat => cat.category_id == categoryId);
    
    if (!category) {
        Swal.fire({
            icon: 'error',
            title: 'Lỗi',
            text: 'Không tìm thấy thông tin danh mục'
        });
        return;
    }
    
    document.getElementById('categoryModalTitle').textContent = 'Chỉnh Sửa Danh Mục';
    document.getElementById('category_id').value = category.category_id;
    document.getElementById('name').value = category.name;
    document.getElementById('slug').value = category.slug;
    document.getElementById('parent_id').value = category.parent_id || '';
    document.getElementById('description').value = category.description || '';
    document.getElementById('meta_title').value = category.meta_title || '';
    document.getElementById('meta_description').value = category.meta_description || '';
    document.getElementById('position').value = category.position || 0;
    document.getElementById('status').value = category.status;
    document.getElementById('is_featured').checked = category.is_featured == 1;
    
    // Hiển thị ảnh nếu có
    if (category.image_url) {
        const preview = document.getElementById('category-image-preview');
        const placeholder = document.getElementById('category-image-placeholder');
        
        preview.src = category.image_url;
        preview.style.display = 'block';
        placeholder.style.display = 'none';
    } else {
        document.getElementById('category-image-preview').style.display = 'none';
        document.getElementById('category-image-placeholder').style.display = 'block';
    }
    
    // Cập nhật danh sách danh mục cha
    updateParentCategoriesSelect();
    
    // Hiển thị modal
    categoryModal.show();
}

// Thay đổi trạng thái danh mục
function toggleCategoryStatus(categoryId, newStatus) {
    Swal.fire({
        title: `${newStatus === 'active' ? 'Hiện' : 'Ẩn'} danh mục`,
        text: `Bạn có chắc chắn muốn ${newStatus === 'active' ? 'hiện' : 'ẩn'} danh mục này không?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Xác nhận',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('/api/posts.php?action=update-category-status', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ 
                    category_id: categoryId, 
                    status: newStatus 
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    // Hiển thị thông báo thành công
                    Swal.fire({
                        icon: 'success',
                        title: 'Thành công',
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    
                    // Tải lại danh sách
                    loadCategories();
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

// Xóa danh mục
function deleteCategory(categoryId) {
    // Kiểm tra xem danh mục có danh mục con không
    const hasChildren = categories.some(cat => cat.parent_id == categoryId);
    
    let warningText = 'Bạn có chắc chắn muốn xóa danh mục này không? Hành động này không thể hoàn tác!';
    if (hasChildren) {
        warningText = 'Danh mục này có chứa danh mục con. Nếu xóa, tất cả danh mục con sẽ được chuyển lên cấp trên. Bạn có chắc chắn muốn xóa?';
    }
    
    Swal.fire({
        title: 'Xóa danh mục',
        text: warningText,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Xóa',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('/api/posts.php?action=delete-category', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ category_id: categoryId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    // Hiển thị thông báo thành công
                    Swal.fire({
                        icon: 'success',
                        title: 'Đã xóa',
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    
                    // Tải lại danh sách
                    loadCategories();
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

// Lọc danh mục
function filterCategories() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    
    if (!searchTerm) {
        // Nếu không có từ khóa tìm kiếm, hiển thị tất cả
        renderCategoriesTree();
        return;
    }
    
    // Lọc danh mục theo từ khóa
    const filteredCategories = categories.filter(category => 
        category.name.toLowerCase().includes(searchTerm) || 
        (category.description && category.description.toLowerCase().includes(searchTerm))
    );
    
    if (filteredCategories.length === 0) {
        document.getElementById('categoriesTree').innerHTML = 
            '<li class="text-center py-3">Không tìm thấy danh mục nào phù hợp</li>';
        return;
    }
    
    // Hiển thị danh mục đã lọc
    let html = '';
    filteredCategories.forEach(category => {
        html += `
            <li>
                <div class="category-item">
                    <div class="category-name">${category.name}</div>
                    <span class="category-count">${category.post_count || 0}</span>
                    <div class="d-flex action-buttons">
                        <button type="button" class="btn btn-icon btn-sm btn-primary me-2" 
                                onclick="editCategory(${category.category_id})" title="Chỉnh sửa">
                            <i class="bx bx-edit"></i>
                        </button>
                        <div class="dropdown">
                            <button type="button" class="btn btn-icon btn-sm btn-secondary dropdown-toggle hide-arrow" 
                                    data-bs-toggle="dropdown" title="Thao tác khác">
                                <i class="bx bx-dots-vertical-rounded"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <a class="dropdown-item" href="javascript:void(0);" 
                                onclick="toggleCategoryStatus(${category.category_id}, '${category.status === 'active' ? 'inactive' : 'active'}')">
                                    <i class="bx ${category.status === 'active' ? 'bx-hide' : 'bx-show'} me-1"></i> 
                                    ${category.status === 'active' ? 'Ẩn danh mục' : 'Hiện danh mục'}
                                </a>
                                <a class="dropdown-item" href="/blog/category/${category.slug}" target="_blank">
                                    <i class="bx bx-link-external me-1"></i> Xem trên website
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item text-danger" href="javascript:void(0);" 
                                onclick="deleteCategory(${category.category_id})">
                                    <i class="bx bx-trash me-1"></i> Xóa
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </li>
        `;
    });
    
    document.getElementById('categoriesTree').innerHTML = html;
}

// Tải danh mục khi trang được tải
document.addEventListener('DOMContentLoaded', function() {
    loadCategories();
    
    // Listener cho tìm kiếm
    document.getElementById('searchInput').addEventListener('input', debounce(filterCategories, 500));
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
</rewritten_file>