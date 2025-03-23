<!DOCTYPE html>
<html lang="en" class="light-style layout-menu-fixed" dir="ltr" data-theme="theme-default">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    
    <?php 
    // Get site settings from database
    $siteName = "WebSaler"; // Default name
    $siteLogoPath = "/assets/admin/img/favicon/favicon.ico"; // Default logo path
    
    // Fetch from database if available
    try {
        // Make sure $pdo exists in this context
        if (!isset($pdo) && isset($conn)) {
            $pdo = $conn; // Use $conn if $pdo is not available
        }
        
        if (isset($pdo)) {
            $settingsQuery = $pdo->query("SELECT setting_key, setting_value FROM Site_Settings WHERE setting_key IN ('site_name', 'site_logo')");
            if ($settingsQuery) {
                while ($row = $settingsQuery->fetch(PDO::FETCH_ASSOC)) {
                    if ($row['setting_key'] == 'site_name' && !empty($row['setting_value'])) {
                        $siteName = $row['setting_value'];
                    } else if ($row['setting_key'] == 'site_logo' && !empty($row['setting_value'])) {
                        $siteLogoPath = $row['setting_value'];
                    }
                }
            }
        }
    } catch (Exception $e) {
        // Silently fail - use defaults
    }
    ?>
    
    <title><?php echo $siteName; ?> - Admin Dashboard</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo $siteLogoPath; ?>" />
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />

    <!-- Icons -->
    <link rel="stylesheet" href="/assets/admin/vendor/fonts/boxicons.css" />

    <!-- Core CSS -->
    <link rel="stylesheet" href="/assets/admin/vendor/css/core.css" />
    <link rel="stylesheet" href="/assets/admin/vendor/css/theme-default.css" />
    <link rel="stylesheet" href="/assets/admin/css/demo.css" />

    <!-- Vendors CSS -->
    <link rel="stylesheet" href="/assets/admin/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="/assets/admin/vendor/libs/apex-charts/apex-charts.css" />

    <!-- SweetAlert2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-bootstrap-4/bootstrap-4.css" rel="stylesheet">
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Helpers -->
    <script src="/assets/admin/vendor/js/helpers.js"></script>
    <script src="/assets/admin/js/config.js"></script>
</head>

<body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">