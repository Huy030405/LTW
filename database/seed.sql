-- =============================================
-- DỮ LIỆU MẪU - HỆ THỐNG TÍCH ĐIỂM LOYALTY
-- =============================================

USE loyalty_tgdd;

-- =============================================
-- 1. HẠNG THÀNH VIÊN
-- =============================================
INSERT INTO member_tiers (tier_name, min_annual_spending, points_multiplier, description, icon, color_code, sort_order) VALUES
('Silver', 0, 1.0, 'Hạng Bạc - Mặc định khi đăng ký', 'fa-medal', '#C0C0C0', 1),
('Gold', 10000000, 1.2, 'Hạng Vàng - Chi tiêu từ 10 triệu/năm', 'fa-crown', '#FFD700', 2),
('Diamond', 25000000, 1.5, 'Hạng Kim Cương - Chi tiêu từ 25 triệu/năm', 'fa-gem', '#B9F2FF', 3);

-- =============================================
-- 2. CẤU HÌNH HỆ THỐNG
-- =============================================
INSERT INTO system_config (config_key, config_value, description) VALUES
('points_per_dong', '100000', 'Số tiền VNĐ để nhận 1 điểm (mặc định 100.000đ = 1 điểm)'),
('point_value', '1000', 'Giá trị 1 điểm quy đổi ra VNĐ'),
('free_shipping_threshold', '500000', 'Giá trị đơn hàng tối thiểu để miễn phí ship'),
('default_shipping_fee', '30000', 'Phí vận chuyển mặc định'),
('max_points_redeem_percent', '50', 'Tỷ lệ tối đa điểm có thể dùng cho 1 đơn hàng (%)');

-- =============================================
-- 3. NGƯỜI DÙNG
-- Password mặc định: 123456 (hash bằng password_hash PHP)
-- =============================================
INSERT INTO users (phone, email, password_hash, full_name, role, tier_id, available_points, total_points_earned, year_spending, employee_code, branch) VALUES
('0901234567', 'nguyenvanan@gmail.com', '$2y$10$TYwAsQ0QzXHqTGKc/nfGlOL6aZGBoLQNMpUjnNMTdAjkZmVvXEDcS', 'Nguyễn Văn An', 'customer', 2, 25000, 54300, 35000000, NULL, NULL),
('0912345678', 'tranthib@gmail.com', '$2y$10$TYwAsQ0QzXHqTGKc/nfGlOL6aZGBoLQNMpUjnNMTdAjkZmVvXEDcS', 'Trần Thị B', 'customer', 1, 5200, 8100, 4500000, NULL, NULL),
('0923456789', 'levanc@gmail.com', '$2y$10$TYwAsQ0QzXHqTGKc/nfGlOL6aZGBoLQNMpUjnNMTdAjkZmVvXEDcS', 'Lê Văn C', 'customer', 3, 48000, 120500, 52000000, NULL, NULL),
('0934567890', 'phamthid@gmail.com', '$2y$10$TYwAsQ0QzXHqTGKc/nfGlOL6aZGBoLQNMpUjnNMTdAjkZmVvXEDcS', 'Phạm Thị D', 'customer', 1, 1500, 3200, 2800000, NULL, NULL),
('0900000001', 'nv036@tgdd.vn', '$2y$10$TYwAsQ0QzXHqTGKc/nfGlOL6aZGBoLQNMpUjnNMTdAjkZmVvXEDcS', 'Hoàng Văn E', 'employee', 1, 0, 0, 0, 'NV036', 'TGDĐ Quận 1'),
('0900000002', 'nv042@tgdd.vn', '$2y$10$TYwAsQ0QzXHqTGKc/nfGlOL6aZGBoLQNMpUjnNMTdAjkZmVvXEDcS', 'Nguyễn Thị F', 'employee', 1, 0, 0, 0, 'NV042', 'TGDĐ Quận 7'),
('0900000099', 'admin@tgdd.vn', '$2y$10$TYwAsQ0QzXHqTGKc/nfGlOL6aZGBoLQNMpUjnNMTdAjkZmVvXEDcS', 'Admin TGDĐ', 'admin', 1, 0, 0, 0, NULL, NULL),
('0900000088', 'kho@tgdd.vn', '$2y$10$TYwAsQ0QzXHqTGKc/nfGlOL6aZGBoLQNMpUjnNMTdAjkZmVvXEDcS', 'Quản lý Kho', 'warehouse', 1, 0, 0, 0, NULL, 'Kho Trung tâm');

-- =============================================
-- 4. DANH MỤC
-- =============================================
INSERT INTO categories (name, slug, sort_order) VALUES
('Điện thoại', 'dien-thoai', 1),
('Laptop', 'laptop', 2),
('Tablet', 'tablet', 3),
('Phụ kiện', 'phu-kien', 4),
('Đồng hồ thông minh', 'dong-ho', 5),
('Âm thanh', 'am-thanh', 6);

