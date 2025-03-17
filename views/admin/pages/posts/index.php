<?php
session_start();
$conn = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: /views/admin/auth/login.php');
    exit();
}

$pageTitle = "Quản Lý Bài Viết";
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/menu.php';

// Lấy danh sách danh mục bài viết
$categoriesQuery = "SELECT category_id, name FROM Post_Categories WHERE status = 'active' AND deleted_at IS NULL ORDER BY name";
$categoriesStmt = $conn->query($categoriesQuery);
$categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
    .status-badge {
        text-transform: capitalize;
        padding: 5px 8px;
        font-size: 0.8rem;
        font-weight: 500;
        border-radius: 5px;
    }
    
    .draft { background-color: #f2f2f2; color: #555; }
    .published { background-color: #7ce7ac; color: #006638; }
    .private { background-color: #b3b3cc; color: #333366; }
    
    .featured-badge {
        background-color: #fff3cd;
        color: #856404;
        padding: 3px 6px;
        font-size: 0.7rem;
        border-radius: 3px;
    }
    
    .thumbnail-preview {
        width: 80px;
        height: 50px;
        object-fit: cover;
        border-radius: 4px;
    }
    
    .thumbnail-large {
        width: 100%;
        max-height: 300px;
        object-fit: cover;
        border-radius: 4px;
        margin-bottom: 15px;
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
    
    .author-info {
        display: flex;
        align-items: center;
    }
    
    .author-avatar {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        object-fit: cover;
        margin-right: 8px;
    }
    
    .ck-editor__editable {
        min-height: 300px;
        max-height: 500px;
    }
    
    .tag-badge {
        background-color: #e7f2ff;
        color: #0057b7;
        padding: 3px 6px;
        font-size: 0.7rem;
        border-radius: 3px;
        margin-right: 5px;
        margin-bottom: 5px;
        display: inline-block;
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
    
    .posts-dashboard {
        margin-bottom: 1.5rem;
    }
    
    .summary-card {
        border-radius: 0.5rem;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        transition: transform 0.2s;
    }
    
    .summary-card:hover {
        transform: translateY(-3px);
    }
    
    .category-badge {
        background-color: #e2f5ed;
        color: #007057;
        padding: 3px 6px;
        font-size: 0.7rem;
        border-radius: 3px;
    }
</style>

<!-- Layout page -->
<div class="layout-page">
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/navbar.php'; ?>

    <!-- Content wrapper -->
    <div class="content-wrapper">
        <!-- Content -->
        <div class="container-xxl flex-grow-1 container-p-y">
            <!-- Posts Dashboard Summary Stats -->
            <div class="row posts-dashboard">
                <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                    <div class="card summary-card bg-primary bg-opacity-10">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-1 text-nowrap">Tổng bài viết</h5>
                                    <h3 class="mb-2 fw-bold" id="total-posts">0</h3>
                                    <small class="text-muted" id="total-posts-change">+0% so với tháng trước</small>
                                </div>
                                <div class="avatar avatar-lg bg-primary bg-opacity-25 rounded">
                                    <i class="bx bx-news text-primary fs-2"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                    <div class="card summary-card bg-info bg-opacity-10">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-1 text-nowrap">Đã xuất bản</h5>
                                    <h3 class="mb-2 fw-bold" id="published-posts">0</h3>
                                    <small class="text-muted" id="published-posts-change">đang hiển thị công khai</small>
                                </div>
                                <div class="avatar avatar-lg bg-info bg-opacity-25 rounded">
                                    <i class="bx bx-check-circle text-info fs-2"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                    <div class="card summary-card bg-warning bg-opacity-10">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-1 text-nowrap">Nháp</h5>
                                    <h3 class="mb-2 fw-bold" id="draft-posts">0</h3>
                                    <small class="text-muted" id="draft-posts-change">cần hoàn thiện</small>
                                </div>
                                <div class="avatar avatar-lg bg-warning bg-opacity-25 rounded">
                                    <i class="bx bx-edit text-warning fs-2"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                    <div class="card summary-card bg-success bg-opacity-10">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-1 text-nowrap">Lượt xem</h5>
                                    <h3 class="mb-2 fw-bold" id="total-views">0</h3>
                                    <small class="text-muted" id="total-views-change">tổng lượt xem</small>
                                </div>
                                <div class="avatar avatar-lg bg-success bg-opacity-25 rounded">
                                    <i class="bx bx-show text-success fs-2"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Quản Lý Bài Viết</h5>
                    <div>
                        <a href="/views/admin/pages/posts/categories.php" class="btn btn-outline-primary me-2">
                            <i class="bx bx-category-alt me-1"></i> Quản lý danh mục
                        </a>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#postModal" onclick="resetPostForm()">
                            <i class="bx bx-plus me-1"></i> Thêm bài viết
                        </button>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input type="text" class="form-control" id="searchInput" placeholder="Tìm theo tiêu đề, nội dung...">
                                <button class="btn btn-outline-primary" type="button" onclick="loadPosts(1)">Tìm kiếm</button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="categoryFilter" onchange="loadPosts(1)">
                                <option value="">Tất cả danh mục</option>
                                <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['category_id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="statusFilter" onchange="loadPosts(1)">
                                <option value="">Tất cả trạng thái</option>
                                <option value="published">Đã xuất bản</option>
                                <option value="draft">Bản nháp</option>
                                <option value="private">Riêng tư</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="10%">Ảnh</th>
                                    <th width="30%">Tiêu đề</th>
                                    <th width="15%">Danh mục</th>
                                    <th width="15%">Tác giả</th>
                                    <th width="15%">Ngày xuất bản</th>
                                    <th width="10%">Trạng thái</th>
                                    <th width="15%">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="postsTable">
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

            <!-- Post Modal -->
            <div class="modal fade" id="postModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-xl">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="postModalTitle">Thêm Bài Viết</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form id="postForm">
                                <input type="hidden" id="post_id" name="post_id" value="">
                                
                                <div class="row mb-3">
                                    <div class="col-md-9">
                                        <label class="form-label" for="title">Tiêu đề <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="title" name="title" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label" for="category_id">Danh mục <span class="text-danger">*</span></label>
                                        <select class="form-select" id="category_id" name="category_id" required>
                                            <option value="">Chọn danh mục</option>
                                            <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['category_id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label" for="slug">Slug</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="slug" name="slug" placeholder="Để trống sẽ tự động tạo từ tiêu đề">
                                        <button class="btn btn-outline-primary" type="button" onclick="generateSlug()">
                                            <i class="bx bx-refresh"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">URL thân thiện của bài viết, ví dụ: "ten-bai-viet"</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label" for="featured_image">Ảnh đại diện</label>
                                    <div class="thumbnail-upload-wrapper" onclick="document.getElementById('featured_image').click()">
                                        <div class="upload-placeholder" id="thumbnail-placeholder">
                                            <i class="bx bx-image-add"></i>
                                            <div>Nhấp để tải lên ảnh đại diện</div>
                                        </div>
                                        <img src="" id="thumbnail-preview" style="display: none;">
                                        <input type="file" id="featured_image" name="featured_image" style="display: none;" accept="image/*" onchange="previewThumbnail(this)">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label" for="summary">Tóm tắt</label>
                                    <textarea class="form-control" id="summary" name="summary" rows="3" maxlength="500"></textarea>
                                    <div class="form-text">Mô tả ngắn gọn về bài viết (tối đa 500 ký tự)</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label" for="editor">Nội dung <span class="text-danger">*</span></label>
                                    <textarea id="editor" name="content"></textarea>
                                    <div class="form-text">Nội dung chính của bài viết</div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="tags">Thẻ (tags)</label>
                                        <input type="text" class="form-control" id="tags" name="tags" placeholder="Nhập các thẻ cách nhau bởi dấu phẩy">
                                        <div class="form-text">Ví dụ: thời sự, sức khỏe, khuyến mãi</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="published_at">Ngày xuất bản</label>
                                        <input type="datetime-local" class="form-control" id="published_at" name="published_at">
                                        <div class="form-text">Để trống nếu xuất bản ngay lập tức</div>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="meta_title">Meta Title</label>
                                        <input type="text" class="form-control" id="meta_title" name="meta_title">
                                        <div class="form-text">Tiêu đề hiển thị trên kết quả tìm kiếm (SEO)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="status">Trạng thái <span class="text-danger">*</span></label>
                                        <select class="form-select" id="status" name="status" required>
                                            <option value="draft">Bản nháp</option>
                                            <option value="published">Xuất bản</option>
                                            <option value="private">Riêng tư</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label" for="meta_description">Meta Description</label>
                                    <textarea class="form-control" id="meta_description" name="meta_description" rows="2"></textarea>
                                    <div class="form-text">Mô tả hiển thị trên kết quả tìm kiếm (SEO)</div>
                                </div>
                                
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured">
                                    <label class="form-check-label" for="is_featured">Đánh dấu là bài viết nổi bật</label>
                                </div>
                                
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="allow_comments" name="allow_comments" checked>
                                    <label class="form-check-label" for="allow_comments">Cho phép bình luận</label>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" onclick="saveAsDraft()">Lưu nháp</button>
                            <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Hủy</button>
                            <button type="button" class="btn btn-primary" onclick="savePost()">Lưu</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Post View Modal -->
            <div class="modal fade" id="postViewModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="postViewTitle">Chi Tiết Bài Viết</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div id="postViewContent">
                                <img src="" id="view-thumbnail" class="thumbnail-large" alt="Thumbnail">
                                
                                <div class="mb-3">
                                    <span class="badge status-badge" id="view-status">Đã xuất bản</span>
                                    <span class="badge category-badge" id="view-category">Danh mục</span>
                                    <div id="view-tags" class="mt-2"></div>
                                </div>
                                
                                <div class="author-info mb-3">
                                    <img src="/assets/img/avatars/default.png" id="view-author-avatar" class="author-avatar" alt="Author">
                                    <div>
                                        <div id="view-author-name">Tên tác giả</div>
                                        <small class="text-muted">Xuất bản: <span id="view-published-at">01/01/2023</span></small>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="fs-6 text-muted mb-2" id="view-summary"></div>
                                </div>
                                
                                <div class="border-top pt-3 mb-3">
                                    <div id="view-content"></div>
                                </div>
                                
                                <div class="row mt-4">
                                    <div class="col-md-6">
                                        <small class="text-muted">Lượt xem: <span id="view-views">0</span></small>
                                    </div>
                                    <div class="col-md-6 text-end">
                                        <small class="text-muted">Lần cập nhật cuối: <span id="view-updated-at">01/01/2023</span></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>
                            <button type="button" class="btn btn-primary" id="view-edit-button" onclick="editPost(0)">
                                <i class="bx bx-edit me-1"></i> Chỉnh sửa
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/footer.php'; ?>
    </div>
</div>

<!-- Include CKEditor 5 -->
<script src="https://cdn.ckeditor.com/ckeditor5/36.0.1/classic/ckeditor.js"></script>

<script>
// Biến toàn cục
let currentPage = 1;
let editor; // CKEditor instance
const postModal = new bootstrap.Modal(document.getElementById('postModal'));
const postViewModal = new bootstrap.Modal(document.getElementById('postViewModal'));

// Khởi tạo CKEditor
function initEditor() {
    // Kiểm tra xem editor đã được khởi tạo hay chưa
    if (editor) {
        console.log("Editor đã tồn tại");
        return Promise.resolve(editor);
    }
    
    console.log("Đang khởi tạo CKEditor...");
    
    return ClassicEditor
        .create(document.querySelector('#editor'), {
            toolbar: {
                items: [
                    'heading', '|',
                    'bold', 'italic', 'link', 'bulletedList', 'numberedList', '|',
                    'outdent', 'indent', '|',
                    'blockQuote', 'insertTable', '|',
                    'undo', 'redo'
                ]
            },
            language: 'vi',
            image: {
                toolbar: [
                    'imageTextAlternative',
                    'imageStyle:full',
                    'imageStyle:side'
                ]
            },
            table: {
                contentToolbar: [
                    'tableColumn',
                    'tableRow',
                    'mergeTableCells'
                ]
            }
        })
        .then(newEditor => {
            editor = newEditor;
            console.log('CKEditor khởi tạo thành công');
            return editor;
        })
        .catch(error => {
            console.error('Lỗi khởi tạo CKEditor:', error);
            // Hiển thị textarea gốc nếu CKEditor không khởi tạo được
            document.getElementById('editor').style.display = 'block';
            document.getElementById('editor').style.height = '300px';
            throw error;
        });
}

// Tải danh sách bài viết
function loadPosts(page = 1) {
    const search = document.getElementById('searchInput').value;
    const category = document.getElementById('categoryFilter').value;
    const status = document.getElementById('statusFilter').value;
    
    // Hiển thị trạng thái đang tải
    document.getElementById('postsTable').innerHTML = '<tr><td colspan="7" class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Đang tải...</span></div></td></tr>';
    
    fetch(`/api/posts.php?action=list&page=${page}&search=${encodeURIComponent(search)}&category=${category}&status=${status}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.status === 'success') {
                const tbody = document.getElementById('postsTable');
                
                if (data.data && data.data.length > 0) {
                    tbody.innerHTML = data.data.map(post => {
                        // Định dạng trạng thái
                        const statusText = {
                            'draft': 'Bản nháp',
                            'published': 'Đã xuất bản',
                            'private': 'Riêng tư'
                        };
                        
                        // Ảnh đại diện mặc định
                        const thumbnailUrl = post.featured_image 
                            ? post.featured_image 
                            : '/assets/img/elements/no-image.jpg';
                        
                        // Định dạng ngày xuất bản
                        const publishedDate = post.published_at 
                            ? formatDate(post.published_at) 
                            : 'Chưa xuất bản';
                        
                        // Ảnh đại diện tác giả
                        const authorAvatar = post.avatar 
                            ? post.avatar 
                            : '/assets/img/avatars/default.png';
                        
                        // Đảm bảo không gặp lỗi khi không có cột tags
                        const tagsHtml = post.tags && typeof post.tags === 'string' ? post.tags.split(',').map(tag => 
                            `<span class="tag-badge">${tag.trim()}</span>`
                        ).join(' ') : '';
                        
                        return `
                            <tr>
                                <td>
                                    <img src="${thumbnailUrl}" class="thumbnail-preview" alt="Thumbnail">
                                </td>
                                <td>
                                    <div class="fw-semibold">${post.title}</div>
                                    <div class="text-muted small">
                                        <a href="/blog/${post.slug}" target="_blank" class="text-info">/blog/${post.slug}</a>
                                    </div>
                                    <div class="mt-1">
                                        ${post.is_featured ? '<span class="featured-badge"><i class="bx bx-star"></i> Nổi bật</span>' : ''}
                                        ${tagsHtml}
                                    </div>
                                </td>
                                <td>
                                    <span class="category-badge">${post.category_name}</span>
                                </td>
                                <td>
                                    <div class="author-info">
                                        <img src="${authorAvatar}" class="author-avatar" alt="Author">
                                        ${post.author_name}
                                    </div>
                                </td>
                                <td>
                                    <div>${publishedDate}</div>
                                    <small class="text-muted">${post.views} lượt xem</small>
                                </td>
                                <td>
                                    <span class="badge ${post.status} status-badge">${statusText[post.status]}</span>
                                </td>
                                <td>
                                    <div class="d-flex action-buttons">
                                        <button type="button" class="btn btn-icon btn-sm btn-info me-2" 
                                                onclick="viewPost(${post.post_id})" title="Xem chi tiết">
                                            <i class="bx bx-show"></i>
                                        </button>
                                        <button type="button" class="btn btn-icon btn-sm btn-primary me-2" 
                                                onclick="editPost(${post.post_id})" title="Chỉnh sửa">
                                            <i class="bx bx-edit"></i>
                                        </button>
                                        <div class="dropdown">
                                            <button type="button" class="btn btn-icon btn-sm btn-secondary dropdown-toggle hide-arrow" 
                                                    data-bs-toggle="dropdown" title="Thao tác khác">
                                                <i class="bx bx-dots-vertical-rounded"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-end">
                                                <a class="dropdown-item" href="javascript:void(0);" 
                                                   onclick="duplicatePost(${post.post_id})">
                                                    <i class="bx bx-copy me-1"></i> Nhân bản
                                                </a>
                                                <a class="dropdown-item" href="/blog/${post.slug}" target="_blank">
                                                    <i class="bx bx-link-external me-1"></i> Xem trên website
                                                </a>
                                                <div class="dropdown-divider"></div>
                                                <a class="dropdown-item text-danger" href="javascript:void(0);" 
                                                   onclick="deletePost(${post.post_id})">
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
                    // Không tìm thấy bài viết
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center">Không tìm thấy bài viết nào phù hợp với điều kiện tìm kiếm</td></tr>';
                }

                // Cập nhật phân trang
                updatePagination(data.pagination);
                currentPage = page;
                
                // Cập nhật thống kê
                if (data.statistics) {
                    updatePostStatistics(data.statistics);
                }
            } else {
                throw new Error(data.message || 'Đã xảy ra lỗi không xác định');
            }
        })
        .catch(error => {
            console.error("Lỗi khi tải danh sách bài viết:", error);
            document.getElementById('postsTable').innerHTML = 
                `<tr><td colspan="7" class="text-center text-danger">
                    Lỗi tải danh sách bài viết: ${error.message}. Vui lòng thử lại.
                </td></tr>`;
        });
}

// Cập nhật thống kê bài viết
function updatePostStatistics(statistics) {
    document.getElementById('total-posts').textContent = statistics.total_posts || 0;
    document.getElementById('published-posts').textContent = statistics.published_posts || 0;
    document.getElementById('draft-posts').textContent = statistics.draft_posts || 0;
    document.getElementById('total-views').textContent = statistics.total_views || 0;
    
    // Cập nhật phần trăm thay đổi
    const growthRate = statistics.growth_rate ? `${statistics.growth_rate > 0 ? '+' : ''}${statistics.growth_rate}%` : '0%';
    document.getElementById('total-posts-change').innerHTML = `
        <span class="${statistics.growth_rate > 0 ? 'text-success' : (statistics.growth_rate < 0 ? 'text-danger' : 'text-muted')}">
            <i class="bx ${statistics.growth_rate > 0 ? 'bx-trending-up' : (statistics.growth_rate < 0 ? 'bx-trending-down' : 'bx-minus')}"></i>
            ${growthRate}
        </span> so với tháng trước`;
    
    document.getElementById('published-posts-change').textContent = 'đang hiển thị công khai';
    document.getElementById('draft-posts-change').textContent = 'cần hoàn thiện';
    document.getElementById('total-views-change').textContent = 'tổng lượt xem';
}

// Cập nhật phân trang
function updatePagination(pagination) {
    // Cập nhật thông tin
    const info = document.getElementById('pagination-info');
    const start = ((pagination.page - 1) * pagination.limit) + 1;
    const end = Math.min(start + pagination.limit - 1, pagination.total);
    info.textContent = `Hiển thị ${start} đến ${end} trên tổng số ${pagination.total} bài viết`;

    // Cập nhật điều khiển phân trang
    const paginationEl = document.getElementById('pagination-controls').querySelector('ul');
    let html = '';

    // Nút trước
    html += `
        <li class="page-item ${pagination.page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadPosts(${pagination.page - 1})">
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
                    <a class="page-link" href="javascript:void(0);" onclick="loadPosts(${i})">${i}</a>
                </li>
            `;
        } else if (i === pagination.page - 3 || i === pagination.page + 3) {
            html += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
        }
    }

    // Nút sau
    html += `
        <li class="page-item ${pagination.page === pagination.total_pages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadPosts(${pagination.page + 1})">
                <i class="bx bx-chevrons-right"></i>
            </a>
        </li>
    `;

    paginationEl.innerHTML = html;
}

// Định dạng ngày
function formatDate(dateString) {
    try {
        if (!dateString) return 'N/A';
        
        const date = new Date(dateString);
        if (isNaN(date.getTime())) return 'N/A';
        
        // Định dạng dd/mm/yyyy hh:mm
        const day = date.getDate().toString().padStart(2, '0');
        const month = (date.getMonth() + 1).toString().padStart(2, '0');
        const year = date.getFullYear();
        const hours = date.getHours().toString().padStart(2, '0');
        const minutes = date.getMinutes().toString().padStart(2, '0');
        
        return `${day}/${month}/${year} ${hours}:${minutes}`;
    } catch (error) {
        console.error("Lỗi định dạng ngày:", error);
        return 'N/A';
    }
}

// Xem trước ảnh đại diện
function previewThumbnail(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const preview = document.getElementById('thumbnail-preview');
            const placeholder = document.getElementById('thumbnail-placeholder');
            
            preview.src = e.target.result;
            preview.style.display = 'block';
            placeholder.style.display = 'none';
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Reset form bài viết
function resetPostForm() {
    document.getElementById('postModalTitle').textContent = 'Thêm Bài Viết';
    document.getElementById('postForm').reset();
    document.getElementById('post_id').value = '';
    
    // Reset ảnh đại diện
    document.getElementById('thumbnail-preview').style.display = 'none';
    document.getElementById('thumbnail-placeholder').style.display = 'block';
    
    // Reset CKEditor
    try {
        if (editor) {
            editor.setData('');
        } else {
            // Khởi tạo editor nếu chưa tồn tại
            initEditor();
        }
    } catch (error) {
        console.error("Lỗi khi reset CKEditor:", error);
    }
    
    // Thiết lập các giá trị mặc định
    document.getElementById('status').value = 'draft';
    document.getElementById('allow_comments').checked = true;
    document.getElementById('is_featured').checked = false;
    
    // Thiết lập ngày xuất bản mặc định là hiện tại
    const now = new Date();
    // Định dạng ngày giờ theo định dạng yyyy-MM-ddThh:mm
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    
    document.getElementById('published_at').value = `${year}-${month}-${day}T${hours}:${minutes}`;
}

// Tạo slug từ tiêu đề
function generateSlug() {
    const title = document.getElementById('title').value;
    
    if (!title) {
        Swal.fire({
            icon: 'warning',
            title: 'Cần có tiêu đề',
            text: 'Vui lòng nhập tiêu đề trước khi tạo slug',
            timer: 2000,
            showConfirmButton: false
        });
        return;
    }
    
    // Chuyển đổi tiếng Việt sang không dấu và tạo slug
    let slug = title
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .replace(/đ/g, "d")
        .replace(/Đ/g, "D")
        .replace(/[^a-z0-9\s]/g, "")
        .replace(/\s+/g, "-");
    
    document.getElementById('slug').value = slug;
}

// Hiển thị bài viết
function viewPost(postId) {
    fetch(`/api/posts.php?action=detail&post_id=${postId}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const post = data.data;
                
                // Lưu post_id để có thể chỉnh sửa sau
                document.getElementById('view-edit-button').setAttribute('onclick', `editPost(${post.post_id})`);
                
                // Hiển thị tiêu đề
                document.getElementById('postViewTitle').textContent = post.title;
                
                // Hiển thị ảnh đại diện
                const thumbnailUrl = post.featured_image 
                    ? post.featured_image 
                    : '/assets/img/elements/no-image.jpg';
                document.getElementById('view-thumbnail').src = thumbnailUrl;
                
                // Hiển thị thông tin cơ bản
                const statusText = {
                    'draft': 'Bản nháp',
                    'published': 'Đã xuất bản',
                    'private': 'Riêng tư'
                };
                const statusElement = document.getElementById('view-status');
                statusElement.textContent = statusText[post.status] || post.status;
                statusElement.className = `badge status-badge ${post.status}`;
                
                document.getElementById('view-category').textContent = post.category_name;
                
                // Hiển thị thẻ (tags)
                const tagsContainer = document.getElementById('view-tags');
                if (post.tags && typeof post.tags === 'string') {
                    const tagsHtml = post.tags.split(',').map(tag => 
                        `<span class="tag-badge">${tag.trim()}</span>`
                    ).join(' ');
                    tagsContainer.innerHTML = tagsHtml;
                } else {
                    tagsContainer.innerHTML = '';
                }
                
                // Hiển thị thông tin tác giả
                document.getElementById('view-author-name').textContent = post.author_name;
                const authorAvatar = post.avatar 
                    ? post.avatar 
                    : '/assets/img/avatars/default.png';
                document.getElementById('view-author-avatar').src = authorAvatar;
                
                // Hiển thị ngày xuất bản
                document.getElementById('view-published-at').textContent = post.published_at 
                    ? formatDate(post.published_at) 
                    : 'Chưa xuất bản';
                
                // Hiển thị tóm tắt
                document.getElementById('view-summary').textContent = post.summary || 'Không có tóm tắt';
                
                // Hiển thị nội dung
                document.getElementById('view-content').innerHTML = post.content;
                
                // Hiển thị lượt xem và thời gian cập nhật
                document.getElementById('view-views').textContent = post.views;
                document.getElementById('view-updated-at').textContent = formatDate(post.updated_at);
                
                // Hiển thị modal
                postViewModal.show();
            } else {
                throw new Error(data.message || 'Không thể tải thông tin bài viết');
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

// Chỉnh sửa bài viết
function editPost(postId) {
    // Đóng modal xem nếu đang mở
    try {
        const viewModalInstance = bootstrap.Modal.getInstance(document.getElementById('postViewModal'));
        if (viewModalInstance) {
            viewModalInstance.hide();
        }
    } catch (error) {
        console.error("Error closing view modal:", error);
    }
    
    fetch(`/api/posts.php?action=detail&post_id=${postId}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('postModalTitle').textContent = 'Chỉnh Sửa Bài Viết';
                
                const post = data.data;
                document.getElementById('post_id').value = post.post_id;
                document.getElementById('title').value = post.title;
                document.getElementById('slug').value = post.slug;
                document.getElementById('category_id').value = post.category_id;
                document.getElementById('summary').value = post.summary || '';
                document.getElementById('tags').value = post.tags || '';
                document.getElementById('meta_title').value = post.meta_title || '';
                document.getElementById('meta_description').value = post.meta_description || '';
                document.getElementById('status').value = post.status;
                document.getElementById('is_featured').checked = post.is_featured == 1;
                document.getElementById('allow_comments').checked = post.allow_comments == 1;
                
                // Thiết lập ngày xuất bản
                if (post.published_at) {
                    const publishDate = new Date(post.published_at);
                    document.getElementById('published_at').value = publishDate.toISOString().slice(0, 16);
                } else {
                    document.getElementById('published_at').value = '';
                }
                
                // Hiển thị ảnh đại diện nếu có
                if (post.featured_image) {
                    const preview = document.getElementById('thumbnail-preview');
                    const placeholder = document.getElementById('thumbnail-placeholder');
                    
                    preview.src = post.featured_image;
                    preview.style.display = 'block';
                    placeholder.style.display = 'none';
                } else {
                    document.getElementById('thumbnail-preview').style.display = 'none';
                    document.getElementById('thumbnail-placeholder').style.display = 'block';
                }
                
                // Thiết lập nội dung CKEditor
                if (editor) {
                    editor.setData(post.content);
                } else {
                    initEditor();
                    // Đợi CKEditor khởi tạo xong
                    setTimeout(() => {
                        if (editor) {
                            editor.setData(post.content);
                        }
                    }, 500);
                }
                
                // Hiển thị modal
                postModal.show();
            } else {
                throw new Error(data.message || 'Không thể tải thông tin bài viết');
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

// Nhân bản bài viết
function duplicatePost(postId) {
    fetch(`/api/posts.php?action=detail&post_id=${postId}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('postModalTitle').textContent = 'Nhân Bản Bài Viết';
                
                const post = data.data;
                document.getElementById('post_id').value = ''; // Đặt ID về rỗng để tạo mới
                document.getElementById('title').value = `${post.title} (Bản sao)`;
                document.getElementById('slug').value = `${post.slug}-copy-${new Date().getTime()}`;
                document.getElementById('category_id').value = post.category_id;
                document.getElementById('summary').value = post.summary || '';
                document.getElementById('tags').value = post.tags || '';
                document.getElementById('meta_title').value = post.meta_title || '';
                document.getElementById('meta_description').value = post.meta_description || '';
                document.getElementById('status').value = 'draft'; // Mặc định là bản nháp
                document.getElementById('is_featured').checked = false; // Không đánh dấu là nổi bật
                document.getElementById('allow_comments').checked = post.allow_comments == 1;
                
                // Không copy ngày xuất bản
                document.getElementById('published_at').value = '';
                
                // Không copy ảnh đại diện
                document.getElementById('thumbnail-preview').style.display = 'none';
                document.getElementById('thumbnail-placeholder').style.display = 'block';
                
                // Copy nội dung CKEditor
                if (editor) {
                    editor.setData(post.content);
                } else {
                    initEditor();
                    // Đợi CKEditor khởi tạo xong
                    setTimeout(() => {
                        if (editor) {
                            editor.setData(post.content);
                        }
                    }, 500);
                }
                
                // Hiển thị modal
                postModal.show();
            } else {
                throw new Error(data.message || 'Không thể tải thông tin bài viết');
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

// Lưu bài viết
function savePost() {
    // Lấy dữ liệu trực tiếp từ CKEditor
    let editorContent = '';
    if (editor) {
        editorContent = editor.getData();
        console.log("Editor content:", editorContent);
    } else {
        console.error("Editor không được khởi tạo");
    }
    
    // Kiểm tra các trường bắt buộc
    const title = document.getElementById('title').value.trim();
    const category = document.getElementById('category_id').value;
    
    // Mảng lưu các lỗi
    const errors = [];
    if (!title) errors.push('tiêu đề');
    if (!editorContent) errors.push('nội dung');
    if (!category) errors.push('danh mục');
    
    // Hiển thị lỗi nếu có
    if (errors.length > 0) {
        Swal.fire({
            icon: 'error',
            title: 'Thiếu thông tin',
            html: `Vui lòng nhập đầy đủ thông tin bắt buộc: <strong>${errors.join(', ')}</strong>`
        });
        return;
    }
    
    // Tạo FormData từ form
    const form = document.getElementById('postForm');
    const formData = new FormData(form);
    
    // Xóa và thêm lại trường content với giá trị từ CKEditor
    formData.delete('content');
    formData.append('content', editorContent);
    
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
    
    // Debug: Ghi log các trường dữ liệu
    console.log("FormData entries:");
    for (let [key, value] of formData.entries()) {
        if (key === 'content') {
            console.log(key, value.length > 30 ? value.substring(0, 30) + '...' : value);
        } else {
            console.log(key, value);
        }
    }
    
    // Gửi request
    fetch('/api/posts.php?action=save', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            // Đóng modal trước khi hiển thị thông báo thành công
            const modal = bootstrap.Modal.getInstance(document.getElementById('postModal'));
            if (modal) {
                modal.hide();
            }
            
            // Hiển thị thông báo thành công
            Swal.fire({
                icon: 'success',
                title: 'Thành công',
                text: data.message,
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                // Nếu là thêm mới, reset form cho lần sau
                if (!document.getElementById('post_id').value) {
                    resetPostForm();
                }
                // Tải lại danh sách bài viết
                loadPosts();
            });
        } else {
            throw new Error(data.message || 'Đã xảy ra lỗi không xác định');
        }
    })
    .catch(error => {
        console.error("Error:", error);
        Swal.fire({
            icon: 'error',
            title: 'Lỗi',
            text: error.message
        });
    });
}

// Lưu nháp
function saveAsDraft() {
    document.getElementById('status').value = 'draft';
    savePost();
}

// Xóa bài viết
function deletePost(postId) {
    Swal.fire({
        title: 'Xác nhận xóa',
        text: 'Bạn có chắc chắn muốn xóa bài viết này? Hành động này không thể hoàn tác!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Xóa',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('/api/posts.php?action=delete', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ post_id: postId })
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
                    loadPosts(currentPage);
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
    });
}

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

// Thêm listener khi trang được tải
document.addEventListener('DOMContentLoaded', function() {
    console.log("Trang đã tải xong, đang khởi tạo CKEditor...");
    
    // Khởi tạo CKEditor
    initEditor()
        .then(() => {
            console.log("CKEditor đã sẵn sàng");
        })
        .catch(error => {
            console.error("Không thể khởi tạo CKEditor:", error);
        });
    
    // Listener cho tìm kiếm
    document.getElementById('searchInput').addEventListener('input', debounce(() => loadPosts(1), 500));
    
    // Listener cho tiêu đề để tự động tạo slug
    document.getElementById('title').addEventListener('blur', function() {
        if (!document.getElementById('slug').value) {
            generateSlug();
        }
    });
    
    // Tải danh sách bài viết khi trang được tải
    loadPosts(1);
});
</script>
</rewritten_file>