<?php
session_start();
$conn = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: /views/admin/auth/login.php');
    exit();
}

$pageTitle = "Quản Lý Đánh Giá";
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/menu.php';
?>

<style>
    .rating-stars {
        color: #FFD700;
        font-size: 1rem;
    }
    
    .status-badge {
        text-transform: capitalize;
        padding: 5px 8px;
        font-size: 0.8rem;
        font-weight: 500;
        border-radius: 5px;
    }
    
    .pending { background-color: #fff3cd; color: #856404; }
    .approved { background-color: #d4edda; color: #155724; }
    .rejected { background-color: #f8d7da; color: #721c24; }
    
    .review-image {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 4px;
        margin-right: 5px;
        cursor: pointer;
    }
    
    .action-buttons {
        display: flex;
    }
    
    .product-info {
        display: flex;
        align-items: center;
    }
    
    .product-image {
        width: 50px;
        height: 50px;
        object-fit: cover;
        border-radius: 4px;
        margin-right: 10px;
    }
    
    .review-content {
        max-height: 100px;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
    }
    
    .star-rating {
        display: inline-flex;
        margin-bottom: 10px;
    }
    
    .star-rating .star {
        position: relative;
        display: inline-block;
        width: 20px;
        height: 20px;
        margin: 0 2px;
        opacity: 0.8;
    }
    
    .star-rating .progress-bar {
        height: 8px;
        margin-top: 5px;
        border-radius: 4px;
        background-color: #f5f5f5;
    }
    
    .star-rating .progress {
        height: 100%;
        border-radius: 4px;
        background-color: #FFD700;
    }
    
    .dashboard-card {
        transition: all 0.3s;
    }
    
    .dashboard-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .review-list-header {
        background-color: #f8f9fa;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }
</style>

<!-- Layout page -->
<div class="layout-page">
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/navbar.php'; ?>

    <!-- Content wrapper -->
    <div class="content-wrapper">
        <!-- Content -->
        <div class="container-xxl flex-grow-1 container-p-y">
            <!-- Page Title -->
            <div class="row mb-4">
                <div class="col-12">
                    <h4 class="fw-bold py-3 mb-4">
                        <i class="bx bx-star page-icon"></i>
                        Quản Lý Đánh Giá Sản Phẩm
                    </h4>
                </div>
            </div>
            
            <!-- Dashboard Summary -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card dashboard-card bg-primary bg-opacity-10">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-1">Tổng đánh giá</h5>
                                    <h3 class="mb-0 fw-bold" id="total-reviews">0</h3>
                                    <small class="text-muted" id="avg-rating">Điểm trung bình: 0</small>
                                </div>
                                <div class="avatar avatar-lg bg-primary bg-opacity-25 rounded">
                                    <i class="bx bx-star text-primary fs-2"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card dashboard-card bg-warning bg-opacity-10">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-1">Chờ duyệt</h5>
                                    <h3 class="mb-0 fw-bold" id="pending-reviews">0</h3>
                                    <small class="text-muted">Đánh giá cần xử lý</small>
                                </div>
                                <div class="avatar avatar-lg bg-warning bg-opacity-25 rounded">
                                    <i class="bx bx-time text-warning fs-2"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card dashboard-card bg-success bg-opacity-10">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-1">Đã duyệt</h5>
                                    <h3 class="mb-0 fw-bold" id="approved-reviews">0</h3>
                                    <small class="text-muted">Đánh giá đã hiển thị</small>
                                </div>
                                <div class="avatar avatar-lg bg-success bg-opacity-25 rounded">
                                    <i class="bx bx-check-circle text-success fs-2"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card dashboard-card bg-danger bg-opacity-10">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-1">Đã từ chối</h5>
                                    <h3 class="mb-0 fw-bold" id="rejected-reviews">0</h3>
                                    <small class="text-muted">Đánh giá bị ẩn</small>
                                </div>
                                <div class="avatar avatar-lg bg-danger bg-opacity-25 rounded">
                                    <i class="bx bx-x-circle text-danger fs-2"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Rating Distribution Chart -->
            <div class="row mb-4" id="rating-distribution">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Phân Bố Đánh Giá</h5>
                        </div>
                        <div class="card-body">
                            <div class="rating-stats" id="rating-stats-container">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="star-rating me-3" style="width: 100px;">
                                        <span class="star"><i class="bx bxs-star"></i></span> 5
                                    </div>
                                    <div class="progress-bar flex-grow-1">
                                        <div class="progress" id="progress-5" style="width: 0%;"></div>
                                    </div>
                                    <div class="ms-3 text-muted"><span id="count-5">0</span> đánh giá</div>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <div class="star-rating me-3" style="width: 100px;">
                                        <span class="star"><i class="bx bxs-star"></i></span> 4
                                    </div>
                                    <div class="progress-bar flex-grow-1">
                                        <div class="progress" id="progress-4" style="width: 0%;"></div>
                                    </div>
                                    <div class="ms-3 text-muted"><span id="count-4">0</span> đánh giá</div>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <div class="star-rating me-3" style="width: 100px;">
                                        <span class="star"><i class="bx bxs-star"></i></span> 3
                                    </div>
                                    <div class="progress-bar flex-grow-1">
                                        <div class="progress" id="progress-3" style="width: 0%;"></div>
                                    </div>
                                    <div class="ms-3 text-muted"><span id="count-3">0</span> đánh giá</div>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <div class="star-rating me-3" style="width: 100px;">
                                        <span class="star"><i class="bx bxs-star"></i></span> 2
                                    </div>
                                    <div class="progress-bar flex-grow-1">
                                        <div class="progress" id="progress-2" style="width: 0%;"></div>
                                    </div>
                                    <div class="ms-3 text-muted"><span id="count-2">0</span> đánh giá</div>
                                </div>
                                <div class="d-flex align-items-center">
                                    <div class="star-rating me-3" style="width: 100px;">
                                        <span class="star"><i class="bx bxs-star"></i></span> 1
                                    </div>
                                    <div class="progress-bar flex-grow-1">
                                        <div class="progress" id="progress-1" style="width: 0%;"></div>
                                    </div>
                                    <div class="ms-3 text-muted"><span id="count-1">0</span> đánh giá</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Main Reviews Card -->
            <div class="card">
                <div class="card-header review-list-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h5 class="mb-0">Danh Sách Đánh Giá</h5>
                        </div>
                        <div class="col-md-4">
                            <button type="button" class="btn btn-success float-end" onclick="approveAllPending()">
                                <i class="bx bx-check-double me-1"></i> Duyệt tất cả đang chờ
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Filters -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input type="text" class="form-control" id="searchInput" placeholder="Tìm theo tiêu đề, nội dung...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="productFilter">
                                <option value="">Tất cả sản phẩm</option>
                                <!-- Sẽ được load bằng JavaScript -->
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" id="ratingFilter">
                                <option value="">Tất cả sao</option>
                                <option value="5">5 sao</option>
                                <option value="4">4 sao</option>
                                <option value="3">3 sao</option>
                                <option value="2">2 sao</option>
                                <option value="1">1 sao</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="statusFilter">
                                <option value="">Tất cả trạng thái</option>
                                <option value="pending">Chờ duyệt</option>
                                <option value="approved">Đã duyệt</option>
                                <option value="rejected">Đã từ chối</option>
                            </select>
                        </div>
                    </div>

                    <!-- Reviews Table -->
                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="25%">Sản phẩm</th>
                                    <th width="20%">Người đánh giá</th>
                                    <th width="25%">Nội dung</th>
                                    <th width="10%">Đánh giá</th>
                                    <th width="10%">Trạng thái</th>
                                    <th width="10%">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="reviewsTable">
                                <!-- Dữ liệu sẽ được load bằng JavaScript -->
                                <tr>
                                    <td colspan="6" class="text-center p-5">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Đang tải...</span>
                                        </div>
                                    </td>
                                </tr>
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

            <!-- Review Detail Modal -->
            <div class="modal fade" id="reviewDetailModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="reviewDetailTitle">Chi Tiết Đánh Giá</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <div class="product-info mb-3">
                                        <img src="" id="detail-product-image" class="product-image" alt="Product">
                                        <div>
                                            <h6 class="mb-0" id="detail-product-name">Tên sản phẩm</h6>
                                            <small class="text-muted" id="detail-product-variant">Phiên bản</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <div class="mb-2">
                                        <span class="fw-bold">Người đánh giá:</span>
                                        <span id="detail-reviewer"></span>
                                    </div>
                                    <div class="mb-2">
                                        <span class="fw-bold">Đánh giá:</span>
                                        <span id="detail-rating" class="rating-stars"></span>
                                    </div>
                                    <div class="mb-2">
                                        <span class="fw-bold">Ngày đánh giá:</span>
                                        <span id="detail-date"></span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-2">
                                        <span class="fw-bold">Trạng thái:</span>
                                        <span id="detail-status" class="badge status-badge"></span>
                                    </div>
                                    <div class="mb-2">
                                        <span class="fw-bold">Đơn hàng:</span>
                                        <a href="#" id="detail-order-link" target="_blank">Xem đơn hàng</a>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <h6 class="fw-bold">Tiêu đề:</h6>
                                    <p id="detail-title" class="p-2 bg-light rounded"></p>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <h6 class="fw-bold">Nội dung:</h6>
                                    <p id="detail-content"></p>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <h6 class="fw-bold">Hình ảnh:</h6>
                                    <div id="detail-images" class="d-flex flex-wrap"></div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>
                            <button type="button" class="btn btn-danger" id="rejectBtn">Từ chối</button>
                            <button type="button" class="btn btn-success" id="approveBtn">Duyệt</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Image Preview Modal -->
            <div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Xem hình ảnh</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body text-center">
                            <img src="" id="preview-image" style="max-width: 100%; max-height: 70vh;" alt="Preview">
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
let currentReviewId = null;
const reviewDetailModal = new bootstrap.Modal(document.getElementById('reviewDetailModal'));
const imagePreviewModal = new bootstrap.Modal(document.getElementById('imagePreviewModal'));

// Load danh sách đánh giá
function loadReviews(page = 1) {
    const search = document.getElementById('searchInput').value;
    const product = document.getElementById('productFilter').value;
    const rating = document.getElementById('ratingFilter').value;
    const status = document.getElementById('statusFilter').value;
    
    // Hiển thị trạng thái đang tải
    document.getElementById('reviewsTable').innerHTML = '<tr><td colspan="6" class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Đang tải...</span></div></td></tr>';
    
    // Thêm timestamp để tránh cache
    fetch(`/api/reviews.php?action=list&page=${page}&search=${encodeURIComponent(search)}&product=${product}&rating=${rating}&status=${status}&_=${Date.now()}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.status === 'success') {
                const tbody = document.getElementById('reviewsTable');
                
                if (data.data && data.data.length > 0) {
                    tbody.innerHTML = data.data.map(review => {
                        // Kiểm tra dữ liệu trước khi hiển thị - tránh lỗi null/undefined
                        const productName = review.product_name || 'Sản phẩm không xác định';
                        const variantName = review.variant_name || '';
                        const userName = review.user_name || 'Người dùng không xác định';
                        const title = review.title || 'Không có tiêu đề';
                        const content = review.content || 'Không có nội dung';
                        
                        // Hiển thị rating bằng sao
                        const stars = Array(5).fill('<i class="bx bx-star"></i>').fill('<i class="bx bxs-star"></i>', 0, review.rating).join('');
                        
                        // Định dạng trạng thái
                        const statusText = {
                            'pending': 'Chờ duyệt',
                            'approved': 'Đã duyệt',
                            'rejected': 'Đã từ chối'
                        };
                        
                        // Ảnh sản phẩm mặc định
                        const productImage = review.product_image 
                            ? review.product_image 
                            : '/assets/img/elements/no-image.jpg';
                        
                        // Hiển thị kích thước nội dung giới hạn
                        const contentPreview = content.length > 100 
                            ? content.substring(0, 100) + '...' 
                            : content;
                        
                        // Định dạng ngày an toàn
                        const reviewDate = formatDate(review.created_at);
                        
                        return `
                            <tr>
                                <td>
                                    <div class="product-info">
                                        <img src="${productImage}" class="product-image" alt="Product" onerror="this.src='/assets/img/elements/no-image.jpg'">
                                        <div>
                                            <div class="fw-semibold">${productName}</div>
                                            <small class="text-muted">${variantName}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold">${userName}</div>
                                    <small class="text-muted">${reviewDate}</small>
                                </td>
                                <td>
                                    <div class="fw-semibold">${title}</div>
                                    <div class="review-content small">${contentPreview}</div>
                                </td>
                                <td>
                                    <div class="rating-stars">${stars}</div>
                                </td>
                                <td>
                                    <span class="badge ${review.status} status-badge">${statusText[review.status] || review.status}</span>
                                </td>
                                <td>
                                    <div class="d-flex action-buttons">
                                        <button type="button" class="btn btn-icon btn-sm btn-primary me-2" 
                                                onclick="viewReviewDetail(${review.review_id})" title="Xem chi tiết">
                                            <i class="bx bx-detail"></i>
                                        </button>
                                        <button type="button" class="btn btn-icon btn-sm btn-danger" 
                                                onclick="deleteReview(${review.review_id})" title="Xóa">
                                            <i class="bx bx-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        `;
                    }).join('');
                } else {
                    // Không tìm thấy đánh giá
                    tbody.innerHTML = '<tr><td colspan="6" class="text-center">Không tìm thấy đánh giá nào phù hợp với điều kiện tìm kiếm</td></tr>';
                }

                // Cập nhật phân trang
                updatePagination(data.pagination);
                currentPage = page;
                
                // Cập nhật thống kê
                if (data.statistics) {
                    updateReviewStatistics(data.statistics);
                    updateRatingDistribution(data.statistics);
                }
            } else {
                throw new Error(data.message || 'Đã xảy ra lỗi không xác định');
            }
        })
        .catch(error => {
            console.error("Lỗi khi tải danh sách đánh giá:", error);
            document.getElementById('reviewsTable').innerHTML = 
                `<tr><td colspan="6" class="text-center text-danger">
                    Lỗi tải danh sách đánh giá: ${error.message}. Vui lòng thử lại.
                </td></tr>`;
        });
}

