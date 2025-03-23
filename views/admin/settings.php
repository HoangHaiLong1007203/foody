<?php
session_start();
$pdo = require_once $_SERVER['DOCUMENT_ROOT'] . '/config/database.php';

// Check authentication - using the same approach as your brands/index.php file
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: /views/admin/auth/login.php');
    exit();
}

$successMessage = '';
$errorMessage = '';
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'general';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['general_settings'])) {
        // Process general settings
        $siteName = trim($_POST['site_name']);
        
        // Update site name
        if (!empty($siteName)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO Site_Settings (setting_key, setting_value, setting_group) VALUES ('site_name', ?, 'general') 
                                   ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$siteName, $siteName]);
                $successMessage .= "Site name updated successfully. ";
            } catch (PDOException $e) {
                $errorMessage .= "Error updating site name: " . $e->getMessage() . " ";
            }
        }
        
        // Handle logo upload
        if (isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] == 0) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml', 'image/x-icon'];
            $fileType = $_FILES['site_logo']['type'];
            
            if (in_array($fileType, $allowedTypes)) {
                $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/assets/uploads/';
                
                // Create directory if it doesn't exist
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $fileName = 'logo_' . time() . '_' . basename($_FILES['site_logo']['name']);
                $targetFile = $uploadDir . $fileName;
                $relativeFilePath = '/assets/uploads/' . $fileName;
                
                if (move_uploaded_file($_FILES['site_logo']['tmp_name'], $targetFile)) {
                    try {
                        $stmt = $pdo->prepare("INSERT INTO Site_Settings (setting_key, setting_value, setting_group) VALUES ('site_logo', ?, 'general') 
                                           ON DUPLICATE KEY UPDATE setting_value = ?");
                        $stmt->execute([$relativeFilePath, $relativeFilePath]);
                        $successMessage .= "Logo updated successfully. ";
                    } catch (PDOException $e) {
                        $errorMessage .= "Error updating logo in database: " . $e->getMessage() . " ";
                    }
                } else {
                    $errorMessage .= "Error uploading file. ";
                }
            } else {
                $errorMessage .= "Invalid file type. Allowed types: JPG, PNG, GIF, SVG, ICO. ";
            }
        }
        
        $activeTab = 'general';
    } 
    elseif (isset($_POST['banner_settings'])) {
        // Process banner settings
        $activeTab = 'banners';
        
        // Get the number of banners from the form
        $bannerCount = isset($_POST['banner_count']) ? (int)$_POST['banner_count'] : 2;
        
        // Update banner count setting
        try {
            $stmt = $pdo->prepare("INSERT INTO Site_Settings (setting_key, setting_value, setting_group) VALUES ('hero_banner_count', ?, 'banners') 
                               ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$bannerCount, $bannerCount]);
        } catch (PDOException $e) {
            $errorMessage .= "Error updating banner count: " . $e->getMessage() . " ";
        }
        
        // Banner settings to update (excluding images for now)
        $bannerSettings = [];
        
        // Process all banners based on count
        for ($i = 1; $i <= $bannerCount; $i++) {
            $bannerSettings["hero_banner_{$i}_title"] = $_POST["hero_banner_{$i}_title"] ?? '';
            $bannerSettings["hero_banner_{$i}_subtitle"] = $_POST["hero_banner_{$i}_subtitle"] ?? '';
            $bannerSettings["hero_banner_{$i}_badge"] = $_POST["hero_banner_{$i}_badge"] ?? '';
        }
        
        // Update banner text settings
        foreach ($bannerSettings as $key => $value) {
            try {
                $stmt = $pdo->prepare("INSERT INTO Site_Settings (setting_key, setting_value, setting_group) VALUES (?, ?, 'banners') 
                                       ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->execute([$key, $value, $value]);
            } catch (PDOException $e) {
                $errorMessage .= "Error updating {$key}: " . $e->getMessage() . " ";
            }
        }
        
        // Handle banner image uploads
        for ($i = 1; $i <= $bannerCount; $i++) {
            $settingKey = "hero_banner_{$i}_image";
            $fileKey = "hero_banner_{$i}_image";
            
            if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] == 0) {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $fileType = $_FILES[$fileKey]['type'];
                
                if (in_array($fileType, $allowedTypes)) {
                    $uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/assets/uploads/banners/';
                    
                    // Create directory if it doesn't exist
                    if (!file_exists($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    
                    $fileName = 'banner_' . time() . '_' . $i . '_' . basename($_FILES[$fileKey]['name']);
                    $targetFile = $uploadDir . $fileName;
                    $relativeFilePath = '/assets/uploads/banners/' . $fileName;
                    
                    if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $targetFile)) {
                        try {
                            $stmt = $pdo->prepare("INSERT INTO Site_Settings (setting_key, setting_value, setting_group) VALUES (?, ?, 'banners') 
                                               ON DUPLICATE KEY UPDATE setting_value = ?");
                            $stmt->execute([$settingKey, $relativeFilePath, $relativeFilePath]);
                            $successMessage .= "Banner {$i} image updated successfully. ";
                        } catch (PDOException $e) {
                            $errorMessage .= "Error updating banner {$i} image in database: " . $e->getMessage() . " ";
                        }
                    } else {
                        $errorMessage .= "Error uploading banner {$i} image. ";
                    }
                } else {
                    $errorMessage .= "Invalid file type for banner {$i}. Allowed types: JPG, PNG, GIF, WEBP. ";
                }
            }
        }
        
        if (empty($errorMessage)) {
            $successMessage = "Banner settings updated successfully.";
        }
    }
}

