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

$pageTitle = isset($_GET['id']) ? "Chỉnh sửa giá vận chuyển" : "Thêm giá vận chuyển mới";
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/header.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/menu.php';
?>

<style>
.required:after {
    content: " *";
    color: #dc3545;
}
</style>

<!-- Layout page -->
<div class="layout-page">
    <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/navbar.php'; ?>

    <!-- Content wrapper -->
    <div class="content-wrapper">
        <!-- Content -->
        <div class="container-xxl flex-grow-1 container-p-y">
            <form id="shippingRateForm">
                <input type="hidden" name="id" value="<?php echo $_GET['id'] ?? ''; ?>">
                
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><?php echo $pageTitle; ?></h5>
                        <div>
                            <button type="button" class="btn btn-secondary me-2" onclick="history.back()">
                                <i class="bx bx-arrow-back me-1"></i> Quay lại
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="bx bx-save me-1"></i> Lưu
                            </button>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label required">Phương thức vận chuyển</label>
                                            <select class="form-select" name="shipping_method_id" id="shippingMethodId" required>
                                                <option value="">-- Chọn phương thức vận chuyển --</option>
                                                <!-- Will be populated by JS -->
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label required">Tên phương thức vận chuyển</label>
                                            <input type="text" class="form-control" name="name" required>
                                            <small class="text-muted">Ví dụ: Giao hàng tiêu chuẩn - Hà Nội</small>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Khu vực áp dụng</label>
                                            <select class="form-select" name="region" id="regionSelect">
                                                <option value="">-- Chọn khu vực --</option>
                                                <option value="Toàn quốc">Toàn quốc</option>
                                                <optgroup label="Miền Bắc">
                                                    <option value="Hà Nội">Hà Nội</option>
                                                    <option value="Nội thành Hà Nội">Nội thành Hà Nội</option>
                                                    <option value="Ngoại thành Hà Nội">Ngoại thành Hà Nội</option>
                                                    <option value="Miền Bắc">Miền Bắc</option>
                                                </optgroup>
                                                <optgroup label="Miền Trung">
                                                    <option value="Miền Trung">Miền Trung</option>
                                                    <option value="Đà Nẵng">Đà Nẵng</option>
                                                </optgroup>
                                                <optgroup label="Miền Nam">
                                                    <option value="TP.HCM">TP.HCM</option>
                                                    <option value="Nội thành TP.HCM">Nội thành TP.HCM</option>
                                                    <option value="Ngoại thành TP.HCM">Ngoại thành TP.HCM</option>
                                                    <option value="Miền Nam">Miền Nam</option>
                                                </optgroup>
                                                <option value="custom">Khu vực khác (nhập tay)</option>
                                            </select>
                                        </div>
                                        <div class="mb-3" id="customRegionContainer" style="display: none;">
                                            <label class="form-label">Khu vực tùy chỉnh</label>
                                            <input type="text" class="form-control" id="customRegion">
                                            <small class="text-muted">Nhập tên khu vực áp dụng</small>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label required">Trạng thái</label>
                                            <select class="form-select" name="status" required>
                                                <option value="active">Đang áp dụng</option>
                                                <option value="inactive">Tạm ngưng</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label required">Giá vận chuyển (VNĐ)</label>
                                            <input type="number" class="form-control" name="rate" min="0" step="1000" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Giá trị đơn hàng tối thiểu (VNĐ)</label>
                                            <input type="number" class="form-control" name="min_order_amount" min="0" step="1000">
                                            <small class="text-muted">Để trống hoặc 0 nếu không giới hạn</small>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Trọng lượng tối đa (gram)</label>
                                            <input type="number" class="form-control" name="max_weight" min="0" step="100">
                                            <small class="text-muted">Để trống hoặc 0 nếu không giới hạn</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="card">
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label">Điều kiện áp dụng thêm</label>
                                            <textarea class="form-control" name="conditions" rows="4"></textarea>
                                            <small class="text-muted">Các điều kiện khác nếu có (VD: Không áp dụng cho hàng cồng kềnh)</small>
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
document.addEventListener('DOMContentLoaded', function() {
    // Load shipping methods for dropdown
    loadShippingMethods();
    
    // Load shipping rate data if edit mode
    loadShippingRateData();

    // Handle custom region selection
    const regionSelect = document.getElementById('regionSelect');
    const customRegionContainer = document.getElementById('customRegionContainer');
    const customRegion = document.getElementById('customRegion');
    
    if (regionSelect && customRegionContainer && customRegion) {
        regionSelect.addEventListener('change', function() {
            if (this.value === 'custom') {
                customRegionContainer.style.display = 'block';
                customRegion.setAttribute('required', 'required');
            } else {
                customRegionContainer.style.display = 'none';
                customRegion.removeAttribute('required');
            }
        });
    }

    // Form submit handler
    document.getElementById('shippingRateForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Handle custom region if selected
        if (regionSelect && regionSelect.value === 'custom' && customRegion) {
            const regionInput = document.querySelector('input[name="region"]');
            if (!regionInput) {
                // If there's no hidden input for region, create one
                const hiddenRegion = document.createElement('input');
                hiddenRegion.type = 'hidden';
                hiddenRegion.name = 'region';
                hiddenRegion.value = customRegion.value;
                this.appendChild(hiddenRegion);
            } else {
                // If it exists, update its value
                regionInput.value = customRegion.value;
            }
        }
        
        try {
            showLoading();
            
            const formData = new FormData(this);
            
            const response = await fetch('/api/shipping_rates.php?action=save', {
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
                    window.location.href = '/views/admin/pages/shipping/';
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
        } finally {
            hideLoading();
        }
    });
});

// Load shipping methods for dropdown
async function loadShippingMethods() {
    try {
        const response = await fetch('/api/shipping_rates.php?action=get-methods');
        const result = await response.json();
        
        if (result.status === 'success') {
            const methodSelect = document.getElementById('shippingMethodId');
            if (methodSelect) {
                // Clear any existing options except the first one
                while (methodSelect.options.length > 1) {
                    methodSelect.remove(1);
                }
                
                // Add options from API
                result.data.forEach(method => {
                    const option = document.createElement('option');
                    option.value = method.shipping_method_id;
                    option.textContent = `${method.name} (${method.code})`;
                    methodSelect.appendChild(option);
                });
            }
        }
    } catch (error) {
        console.error('Error loading shipping methods:', error);
        Swal.fire({
            icon: 'error',
            title: 'Lỗi',
            text: 'Không thể tải danh sách phương thức vận chuyển'
        });
    }
}

// Load shipping rate data for editing
async function loadShippingRateData() {
    const urlParams = new URLSearchParams(window.location.search);
    const rateId = urlParams.get('id');
    
    if (!rateId) return;
    
    try {
        showLoading();
        
        const response = await fetch(`/api/shipping_rates.php?action=get&id=${rateId}`);
        const result = await response.json();
        
        if (result.status === 'success' && result.data) {
            const data = result.data;
            
            // Fill form fields
            Object.keys(data).forEach(key => {
                if (typeof data[key] === 'undefined' || data[key] === null) return;
                
                const input = document.querySelector(`[name="${key}"]`);
                if (!input) return;
                
                if (input.type === 'checkbox') {
                    input.checked = Boolean(parseInt(data[key]));
                } else {
                    input.value = data[key];
                }
            });
            
            // Handle region selection
            const regionSelect = document.getElementById('regionSelect');
            const customRegionContainer = document.getElementById('customRegionContainer');
            const customRegion = document.getElementById('customRegion');
            
            if (regionSelect && data.region) {
                // Check if the region exists in the predefined options
                let regionFound = false;
                
                for (let i = 0; i < regionSelect.options.length; i++) {
                    if (regionSelect.options[i].value === data.region) {
                        regionSelect.selectedIndex = i;
                        regionFound = true;
                        break;
                    }
                }
                
                // If region is not in the list, set it as custom
                if (!regionFound && customRegionContainer && customRegion) {
                    regionSelect.value = 'custom';
                    customRegionContainer.style.display = 'block';
                    customRegion.value = data.region;
                }
            }
        } else {
            throw new Error(result.message || 'Không thể tải thông tin giá vận chuyển');
        }
    } catch (error) {
        console.error('Error loading shipping rate:', error);
        Swal.fire({
            icon: 'error',
            title: 'Lỗi',
            text: error.message || 'Không thể tải thông tin giá vận chuyển'
        });
    } finally {
        hideLoading();
    }
}

function showLoading() {
    const backdrop = document.querySelector('.content-backdrop');
    if (backdrop) backdrop.classList.add('show');
}

function hideLoading() {
    const backdrop = document.querySelector('.content-backdrop');
    if (backdrop) backdrop.classList.remove('show');
}
</script> 