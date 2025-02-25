<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['admin_user_id'])) {
    header('Location: index.php');
    exit();
}

require_once('../config/database.php');

// Get user info
try {
    $stmt = $pdo->prepare("SELECT username, first_name, last_name, created_at FROM Users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch(PDOException $e) {
    error_log($e->getMessage());
    $user = null;
}
?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - Admin Panel' : 'Admin Panel'; ?></title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css" rel="stylesheet">
    <link href="assets/css/admin.css" rel="stylesheet">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar fixed-top">
        <div class="container-fluid">
            <div class="d-flex align-items-center">
                <!-- Sidebar Toggle -->
                <button id="sidebarToggle" class="btn btn-link px-2">
                    <i class="bx bx-menu fs-4"></i>
                </button>
                
                <!-- Brand -->
                <a class="navbar-brand mx-3" href="dashboard.php">
                    <span class="d-none d-sm-inline">WebSaler</span>
                    <span class="d-sm-none">WS</span>
                </a>
            </div>

            <!-- Right Navigation -->
            <ul class="navbar-nav ms-auto d-flex flex-row align-items-center">
                <!-- Theme Toggle -->
                <li class="nav-item">
                    <button class="btn btn-link px-2" id="themeToggle">
                        <i class="bx bx-sun fs-4"></i>
                    </button>
                </li>

                <!-- User Dropdown -->
                <li class="nav-item dropdown">
                    <button class="btn btn-link dropdown-toggle d-flex align-items-center" data-bs-toggle="dropdown">
                        <img src="<?php echo isset($user['avatar']) ? htmlspecialchars($user['avatar']) : 'assets/img/default-avatar.png'; ?>" 
                             class="rounded-circle me-2" width="32" height="32" alt="Avatar">
                        <span class="d-none d-md-inline"><?php echo htmlspecialchars($user['username'] ?? 'Admin'); ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php"><i class="bx bx-user me-2"></i>Hồ sơ</a></li>
                        <li><a class="dropdown-item" href="settings.php"><i class="bx bx-cog me-2"></i>Cài đặt</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="bx bx-log-out me-2"></i>Đăng xuất</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>
    <header class="main-header">
    <!-- Logo -->
    <a href="dashboard.php" class="logo">
      <!-- mini logo for sidebar mini 50x50 pixels -->
      <span class="logo-mini"><b>KTX</b></span>
      <!-- logo for regular state and mobile devices -->
      <span class="logo-lg"><b>KÝ TÚC XÁ</b> ĐHSP</span>
    </a>
    <!-- Header Navbar: style can be found in header.less -->
    <nav class="navbar navbar-static-top">
      <!-- Sidebar toggle button-->
      <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
        <span class="sr-only">Chuyển đổi điều hướng</span>
      </a>

      <div class="navbar-custom-menu">
        <ul class="nav navbar-nav">
          
        <?php
        $adminid=$_SESSION['avmsaid'];
        $ret=mysqli_query($con,"SELECT AdminName from tbladmin where ID='$adminid'");
        $row=mysqli_fetch_array($ret);
        $name=$row['AdminName']; ?>  

          <!-- User Account: style can be found in dropdown.less -->
          <li class="dropdown user user-menu">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <img src="dist/img/img-ad.jpg" class="user-image" alt="Ảnh người dùng">
              <span class="hidden-xs"><?php echo $name; ?></span>
            </a>
            <ul class="dropdown-menu">
              <!-- User image -->
              <li class="user-header">
                <img src="dist/img/img-ad.jpg" class="img-circle" alt="Ảnh người dùng">

                <p>
                <?php echo $name; ?> - Quản trị viên
                  <small>Thành viên từ tháng 3 năm 2021</small>
                </p>

              </li>
              
              <!-- Menu Footer-->
              <li class="user-footer">
                <div class="pull-left">
                  <a href="profile.php" class="btn btn-default btn-flat">Thông tin cá nhân</a>   
                  <a href="change-password.php" class="btn btn-default btn-flat">Đổi mật khẩu</a>   
                </div>

                <div class="pull-right">
                  <a href="logout.php" class="btn btn-default btn-flat" title="Đăng xuất">
                    <i class="fa fa-power-off" style="color:red;"></i>
                  </a>
                </div>
              </li>
            </ul>
          </li>
          <!-- Control Sidebar Toggle Button -->
          <li>
            <a href="#" data-toggle="control-sidebar" title="Cài đặt">
              <i class="fa fa-gears"></i>
            </a>
          </li>
        </ul>
      </div>
    </nav>
  </header>
</body>
</html>