<!-- Menu -->
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
  <div class="app-brand demo">
    <a href="/views/admin/pages/dashboard/index.php" class="app-brand-link">
      <span class="app-brand-logo demo">
        <!-- Your logo here -->
      </span>
      <span class="app-brand-text demo menu-text fw-bolder ms-2">WebSaler</span>
    </a>

    <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
      <i class="bx bx-chevron-left bx-sm align-middle"></i>
    </a>
  </div>

  <div class="menu-inner-shadow"></div>

  <ul class="menu-inner py-1">
    <!-- Dashboard -->
    <li class="menu-item <?php echo ($_SERVER['PHP_SELF'] == '/views/admin/pages/dashboard/index.php') ? 'active' : ''; ?>">
      <a href="/views/admin/pages/dashboard/index.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-home-circle"></i>
        <div>Dashboard</div>
      </a>
    </li>

    <!-- Catalog Management -->
    <li class="menu-header small text-uppercase">
      <span class="menu-header-text">Catalog</span>
    </li>
    
    <!-- Products -->
    <li class="menu-item">
      <a href="/views/admin/pages/products/index.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-package"></i>
        <div>Quản lý Sản phẩm</div>
      </a>
      
    </li>

    <!-- Categories -->
    <li class="menu-item">
      <a href="/views/admin/pages/categories/index.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-category"></i>
        <div>Danh mục sản phẩm</div>
      </a>
      
    </li>

    <!-- Brands -->
    <li class="menu-item">
      <a href="/views/admin/pages/brands/index.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-bookmark"></i>
        <div>Thương hiệu</div>
      </a>
    </li>

    <!-- Sales -->
    <li class="menu-header small text-uppercase">
      <span class="menu-header-text">Sales</span>
    </li>

    <!-- Orders -->
    <li class="menu-item">
      <a href="/views/admin/pages/orders/index.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-cart"></i>
        <div>Đơn hàng</div>
      </a>
      
    </li>

    <!-- Finance -->
    <li class="menu-item">
      <a href="javascript:void(0)" class="menu-link menu-toggle">
        <i class="menu-icon tf-icons bx bx-dollar-circle"></i>
        <div>Quản lý tài chính</div>
      </a>
      <ul class="menu-sub">
        <li class="menu-item">
          <a href="/views/admin/pages/payments/index.php" class="menu-link">
            <div><i class="menu-icon tf-icons bx bx-credit-card"></i> Quản lý thanh toán</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="/views/admin/pages/payments/bank-transfers.php" class="menu-link">
            <div><i class="menu-icon tf-icons bx bx-transfer"></i> Thanh toán chuyển khoản</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="/views/admin/pages/payments/bank-accounts.php" class="menu-link">
            <div><i class="menu-icon tf-icons bx bx-bank"></i> Tài khoản ngân hàng</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="/views/admin/pages/payments/refunds.php" class="menu-link">
            <div><i class="menu-icon tf-icons bx bx-revision"></i> Hoàn tiền & Hủy đơn</div>
          </a>
        </li>
      </ul>
    </li>

    <!-- Promotions -->
    <li class="menu-item">
      <a href="javascript:void(0)" class="menu-link menu-toggle">
        <i class="menu-icon tf-icons bx bx-gift"></i>
        <div>Khuyến mãi</div>
      </a>
      <ul class="menu-sub">
         <!-- Liên kết đến trang mã giảm giá -->
    <li class="menu-item">
      <a href="/views/admin/pages/coupons/index.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-purchase-tag"></i>
        <div data-i18n="Mã giảm giá">Mã giảm giá</div>
      </a>
    </li>
      </ul>
    <!-- Shipping -->
    <li class="menu-item">
      <a href="/views/admin/pages/shipping/index.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-package"></i>
        <div>Phí vận chuyển</div>
      </a>
    </li>
    </li>

    <!-- Users -->
    <li class="menu-header small text-uppercase">
        <span class="menu-header-text">Users</span>
    </li>

    <!-- User Management -->
    <li class="menu-item">
      <a href="/views/admin/pages/users/index.php" class="menu-link ">
        <i class="menu-icon tf-icons bx bx-user"></i>
        <div>Người dùng</div>
      </a>
       </li>

    <!-- Content -->
    <li class="menu-header small text-uppercase">
      <span class="menu-header-text">Content</span>
    </li>

    <!-- Blog -->
    <li class="menu-item">
      <a href="/views/admin/pages/posts/index.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-news"></i>
        <div>Bài viết</div>
      </a>
      <!-- <ul class="menu-sub">
        <li class="menu-item">
          <a href="/views/admin/pages/posts/index.php" class="menu-link">
            <div>Posts</div>
          </a>
        </li>
        
        <li class="menu-item">
          <a href="/views/admin/pages/comments/index.php" class="menu-link">
            <div>Comments</div>
          </a>
        </li>
      </ul> -->
    </li>

    <!-- Reviews -->
    <li class="menu-item">
      <a href="/views/admin/pages/reviews/index.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-star"></i>
        <div>Đánh giá</div>
      </a>
    </li>

    <!-- Communication
    <li class="menu-header small text-uppercase">
      <span class="menu-header-text">Communication (Đang phát triển)</span>
    </li> -->

    <!-- Messages -->
    <!-- <li class="menu-item">
      <a href="messages/contacts.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-message"></i>
        <div>Contact Messages</div>
      </a>
    </li> -->

    <!-- Newsletter -->
    <!-- <li class="menu-item">
      <a href="newsletter/subscribers.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-envelope"></i>
        <div>Newsletter</div>
      </a>
    </li> -->

    <!-- Settings -->
    <!-- <li class="menu-header small text-uppercase">
      <span class="menu-header-text">Settings</span>
    </li> -->

    <!-- General Settings -->
    <!-- <li class="menu-item">
      <a href="javascript:void(0)" class="menu-link menu-toggle">
        <i class="menu-icon tf-icons bx bx-cog"></i>
        <div>Settings</div>
      </a>
      <ul class="menu-sub">
        <li class="menu-item">
          <a href="/views/admin/pages/settings/general.php" class="menu-link">
            <div>General</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="/views/admin/pages/settings/payment.php" class="menu-link">
            <div>Payment Methods</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="settings/shipping.php" class="menu-link">
            <div>Shipping</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="settings/email.php" class="menu-link">
            <div>Email</div>
          </a>
        </li>
      </ul>
    </li> -->

   

    
</aside>
<!-- / Menu -->