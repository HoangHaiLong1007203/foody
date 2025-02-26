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
      <a href="javascript:void(0)" class="menu-link menu-toggle">
        <i class="menu-icon tf-icons bx bx-package"></i>
        <div>Products</div>
      </a>
      <ul class="menu-sub">
        <li class="menu-item">
          <a href="/views/admin/pages/products/index.php" class="menu-link">
            <div>All Products</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="/views/admin/pages/products/create.php" class="menu-link">
            <div>Add Product</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="products/variants.php" class="menu-link">
            <div>Product Variants</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="products/attributes.php" class="menu-link">
            <div>Attributes</div>
          </a>
        </li>
      </ul>
    </li>

    <!-- Categories -->
    <li class="menu-item">
      <a href="javascript:void(0)" class="menu-link menu-toggle">
        <i class="menu-icon tf-icons bx bx-category"></i>
        <div>Categories</div>
      </a>
      <ul class="menu-sub">
        <li class="menu-item">
          <a href="/views/admin/pages/categories/index.php" class="menu-link">
            <div>All Categories</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="/views/admin/pages/categories/create.php" class="menu-link">
            <div>Add Category</div>
          </a>
        </li>
      </ul>
    </li>

    <!-- Brands -->
    <li class="menu-item">
      <a href="brands/index.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-bookmark"></i>
        <div>Brands</div>
      </a>
    </li>

    <!-- Sales -->
    <li class="menu-header small text-uppercase">
      <span class="menu-header-text">Sales</span>
    </li>

    <!-- Orders -->
    <li class="menu-item">
      <a href="javascript:void(0)" class="menu-link menu-toggle">
        <i class="menu-icon tf-icons bx bx-cart"></i>
        <div>Orders</div>
      </a>
      <ul class="menu-sub">
        <li class="menu-item">
          <a href="/views/admin/pages/orders/index.php" class="menu-link">
            <div>All Orders</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="/views/admin/pages/orders/pending.php" class="menu-link">
            <div>Pending</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="orders/processing.php" class="menu-link">
            <div>Processing</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="orders/shipping.php" class="menu-link">
            <div>Shipping</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="orders/completed.php" class="menu-link">
            <div>Completed</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="orders/cancelled.php" class="menu-link">
            <div>Cancelled</div>
          </a>
        </li>
      </ul>
    </li>

    <!-- Finance -->
    <li class="menu-item">
      <a href="javascript:void(0)" class="menu-link menu-toggle">
        <i class="menu-icon tf-icons bx bx-dollar-circle"></i>
        <div>Finance</div>
      </a>
      <ul class="menu-sub">
        <li class="menu-item">
          <a href="finance/transactions.php" class="menu-link">
            <div>Transactions</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="finance/refunds.php" class="menu-link">
            <div>Refunds</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="finance/wallets.php" class="menu-link">
            <div>User Wallets</div>
          </a>
        </li>
      </ul>
    </li>

    <!-- Promotions -->
    <li class="menu-item">
      <a href="javascript:void(0)" class="menu-link menu-toggle">
        <i class="menu-icon tf-icons bx bx-gift"></i>
        <div>Promotions</div>
      </a>
      <ul class="menu-sub">
        <li class="menu-item">
          <a href="promotions/coupons.php" class="menu-link">
            <div>Coupons</div>
          </a>
        </li>
      </ul>
    </li>

    <!-- Users -->
    <li class="menu-header small text-uppercase">
      <span class="menu-header-text">Users</span>
    </li>

    <!-- User Management -->
    <li class="menu-item">
      <a href="javascript:void(0)" class="menu-link menu-toggle">
        <i class="menu-icon tf-icons bx bx-user"></i>
        <div>Users</div>
      </a>
      <ul class="menu-sub">
        <li class="menu-item">
          <a href="/views/admin/pages/users/index.php" class="menu-link">
            <div>All Users</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="/views/admin/pages/users/customers.php" class="menu-link">
            <div>Customers</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="users/staff.php" class="menu-link">
            <div>Staff</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="users/permissions.php" class="menu-link">
            <div>Permissions</div>
          </a>
        </li>
      </ul>
    </li>

    <!-- Content -->
    <li class="menu-header small text-uppercase">
      <span class="menu-header-text">Content</span>
    </li>

    <!-- Blog -->
    <li class="menu-item">
      <a href="javascript:void(0)" class="menu-link menu-toggle">
        <i class="menu-icon tf-icons bx bx-news"></i>
        <div>Blog</div>
      </a>
      <ul class="menu-sub">
        <li class="menu-item">
          <a href="blog/posts.php" class="menu-link">
            <div>All Posts</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="blog/categories.php" class="menu-link">
            <div>Categories</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="blog/tags.php" class="menu-link">
            <div>Tags</div>
          </a>
        </li>
        <li class="menu-item">
          <a href="blog/comments.php" class="menu-link">
            <div>Comments</div>
          </a>
        </li>
      </ul>
    </li>

    <!-- Reviews -->
    <li class="menu-item">
      <a href="reviews/index.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-star"></i>
        <div>Reviews</div>
      </a>
    </li>

    <!-- Communication -->
    <li class="menu-header small text-uppercase">
      <span class="menu-header-text">Communication</span>
    </li>

    <!-- Messages -->
    <li class="menu-item">
      <a href="messages/contacts.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-message"></i>
        <div>Contact Messages</div>
      </a>
    </li>

    <!-- Newsletter -->
    <li class="menu-item">
      <a href="newsletter/subscribers.php" class="menu-link">
        <i class="menu-icon tf-icons bx bx-envelope"></i>
        <div>Newsletter</div>
      </a>
    </li>

    <!-- Settings -->
    <li class="menu-header small text-uppercase">
      <span class="menu-header-text">Settings</span>
    </li>

    <!-- General Settings -->
    <li class="menu-item">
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
    </li>
  </ul>
</aside>
<!-- / Menu -->