// Get current settings
$settings = [];

try {
    $settingsQuery = $pdo->query("SELECT setting_key, setting_value, setting_group FROM Site_Settings");
    while ($row = $settingsQuery->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    $errorMessage .= "Error fetching settings: " . $e->getMessage();
}

// Default values if not found in database
$defaultSettings = [
    'site_name' => 'WebSaler',
    'site_logo' => '/assets/admin/img/favicon/favicon.ico',
    'hero_banner_count' => '2', // Default number of banners
    'hero_banner_1_image' => '/assets/img/banners/hero-1.jpg',
    'hero_banner_1_title' => 'Linh kiện máy tính <br>chất lượng cao',
    'hero_banner_1_subtitle' => 'Khám phá các linh kiện máy tính cao cấp với hiệu suất vượt trội và độ bền cao',
    'hero_banner_1_badge' => 'Wistron 2025',
    'hero_banner_2_image' => '/assets/img/banners/hero-2.jpg',
    'hero_banner_2_title' => 'Nâng cấp Gaming <br>tối ưu hiệu suất',
    'hero_banner_2_subtitle' => 'Linh kiện cao cấp dành cho game thủ với hiệu năng xử lý mạnh mẽ và làm mát hiệu quả',
    'hero_banner_2_badge' => 'Ưu đãi đặc biệt',
    // Adding defaults for banner 3
    'hero_banner_3_image' => '/assets/img/banners/hero-3.jpg',
    'hero_banner_3_title' => 'Linh kiện mới nhất <br>công nghệ hàng đầu',
    'hero_banner_3_subtitle' => 'Trải nghiệm hiệu suất vượt trội với các linh kiện thế hệ mới nhất',
    'hero_banner_3_badge' => 'Mới ra mắt'
];

// Merge defaults with actual settings
foreach ($defaultSettings as $key => $value) {
    if (!isset($settings[$key])) {
        $settings[$key] = $value;
    }
}

// Get banner count
$bannerCount = isset($settings['hero_banner_count']) ? (int)$settings['hero_banner_count'] : 2;
if ($bannerCount < 1) $bannerCount = 1; // Ensure at least 1 banner
if ($bannerCount > 5) $bannerCount = 5; // Limit to 5 banners max for UI reasons

$pageTitle = "Site Settings";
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
            <h4 class="fw-bold py-3 mb-4">Site Settings</h4>

            <?php if (!empty($successMessage)): ?>
                <div class="alert alert-success alert-dismissible" role="alert">
                    <?php echo $successMessage; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-danger alert-dismissible" role="alert">
                    <?php echo $errorMessage; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-12">
                    <div class="card mb-4">
                        <div class="card-header">
                            <ul class="nav nav-tabs card-header-tabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link <?php echo $activeTab == 'general' ? 'active' : ''; ?>" 
                                    href="#general" data-bs-toggle="tab" role="tab">
                                    <i class="bx bx-cog me-1"></i> General Settings
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link <?php echo $activeTab == 'banners' ? 'active' : ''; ?>" 
                                    href="#banners" data-bs-toggle="tab" role="tab">
                                    <i class="bx bx-image me-1"></i> Banner Settings
                                    </a>
                                </li>
                            </ul>
                        </div>
                        
                        <div class="card-body">
                            <div class="tab-content">
                                <!-- General Settings Tab -->
                                <div class="tab-pane fade <?php echo $activeTab == 'general' ? 'show active' : ''; ?>" id="general" role="tabpanel">
                                    <h5 class="card-title">General Settings</h5>
                                    <p class="card-subtitle text-muted mb-3">Manage website name and logo</p>
                                    
                                    <form method="POST" enctype="multipart/form-data">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="site_name" class="form-label">Site Name</label>
                                                    <input type="text" class="form-control" id="site_name" name="site_name" 
                                                        value="<?php echo htmlspecialchars($settings['site_name']); ?>" required>
                                                    <div class="form-text">This name will be displayed in the browser title, tab title, and throughout the website.</div>
                                                </div>

                                                <div class="mb-3">
                                                    <label for="site_logo" class="form-label">Site Logo/Favicon</label>
                                                    <div class="input-group">
                                                        <input class="form-control" type="file" id="site_logo" name="site_logo">
                                                        <button class="btn btn-outline-secondary" type="button" id="preview-favicon-btn">Preview</button>
                                                    </div>
                                                    <div class="form-text">Recommended size: 32x32px or 64x64px. Supported formats: JPG, PNG, GIF, SVG, ICO.</div>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Current Logo</label>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo htmlspecialchars($settings['site_logo']); ?>" alt="Current Logo" id="current-logo"
                                                            style="max-width: 64px; max-height: 64px;" class="border p-1 me-3">
                                                        <span class="text-muted small">This icon appears in browser tabs and bookmarks</span>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6 border-start">
                                                <div class="mb-4">
                                                    <h6 class="fw-semibold mb-3">Browser Appearance Preview</h6>
                                                    <div class="browser-preview">
                                                        <div class="browser-header">
                                                            <div class="browser-actions">
                                                                <span class="browser-action"></span>
                                                                <span class="browser-action"></span>
                                                                <span class="browser-action"></span>
                                                            </div>
                                                            <div class="browser-tab">
                                                                <img src="<?php echo htmlspecialchars($settings['site_logo']); ?>" class="browser-favicon" alt="" id="preview-favicon">
                                                                <span class="browser-title" id="preview-title"><?php echo htmlspecialchars($settings['site_name']); ?></span>
                                                            </div>
                                                            <div class="browser-address">
                                                                <i class='bx bx-lock-alt'></i>
                                                                <span>www.yourdomain.com</span>
                                                            </div>
                                                        </div>
                                                        <div class="browser-content">
                                                            <div class="browser-site-header">
                                                                <img src="<?php echo htmlspecialchars($settings['site_logo']); ?>" class="browser-site-logo" alt="" id="preview-logo">
                                                                <span class="browser-site-name" id="preview-site-name"><?php echo htmlspecialchars($settings['site_name']); ?></span>
                                                            </div>
                                                            <div class="browser-page-content">
                                                                <div class="browser-page-title">Trang chủ</div>
                                                                <div class="browser-page-element"></div>
                                                                <div class="browser-page-element"></div>
                                                                <div class="browser-page-element browser-page-element-small"></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="mt-3 text-center fst-italic text-muted small">
                                                        Preview of how your site will appear in browsers and bookmarks
                                                    </div>
                                                </div>
                                                
                                                <div class="mt-4">
                                                    <div class="alert alert-primary d-flex" role="alert">
                                                        <span class="alert-icon text-primary me-2">
                                                            <i class="bx bx-info-circle fs-5"></i>
                                                        </span>
                                                        <div>
                                                            <h6 class="alert-heading mb-1">Did you know?</h6>
                                                            <p class="mb-0">A consistent brand identity with a professional favicon increases brand recognition by up to 80% and improves user trust.</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="alert alert-info mt-3">
                                            <div class="d-flex">
                                                <i class='bx bx-info-circle fs-4 me-2'></i>
                                                <div>
                                                    <strong>About Website Branding</strong>
                                                    <p class="mb-0">The site name and logo you set here will appear in browser tabs, bookmarks, and throughout your website. A consistent brand identity helps visitors recognize and remember your site.</p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mt-4">
                                            <input type="hidden" name="general_settings" value="1">
                                            <button type="submit" class="btn btn-primary">
                                                <i class='bx bx-save me-1'></i> Save General Settings
                                            </button>
                                        </div>
                                    </form>
                                </div>
                                
                                <!-- Banner Settings Tab -->
                                <div class="tab-pane fade <?php echo $activeTab == 'banners' ? 'show active' : ''; ?>" id="banners" role="tabpanel">
                                    <h5 class="card-title">Banner Settings</h5>
                                    <p class="card-subtitle text-muted mb-3">Manage home page banner images and content</p>
                                    
                                    <form method="POST" enctype="multipart/form-data">
                                        <div class="mb-4">
                                            <label for="banner_count" class="form-label">Number of Banners</label>
                                            <select class="form-select" id="banner_count" name="banner_count">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <option value="<?php echo $i; ?>" <?php echo $bannerCount == $i ? 'selected' : ''; ?>><?php echo $i; ?> Banner<?php echo $i > 1 ? 's' : ''; ?></option>
                                                <?php endfor; ?>
                                            </select>
                                            <div class="form-text">Choose how many banners to display in the homepage slider</div>
                                        </div>
                                        
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <div class="card mb-4 banner-form-card" id="banner-<?php echo $i; ?>" <?php if ($i > $bannerCount) echo 'style="display:none;"'; ?>>
                                            <div class="card-header bg-light">
                                                <h6 class="mb-0">Banner <?php echo $i; ?></h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label for="hero_banner_<?php echo $i; ?>_image" class="form-label">Banner Image</label>
                                                            <input class="form-control" type="file" id="hero_banner_<?php echo $i; ?>_image" name="hero_banner_<?php echo $i; ?>_image">
                                                            <div class="form-text">Recommended size: 1920x600px. Supported formats: JPG, PNG, GIF, WEBP.</div>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label">Current Banner Image</label>
                                                            <div>
                                                                <?php
                                                                $bannerImageKey = "hero_banner_{$i}_image";
                                                                $bannerImagePath = isset($settings[$bannerImageKey]) ? $settings[$bannerImageKey] : ($i <= 3 ? $defaultSettings[$bannerImageKey] : '/assets/img/banners/hero-default.jpg');
                                                                ?>
                                                                <img src="<?php echo htmlspecialchars($bannerImagePath); ?>" 
                                                                    alt="Banner <?php echo $i; ?>" class="img-fluid border" style="max-height: 150px;">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="col-md-6">
                                                        <div class="mb-3">
                                                            <label for="hero_banner_<?php echo $i; ?>_badge" class="form-label">Banner Badge</label>
                                                            <?php
                                                            $badgeKey = "hero_banner_{$i}_badge";
                                                            $badgeValue = isset($settings[$badgeKey]) ? $settings[$badgeKey] : ($i <= 3 ? $defaultSettings[$badgeKey] : 'Banner Badge ' . $i);
                                                            ?>
                                                            <input type="text" class="form-control" id="hero_banner_<?php echo $i; ?>_badge" name="hero_banner_<?php echo $i; ?>_badge" 
                                                                value="<?php echo htmlspecialchars($badgeValue); ?>">
                                                            <div class="form-text">Small text displayed above the title</div>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label for="hero_banner_<?php echo $i; ?>_title" class="form-label">Banner Title</label>
                                                            <?php
                                                            $titleKey = "hero_banner_{$i}_title";
                                                            $titleValue = isset($settings[$titleKey]) ? $settings[$titleKey] : ($i <= 3 ? $defaultSettings[$titleKey] : 'Banner Title ' . $i);
                                                            ?>
                                                            <textarea class="form-control" id="hero_banner_<?php echo $i; ?>_title" name="hero_banner_<?php echo $i; ?>_title" rows="2"><?php echo htmlspecialchars($titleValue); ?></textarea>
                                                            <div class="form-text">Main heading of the banner. Use &lt;br&gt; for line breaks.</div>
                                                        </div>
                                                        
                                                        <div class="mb-3">
                                                            <label for="hero_banner_<?php echo $i; ?>_subtitle" class="form-label">Banner Subtitle</label>
                                                            <?php
                                                            $subtitleKey = "hero_banner_{$i}_subtitle";
                                                            $subtitleValue = isset($settings[$subtitleKey]) ? $settings[$subtitleKey] : ($i <= 3 ? $defaultSettings[$subtitleKey] : 'Banner subtitle description text goes here');
                                                            ?>
                                                            <textarea class="form-control" id="hero_banner_<?php echo $i; ?>_subtitle" name="hero_banner_<?php echo $i; ?>_subtitle" rows="3"><?php echo htmlspecialchars($subtitleValue); ?></textarea>
                                                            <div class="form-text">Descriptive text displayed below the title</div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endfor; ?>

                                        <div class="mt-4">
                                            <input type="hidden" name="banner_settings" value="1">
                                            <button type="submit" class="btn btn-primary">Save Banner Settings</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- / Content -->

        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/views/admin/layouts/footer.php'; ?>
    </div>
</div>

<style>
/* Browser preview styles */
.browser-preview {
    border: 1px solid #dee2e6;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    background: #fff;
    transition: all 0.3s;
}

.browser-preview:hover {
    box-shadow: 0 6px 16px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}

.browser-header {
    background: #f1f3f5;
    padding: 8px 12px;
    border-bottom: 1px solid #dee2e6;
}

.browser-actions {
    display: inline-flex;
    gap: 6px;
    margin-right: 12px;
}

.browser-action {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    display: inline-block;
}

.browser-action:nth-child(1) {
    background-color: #ff6058;
}

.browser-action:nth-child(2) {
    background-color: #ffbd2e;
}

.browser-action:nth-child(3) {
    background-color: #28ca41;
}

.browser-tab {
    display: inline-flex;
    align-items: center;
    background: #e9ecef;
    padding: 4px 12px;
    border-radius: 4px 4px 0 0;
    font-size: 13px;
    max-width: 180px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    box-shadow: 0 -2px 5px rgba(0,0,0,0.05);
    border: 1px solid #dee2e6;
    border-bottom: none;
}

.browser-favicon {
    width: 16px;
    height: 16px;
    margin-right: 6px;
    object-fit: contain;
}

.browser-title {
    font-size: 12px;
    color: #495057;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto;
}

.browser-address {
    margin-top: 6px;
    background: #fff;
    border-radius: 4px;
    padding: 4px 8px;
    font-size: 12px;
    color: #495057;
    display: flex;
    align-items: center;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}

.browser-address i {
    color: #198754;
    margin-right: 5px;
    font-size: 14px;
}

.browser-content {
    padding: 20px;
    min-height: 160px;
}

.browser-site-header {
    display: flex;
    align-items: center;
    padding-bottom: 12px;
    border-bottom: 1px solid #e9ecef;
    margin-bottom: 15px;
}

.browser-site-logo {
    width: 24px;
    height: 24px;
    margin-right: 8px;
    object-fit: contain;
}

.browser-site-name {
    font-weight: 600;
    color: var(--bs-primary);
}

.browser-page-content {
    padding-top: 10px;
}

.browser-page-title {
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 12px;
    color: #333;
}

.browser-page-element {
    height: 8px;
    background-color: #e9ecef;
    border-radius: 4px;
    margin-bottom: 8px;
    width: 100%;
}

.browser-page-element-small {
    width: 70%;
}

/* Enhanced tabs */
.nav-tabs .nav-link {
    border: none;
    border-bottom: 2px solid transparent;
    padding: 0.75rem 1rem;
    font-weight: 500;
    color: #6c757d;
    transition: all 0.2s ease;
}

.nav-tabs .nav-link:hover {
    border-color: rgba(var(--bs-primary-rgb), 0.3);
    color: var(--bs-primary);
    background-color: rgba(var(--bs-primary-rgb), 0.05);
}

.nav-tabs .nav-link.active {
    border-color: var(--bs-primary);
    color: var(--bs-primary);
    font-weight: 600;
    background-color: rgba(var(--bs-primary-rgb), 0.08);
}

/* Better form inputs */
.form-control:focus {
    box-shadow: 0 0 0 0.25rem rgba(var(--bs-primary-rgb), 0.25);
}

.form-label {
    font-weight: 500;
}

/* Input animation effect */
.form-control {
    transition: all 0.2s ease-in-out;
}

.form-control:focus {
    transform: translateY(-2px);
}

/* Current logo preview */
#current-logo {
    transition: all 0.3s;
    cursor: pointer;
}

