<?php
/**
 * SETUP SCRIPT - Tạo database và seed dữ liệu mẫu
 * Truy cập: http://localhost/Demo-main/backend/setup.php
 */

$host = 'localhost';
$port = '3307';
$user = 'root';
$pass = '';

echo "<html><head><title>Setup Database - Loyalty TGDĐ</title>";
echo '<style>body{font-family:Arial;max-width:800px;margin:40px auto;padding:20px;background:#f5f5f5}';
echo '.box{background:white;padding:20px;margin:10px 0;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1)}';
echo '.ok{color:#16a34a}.err{color:#dc2626}.info{color:#2563eb}h1{color:#ffd400;background:#1a1a1a;padding:15px;border-radius:8px;text-align:center}';
echo 'a.btn{display:inline-block;padding:10px 20px;background:#ffd400;color:#1a1a1a;text-decoration:none;border-radius:5px;font-weight:bold;margin:5px}</style></head>';
echo '<body><h1>🔧 Setup Database - Hệ thống Loyalty TGDĐ</h1>';

try {
    // 1. Kết nối MySQL
    $pdo = new PDO("mysql:host=$host;port=$port", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo '<div class="box"><p class="ok">✅ Kết nối MySQL thành công</p></div>';

    // 2. Chạy schema.sql
    echo '<div class="box"><h3>📦 Tạo Database & Tables</h3>';
    $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
    $pdo->exec($schema);
    echo '<p class="ok">✅ Đã tạo database <strong>loyalty_tgdd</strong> và tất cả bảng</p></div>';

    // 3. Chạy seed.sql
    echo '<div class="box"><h3>🌱 Nhập dữ liệu mẫu</h3>';
    $seed = file_get_contents(__DIR__ . '/../database/seed.sql');
    $pdo->exec($seed);
    echo '<p class="ok">✅ Đã nhập dữ liệu mẫu thành công</p></div>';

    // 4. Kiểm tra
    $pdo->exec("USE loyalty_tgdd");
    echo '<div class="box"><h3>📊 Kết quả</h3><table border="0" cellpadding="5">';

    $tables = ['users', 'products', 'categories', 'orders', 'order_items', 'vouchers', 
               'member_tiers', 'loyalty_transactions', 'inventory', 'suppliers', 'notifications'];
    foreach ($tables as $table) {
        $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        echo "<tr><td>$table</td><td><strong>$count</strong> records</td></tr>";
    }
    echo '</table></div>';

    // Tài khoản test
    echo '<div class="box"><h3>👤 Tài khoản test (Password: 123456)</h3>';
    echo '<table border="0" cellpadding="8">';
    echo '<tr style="background:#f0f0f0"><th>Vai trò</th><th>Đăng nhập</th><th>Tên</th></tr>';
    echo '<tr><td>🛒 Khách hàng</td><td>SĐT: <strong>0901234567</strong></td><td>Nguyễn Văn An (Gold)</td></tr>';
    echo '<tr><td>🛒 Khách hàng</td><td>SĐT: <strong>0923456789</strong></td><td>Lê Văn C (Diamond)</td></tr>';
    echo '<tr><td>💼 Nhân viên POS</td><td>Mã NV: <strong>NV036</strong></td><td>Hoàng Văn E</td></tr>';
    echo '<tr><td>⚙️ Admin</td><td>SĐT: <strong>0900000099</strong></td><td>Admin TGDĐ</td></tr>';
    echo '<tr><td>📦 Quản lý Kho</td><td>SĐT: <strong>0900000088</strong></td><td>Quản lý Kho</td></tr>';
    echo '</table></div>';

    echo '<div class="box" style="text-align:center">';
    echo '<p class="ok" style="font-size:18px">🎉 Setup hoàn tất! Backend đã sẵn sàng.</p>';
    echo '<a class="btn" href="/Demo-main/5.%20Trang%20ph%E1%BB%A5/index.html">📱 Vào trang chủ</a>';
    echo '<a class="btn" href="/Demo-main/1.%20Ph%C3%A2n%20h%E1%BB%87%20Kh%C3%A1ch%20h%C3%A0ng/login.html">🔐 Đăng nhập</a>';
    echo '</div>';

} catch (PDOException $e) {
    echo '<div class="box"><p class="err">❌ Lỗi: ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p class="info">💡 Đảm bảo XAMPP đã khởi động MySQL</p></div>';
}

echo '</body></html>';
