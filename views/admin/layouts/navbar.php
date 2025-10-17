<!-- Navbar -->
<nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme" id="layout-navbar">
  <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
    <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
      <i class="bx bx-menu bx-sm"></i>
    </a>
  </div>

  <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
    <!-- Logo -->
    <div class="navbar-nav align-items-center me-3">
      <div class="nav-item d-flex align-items-center">
        <img src="<?php echo $siteLogoPath; ?>" alt="<?php echo $siteName; ?>" height="24" class="me-2">
        <span class="fw-bold d-none d-md-inline"><?php echo $siteName; ?></span>
      </div>
    </div>
    
    <!-- Search -->
    <div class="navbar-nav align-items-center flex-fill">
      <div class="nav-item d-flex align-items-center w-100">
        <i class="bx bx-search fs-4 lh-0"></i>
        <input
          type="text"
          class="form-control border-0 shadow-none"
          placeholder="Tìm kiếm..."
          aria-label="Tìm kiếm..."
        />
      </div>
    </div>
    <!-- /Search -->

    <ul class="navbar-nav flex-row align-items-center ms-auto">
      <!-- Notifications -->
      <li class="nav-item dropdown-notifications navbar-dropdown dropdown me-3 me-xl-2">
        <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
          <i class="bx bx-bell bx-sm position-relative">
          <?php
          // Đếm số thông báo chưa đọc
          $unreadCount = 0;
          if (isset($_SESSION['admin_user_id']) && isset($pdo)) {
              try {
                  $userId = $_SESSION['admin_user_id'];
                  $role = $_SESSION['admin_user_role'] ?? 'admin';

                  // Query để đếm số thông báo chưa đọc cho admin
                  $query = "SELECT COUNT(*) as count FROM Admin_Notifications an
                            WHERE an.is_read = FALSE 
                            AND (an.recipient_roles LIKE ? OR an.recipient_roles = 'all')
                            AND NOT EXISTS (
                                SELECT 1 FROM Admin_Notification_Reads anr 
                                WHERE anr.notification_id = an.notification_id 
                                AND anr.user_id = ?
                            )";
                  $stmt = $pdo->prepare($query);
                  $rolePattern = "%$role%";
                  $stmt->execute([$rolePattern, $userId]);
                  $result = $stmt->fetch(PDO::FETCH_ASSOC);
                  $unreadCount = $result['count'] ?? 0;
              } catch (Exception $e) {
                  // Xử lý lỗi nếu có
              }
          }
          // Hiển thị badge nếu có thông báo chưa đọc
          if ($unreadCount > 0) {
              echo '<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem; margin-top: -3px; margin-left: -5px;">' . ($unreadCount > 99 ? '99+' : $unreadCount) . '</span>';
          }
          ?>
          </i>
        </a>
        <ul class="dropdown-menu dropdown-menu-end py-0" style="width: 340px; max-height: 500px; overflow-y: auto;">
          <li class="dropdown-menu-header border-bottom">
            <div class="dropdown-header d-flex align-items-center py-3">
              <h6 class="text-body mb-0 me-auto fw-semibold">Thông báo</h6>
              <a href="javascript:void(0)" class="dropdown-notifications-all text-body" data-bs-toggle="tooltip" data-bs-placement="top" title="Đánh dấu tất cả là đã đọc">
                <i class="bx fs-4 bx-envelope-open"></i>
              </a>
            </div>
          </li>
          <li class="dropdown-notifications-list scrollable-container">
            <ul class="list-group list-group-flush">
              <?php
              // Lấy danh sách thông báo
              $notifications = [];
              if (isset($_SESSION['admin_user_id']) && isset($pdo)) {
                  try {
                      $userId = $_SESSION['admin_user_id'];
                      $role = $_SESSION['admin_user_role'] ?? 'admin';
                      
                      // Query lấy 5 thông báo mới nhất
                      $query = "SELECT an.* FROM Admin_Notifications an
                                WHERE (an.recipient_roles LIKE ? OR an.recipient_roles = 'all')
                                AND NOT EXISTS (
                                    SELECT 1 FROM Admin_Notification_Reads anr 
                                    WHERE anr.notification_id = an.notification_id 
                                    AND anr.user_id = ?
                                )
                                ORDER BY an.created_at DESC LIMIT 8";
                      $stmt = $pdo->prepare($query);
                      $rolePattern = "%$role%";
                      $stmt->execute([$rolePattern, $userId]);
                      $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
                  } catch (Exception $e) {
                      // Xử lý lỗi nếu có
                  }
              }
              
              // Hiển thị danh sách thông báo
              if (!empty($notifications)) {
                  foreach ($notifications as $notification) {
                      $icon = $notification['icon'] ?? 'bx bx-bell';
                      $timeAgo = time_elapsed_string($notification['created_at']);
                      $url = $notification['url'] ?? 'javascript:void(0)';
                      $notifType = getNotificationColor($notification['type']);
                      
                      echo '<li class="list-group-item list-group-item-action dropdown-notifications-item py-2">
                              <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                  <div class="avatar">
                                    <span class="avatar-initial rounded-circle bg-label-' . $notifType . '">
                                      <i class="' . $icon . '"></i>
                                    </span>
                                  </div>
                                </div>
                                <div class="flex-grow-1">
                                  <a href="' . $url . '" class="stretched-link">
                                    <h6 class="mb-1 text-truncate">' . htmlspecialchars($notification['title']) . '</h6>
                                    <p class="mb-0 text-truncate small" style="max-width: 220px;">' . htmlspecialchars($notification['content']) . '</p>
                                    <small class="text-muted">' . $timeAgo . '</small>
                                  </a>
                                </div>
                                <div class="flex-shrink-0 dropdown-notifications-actions">
                                  <a href="javascript:void(0)" class="dropdown-notifications-read"><span class="badge badge-dot bg-' . $notifType . '"></span></a>
                                  <a href="javascript:void(0)" class="dropdown-notifications-archive" data-id="' . $notification['notification_id'] . '"><span class="bx bx-x"></span></a>
                                </div>
                              </div>
                            </li>';
                  }
              } else {
                  echo '<li class="list-group-item list-group-item-action dropdown-notifications-item text-center py-3">
                          <p class="mb-0">Không có thông báo mới</p>
                        </li>';
              }
              
              // Hàm hỗ trợ hiển thị thời gian
              function time_elapsed_string($datetime, $full = false) {
                  $now = new DateTime;
                  $ago = new DateTime($datetime);
                  $diff = $now->diff($ago);
                  
                  // Fix deprecated dynamic property warning
                  $weeks = floor($diff->d / 7);
                  $days_remaining = $diff->d - ($weeks * 7);
                  
                  $string = array(
                      'y' => 'năm',
                      'm' => 'tháng',
                      'w' => 'tuần',
                      'd' => 'ngày',
                      'h' => 'giờ',
                      'i' => 'phút',
                      's' => 'giây',
                  );
                  
                  $parts = array();
                  if ($diff->y > 0) $parts['y'] = $diff->y . ' ' . $string['y'];
                  if ($diff->m > 0) $parts['m'] = $diff->m . ' ' . $string['m'];
                  if ($weeks > 0) $parts['w'] = $weeks . ' ' . $string['w'];
                  if ($days_remaining > 0) $parts['d'] = $days_remaining . ' ' . $string['d'];
                  if ($diff->h > 0) $parts['h'] = $diff->h . ' ' . $string['h'];
                  if ($diff->i > 0) $parts['i'] = $diff->i . ' ' . $string['i'];
                  if ($diff->s > 0) $parts['s'] = $diff->s . ' ' . $string['s'];
                  
                  if (!$full) {
                      if (!empty($parts)) {
                          $output = reset($parts);
                      } else {
                          $output = '';
                      }
                  } else {
                      $output = implode(', ', $parts);
                  }
                  
                  return $output ? $output . ' trước' : 'vừa xong';
              }
              
              // Hàm lấy màu cho thông báo
              function getNotificationColor($type) {
                  switch ($type) {
                      case 'order':
                          return 'success';
                      case 'system':
                          return 'danger';
                      case 'user':
                          return 'primary';
                      case 'review':
                          return 'warning';
                      default:
                          return 'info';
                  }
              }
              ?>
            </ul>
          </li>
          <li class="dropdown-menu-footer border-top">
            <a href="/views/admin/notifications/index.php" class="dropdown-item d-flex justify-content-center p-3">
              <i class="bx bx-bell-plus me-2"></i>
              <span>Xem tất cả thông báo</span>
            </a>
          </li>
        </ul>
      </li>
      <!-- /Notifications -->

      <!-- User -->
      <li class="nav-item navbar-dropdown dropdown-user dropdown">
        <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
          <div class="avatar avatar-online">
            <?php
            $avatarPath = "/assets/admin/img/avatars/1.png"; // Default avatar
            
            // Get user avatar from database if available
            if (isset($_SESSION['admin_user_id']) && isset($pdo)) {
                try {
                    $userId = $_SESSION['admin_user_id'];
                    $avatarQuery = $pdo->prepare("SELECT avatar FROM Users WHERE user_id = ?");
                    $avatarQuery->execute([$userId]);
                    $user = $avatarQuery->fetch(PDO::FETCH_ASSOC);
                    
                    if ($user && !empty($user['avatar'])) {
                        $avatarPath = $user['avatar'];
                    }
                } catch (Exception $e) {
                    // Sử dụng avatar mặc định
                }
            }
            ?>
            <img src="<?php echo $avatarPath; ?>" alt class="rounded-circle" width="38" height="38" style="object-fit: cover;" />
          </div>
        </a>
        <ul class="dropdown-menu dropdown-menu-end">
          <li>
            <a class="dropdown-item" href="#">
              <div class="d-flex">
                <div class="flex-shrink-0 me-3">
                  <div class="avatar avatar-online">
                    <img src="<?php echo $avatarPath; ?>" alt class="rounded-circle" width="40" height="40" style="object-fit: cover;" />
                  </div>
                </div>
                <div class="flex-grow-1">
                  <span class="fw-semibold d-block"><?php echo $_SESSION['admin_user_name'] ?? 'Admin User'; ?></span>
                  <small class="text-muted"><?php echo $_SESSION['admin_user_role'] ?? 'Admin'; ?></small>
                </div>
              </div>
            </a>
          </li>
          <li><div class="dropdown-divider"></div></li>
          
          <li>
            <a class="dropdown-item" href="/views/admin/settings.php">
              <i class="bx bx-cog me-2"></i>
              <span class="align-middle">Cài đặt</span>
            </a>
          </li>
          <li><div class="dropdown-divider"></div></li>
          <li>
            <a class="dropdown-item text-primary fw-semibold" href="/index.php">
              <i class="bx bx-user me-2"></i>
              <span class="align-middle">Trang người dùng</span>
              <i class="bx bx-right-arrow-alt ms-2"></i>
            </a>
          </li>
          <li><div class="dropdown-divider"></div></li>
          <li>
            <a class="dropdown-item" href="/views/user/pages/logout.php">
            <!-- <a class="dropdown-item" href="/views/admin/auth/logout.php"> -->
              <i class="bx bx-power-off me-2"></i>
              <span class="align-middle">Đăng xuất</span>
            </a>
          </li>
        </ul>
      </li>
      <!--/ User -->
    </ul>
  </div>
</nav>
<!-- / Navbar -->