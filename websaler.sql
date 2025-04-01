-- Xóa database nếu tồn tại và tạo mới
DROP DATABASE IF EXISTS websaler;
CREATE DATABASE websaler CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE websaler;

-- Users và các bảng liên quan
CREATE TABLE IF NOT EXISTS Users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    avatar VARCHAR(255),
    gender ENUM('male', 'female', 'other') DEFAULT 'other',
    birthday DATE,
    role ENUM('admin', 'staff', 'customer') DEFAULT 'customer',
    status ENUM('active', 'inactive', 'banned') DEFAULT 'active',
    email_verified_at TIMESTAMP NULL,
    last_login TIMESTAMP NULL,
    remember_token VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS User_Addresses (
    address_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    receiver_name VARCHAR(100) NOT NULL,
    receiver_phone VARCHAR(20) NOT NULL,
    province VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    ward VARCHAR(100) NOT NULL,
    address_detail TEXT NOT NULL,
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS User_Permissions (
    permission_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    permission VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categories và Brands
CREATE TABLE IF NOT EXISTS Categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    image_url VARCHAR(255),
    parent_id INT NULL,
    level INT DEFAULT 0,
    position INT DEFAULT 0,
    is_featured BOOLEAN DEFAULT FALSE,
    meta_title VARCHAR(255),
    meta_description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (parent_id) REFERENCES Categories(category_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Brands (
    brand_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    logo_url VARCHAR(255),
    description TEXT,
    website VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Products và các bảng liên quan (Cấu trúc mới)
CREATE TABLE IF NOT EXISTS Products (
    product_id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT,
    brand_id INT,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    sku VARCHAR(50) UNIQUE,
    short_description TEXT,
    description TEXT,
    specifications TEXT,
    price DECIMAL(15,2) NOT NULL,
    cost_price DECIMAL(15,2),
    sale_price DECIMAL(15,2),
    sale_start_date TIMESTAMP NULL,
    sale_end_date TIMESTAMP NULL,
    stock INT NOT NULL DEFAULT 0,
    weight DECIMAL(10,2),
    length DECIMAL(10,2),
    width DECIMAL(10,2),
    height DECIMAL(10,2),
    is_featured BOOLEAN DEFAULT FALSE,
    is_new BOOLEAN DEFAULT TRUE,
    views INT DEFAULT 0,
    avg_rating DECIMAL(3,2) DEFAULT 0,
    review_count INT DEFAULT 0,
    meta_title VARCHAR(255),
    meta_description TEXT,
    status ENUM('active', 'inactive', 'out_of_stock') DEFAULT 'active',  
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
   
    FOREIGN KEY (category_id) REFERENCES Categories(category_id) ON DELETE SET NULL,
    FOREIGN KEY (brand_id) REFERENCES Brands(brand_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Product_Images (
    image_id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    variant_id INT NULL,
    image_url VARCHAR(255) NOT NULL,
    position INT DEFAULT 0,
    is_primary BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES Products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Product_Variants (
    variant_id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    sku VARCHAR(50) UNIQUE,
    name VARCHAR(200) NOT NULL,
    attributes JSON,
    price DECIMAL(15,2) NOT NULL,
    cost_price DECIMAL(15,2),
    sale_price DECIMAL(15,2),
    stock INT NOT NULL DEFAULT 0,
    weight DECIMAL(10,2),
    status ENUM('active', 'inactive', 'out_of_stock') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES Products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Coupons
CREATE TABLE IF NOT EXISTS Coupons (
    coupon_id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(50) NOT NULL UNIQUE,
    type ENUM('fixed', 'percentage') NOT NULL,
    value DECIMAL(15,2) NOT NULL,
    min_order_amount DECIMAL(15,2),
    max_discount_amount DECIMAL(15,2),
    start_date TIMESTAMP NOT NULL,
    end_date TIMESTAMP NOT NULL,
    usage_limit INT,
    used_count INT DEFAULT 0,
    status ENUM('active', 'inactive', 'expired') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Thêm bảng Shipping_Methods để quản lý các phương thức vận chuyển
CREATE TABLE IF NOT EXISTS Shipping_Methods (
    shipping_method_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    base_fee DECIMAL(15,2) NOT NULL DEFAULT 0,
    delivery_time VARCHAR(100),
    icon VARCHAR(50),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    has_regional_rates BOOLEAN DEFAULT FALSE,
    estimated_delivery_days VARCHAR(50),
    delivery_time_details TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Orders và các bảng liên quan
CREATE TABLE IF NOT EXISTS Orders (
    order_id INT PRIMARY KEY AUTO_INCREMENT,
    order_code VARCHAR(50) NOT NULL UNIQUE,
    user_id INT,
    subtotal DECIMAL(15,2) NOT NULL,
    shipping_fee DECIMAL(15,2) NOT NULL DEFAULT 0,
    tax DECIMAL(15,2) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    total DECIMAL(15,2) NOT NULL,
    coupon_code VARCHAR(50),
    coupon_id INT NULL,
    payment_method ENUM('cod', 'bank_transfer', 'momo', 'vnpay', 'zalopay') NOT NULL,
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
    shipping_method VARCHAR(100) NOT NULL,
    shipping_method_id INT NULL,
    shipping_address TEXT NOT NULL,
    shipping_name VARCHAR(100) NOT NULL,
    shipping_phone VARCHAR(20) NOT NULL,
    shipping_email VARCHAR(100),
    shipping_note TEXT,
    status ENUM('pending', 'processing', 'shipping', 'completed', 'cancelled') DEFAULT 'pending',
    note TEXT,
    cancel_reason TEXT NULL COMMENT 'Lý do hủy đơn',
    cancelled_by INT NULL COMMENT 'ID người dùng hủy đơn',
    cancelled_at DATETIME NULL COMMENT 'Thời gian hủy đơn',
    is_refunded TINYINT(1) DEFAULT 0 COMMENT 'Đánh dấu đã hoàn tiền (1) hoặc chưa (0)',
    shipper_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE SET NULL,
    FOREIGN KEY (coupon_id) REFERENCES Coupons(coupon_id) ON DELETE SET NULL,
    FOREIGN KEY (shipping_method_id) REFERENCES Shipping_Methods(shipping_method_id) ON DELETE SET NULL,
    FOREIGN KEY (shipper_id) REFERENCES Users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Order_Items (
    order_item_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT,
    variant_id INT,
    product_name VARCHAR(200) NOT NULL,
    variant_name VARCHAR(200),
    variant_attributes JSON,
    sku VARCHAR(50),
    quantity INT NOT NULL,
    price DECIMAL(15,2) NOT NULL,
    total DECIMAL(15,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES Orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES Products(product_id) ON DELETE SET NULL,
    FOREIGN KEY (variant_id) REFERENCES Product_Variants(variant_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Order_History (
    history_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    user_id INT,
    status VARCHAR(50) NOT NULL,
    note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES Orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reviews
CREATE TABLE IF NOT EXISTS Reviews (
    review_id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    order_item_id INT,
    rating TINYINT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    title VARCHAR(255),
    content TEXT,
    images TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES Products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (order_item_id) REFERENCES Order_Items(order_item_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cart
CREATE TABLE IF NOT EXISTS Cart (
    cart_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    variant_id INT,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES Products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (variant_id) REFERENCES Product_Variants(variant_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Wishlist
CREATE TABLE IF NOT EXISTS Wishlist (
    wishlist_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES Products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Blog system
CREATE TABLE IF NOT EXISTS Post_Categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    image_url VARCHAR(255),
    parent_id INT NULL,
    position INT DEFAULT 0,
    meta_title VARCHAR(255),
    meta_description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (parent_id) REFERENCES Post_Categories(category_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Posts (
    post_id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    summary TEXT,
    content TEXT NOT NULL,
    featured_image VARCHAR(255),
    views INT DEFAULT 0,
    is_featured BOOLEAN DEFAULT FALSE,
    allow_comments BOOLEAN DEFAULT TRUE,
    meta_title VARCHAR(255),
    meta_description TEXT,
    status ENUM('draft', 'published', 'private') DEFAULT 'draft',
    published_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (category_id) REFERENCES Post_Categories(category_id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Login_Attempts (
    attempt_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Payment_Transactions (
    transaction_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT,
    user_id INT,
    provider VARCHAR(50) NOT NULL COMMENT 'VNPay, MoMo, etc.',
    provider_transaction_id VARCHAR(100) COMMENT 'Transaction ID from payment provider',
    amount DECIMAL(15,2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'VND',
    status VARCHAR(50) NOT NULL COMMENT 'success, failed, pending, refunded, partial_refund',
    payment_method VARCHAR(50) COMMENT 'ATM, QRCODE, CREDIT, etc.',
    bank_code VARCHAR(50),
    card_type VARCHAR(50),
    response_code VARCHAR(10),
    response_message TEXT,
    raw_response TEXT COMMENT 'Full response data from provider',
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES Orders(order_id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_payment_transactions_provider_id ON Payment_Transactions(provider_transaction_id);
CREATE INDEX idx_payment_transactions_status ON Payment_Transactions(status);
CREATE INDEX idx_payment_transactions_order_id ON Payment_Transactions(order_id);

-- Thêm các indexes
CREATE INDEX idx_users_username ON Users(username);
CREATE INDEX idx_users_email ON Users(email);
CREATE INDEX idx_users_status ON Users(status);

CREATE INDEX idx_categories_slug ON Categories(slug);
CREATE INDEX idx_categories_parent ON Categories(parent_id);
CREATE INDEX idx_categories_status ON Categories(status);

CREATE INDEX idx_products_slug ON Products(slug);
CREATE INDEX idx_products_sku ON Products(sku);
CREATE INDEX idx_products_category ON Products(category_id);
CREATE INDEX idx_products_status ON Products(status);

CREATE INDEX idx_variants_sku ON Product_Variants(sku);
CREATE INDEX idx_variants_product ON Product_Variants(product_id);
CREATE INDEX idx_variants_status ON Product_Variants(status);

CREATE INDEX idx_orders_code ON Orders(order_code);
CREATE INDEX idx_orders_user ON Orders(user_id);
CREATE INDEX idx_orders_status ON Orders(status);

-- Thêm dữ liệu mẫu
INSERT INTO Users (username, password, email, first_name, last_name, role, status) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@websaler.com', 'Admin', 'User', 'admin', 'active');

INSERT INTO Categories (name, slug, description, status) VALUES 
('Điện thoại', 'dien-thoai', 'Danh mục điện thoại di động', 'active'),
('Laptop', 'laptop', 'Danh mục máy tính xách tay', 'active');

INSERT INTO Brands (name, slug, description, status) VALUES 
('Apple', 'apple', 'Apple Inc.', 'active'),
('Samsung', 'samsung', 'Samsung Electronics', 'active');

-- Thêm sản phẩm và variant mẫu
INSERT INTO Products (category_id, brand_id, name, slug, sku, price, stock, status) 
VALUES (1, 1, 'iPhone 14 Pro Max', 'iphone-14-pro-max', 'IP14PM', 27990000, 10, 'active');

INSERT INTO Product_Variants (
    product_id, 
    sku, 
    name, 
    attributes, 
    price, 
    stock
) VALUES 
(1, 'IP14PM-128', 'iPhone 14 Pro Max 128GB', 
'{"color": "Deep Purple", "storage": "128GB"}', 
27990000, 5);

-- Thêm dữ liệu mẫu cho phương thức vận chuyển
INSERT INTO Shipping_Methods (name, code, description, base_fee, delivery_time, status) VALUES
('Vận chuyển tiêu chuẩn', 'standard', 'Giao hàng tiêu chuẩn trong 2-3 ngày làm việc', 30000, '2-3 ngày', 'active'),
('Vận chuyển nhanh', 'express', 'Giao hàng nhanh trong 1-2 ngày làm việc', 60000, '1-2 ngày', 'active'),
('Miễn phí vận chuyển', 'free', 'Miễn phí vận chuyển cho đơn hàng, thời gian giao hàng 3-5 ngày', 0, '3-5 ngày', 'active');

-- Thêm một số mã giảm giá mẫu
INSERT INTO Coupons (code, type, value, min_order_amount, max_discount_amount, start_date, end_date, usage_limit, status) VALUES
('WELCOME10', 'percentage', 10, 100000, 100000, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 100, 'active'),
('FREESHIP', 'fixed', 30000, 200000, 30000, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 50, 'active'),
('SALE20', 'percentage', 20, 500000, 200000, NOW(), DATE_ADD(NOW(), INTERVAL 15 DAY), 30, 'active');

-- Create Shipping_Rates table for flexible shipping pricing
CREATE TABLE IF NOT EXISTS Shipping_Rates (
    rate_id INT PRIMARY KEY AUTO_INCREMENT,
    shipping_method_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    region VARCHAR(100) NULL COMMENT 'Region or area this rate applies to',
    rate DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'Shipping cost',
    min_order_amount DECIMAL(15,2) NULL COMMENT 'Minimum order amount for this rate to apply',
    max_weight DECIMAL(10,2) NULL COMMENT 'Maximum weight in grams for this rate',
    conditions TEXT NULL COMMENT 'Additional conditions or notes',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (shipping_method_id) REFERENCES Shipping_Methods(shipping_method_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create default shipping rates for existing shipping methods
INSERT INTO Shipping_Rates (shipping_method_id, name, region, rate, conditions, status)
SELECT 
    shipping_method_id,
    CONCAT(name, ' - Toàn quốc'),
    'Toàn quốc',
    base_fee,
    CONCAT('Thời gian giao hàng: ', delivery_time),
    status
FROM Shipping_Methods;

-- Add example regional rates for standard shipping (ID 1)
INSERT INTO Shipping_Rates (shipping_method_id, name, region, rate, conditions, status)
VALUES 
(1, 'Giao hàng tiêu chuẩn - Hà Nội', 'Hà Nội', 25000, 'Giao hàng trong 1-2 ngày', 'active'),
(1, 'Giao hàng tiêu chuẩn - TP.HCM', 'TP.HCM', 25000, 'Giao hàng trong 1-2 ngày', 'active'),
(1, 'Giao hàng tiêu chuẩn - Miền Bắc', 'Miền Bắc', 30000, 'Giao hàng trong 2-3 ngày', 'active'),
(1, 'Giao hàng tiêu chuẩn - Miền Trung', 'Miền Trung', 35000, 'Giao hàng trong 3-4 ngày', 'active'),
(1, 'Giao hàng tiêu chuẩn - Miền Nam', 'Miền Nam', 35000, 'Giao hàng trong 3-4 ngày', 'active');

-- Add example regional rates for express shipping (ID 2)
INSERT INTO Shipping_Rates (shipping_method_id, name, region, rate, conditions, status)
VALUES 
(2, 'Giao hàng nhanh - Nội thành Hà Nội', 'Nội thành Hà Nội', 45000, 'Giao hàng trong 24h', 'active'),
(2, 'Giao hàng nhanh - Nội thành TP.HCM', 'Nội thành TP.HCM', 45000, 'Giao hàng trong 24h', 'active'),
(2, 'Giao hàng nhanh - Tỉnh thành khác', 'Tỉnh thành khác', 65000, 'Giao hàng trong 48h', 'active');

-- Add example rates for free shipping (ID 3) based on order amount
INSERT INTO Shipping_Rates (shipping_method_id, name, region, rate, min_order_amount, conditions, status)
VALUES 
(3, 'Miễn phí vận chuyển - Đơn từ 500K', 'Toàn quốc', 0, 500000, 'Áp dụng cho đơn hàng từ 500,000đ', 'active'),
(3, 'Miễn phí vận chuyển - Đơn từ 300K (Nội thành)', 'Nội thành Hà Nội, TP.HCM', 0, 300000, 'Chỉ áp dụng nội thành', 'active');

-- Update the shipping methods to use regional rates
UPDATE Shipping_Methods SET has_regional_rates = TRUE;

-- Create indices for better performance
CREATE INDEX idx_shipping_rates_method ON Shipping_Rates(shipping_method_id);
CREATE INDEX idx_shipping_rates_status ON Shipping_Rates(status);
CREATE INDEX idx_shipping_rates_region ON Shipping_Rates(region);
CREATE INDEX idx_shipping_rates_min_order ON Shipping_Rates(min_order_amount);
CREATE INDEX idx_shipping_rates_max_weight ON Shipping_Rates(max_weight);

-- Tạo bảng Shop_Bank_Accounts (Tài khoản ngân hàng của cửa hàng)
CREATE TABLE IF NOT EXISTS Shop_Bank_Accounts (
    account_id INT AUTO_INCREMENT PRIMARY KEY,
    bank_name VARCHAR(100) NOT NULL COMMENT 'Tên ngân hàng',
    account_number VARCHAR(50) NOT NULL COMMENT 'Số tài khoản',
    account_holder VARCHAR(100) NOT NULL COMMENT 'Tên chủ tài khoản',
    branch VARCHAR(100) COMMENT 'Chi nhánh ngân hàng',
    qr_image VARCHAR(255) COMMENT 'Hình ảnh mã QR thanh toán',
    is_default TINYINT(1) DEFAULT 0 COMMENT 'Tài khoản mặc định',
    status ENUM('active', 'inactive') DEFAULT 'active' COMMENT 'Trạng thái hoạt động',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tạo bảng Bank_Transfer_Confirmations (Xác nhận chuyển khoản)
CREATE TABLE IF NOT EXISTS Bank_Transfer_Confirmations (
    confirmation_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL COMMENT 'ID đơn hàng',
    user_id INT NOT NULL COMMENT 'ID người dùng',
    transfer_amount DECIMAL(15,2) NOT NULL COMMENT 'Số tiền chuyển',
    bank_account VARCHAR(255) NOT NULL COMMENT 'Thông tin tài khoản chuyển',
    transfer_date DATETIME NOT NULL COMMENT 'Ngày giờ chuyển khoản',
    receipt_image VARCHAR(255) COMMENT 'Hình ảnh biên lai chuyển khoản',
    note TEXT COMMENT 'Ghi chú của người dùng',
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending' COMMENT 'Trạng thái xác nhận',
    admin_note TEXT COMMENT 'Ghi chú của quản trị viên',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES Orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tạo các chỉ mục cho hiệu suất tìm kiếm
CREATE INDEX idx_bank_accounts_default ON Shop_Bank_Accounts(is_default);
CREATE INDEX idx_bank_accounts_status ON Shop_Bank_Accounts(status);

CREATE INDEX idx_transfer_confirmations_order ON Bank_Transfer_Confirmations(order_id);
CREATE INDEX idx_transfer_confirmations_user ON Bank_Transfer_Confirmations(user_id);
CREATE INDEX idx_transfer_confirmations_status ON Bank_Transfer_Confirmations(status);
CREATE INDEX idx_transfer_confirmations_date ON Bank_Transfer_Confirmations(transfer_date);

-- Thêm dữ liệu mẫu cho tài khoản ngân hàng
INSERT INTO Shop_Bank_Accounts (bank_name, account_number, account_holder, branch, is_default, status)
VALUES
('Vietcombank', '1234567890', 'CÔNG TY CP WEBSALER', 'Chi nhánh Hà Nội', 1, 'active'),
('BIDV', '0987654321', 'CÔNG TY CP WEBSALER', 'Chi nhánh TP.HCM', 0, 'active');

-- Tạo bảng Order_Refunds để quản lý hoàn tiền
CREATE TABLE IF NOT EXISTS Order_Refunds (
    refund_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL COMMENT 'ID đơn hàng bị hủy',
    transaction_id INT NULL COMMENT 'ID giao dịch thanh toán gốc',
    user_id INT NOT NULL COMMENT 'ID khách hàng',
    refund_amount DECIMAL(15,2) NOT NULL COMMENT 'Số tiền hoàn trả',
    refund_reason TEXT NOT NULL COMMENT 'Lý do hoàn tiền',
    refund_method ENUM('bank_transfer', 'wallet', 'payment_reversal') NOT NULL COMMENT 'Phương thức hoàn tiền',
    bank_account_info TEXT NULL COMMENT 'Thông tin tài khoản ngân hàng nếu hoàn qua chuyển khoản',
    admin_note TEXT NULL COMMENT 'Ghi chú của admin',
    status ENUM('pending', 'processing', 'completed', 'rejected') DEFAULT 'pending' COMMENT 'Trạng thái hoàn tiền',
    processed_by INT NULL COMMENT 'Admin xử lý yêu cầu',
    processing_date DATETIME NULL COMMENT 'Ngày xử lý yêu cầu',
    completed_date DATETIME NULL COMMENT 'Ngày hoàn thành hoàn tiền',
    evidence_image VARCHAR(255) NULL COMMENT 'Ảnh chứng minh đã hoàn tiền',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES Orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (transaction_id) REFERENCES Payment_Transactions(transaction_id) ON DELETE SET NULL,
    FOREIGN KEY (processed_by) REFERENCES Users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tạo bảng Refund_History để lưu trữ lịch sử thay đổi trạng thái hoàn tiền
CREATE TABLE IF NOT EXISTS Refund_History (
    history_id INT AUTO_INCREMENT PRIMARY KEY,
    refund_id INT NOT NULL COMMENT 'ID yêu cầu hoàn tiền',
    user_id INT NOT NULL COMMENT 'ID người thực hiện',
    status VARCHAR(50) NOT NULL COMMENT 'Trạng thái mới',
    note TEXT NULL COMMENT 'Ghi chú của người thực hiện',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (refund_id) REFERENCES Order_Refunds(refund_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tạo các chỉ mục (indexes) để tối ưu hiệu năng truy vấn
CREATE INDEX idx_orders_cancelled_at ON Orders(cancelled_at);
CREATE INDEX idx_orders_cancelled_by ON Orders(cancelled_by);
CREATE INDEX idx_orders_is_refunded ON Orders(is_refunded);

CREATE INDEX idx_refunds_order ON Order_Refunds(order_id);
CREATE INDEX idx_refunds_user ON Order_Refunds(user_id);
CREATE INDEX idx_refunds_status ON Order_Refunds(status);
CREATE INDEX idx_refunds_transaction ON Order_Refunds(transaction_id);
CREATE INDEX idx_refunds_processed_by ON Order_Refunds(processed_by);

CREATE INDEX idx_refund_history_refund ON Refund_History(refund_id);
CREATE INDEX idx_refund_history_user ON Refund_History(user_id);
CREATE INDEX idx_refund_history_status ON Refund_History(status);

-- Thêm trạng thái hoàn tiền vào bảng Payment_Transactions nếu chưa có
ALTER TABLE Payment_Transactions
MODIFY COLUMN status VARCHAR(50) NOT NULL 
COMMENT 'success, failed, pending, refunded, partial_refund';

-- Thêm một số dữ liệu mẫu cho việc kiểm thử
INSERT INTO Orders (order_code, user_id, subtotal, shipping_fee, tax, discount_amount, total, 
                   payment_method, payment_status, shipping_method, shipping_name, 
                   shipping_phone, shipping_address, status, cancel_reason, cancelled_at, is_refunded)
VALUES ('TEST-REFUND-01', 1, 500000, 30000, 0, 0, 530000, 
       'bank_transfer', 'paid', 'standard', 'Khách Hàng Test', 
       '0987654321', 'Địa chỉ test', 'cancelled', 'Khách hàng yêu cầu hủy đơn', 
       NOW(), 0);

-- Check if Order_Refunds table exists
CREATE TABLE IF NOT EXISTS Order_Refunds (
    refund_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL COMMENT 'ID đơn hàng bị hủy',
    transaction_id INT NULL COMMENT 'ID giao dịch thanh toán gốc',
    user_id INT NOT NULL COMMENT 'ID khách hàng',
    refund_amount DECIMAL(15,2) NOT NULL COMMENT 'Số tiền hoàn trả',
    refund_reason TEXT NOT NULL COMMENT 'Lý do hoàn tiền',
    refund_method ENUM('bank_transfer', 'wallet', 'payment_reversal') NOT NULL COMMENT 'Phương thức hoàn tiền',
    bank_account_info TEXT NULL COMMENT 'Thông tin tài khoản ngân hàng nếu hoàn qua chuyển khoản',
    admin_note TEXT NULL COMMENT 'Ghi chú của admin',
    status ENUM('pending', 'processing', 'completed', 'rejected') DEFAULT 'pending' COMMENT 'Trạng thái hoàn tiền',
    processed_by INT NULL COMMENT 'Admin xử lý yêu cầu',
    processing_date DATETIME NULL COMMENT 'Ngày xử lý yêu cầu',
    completed_date DATETIME NULL COMMENT 'Ngày hoàn thành hoàn tiền',
    evidence_image VARCHAR(255) NULL COMMENT 'Ảnh chứng minh đã hoàn tiền',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES Orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (transaction_id) REFERENCES Payment_Transactions(transaction_id) ON DELETE SET NULL,
    FOREIGN KEY (processed_by) REFERENCES Users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Check if Refund_History table exists
CREATE TABLE IF NOT EXISTS Refund_History (
    history_id INT AUTO_INCREMENT PRIMARY KEY,
    refund_id INT NOT NULL COMMENT 'ID yêu cầu hoàn tiền',
    user_id INT NULL COMMENT 'ID người thực hiện',
    status VARCHAR(50) NOT NULL COMMENT 'Trạng thái mới',
    note TEXT NULL COMMENT 'Ghi chú của người thực hiện',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (refund_id) REFERENCES Order_Refunds(refund_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Make sure Orders table has is_refunded field
ALTER TABLE Orders ADD COLUMN IF NOT EXISTS is_refunded TINYINT(1) DEFAULT 0 COMMENT 'Đánh dấu đã hoàn tiền (1) hoặc chưa (0)';

-- Add cancelled_at and cancelled_by columns if they don't exist
ALTER TABLE Orders ADD COLUMN IF NOT EXISTS cancelled_at DATETIME NULL COMMENT 'Thời gian hủy đơn';
ALTER TABLE Orders ADD COLUMN IF NOT EXISTS cancelled_by INT NULL COMMENT 'ID người dùng hủy đơn';

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_refunds_order ON Order_Refunds(order_id);
CREATE INDEX IF NOT EXISTS idx_refunds_user ON Order_Refunds(user_id);
CREATE INDEX IF NOT EXISTS idx_refunds_status ON Order_Refunds(status);
CREATE INDEX IF NOT EXISTS idx_refunds_transaction ON Order_Refunds(transaction_id);
CREATE INDEX IF NOT EXISTS idx_refunds_processed_by ON Order_Refunds(processed_by);

CREATE INDEX IF NOT EXISTS idx_refund_history_refund ON Refund_History(refund_id);
CREATE INDEX IF NOT EXISTS idx_refund_history_user ON Refund_History(user_id);
CREATE INDEX IF NOT EXISTS idx_refund_history_status ON Refund_History(status);

CREATE INDEX IF NOT EXISTS idx_orders_is_refunded ON Orders(is_refunded);
CREATE INDEX IF NOT EXISTS idx_orders_cancelled_at ON Orders(cancelled_at);
CREATE INDEX IF NOT EXISTS idx_orders_cancelled_by ON Orders(cancelled_by);

-- Create Site_Settings table to store website configuration
CREATE TABLE IF NOT EXISTS Site_Settings (
    setting_id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_group VARCHAR(50) DEFAULT 'general' COMMENT 'Group for organizing settings: general, appearance, banners, etc.',
    description TEXT NULL COMMENT 'Description of the setting',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT INTO Site_Settings (setting_key, setting_value, setting_group, description) VALUES 
('site_name', 'WebSaler', 'general', 'Website name displayed in browser title'),
('site_logo', '/assets/admin/img/favicon/favicon.ico', 'general', 'Website logo/favicon'),
('hero_banner_1_image', '/assets/img/banners/hero-1.jpg', 'banners', 'First hero banner image'),
('hero_banner_1_title', 'Linh kiện máy tính <br>chất lượng cao', 'banners', 'First hero banner title'),
('hero_banner_1_subtitle', 'Khám phá các linh kiện máy tính cao cấp từ Wistron với hiệu suất vượt trội và độ bền cao', 'banners', 'First hero banner subtitle'),
('hero_banner_1_badge', 'Wistron 2025', 'banners', 'First hero banner badge text'),
('hero_banner_2_image', '/assets/img/banners/hero-2.jpg', 'banners', 'Second hero banner image'),
('hero_banner_2_title', 'Nâng cấp Gaming <br>tối ưu hiệu suất', 'banners', 'Second hero banner title'),
('hero_banner_2_subtitle', 'Linh kiện cao cấp dành cho game thủ với hiệu năng xử lý mạnh mẽ và làm mát hiệu quả', 'banners', 'Second hero banner subtitle'),
('hero_banner_2_badge', 'Ưu đãi đặc biệt', 'banners', 'Second hero banner badge text');

-- Tạo bảng Notifications để lưu trữ thông báo cho người dùng
CREATE TABLE IF NOT EXISTS Notifications (
    notification_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL COMMENT 'ID người dùng nhận thông báo',
    title VARCHAR(255) NOT NULL COMMENT 'Tiêu đề thông báo',
    content TEXT NOT NULL COMMENT 'Nội dung thông báo',
    type VARCHAR(50) DEFAULT 'general' COMMENT 'Loại thông báo: order, system, marketing, etc.',
    icon VARCHAR(50) DEFAULT 'bx bx-bell' COMMENT 'Icon hiển thị cho thông báo',
    reference_id INT NULL COMMENT 'ID tham chiếu (đơn hàng, sản phẩm, v.v.)',
    reference_type VARCHAR(50) NULL COMMENT 'Loại tham chiếu (order, product, etc.)',
    url VARCHAR(255) NULL COMMENT 'Đường dẫn khi nhấp vào thông báo',
    is_read BOOLEAN DEFAULT FALSE COMMENT 'Đánh dấu đã đọc chưa',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tạo bảng Admin_Notifications để lưu trữ thông báo cho quản trị viên
CREATE TABLE IF NOT EXISTS Admin_Notifications (
    notification_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL COMMENT 'Tiêu đề thông báo',
    content TEXT NOT NULL COMMENT 'Nội dung thông báo',
    type VARCHAR(50) DEFAULT 'general' COMMENT 'Loại thông báo: order, system, user, etc.',
    icon VARCHAR(50) DEFAULT 'bx bx-bell' COMMENT 'Icon hiển thị cho thông báo',
    reference_id INT NULL COMMENT 'ID tham chiếu (đơn hàng, người dùng, v.v.)',
    reference_type VARCHAR(50) NULL COMMENT 'Loại tham chiếu (order, user, etc.)',
    url VARCHAR(255) NULL COMMENT 'Đường dẫn khi nhấp vào thông báo',
    is_read BOOLEAN DEFAULT FALSE COMMENT 'Đánh dấu đã đọc chưa',
    recipient_roles VARCHAR(100) DEFAULT 'admin' COMMENT 'Các vai trò nhận thông báo: admin, staff, all',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tạo bảng Admin_Notification_Reads để theo dõi trạng thái đọc thông báo của admin
CREATE TABLE IF NOT EXISTS Admin_Notification_Reads (
    id INT PRIMARY KEY AUTO_INCREMENT,
    notification_id INT NOT NULL COMMENT 'ID thông báo',
    user_id INT NOT NULL COMMENT 'ID người dùng admin đã đọc',
    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (notification_id) REFERENCES Admin_Notifications(notification_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tạo các chỉ mục để tối ưu truy vấn
CREATE INDEX idx_notifications_user ON Notifications(user_id);
CREATE INDEX idx_notifications_read ON Notifications(is_read);
CREATE INDEX idx_notifications_type ON Notifications(type);
CREATE INDEX idx_notifications_created ON Notifications(created_at);

CREATE INDEX idx_admin_notifications_type ON Admin_Notifications(type);
CREATE INDEX idx_admin_notifications_read ON Admin_Notifications(is_read);
CREATE INDEX idx_admin_notifications_roles ON Admin_Notifications(recipient_roles);
CREATE INDEX idx_admin_notifications_created ON Admin_Notifications(created_at);

CREATE INDEX idx_admin_notification_reads_user ON Admin_Notification_Reads(user_id, notification_id);

-- Thêm dữ liệu mẫu cho Admin_Notifications
INSERT INTO Admin_Notifications (title, content, type, icon, reference_type, url, recipient_roles) VALUES
('Đơn hàng mới #ORD123456', 'Có đơn hàng mới cần xử lý từ khách hàng Nguyễn Văn A', 'order', 'bx bx-package', 'order', '/views/admin/orders/view.php?id=1', 'admin,staff'),
('Đánh giá sản phẩm mới', 'Sản phẩm iPhone 14 Pro Max có đánh giá mới cần kiểm duyệt', 'review', 'bx bx-star', 'review', '/views/admin/reviews/pending.php', 'admin'),
('Người dùng mới đăng ký', 'Có 5 người dùng mới đăng ký trong 24h qua', 'user', 'bx bx-user-plus', 'user', '/views/admin/users/index.php', 'admin'),
('Cảnh báo hệ thống', 'Hệ thống phát hiện nhiều lượt đăng nhập bất thường', 'system', 'bx bx-error-circle', 'system', '/views/admin/security/login-logs.php', 'admin');

CREATE TABLE IF NOT EXISTS Email_Queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email_to VARCHAR(255) NOT NULL,
    email_subject VARCHAR(255) NOT NULL,
    email_body LONGTEXT,
    email_type VARCHAR(50) NOT NULL,
    related_id INT,
    scheduled_at DATETIME NOT NULL,
    sent_at DATETIME,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    error_message TEXT,
    retry_count INT DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tạo index để tìm kiếm hiệu quả
CREATE INDEX idx_email_queue_status ON Email_Queue(status);
CREATE INDEX idx_email_queue_scheduled_at ON Email_Queue(scheduled_at);
CREATE INDEX idx_email_queue_email_type ON Email_Queue(email_type);