-- =============================================
-- 5. SẢN PHẨM
-- =============================================
INSERT INTO products (sku, name, description, brand, category_id, price, original_price, image_url, loyalty_rate, status) VALUES
('IP15-PM-256', 'iPhone 15 Pro Max 256GB', 'iPhone 15 Pro Max với chip A17 Pro, camera 48MP', 'Apple', 1, 31990000, 34990000, 'https://cdn.tgdd.vn/Products/Images/42/305658/iphone-15-pro-max-blue-thumbnew-600x600.jpg', 1.0, 'on_sale'),
('IP15-P-128', 'iPhone 15 Pro 128GB', 'iPhone 15 Pro chip A17 Pro, titanium design', 'Apple', 1, 26990000, 28990000, 'https://cdn.tgdd.vn/Products/Images/42/303891/iphone-15-pro-blue-thumbnew-600x600.jpg', 1.0, 'on_sale'),
('IP15-128', 'iPhone 15 128GB', 'iPhone 15 với Dynamic Island, camera 48MP', 'Apple', 1, 19990000, 22990000, 'https://cdn.tgdd.vn/Products/Images/42/299033/iphone-15-pink-thumbnew-600x600.jpg', 1.0, 'on_sale'),
('SS-S24U-256', 'Samsung Galaxy S24 Ultra 256GB', 'Galaxy S24 Ultra với Galaxy AI, S Pen tích hợp', 'Samsung', 1, 29990000, 33990000, 'https://cdn.tgdd.vn/Products/Images/42/307174/ss-s24-ultra-grey-thumbnew-600x600.jpg', 1.0, 'on_sale'),
('SS-S24-128', 'Samsung Galaxy S24 128GB', 'Galaxy S24 chip Exynos 2400, màn hình 6.2"', 'Samsung', 1, 17990000, 19990000, 'https://cdn.tgdd.vn/Products/Images/42/307171/samsung-galaxy-s24-grey-thumbnew-600x600.jpg', 1.0, 'on_sale'),
('XM-14U', 'Xiaomi 14 Ultra', 'Xiaomi 14 Ultra camera Leica, Snapdragon 8 Gen 3', 'Xiaomi', 1, 23990000, 25990000, 'https://cdn.tgdd.vn/Products/Images/42/320721/xiaomi-14-ultra-black-thumb-600x600.jpg', 1.2, 'new'),
('MB-AIR-M3', 'MacBook Air M3 13 inch', 'MacBook Air chip M3, 8GB RAM, 256GB SSD', 'Apple', 2, 27490000, 29990000, 'https://cdn.tgdd.vn/Products/Images/44/322120/macbook-air-m3-2024-13-inch-xam-thumb-600x600.png', 1.0, 'on_sale'),
('MB-PRO-M3', 'MacBook Pro M3 14 inch', 'MacBook Pro chip M3 Pro, 18GB RAM, 512GB SSD', 'Apple', 2, 44990000, 49990000, 'https://cdn.tgdd.vn/Products/Images/44/318817/macbook-pro-14-inch-m3-pro-den-thumb-600x600.png', 1.0, 'on_sale'),
('IPAD-AIR-M2', 'iPad Air M2 11 inch', 'iPad Air chip M2, màn hình 11 inch Liquid Retina', 'Apple', 3, 16490000, 18490000, 'https://cdn.tgdd.vn/Products/Images/522/322089/ipad-air-m2-2024-11-inch-xam-thumb-600x600.png', 1.0, 'on_sale'),
('AP-AIRPODS-P2', 'AirPods Pro 2 USB-C', 'AirPods Pro thế hệ 2 với cổng USB-C, chống ồn ANC', 'Apple', 4, 5990000, 6990000, 'https://cdn.tgdd.vn/Products/Images/54/315014/airpods-pro-2-2023-usb-c-thumb-600x600.jpg', 1.0, 'on_sale'),
('SS-BUDS3P', 'Samsung Galaxy Buds3 Pro', 'Tai nghe Galaxy Buds3 Pro chống ồn AI', 'Samsung', 4, 4990000, 5990000, 'https://cdn.tgdd.vn/Products/Images/54/326038/samsung-galaxy-buds3-pro-xam-thumb-600x600.jpg', 1.2, 'new'),
('AW-ULTRA2', 'Apple Watch Ultra 2', 'Apple Watch Ultra 2 titanium, GPS + Cellular', 'Apple', 5, 21990000, 23990000, 'https://cdn.tgdd.vn/Products/Images/7077/316149/apple-watch-ultra-2-49mm-lte-vien-titanium-day-alpine-thumb-600x600.jpg', 1.0, 'on_sale');

