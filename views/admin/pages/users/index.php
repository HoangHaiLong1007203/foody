<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: /views/admin/auth/login.php');
    exit();
}

$pageTitle = "Quản Lý Người Dùng";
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
    .inactive { background-color: #ffab7b; color: #663c00; }
    .banned { background-color: #ff8389; color: #6b0007; }
    
    .role-badge {
        text-transform: capitalize;
        padding: 4px 6px;
        font-size: 0.75rem;
        font-weight: 500;
        border-radius: 4px;
    }
    
    .admin { background-color: #e7f2ff; color: #0057b7; }
    .staff { background-color: #e2f5ed; color: #007057; }
    .customer { background-color: #f2f2f2; color: #555; }
    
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
    
    .avatar-sm {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
    }
    
    .avatar-lg {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        object-fit: cover;
    }
    
    .avatar-wrapper {
        position: relative;
        display: inline-block;
    }
    
    .avatar-upload {
        position: absolute;
        bottom: 0;
        right: 0;
        background-color: rgba(0,0,0,0.6);
        color: white;
        border-radius: 50%;
        width: 28px;
        height: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    
    .filter-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        font-size: 10px;
        padding: 2px 5px;
    }
    
    .user-dashboard {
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
</style>

<!-- Layout page -->
<div class="layout-page">
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/navbar.php'; ?>

    <!-- Content wrapper -->
    <div class="content-wrapper">
        <!-- Content -->
        <div class="container-xxl flex-grow-1 container-p-y">
            <!-- User Dashboard Summary Stats -->
            <div class="row user-dashboard">
                <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                    <div class="card summary-card bg-primary bg-opacity-10">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h5 class="card-title mb-1 text-nowrap">Tổng người dùng</h5>
                                    <h3 class="mb-2 fw-bold" id="total-users">0</h3>
                                    <small class="text-muted" id="total-users-change">+0% so với tháng trước</small>
                                </div>
                                <div class="avatar avatar-lg bg-primary bg-opacity-25 rounded">
                                    <i class="bx bx-user text-primary fs-2"></i>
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
                                    <h5 class="card-title mb-1 text-nowrap">Người dùng mới</h5>
                                    <h3 class="mb-2 fw-bold" id="new-users">0</h3>
                                    <small class="text-muted" id="new-users-change">trong 30 ngày qua</small>
                                </div>
                                <div class="avatar avatar-lg bg-info bg-opacity-25 rounded">
                                    <i class="bx bx-user-plus text-info fs-2"></i>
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
                                    <h5 class="card-title mb-1 text-nowrap">Tài khoản không hoạt động</h5>
                                    <h3 class="mb-2 fw-bold" id="inactive-users">0</h3>
                                    <small class="text-muted" id="inactive-users-change">cần xem xét</small>
                                </div>
                                <div class="avatar avatar-lg bg-warning bg-opacity-25 rounded">
                                    <i class="bx bx-user-x text-warning fs-2"></i>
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
                                    <h5 class="card-title mb-1 text-nowrap">Đang online</h5>
                                    <h3 class="mb-2 fw-bold" id="online-users">0</h3>
                                    <small class="text-muted" id="online-users-change">người dùng online</small>
                                </div>
                                <div class="avatar avatar-lg bg-success bg-opacity-25 rounded">
                                    <i class="bx bx-user-check text-success fs-2"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Quản Lý Người Dùng</h5>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetUserForm()">
                        <i class="bx bx-user-plus me-1"></i> Thêm Người Dùng
                    </button>
                </div>

                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input type="text" class="form-control" id="searchInput" placeholder="Tìm theo tên, username, email, số điện thoại...">
                                <button class="btn btn-outline-primary" type="button" onclick="loadUsers(1)">Tìm kiếm</button>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="position-relative">
                                <select class="form-select" id="roleFilter" onchange="loadUsers(1)">
                                    <option value="">Tất cả vai trò</option>
                                    <option value="admin">Admin</option>
                                    <option value="staff">Nhân viên</option>
                                    <option value="customer">Khách hàng</option>
                                </select>
                                <span class="badge bg-danger filter-badge d-none" id="roleFilterBadge">!</span>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="position-relative">
                                <select class="form-select" id="statusFilter" onchange="loadUsers(1)">
                                    <option value="">Tất cả trạng thái</option>
                                    <option value="active">Đang hoạt động</option>
                                    <option value="inactive">Không hoạt động</option>
                                    <option value="banned">Đã khóa</option>
                                </select>
                                <span class="badge bg-danger filter-badge d-none" id="statusFilterBadge">!</span>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="5%">#</th>
                                    <th width="30%">Tên & Thông tin liên hệ</th>
                                    <th width="15%">Tài khoản</th>
                                    <th width="10%">Vai trò</th>
                                    <th width="10%">Đăng nhập</th>
                                    <th width="10%">Trạng thái</th>
                                    <th width="15%">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="usersTable">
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

            <!-- User Modal -->
            <div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="userModalTitle">Thêm Người Dùng</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <form id="userForm">
                                <input type="hidden" id="user_id" name="user_id" value="">
                                
                                <div class="row mb-4">
                                    <div class="col-md-12 text-center">
                                        <div class="avatar-wrapper mb-3">
                                            <img src="/assets/img/avatars/default.png" id="avatar-preview" class="avatar-lg" alt="Avatar">
                                            <div class="avatar-upload" onclick="document.getElementById('avatar').click()">
                                                <i class="bx bx-camera"></i>
                                            </div>
                                            <input type="file" id="avatar" name="avatar" style="display: none;" accept="image/*" onchange="previewAvatar(this)">
                                        </div>
                                        <small class="text-muted">Nhấp vào biểu tượng máy ảnh để tải lên ảnh đại diện</small>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="first_name">Họ <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="first_name" name="first_name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="last_name">Tên <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="last_name" name="last_name" required>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="email">Email <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" id="email" name="email" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="phone">Số điện thoại</label>
                                        <input type="text" class="form-control" id="phone" name="phone">
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="username">Tên đăng nhập <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="username" name="username" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="password" id="passwordLabel">Mật khẩu <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="password" name="password" required>
                                            <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility()">
                                                <i class="bx bx-hide" id="password-icon"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label" for="gender">Giới tính</label>
                                        <select class="form-select" id="gender" name="gender">
                                            <option value="male">Nam</option>
                                            <option value="female">Nữ</option>
                                            <option value="other">Khác</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="birthday">Ngày sinh</label>
                                        <input type="date" class="form-control" id="birthday" name="birthday">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="role">Vai trò <span class="text-danger">*</span></label>
                                        <select class="form-select" id="role" name="role" required>
                                            <option value="customer">Khách hàng</option>
                                            <option value="staff">Nhân viên</option>
                                            <option value="admin">Admin</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label" for="status">Trạng thái</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="active">Đang hoạt động</option>
                                        <option value="inactive">Không hoạt động</option>
                                        <option value="banned">Đã khóa</option>
                                    </select>
                                </div>
                                
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="verify_email" name="verify_email">
                                    <label class="form-check-label" for="verify_email">Xác thực email ngay</label>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                            <button type="button" class="btn btn-primary" onclick="saveUser()">Lưu</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Detail Modal -->
            <div class="modal fade" id="userDetailModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Chi Tiết Người Dùng</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" id="userDetailContent">
                            <div class="text-center mb-4">
                                <img src="/assets/img/avatars/default.png" id="detail-avatar" class="avatar-lg mb-3" alt="Avatar">
                                <h4 id="detail-full-name">Họ Tên Người Dùng</h4>
                                <span class="badge role-badge customer" id="detail-role">Khách hàng</span>
                                <span class="badge status-badge active" id="detail-status">Đang hoạt động</span>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="fw-semibold"><i class="bx bx-user text-primary me-1"></i> Thông Tin Cá Nhân</h6>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Tên đăng nhập:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-username"></p>
                                        </div>
                                    </div>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Email:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-email"></p>
                                        </div>
                                    </div>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Số điện thoại:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-phone"></p>
                                        </div>
                                    </div>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Giới tính:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-gender"></p>
                                        </div>
                                    </div>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Ngày sinh:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-birthday"></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fw-semibold"><i class="bx bx-info-circle text-primary me-1"></i> Thông Tin Tài Khoản</h6>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Ngày tạo:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-created-at"></p>
                                        </div>
                                    </div>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Lần cập nhật:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-updated-at"></p>
                                        </div>
                                    </div>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Đăng nhập gần nhất:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-last-login"></p>
                                        </div>
                                    </div>
                                    <div class="mb-3 row">
                                        <label class="col-md-4 col-form-label">Xác thực email:</label>
                                        <div class="col-md-8">
                                            <p class="form-control-plaintext" id="detail-email-verified"></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-3">
                                <div class="col-md-12">
                                    <h6 class="fw-semibold"><i class="bx bx-map text-primary me-1"></i> Địa Chỉ Mặc Định</h6>
                                    <div class="card p-3" id="detail-default-address">
                                        <p class="mb-0 text-muted">Chưa có địa chỉ mặc định</p>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-3" id="permissions-section" style="display: none;">
                                <div class="col-md-12">
                                    <h6 class="fw-semibold"><i class="bx bx-lock text-primary me-1"></i> Quyền Hạn</h6>
                                    <div class="card p-3">
                                        <div id="detail-permissions">
                                            <p class="mb-0 text-muted">Không có quyền đặc biệt</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" onclick="editUser(document.getElementById('detail-user-id').value)">
                                <i class="bx bx-edit me-1"></i> Sửa thông tin
                            </button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                        </div>
                        <!-- Hidden input to store user_id -->
                        <input type="hidden" id="detail-user-id" value="">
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
const userModal = new bootstrap.Modal(document.getElementById('userModal'));
const userDetailModal = new bootstrap.Modal(document.getElementById('userDetailModal'));

// Tải danh sách người dùng
function loadUsers(page = 1) {
    const search = document.getElementById('searchInput').value;
    const role = document.getElementById('roleFilter').value;
    const status = document.getElementById('statusFilter').value;
    
    // Hiển thị badge nếu có bộ lọc
    document.getElementById('roleFilterBadge').classList.toggle('d-none', !role);
    document.getElementById('statusFilterBadge').classList.toggle('d-none', !status);
    
    // Hiển thị trạng thái đang tải
    document.getElementById('usersTable').innerHTML = '<tr><td colspan="7" class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Đang tải...</span></div></td></tr>';
    
    fetch(`/api/users.php?action=list&page=${page}&search=${encodeURIComponent(search)}&role=${role}&status=${status}`)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.status === 'success') {
                const tbody = document.getElementById('usersTable');
                
                if (data.data && data.data.length > 0) {
                    tbody.innerHTML = data.data.map((user, index) => {
                        // Định dạng vai trò
                        const roleText = {
                            'admin': 'Quản trị viên',
                            'staff': 'Nhân viên',
                            'customer': 'Khách hàng'
                        };
                        
                        // Định dạng trạng thái
                        const statusText = {
                            'active': 'Đang hoạt động',
                            'inactive': 'Không hoạt động',
                            'banned': 'Đã khóa'
                        };
                        
                        // Định dạng giới tính
                        const genderText = {
                            'male': 'Nam',
                            'female': 'Nữ',
                            'other': 'Khác'
                        };
                        
                        // Avatar mặc định
                        const avatarUrl = user.avatar 
                            ? user.avatar 
                            : '/assets/img/avatars/default.png';
                        
                        // Tính số thứ tự
                        const displayIndex = (data.pagination.page - 1) * data.pagination.limit + index + 1;
                        
                        // Định dạng thời gian đăng nhập cuối
                        const lastLoginText = user.last_login 
                            ? formatDate(user.last_login) 
                            : 'Chưa đăng nhập';
                        
                        return `
                            <tr>
                                <td>${displayIndex}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="${avatarUrl}" alt="Avatar" class="avatar-sm me-3">
                                        <div>
                                            <div class="fw-semibold">${user.first_name} ${user.last_name}</div>
                                            <div class="text-muted small">
                                                <i class="bx bx-envelope me-1"></i> ${user.email}
                                                ${user.phone ? `<br><i class="bx bx-phone me-1"></i> ${user.phone}` : ''}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold">${user.username}</div>
                                    <span class="text-muted small">${genderText[user.gender] || 'Không xác định'}</span>
                                </td>
                                <td>
                                    <span class="badge ${user.role} role-badge">${roleText[user.role]}</span>
                                </td>
                                <td>
                                    <span class="text-muted small">${lastLoginText}</span>
                                </td>
                                <td>
                                    <span class="badge ${user.status} status-badge">${statusText[user.status]}</span>
                                </td>
                                <td>
                                    <div class="d-flex action-buttons">
                                        <button type="button" class="btn btn-icon btn-sm btn-info me-2" 
                                                onclick="viewUserDetails(${user.user_id})" title="Xem chi tiết">
                                            <i class="bx bx-info-circle"></i>
                                        </button>
                                        <button type="button" class="btn btn-icon btn-sm btn-primary me-2" 
                                                onclick="editUser(${user.user_id})" title="Chỉnh sửa">
                                            <i class="bx bx-edit"></i>
                                        </button>
                                        <div class="dropdown">
                                            <button type="button" class="btn btn-icon btn-sm btn-secondary dropdown-toggle hide-arrow" 
                                                    data-bs-toggle="dropdown" title="Thao tác khác">
                                                <i class="bx bx-dots-vertical-rounded"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-end">
                                                <a class="dropdown-item" href="javascript:void(0);" 
                                                   onclick="changeUserStatus(${user.user_id}, '${user.status === 'active' ? 'inactive' : 'active'}')">
                                                    <i class="bx ${user.status === 'active' ? 'bx-user-x' : 'bx-user-check'} me-1"></i> 
                                                    ${user.status === 'active' ? 'Vô hiệu hóa tài khoản' : 'Kích hoạt tài khoản'}
                                                </a>
                                                <a class="dropdown-item" href="javascript:void(0);" 
                                                   onclick="resetUserPassword(${user.user_id})">
                                                    <i class="bx bx-key me-1"></i> Đặt lại mật khẩu
                                                </a>
                                                ${user.status !== 'banned' ? `
                                                <a class="dropdown-item text-warning" href="javascript:void(0);" 
                                                   onclick="changeUserStatus(${user.user_id}, 'banned')">
                                                    <i class="bx bx-block me-1"></i> Khóa tài khoản
                                                </a>` : ''}
                                                <div class="dropdown-divider"></div>
                                                <a class="dropdown-item text-danger" href="javascript:void(0);" 
                                                   onclick="deleteUser(${user.user_id})">
                                                    <i class="bx bx-trash me-1"></i> Xóa tài khoản
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        `;
                    }).join('');
                } else {
                    // Không tìm thấy người dùng
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center">Không tìm thấy người dùng nào phù hợp với điều kiện tìm kiếm</td></tr>';
                }

                // Cập nhật phân trang
                updatePagination(data.pagination);
                currentPage = page;
                
                // Cập nhật thống kê
                if (data.statistics) {
                    updateUserStatistics(data.statistics);
                }
            } else {
                throw new Error(data.message || 'Đã xảy ra lỗi không xác định');
            }
        })
        .catch(error => {
            console.error("Lỗi khi tải danh sách người dùng:", error);
            document.getElementById('usersTable').innerHTML = 
                `<tr><td colspan="7" class="text-center text-danger">
                    Lỗi tải danh sách người dùng: ${error.message}. Vui lòng thử lại.
                </td></tr>`;
        });
}

// Cập nhật thống kê người dùng
function updateUserStatistics(statistics) {
    document.getElementById('total-users').textContent = statistics.total_users || 0;
    document.getElementById('new-users').textContent = statistics.new_users || 0;
    document.getElementById('inactive-users').textContent = statistics.inactive_users || 0;
    document.getElementById('online-users').textContent = statistics.online_users || 0;
    
    // Cập nhật phần trăm thay đổi
    const growthRate = statistics.growth_rate ? `${statistics.growth_rate > 0 ? '+' : ''}${statistics.growth_rate}%` : '0%';
    document.getElementById('total-users-change').innerHTML = `
        <span class="${statistics.growth_rate > 0 ? 'text-success' : (statistics.growth_rate < 0 ? 'text-danger' : 'text-muted')}">
            <i class="bx ${statistics.growth_rate > 0 ? 'bx-trending-up' : (statistics.growth_rate < 0 ? 'bx-trending-down' : 'bx-minus')}"></i>
            ${growthRate}
        </span> so với tháng trước`;
    
    document.getElementById('new-users-change').textContent = 'trong 30 ngày qua';
    document.getElementById('inactive-users-change').textContent = 'cần xem xét';
    document.getElementById('online-users-change').textContent = 'người dùng online';
}

// Cập nhật phân trang
function updatePagination(pagination) {
    // Cập nhật thông tin
    const info = document.getElementById('pagination-info');
    const start = ((pagination.page - 1) * pagination.limit) + 1;
    const end = Math.min(start + pagination.limit - 1, pagination.total);
    info.textContent = `Hiển thị ${start} đến ${end} trên tổng số ${pagination.total} người dùng`;

    // Cập nhật điều khiển phân trang
    const paginationEl = document.getElementById('pagination-controls').querySelector('ul');
    let html = '';

    // Nút trước
    html += `
        <li class="page-item ${pagination.page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadUsers(${pagination.page - 1})">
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
                    <a class="page-link" href="javascript:void(0);" onclick="loadUsers(${i})">${i}</a>
                </li>
            `;
        } else if (i === pagination.page - 3 || i === pagination.page + 3) {
            html += `<li class="page-item disabled"><a class="page-link">...</a></li>`;
        }
    }

    // Nút sau
    html += `
        <li class="page-item ${pagination.page === pagination.total_pages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="loadUsers(${pagination.page + 1})">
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
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            document.getElementById('avatar-preview').src = e.target.result;
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Hiển thị/ẩn mật khẩu
function togglePasswordVisibility() {
    const passwordInput = document.getElementById('password');
    const passwordIcon = document.getElementById('password-icon');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        passwordIcon.classList.remove('bx-hide');
        passwordIcon.classList.add('bx-show');
    } else {
        passwordInput.type = 'password';
        passwordIcon.classList.remove('bx-show');
        passwordIcon.classList.add('bx-hide');
    }
}

// Reset form người dùng
function resetUserForm() {
    document.getElementById('userModalTitle').textContent = 'Thêm Người Dùng';
    document.getElementById('userForm').reset();
    document.getElementById('user_id').value = '';
    document.getElementById('avatar-preview').src = '/assets/img/avatars/default.png';
    
    // Hiển thị trường mật khẩu là bắt buộc
    document.getElementById('password').required = true;
    document.getElementById('passwordLabel').innerHTML = 'Mật khẩu <span class="text-danger">*</span>';
}

// Lưu người dùng
function saveUser() {
    const form = document.getElementById('userForm');
    
    // Kiểm tra hợp lệ
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    // Tạo FormData object để xử lý cả dữ liệu và file
    const formData = new FormData(form);
    
    // Thêm trường xác thực email
    formData.append('verify_email', document.getElementById('verify_email').checked ? '1' : '0');
    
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
    fetch('/api/users.php?action=save', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            // Đóng modal
            userModal.hide();
            
            // Hiển thị thông báo thành công
            Swal.fire({
                icon: 'success',
                title: 'Thành công',
                text: data.message,
                timer: 1500,
                showConfirmButton: false
            });
            
            // Tải lại danh sách
            loadUsers(currentPage);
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

// Chỉnh sửa người dùng
function editUser(userId) {
    fetch(`/api/users.php?action=detail&user_id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                // Đóng modal chi tiết nếu đang mở
                try {
                    const detailModalInstance = bootstrap.Modal.getInstance(document.getElementById('userDetailModal'));
                    if (detailModalInstance) {
                        detailModalInstance.hide();
                    }
                } catch (error) {
                    console.error("Error closing detail modal:", error);
                }
                
                document.getElementById('userModalTitle').textContent = 'Chỉnh Sửa Người Dùng';
                
                const user = data.data;
                document.getElementById('user_id').value = user.user_id;
                document.getElementById('first_name').value = user.first_name;
                document.getElementById('last_name').value = user.last_name;
                document.getElementById('email').value = user.email;
                document.getElementById('phone').value = user.phone || '';
                document.getElementById('username').value = user.username;
                document.getElementById('gender').value = user.gender || 'other';
                document.getElementById('birthday').value = user.birthday ? user.birthday.split(' ')[0] : '';
                document.getElementById('role').value = user.role;
                document.getElementById('status').value = user.status;
                
                // Đặt mật khẩu không bắt buộc khi chỉnh sửa
                document.getElementById('password').required = false;
                document.getElementById('password').value = '';
                document.getElementById('passwordLabel').innerHTML = 'Mật khẩu <small>(để trống nếu không đổi)</small>';
                
                // Hiển thị avatar hiện tại
                if (user.avatar) {
                    document.getElementById('avatar-preview').src = user.avatar;
                } else {
                    document.getElementById('avatar-preview').src = '/assets/img/avatars/default.png';
                }
                
                // Hiển thị modal
                userModal.show();
            } else {
                throw new Error(data.message || 'Không thể tải thông tin người dùng');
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

// Xem chi tiết người dùng
function viewUserDetails(userId) {
    fetch(`/api/users.php?action=detail&user_id=${userId}&include_addresses=1&include_permissions=1`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                const user = data.data;
                
                // Lưu user_id để có thể chỉnh sửa sau
                document.getElementById('detail-user-id').value = user.user_id;
                
                // Hiển thị thông tin cơ bản
                document.getElementById('detail-full-name').textContent = `${user.first_name} ${user.last_name}`;
                
                // Định dạng vai trò
                const roleText = {
                    'admin': 'Quản trị viên',
                    'staff': 'Nhân viên',
                    'customer': 'Khách hàng'
                };
                const roleElement = document.getElementById('detail-role');
                roleElement.textContent = roleText[user.role] || user.role;
                roleElement.className = `badge role-badge ${user.role}`;
                
                // Định dạng trạng thái
                const statusText = {
                    'active': 'Đang hoạt động',
                    'inactive': 'Không hoạt động',
                    'banned': 'Đã khóa'
                };
                const statusElement = document.getElementById('detail-status');
                statusElement.textContent = statusText[user.status] || user.status;
                statusElement.className = `badge status-badge ${user.status}`;
                
                // Hiển thị avatar
                if (user.avatar) {
                    document.getElementById('detail-avatar').src = user.avatar;
                } else {
                    document.getElementById('detail-avatar').src = '/assets/img/avatars/default.png';
                }
                
                // Hiển thị thông tin cá nhân
                document.getElementById('detail-username').textContent = user.username;
                document.getElementById('detail-email').textContent = user.email;
                document.getElementById('detail-phone').textContent = user.phone || 'Chưa cung cấp';
                
                // Định dạng giới tính
                const genderText = {
                    'male': 'Nam',
                    'female': 'Nữ',
                    'other': 'Khác'
                };
                document.getElementById('detail-gender').textContent = genderText[user.gender] || 'Không xác định';
                
                // Định dạng ngày sinh
                document.getElementById('detail-birthday').textContent = user.birthday ? formatDate(user.birthday).split(' ')[0] : 'Chưa cung cấp';
                
                // Hiển thị thông tin tài khoản
                document.getElementById('detail-created-at').textContent = formatDate(user.created_at);
                document.getElementById('detail-updated-at').textContent = formatDate(user.updated_at);
                document.getElementById('detail-last-login').textContent = user.last_login ? formatDate(user.last_login) : 'Chưa đăng nhập';
                document.getElementById('detail-email-verified').textContent = user.email_verified_at ? 'Đã xác thực' : 'Chưa xác thực';
                
                // Hiển thị địa chỉ mặc định
                const addressContainer = document.getElementById('detail-default-address');
                if (user.default_address) {
                    addressContainer.innerHTML = `
                        <div class="fw-semibold">${user.default_address.receiver_name}</div>
                        <div>${user.default_address.receiver_phone}</div>
                        <div>${user.default_address.address_detail}, ${user.default_address.ward}, ${user.default_address.district}, ${user.default_address.province}</div>
                    `;
                } else {
                    addressContainer.innerHTML = '<p class="mb-0 text-muted">Chưa có địa chỉ mặc định</p>';
                }
                
                // Hiển thị quyền hạn nếu là admin hoặc staff
                const permissionsSection = document.getElementById('permissions-section');
                const permissionsContainer = document.getElementById('detail-permissions');
                
                if (user.role === 'admin' || user.role === 'staff') {
                    permissionsSection.style.display = 'block';
                    
                    if (user.permissions && user.permissions.length > 0) {
                        permissionsContainer.innerHTML = user.permissions.map(permission => 
                            `<span class="badge bg-secondary me-1 mb-1">${permission}</span>`
                        ).join('');
                    } else {
                        permissionsContainer.innerHTML = '<p class="mb-0 text-muted">Không có quyền đặc biệt</p>';
                    }
                } else {
                    permissionsSection.style.display = 'none';
                }
                
                // Hiển thị modal
                userDetailModal.show();
            } else {
                throw new Error(data.message || 'Không thể tải thông tin người dùng');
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

// Thay đổi trạng thái người dùng
function changeUserStatus(userId, newStatus) {
    const statusText = {
        'active': 'kích hoạt',
        'inactive': 'vô hiệu hóa',
        'banned': 'khóa'
    };
    
    Swal.fire({
        title: `${newStatus === 'banned' ? 'Khóa' : (newStatus === 'active' ? 'Kích hoạt' : 'Vô hiệu hóa')} tài khoản`,
        text: `Bạn có chắc chắn muốn ${statusText[newStatus]} tài khoản này không?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Xác nhận',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('/api/users.php?action=update-status', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ 
                    user_id: userId, 
                    status: newStatus 
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    loadUsers(currentPage);
                    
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

// Đặt lại mật khẩu
function resetUserPassword(userId) {
    Swal.fire({
        title: 'Đặt lại mật khẩu',
        text: 'Nhập mật khẩu mới cho người dùng này:',
        input: 'password',
        inputAttributes: {
            autocapitalize: 'off',
            autocorrect: 'off',
            minlength: 6
        },
        showCancelButton: true,
        confirmButtonText: 'Đặt lại mật khẩu',
        cancelButtonText: 'Hủy',
        showLoaderOnConfirm: true,
        inputValidator: (value) => {
            if (!value || value.length < 6) {
                return 'Mật khẩu phải có ít nhất 6 ký tự!';
            }
        },
        preConfirm: (password) => {
            return fetch('/api/users.php?action=reset-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    user_id: userId,
                    new_password: password
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status !== 'success') {
                    throw new Error(data.message || 'Đã xảy ra lỗi không xác định');
                }
                return data;
            })
            .catch(error => {
                Swal.showValidationMessage(`Lỗi: ${error.message}`);
            });
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                icon: 'success',
                title: 'Thành công',
                text: 'Mật khẩu đã được đặt lại thành công',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
}

// Xóa người dùng
function deleteUser(userId) {
    Swal.fire({
        title: 'Xóa tài khoản',
        text: 'Bạn có chắc chắn muốn xóa tài khoản này? Hành động này không thể hoàn tác!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Xóa',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('/api/users.php?action=delete', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ user_id: userId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    loadUsers(currentPage);
                    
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
    // Listener cho tìm kiếm
    document.getElementById('searchInput').addEventListener('input', debounce(() => loadUsers(1), 500));
    
    // Tải danh sách người dùng khi trang được tải
    loadUsers(1);
});
</script>
</rewritten_file>