// Thêm hàm mới: Cập nhật biểu đồ phân bố rating
function updateRatingDistribution(statistics) {
    // Tính tổng số đánh giá để tính phần trăm
    const total = parseInt(statistics.total_reviews) || 1; // Tránh chia cho 0
    
    // Cập nhật thanh tiến trình và số lượng cho mỗi rating
    for (let i = 1; i <= 5; i++) {
        const count = parseInt(statistics[`rating_${i}`]) || 0;
        const percent = Math.round((count / total) * 100);
        
        document.getElementById(`progress-${i}`).style.width = `${percent}%`;
        document.getElementById(`count-${i}`).textContent = count;
    }
    
    // Cập nhật điểm trung bình
    const avgRating = parseFloat(statistics.avg_rating) || 0;
    document.getElementById('avg-rating').textContent = `Điểm trung bình: ${avgRating.toFixed(1)}`;
}

// Định dạng ngày an toàn
function formatDate(dateString) {
    if (!dateString) return 'N/A';
    
    try {
        const date = new Date(dateString);
        if (isNaN(date.getTime())) return 'Ngày không hợp lệ';
        
        return date.toLocaleDateString('vi-VN', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    } catch (error) {
        console.error("Lỗi định dạng ngày:", error);
        return dateString;
    }
}

// Cập nhật thống kê đánh giá
function updateReviewStatistics(statistics) {
    document.getElementById('total-reviews').textContent = statistics.total_reviews || 0;
    document.getElementById('pending-reviews').textContent = statistics.pending_reviews || 0;
    document.getElementById('approved-reviews').textContent = statistics.approved_reviews || 0;
    document.getElementById('rejected-reviews').textContent = statistics.rejected_reviews || 0;
}

// Cập nhật phân trang
function updatePagination(pagination) {
    const info = document.getElementById('pagination-info');
    const start = ((pagination.page - 1) * pagination.limit) + 1;
    const end = Math.min(start + pagination.limit - 1, pagination.total);
    info.textContent = `Hiển thị ${start} đến ${end} trên tổng số ${pagination.total} đánh giá`;

    const paginationEl = document.getElementById('pagination-controls').querySelector('ul');
    let html = '';

    // Nút trước
    html += `
        <li class="page-item ${pagination.page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadReviews(${pagination.page - 1})">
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
                    <a class="page-link" href="javascript:void(0);" onclick="loadReviews(${i})">${i}</a>
                </li>
            `;
        } else if (i === pagination.page - 3 || i === pagination.page + 3) {
            html += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
        }
    }

    // Nút sau
    html += `
        <li class="page-item ${pagination.page === pagination.total_pages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadReviews(${pagination.page + 1})">
                <i class="bx bx-chevrons-right"></i>
            </a>
        </li>
    `;

    paginationEl.innerHTML = html;
}