-- =============================================
-- 6. TỒN KHO
-- =============================================
INSERT INTO inventory (product_id, quantity, min_threshold, warehouse_location) VALUES
(1, 15, 5, 'Kho HCM - Kệ A1'),
(2, 22, 5, 'Kho HCM - Kệ A2'),
(3, 35, 10, 'Kho HCM - Kệ A3'),
(4, 18, 5, 'Kho HCM - Kệ B1'),
(5, 30, 10, 'Kho HCM - Kệ B2'),
(6, 8, 5, 'Kho HCM - Kệ B3'),
(7, 12, 5, 'Kho HCM - Kệ C1'),
(8, 7, 3, 'Kho HCM - Kệ C2'),
(9, 20, 8, 'Kho HCM - Kệ D1'),
(10, 45, 15, 'Kho HCM - Kệ E1'),
(11, 25, 10, 'Kho HCM - Kệ E2'),
(12, 10, 3, 'Kho HCM - Kệ F1');

-- =============================================
-- 7. ĐỊA CHỈ KHÁCH HÀNG
-- =============================================
INSERT INTO user_addresses (user_id, full_name, phone, province, district, ward, address_detail, is_default) VALUES
(1, 'Nguyễn Văn An', '0901234567', 'TP. Hồ Chí Minh', 'Quận 1', 'Phường Bến Nghé', '123 Nguyễn Huệ', 1),
(1, 'Nguyễn Văn An', '0901234567', 'TP. Hồ Chí Minh', 'Quận 7', 'Phường Tân Phú', '456 Nguyễn Hữu Thọ', 0),
(2, 'Trần Thị B', '0912345678', 'Hà Nội', 'Quận Cầu Giấy', 'Phường Dịch Vọng', '78 Xuân Thủy', 1),
(3, 'Lê Văn C', '0923456789', 'TP. Hồ Chí Minh', 'Quận Bình Thạnh', 'Phường 25', '90 Điện Biên Phủ', 1);

-- =============================================
-- 8. VOUCHER
-- =============================================
INSERT INTO vouchers (code, name, description, discount_type, discount_value, max_discount, min_order_value, points_cost, start_date, expiry_date, usage_limit, status) VALUES
('GIAM500K', 'Giảm 500K', 'Giảm 500.000đ cho đơn từ 5 triệu', 'fixed', 500000, NULL, 5000000, 500, '2026-01-01', '2026-12-31', 100, 'active'),
('GIAM10PT', 'Giảm 10%', 'Giảm 10% tối đa 1 triệu cho đơn từ 3 triệu', 'percent', 10, 1000000, 3000000, 300, '2026-01-01', '2026-12-31', 200, 'active'),
('GIAM200K', 'Giảm 200K phụ kiện', 'Giảm 200.000đ cho phụ kiện từ 1 triệu', 'fixed', 200000, NULL, 1000000, 200, '2026-01-01', '2026-06-30', 500, 'active'),
('FREESHIP', 'Miễn phí vận chuyển', 'Free ship cho đơn từ 300K', 'fixed', 30000, NULL, 300000, 50, '2026-01-01', '2026-12-31', 1000, 'active'),
('GOLD1M', 'Ưu đãi Gold 1 triệu', 'Giảm 1 triệu cho thành viên Gold+', 'fixed', 1000000, NULL, 10000000, 1000, '2026-01-01', '2026-12-31', 50, 'active');

-- =============================================
-- 9. USER VOUCHERS
-- =============================================
INSERT INTO user_vouchers (user_id, voucher_id, is_used) VALUES
(1, 1, 0),
(1, 2, 0),
(1, 4, 0),
(2, 3, 0),
(2, 4, 0),
(3, 1, 0),
(3, 5, 0);

-- =============================================
-- 10. ĐƠN HÀNG MẪU
-- =============================================
INSERT INTO orders (order_number, user_id, delivery_name, delivery_phone, delivery_address, subtotal, shipping_fee, discount_amount, total_amount, payment_method, points_earned, points_redeemed, order_status, order_source) VALUES
('#HD-20260120-09988', 1, 'Nguyễn Văn An', '0901234567', '123 Nguyễn Huệ, Q.1, HCM', 31990000, 0, 0, 31990000, 'vnpay', 319, 0, 'completed', 'web'),
('#HD-20260215-10234', 1, 'Nguyễn Văn An', '0901234567', '123 Nguyễn Huệ, Q.1, HCM', 5990000, 0, 500000, 5490000, 'cod', 54, 0, 'completed', 'web'),
('#HD-20260310-11567', 2, 'Trần Thị B', '0912345678', '78 Xuân Thủy, Cầu Giấy, HN', 19990000, 0, 0, 19990000, 'credit_card', 199, 0, 'shipped', 'web'),
('#POS-20260401-001', 3, 'Lê Văn C', '0923456789', 'Mua tại cửa hàng', 29990000, 0, 1000000, 28990000, 'vnpay', 434, 0, 'completed', 'pos'),
('#HD-20260410-12890', 1, 'Nguyễn Văn An', '0901234567', '456 Nguyễn Hữu Thọ, Q.7, HCM', 4990000, 30000, 0, 5020000, 'cod', 49, 2000, 'processing', 'web');