#current-logo:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

/* File input styling */
.input-group .form-control:not(:last-child) {
    border-top-right-radius: 0;
    border-bottom-right-radius: 0;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Banner count change handler
    const bannerCountSelect = document.getElementById('banner_count');
    const bannerCards = document.querySelectorAll('.banner-form-card');
    
    if (bannerCountSelect) {
        bannerCountSelect.addEventListener('change', function() {
            const count = parseInt(this.value);
            
            // Show/hide banner cards based on selection
            bannerCards.forEach((card, index) => {
                const bannerNumber = index + 1;
                if (bannerNumber <= count) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }
    
    // Real-time preview for site name change
    const siteNameInput = document.getElementById('site_name');
    if (siteNameInput) {
        siteNameInput.addEventListener('input', function() {
            const browserTitle = document.getElementById('preview-title');
            const browserSiteName = document.getElementById('preview-site-name');
            
            if (browserTitle) browserTitle.textContent = this.value;
            if (browserSiteName) browserSiteName.textContent = this.value;
            
            // Create animation effect
            animateElement(browserTitle);
            animateElement(browserSiteName);
        });
    }
    
    // Logo preview when file selected
    const logoInput = document.getElementById('site_logo');
    if (logoInput) {
        logoInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    const faviconElements = document.querySelectorAll('#preview-favicon, #preview-logo, #current-logo');
                    faviconElements.forEach(el => {
                        el.src = e.target.result;
                        animateElement(el);
                    });
                }
                
                reader.readAsDataURL(this.files[0]);
            }
        });
    }
    
    // Preview button for favicon
    const previewFaviconBtn = document.getElementById('preview-favicon-btn');
    if (previewFaviconBtn) {
        previewFaviconBtn.addEventListener('click', function() {
            const logoInput = document.getElementById('site_logo');
            if (logoInput.files && logoInput.files[0]) {
                // Create a temporary link to the favicon
                const tempUrl = URL.createObjectURL(logoInput.files[0]);
                const newTab = window.open();
                
                // Create simple HTML to preview favicon
                newTab.document.write(`
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>${document.getElementById('site_name').value}</title>
                        <link rel="icon" href="${tempUrl}" type="image/x-icon">
                        <style>
                            body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
                            h1 { color: #333; }
                            .preview { margin: 20px auto; padding: 20px; border: 1px solid #ddd; max-width: 600px; }
                            .favicon { width: 64px; height: 64px; margin-bottom: 20px; }
                        </style>
                    </head>
                    <body>
                        <h1>Favicon Preview</h1>
                        <div class="preview">
                            <p>This is how your favicon will appear in the browser tab:</p>
                            <img src="${tempUrl}" class="favicon">
                            <p>Site Name: <strong>${document.getElementById('site_name').value}</strong></p>
                        </div>
                        <p>Close this tab when finished.</p>
                    </body>
                    </html>
                `);
                newTab.document.close();
            } else {
                alert('Please select an image file first.');
            }
        });
    }
    
    // Current logo click to enlarge
    const currentLogo = document.getElementById('current-logo');
    if (currentLogo) {
        currentLogo.addEventListener('click', function() {
            const src = this.src;
            const modal = new bootstrap.Modal(document.getElementById('logoPreviewModal') || createLogoPreviewModal());
            document.getElementById('logoPreviewImage').src = src;
            modal.show();
        });
    }
    
    // Helper function to create logo preview modal
    function createLogoPreviewModal() {
        const modalDiv = document.createElement('div');
        modalDiv.className = 'modal fade';
        modalDiv.id = 'logoPreviewModal';
        modalDiv.tabIndex = '-1';
        modalDiv.setAttribute('aria-hidden', 'false');
        modalDiv.setAttribute('aria-modal', 'true');
        modalDiv.setAttribute('role', 'dialog');
        
        modalDiv.innerHTML = `
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Current Logo</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body text-center">
                        <img id="logoPreviewImage" src="" alt="Logo Preview" style="max-width: 100%; max-height: 300px;">
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modalDiv);
        return modalDiv;
    }
    
    // Function to animate element changes
    function animateElement(element) {
        element.classList.add('animate-update');
        setTimeout(() => element.classList.remove('animate-update'), 500);
    }
    
    // Add animation style
    const style = document.createElement('style');
    style.textContent = `
        @keyframes highlight {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        .animate-update {
            animation: highlight 0.5s ease;
        }
    `;
    document.head.appendChild(style);
});
</script> 