// Load danh sách sản phẩm cho filter
function loadProducts() {
    fetch('/api/reviews.php?action=products')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const select = document.getElementById('productFilter');
                
                if (data.data && data.data.length > 0) {
                    const options = data.data.map(product => 
                        `<option value="${product.product_id}">${product.name}</option>`
                    ).join('');
                    select.innerHTML += options;
                }
            }
        })
        .catch(error => {
            console.error("Lỗi khi tải danh sách sản phẩm:", error);
        });
}

// Xem chi tiết đánh giá
function viewReviewDetail(reviewId) {
    currentReviewId = reviewId;
    
    fetch(`/api/reviews.php?action=detail&review_id=${reviewId}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const review = data.data;
                
                // Hiển thị thông tin sản phẩm
                document.getElementById('detail-product-name').textContent = review.product_name;
                document.getElementById('detail-product-variant').textContent = review.variant_name || '';
                
                const productImage = review.product_image 
                    ? review.product_image 
                    : '/assets/img/elements/no-image.jpg';
                document.getElementById('detail-product-image').src = productImage;
                
                // Hiển thị thông tin người đánh giá
                document.getElementById('detail-reviewer').textContent = review.user_name;
                
                // Hiển thị rating bằng sao
                const stars = Array(5).fill('<i class="bx bx-star"></i>').fill('<i class="bx bxs-star"></i>', 0, review.rating).join('');
                document.getElementById('detail-rating').innerHTML = stars;
                
                // Hiển thị ngày đánh giá
                document.getElementById('detail-date').textContent = formatDate(review.created_at);
                
                // Hiển thị trạng thái
                const statusText = {
                    'pending': 'Chờ duyệt',
                    'approved': 'Đã duyệt',
                    'rejected': 'Đã từ chối'
                };
                const statusElement = document.getElementById('detail-status');
                statusElement.textContent = statusText[review.status];
                statusElement.className = `badge status-badge ${review.status}`;
                
                // Hiển thị link đơn hàng nếu có
                if (review.order_id) {
                    document.getElementById('detail-order-link').href = `/views/admin/pages/orders/detail.php?id=${review.order_id}`;
                    document.getElementById('detail-order-link').style.display = 'inline';
                } else {
                    document.getElementById('detail-order-link').style.display = 'none';
                }
                
                // Hiển thị tiêu đề và nội dung
                document.getElementById('detail-title').textContent = review.title || 'Không có tiêu đề';
                document.getElementById('detail-content').textContent = review.content || 'Không có nội dung';
                
                // Hiển thị hình ảnh
                const imagesContainer = document.getElementById('detail-images');
                imagesContainer.innerHTML = '';
                
                if (review.images) {
                    const images = review.images.split(',');
                    images.forEach(image => {
                        if (!image.trim()) return;
                        
                        const imgElement = document.createElement('img');
                        imgElement.src = image;
                        imgElement.className = 'review-image';
                        imgElement.onclick = () => previewImage(image);
                        imagesContainer.appendChild(imgElement);
                    });
                }
                
                // Hiển thị/ẩn nút duyệt/từ chối tùy theo trạng thái
                const approveBtn = document.getElementById('approveBtn');
                const rejectBtn = document.getElementById('rejectBtn');
                
                if (review.status === 'pending') {
                    approveBtn.style.display = 'block';
                    rejectBtn.style.display = 'block';
                } else if (review.status === 'approved') {
                    approveBtn.style.display = 'none';
                    rejectBtn.style.display = 'block';
                } else if (review.status === 'rejected') {
                    approveBtn.style.display = 'block';
                    rejectBtn.style.display = 'none';
                }
                
                // Thiết lập sự kiện cho nút duyệt/từ chối
                approveBtn.onclick = () => updateReviewStatus(reviewId, 'approved');
                rejectBtn.onclick = () => updateReviewStatus(reviewId, 'rejected');
                
                // Hiển thị modal
                reviewDetailModal.show();
            } else {
                throw new Error(data.message || 'Không thể tải thông tin đánh giá');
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

// Xem trước hình ảnh
function previewImage(imageUrl) {
    document.getElementById('preview-image').src = imageUrl;
    imagePreviewModal.show();
}

// Cập nhật trạng thái đánh giá
function updateReviewStatus(reviewId, status) {
    fetch('/api/reviews.php?action=update-status', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ review_id: reviewId, status: status })
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            // Đóng modal
            reviewDetailModal.hide();
            
            // Hiển thị thông báo thành công
            Swal.fire({
                icon: 'success',
                title: 'Thành công',
                text: data.message,
                timer: 1500,
                showConfirmButton: false
            });
            
            // Tải lại danh sách
            loadReviews(currentPage);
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

// Xóa đánh giá
function deleteReview(reviewId) {
    Swal.fire({
        title: 'Xác nhận xóa',
        text: 'Bạn có chắc chắn muốn xóa đánh giá này? Hành động này không thể hoàn tác!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Xóa',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('/api/reviews.php?action=delete', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ review_id: reviewId })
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
                    loadReviews(currentPage);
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

// Cập nhật hàm xử lý duyệt tất cả đánh giá
function approveAllPending() {
    Swal.fire({
        title: 'Xác nhận',
        text: 'Bạn có chắc muốn duyệt tất cả đánh giá đang chờ không?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Xác nhận',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Đang xử lý',
                text: 'Vui lòng đợi trong giây lát...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            fetch('/api/reviews.php?action=approve-all-pending', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'}
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Thành công',
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    });
                    
                    // Tải lại danh sách
                    loadReviews(currentPage);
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

// Thêm listener khi trang được tải
document.addEventListener('DOMContentLoaded', function() {
    // Load danh sách sản phẩm cho filter
    loadProducts();
    
    // Listener cho tìm kiếm
    document.getElementById('searchInput').addEventListener('input', debounce(() => loadReviews(1), 500));
    
    // Listener cho các filter
    document.getElementById('productFilter').addEventListener('change', () => loadReviews(1));
    document.getElementById('ratingFilter').addEventListener('change', () => loadReviews(1));
    document.getElementById('statusFilter').addEventListener('change', () => loadReviews(1));
    
    // Tải danh sách đánh giá khi trang được tải
    loadReviews(1);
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