-- =============================================
-- 11. CHI TIẾT ĐƠN HÀNG
-- =============================================
INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, subtotal) VALUES
(1, 1, 'iPhone 15 Pro Max 256GB', 1, 31990000, 31990000),
(2, 10, 'AirPods Pro 2 USB-C', 1, 5990000, 5990000),
(3, 3, 'iPhone 15 128GB', 1, 19990000, 19990000),
(4, 4, 'Samsung Galaxy S24 Ultra 256GB', 1, 29990000, 29990000),
(5, 11, 'Samsung Galaxy Buds3 Pro', 1, 4990000, 4990000);

-- =============================================
-- 12. GIAO DỊCH LOYALTY
-- =============================================
INSERT INTO loyalty_transactions (user_id, order_id, transaction_type, points_amount, balance_after, description) VALUES
(1, 1, 'earn', 319, 319, 'Tích điểm từ đơn hàng #HD-20260120-09988'),
(1, 2, 'earn', 54, 373, 'Tích điểm từ đơn hàng #HD-20260215-10234'),
(1, NULL, 'promotion', 24627, 25000, 'Điểm thưởng chương trình Tết 2026'),
(1, 5, 'redeem', -2000, 23000, 'Sử dụng điểm cho đơn #HD-20260410-12890'),
(1, 5, 'earn', 49, 23049, 'Tích điểm từ đơn hàng #HD-20260410-12890'),
(2, 3, 'earn', 199, 5200, 'Tích điểm từ đơn hàng #HD-20260310-11567'),
(3, 4, 'earn', 434, 48000, 'Tích điểm từ đơn hàng #POS-20260401-001');

-- =============================================
-- 13. NHÀ CUNG CẤP
-- =============================================
INSERT INTO suppliers (name, contact_person, phone, email, address, status) VALUES
('Apple Việt Nam', 'Nguyễn Minh Tuấn', '0281234567', 'supplier@apple.vn', 'Tầng 15, Bitexco Tower, Q.1, HCM', 'active'),
('Samsung Vina', 'Trần Quốc Huy', '0287654321', 'supplier@samsung.vn', 'Khu CN Yên Phong, Bắc Ninh', 'active'),
('Xiaomi Distribution VN', 'Phạm Thanh Tùng', '0289876543', 'supplier@xiaomi.vn', '168 Nguyễn Thị Minh Khai, Q.3, HCM', 'active');

-- =============================================
-- 14. NHẬP KHO MẪU
-- =============================================
INSERT INTO stock_imports (import_number, supplier_id, import_date, total_amount, status, created_by) VALUES
('NK-20260401-001', 1, '2026-04-01 09:00:00', 639800000, 'completed', 8),
('NK-20260410-002', 2, '2026-04-10 14:00:00', 299900000, 'completed', 8),
('NK-20260415-003', 3, '2026-04-15 10:00:00', 191920000, 'pending', 8);

INSERT INTO stock_import_items (import_id, product_id, quantity, unit_cost, subtotal) VALUES
(1, 1, 10, 28000000, 280000000),
(1, 2, 10, 23500000, 235000000),
(1, 10, 20, 4990000, 99800000),
(1, 12, 5, 5000000, 25000000),
(2, 4, 5, 26000000, 130000000),
(2, 5, 10, 15500000, 155000000),
(2, 11, 5, 2980000, 14900000),
(3, 6, 8, 20990000, 167920000),
(3, 9, 8, 3000000, 24000000);

-- =============================================
-- 15. THÔNG BÁO MẪU
-- =============================================
INSERT INTO notifications (user_id, title, message, type) VALUES
(1, 'Đơn hàng đang xử lý', 'Đơn hàng #HD-20260410-12890 đang được xử lý', 'order'),
(1, 'Tích điểm thành công', 'Bạn đã nhận được 319 điểm từ đơn hàng #HD-20260120-09988', 'loyalty'),
(1, 'Voucher mới', 'Bạn vừa nhận được voucher GIAM500K - Giảm 500K', 'promotion'),
(2, 'Đơn hàng đang giao', 'Đơn hàng #HD-20260310-11567 đang được vận chuyển', 'order'),
(3, 'Nâng hạng Diamond', 'Chúc mừng! Bạn đã được nâng lên hạng Kim Cương', 'loyalty');
