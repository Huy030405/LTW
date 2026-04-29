-- =============================================
-- HỆ THỐNG TÍCH ĐIỂM LOYALTY - TGDĐ
-- Database: loyalty_tgdd
-- Engine: MySQL (XAMPP)
-- =============================================

CREATE DATABASE IF NOT EXISTS loyalty_tgdd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE loyalty_tgdd;

-- =============================================
-- 1. BẢNG HẠNG THÀNH VIÊN
-- =============================================
CREATE TABLE member_tiers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tier_name VARCHAR(50) NOT NULL,           -- Silver, Gold, Diamond
    min_annual_spending DECIMAL(15,0) NOT NULL DEFAULT 0,
    points_multiplier DECIMAL(3,1) NOT NULL DEFAULT 1.0,
    description TEXT,
    icon VARCHAR(50) DEFAULT 'fa-medal',
    color_code VARCHAR(20) DEFAULT '#C0C0C0',
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- 2. BẢNG NGƯỜI DÙNG
-- =============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phone VARCHAR(15) NOT NULL UNIQUE,
    email VARCHAR(100) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    role ENUM('customer','employee','admin','warehouse') NOT NULL DEFAULT 'customer',
    tier_id INT DEFAULT 1,
    available_points INT DEFAULT 0,
    total_points_earned INT DEFAULT 0,
    year_spending DECIMAL(15,0) DEFAULT 0,
    status ENUM('active','inactive','banned') DEFAULT 'active',
    employee_code VARCHAR(20) DEFAULT NULL,       -- Mã NV cho POS
    branch VARCHAR(100) DEFAULT NULL,             -- Chi nhánh
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tier_id) REFERENCES member_tiers(id)
) ENGINE=InnoDB;

-- =============================================
-- 3. BẢNG DANH MỤC SẢN PHẨM
-- =============================================
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    parent_id INT DEFAULT NULL,
    sort_order INT DEFAULT 0,
    FOREIGN KEY (parent_id) REFERENCES categories(id)
) ENGINE=InnoDB;

-- =============================================
-- 4. BẢNG SẢN PHẨM
-- =============================================
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    brand VARCHAR(100),
    category_id INT,
    price DECIMAL(15,0) NOT NULL,
    original_price DECIMAL(15,0) DEFAULT NULL,
    image_url VARCHAR(500) DEFAULT NULL,
    loyalty_rate DECIMAL(3,1) DEFAULT 1.0,        -- Hệ số tích điểm
    status ENUM('on_sale','new','discontinued') DEFAULT 'on_sale',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

-- =============================================
-- 5. BẢNG TỒN KHO
-- =============================================
CREATE TABLE inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL UNIQUE,
    quantity INT NOT NULL DEFAULT 0,
    min_threshold INT DEFAULT 10,
    warehouse_location VARCHAR(100) DEFAULT 'Kho chính',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- =============================================
-- 6. BẢNG ĐỊA CHỈ KHÁCH HÀNG
-- =============================================
CREATE TABLE user_addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    province VARCHAR(100),
    district VARCHAR(100),
    ward VARCHAR(100),
    address_detail TEXT,
    is_default TINYINT(1) DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- 7. BẢNG GIỎ HÀNG
-- =============================================
CREATE TABLE cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_cart_item (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- =============================================
-- 8. BẢNG ĐƠN HÀNG
-- =============================================
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(30) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    delivery_name VARCHAR(100),
    delivery_phone VARCHAR(15),
    delivery_address TEXT,
    subtotal DECIMAL(15,0) NOT NULL DEFAULT 0,
    shipping_fee DECIMAL(15,0) DEFAULT 0,
    discount_amount DECIMAL(15,0) DEFAULT 0,
    total_amount DECIMAL(15,0) NOT NULL DEFAULT 0,
    payment_method ENUM('cod','vnpay','credit_card') DEFAULT 'cod',
    points_earned INT DEFAULT 0,
    points_redeemed INT DEFAULT 0,
    voucher_id INT DEFAULT NULL,
    order_status ENUM('pending','processing','shipped','completed','cancelled') DEFAULT 'pending',
    order_source ENUM('web','pos') DEFAULT 'web',
    pos_employee_id INT DEFAULT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (pos_employee_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- =============================================
-- 9. BẢNG CHI TIẾT ĐƠN HÀNG
-- =============================================
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(255),
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(15,0) NOT NULL,
    subtotal DECIMAL(15,0) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- =============================================
-- 10. BẢNG GIAO DỊCH LOYALTY
-- =============================================
CREATE TABLE loyalty_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_id INT DEFAULT NULL,
    transaction_type ENUM('earn','redeem','admin_adjust','promotion') NOT NULL,
    points_amount INT NOT NULL,              -- Dương = cộng, Âm = trừ
    balance_after INT NOT NULL,
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB;

-- =============================================
-- 11. BẢNG VOUCHER
-- =============================================
CREATE TABLE vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    discount_type ENUM('fixed','percent') NOT NULL DEFAULT 'fixed',
    discount_value DECIMAL(15,0) NOT NULL,
    max_discount DECIMAL(15,0) DEFAULT NULL,     -- Giới hạn giảm tối đa (cho %)
    min_order_value DECIMAL(15,0) DEFAULT 0,
    points_cost INT DEFAULT 0,                    -- Số điểm cần đổi
    applicable_category_id INT DEFAULT NULL,
    start_date DATE,
    expiry_date DATE,
    usage_limit INT DEFAULT NULL,
    usage_count INT DEFAULT 0,
    status ENUM('active','expired','disabled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (applicable_category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

-- =============================================
-- 12. BẢNG VOUCHER CỦA USER
-- =============================================
CREATE TABLE user_vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    voucher_id INT NOT NULL,
    is_used TINYINT(1) DEFAULT 0,
    redeemed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    used_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (voucher_id) REFERENCES vouchers(id)
) ENGINE=InnoDB;

-- =============================================
-- 13. BẢNG NHÀ CUNG CẤP
-- =============================================
CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    contact_person VARCHAR(100),
    phone VARCHAR(15),
    email VARCHAR(100),
    address TEXT,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- 14. BẢNG NHẬP KHO
-- =============================================
CREATE TABLE stock_imports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    import_number VARCHAR(30) NOT NULL UNIQUE,
    supplier_id INT NOT NULL,
    import_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_amount DECIMAL(15,0) DEFAULT 0,
    status ENUM('pending','completed','cancelled') DEFAULT 'pending',
    notes TEXT,
    created_by INT,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- =============================================
-- 15. BẢNG CHI TIẾT NHẬP KHO
-- =============================================
CREATE TABLE stock_import_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    import_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_cost DECIMAL(15,0) NOT NULL,
    subtotal DECIMAL(15,0) NOT NULL,
    FOREIGN KEY (import_id) REFERENCES stock_imports(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- =============================================
-- 16. BẢNG THÔNG BÁO
-- =============================================
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT,
    type ENUM('order','loyalty','promotion','system') DEFAULT 'system',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- 17. BẢNG CẤU HÌNH HỆ THỐNG
-- =============================================
CREATE TABLE system_config (
    config_key VARCHAR(100) PRIMARY KEY,
    config_value VARCHAR(500) NOT NULL,
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- INDEXES
-- =============================================
CREATE INDEX idx_users_phone ON users(phone);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_tier ON users(tier_id);
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_status ON products(status);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_status ON orders(order_status);
CREATE INDEX idx_orders_date ON orders(order_date);
CREATE INDEX idx_loyalty_user ON loyalty_transactions(user_id);
CREATE INDEX idx_loyalty_type ON loyalty_transactions(transaction_type);
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);
