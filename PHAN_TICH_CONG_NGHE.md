# PHÂN TÍCH CHI TIẾT CÔNG NGHỆ FRONTEND VÀ BACKEND
## Hệ Thống Quản Lý Tích Điểm Thành Viên - TGDĐ Loyalty

---

## CHƯƠNG 2: NỀN TẢNG LÝ THUYẾT VÀ CÔNG NGHỆ

### 2.1. Kiến Trúc Hệ Thống

**Mô hình kiến trúc**: Client-Server 3-tier Architecture
```
┌─────────────────────────────────────────┐
│  Presentation Layer (Frontend)          │
│  - HTML5, CSS3 (Tailwind), JavaScript   │
└─────────────┬───────────────────────────┘
              │ HTTP/JSON
              │ CORS Enabled
┌─────────────▼───────────────────────────┐
│  API Layer (Backend)                    │
│  - PHP 7+, RESTful API, PDO             │
└─────────────┬───────────────────────────┘
              │ SQL Queries
┌─────────────▼───────────────────────────┐
│  Data Layer (Database)                  │
│  - MySQL InnoDB, Stored Procedures      │
└─────────────────────────────────────────┘
```

---

## PHẦN I: CÔNG NGHỆ FRONTEND

### 2.2. Công Nghệ Frontend - Chi Tiết

#### 2.2.1. Ngôn Ngữ Lập Trình

**HTML5 - HyperText Markup Language**
- **Phiên bản**: HTML5 (latest standard)
- **Tài liệu**: <!DOCTYPE html>, <meta charset="UTF-8">
- **Chức năng chính**:
  - Markup cho 40+ trang giao diện
  - Semantic HTML tags (header, nav, main, section, footer)
  - Form elements (input, textarea, select)
  - Meta tags cho responsive design
- **Ứng dụng cụ thể**:
  - Phân hệ khách hàng: login.html, home.html, product_list.html, cart.html, checkout_*.html
  - Admin panel: admin_dashboard.html, admin_products.html, admin_orders.html
  - POS system: pos_main.html, pos_invoice.html
  - Warehouse: stock_dashboard.html, supplier_list.html

**CSS3 - Cascading Style Sheets**
- **Phiên bản**: CSS3 (latest)
- **Lấy từ**: Tailwind CSS utility classes
- **Chức năng**:
  - Responsive design (Mobile-first approach)
  - Color system (TGDĐ brand: #ffd400 yellow)
  - Flexbox & Grid layouts
  - Animations & transitions
  - Media queries

**JavaScript (ES6+) - Vanilla JavaScript**
- **Phiên bản**: ECMAScript 6 (ES6) và phía trên
- **Tính năng sử dụng**:
  - Async/await for API calls
  - Arrow functions
  - Template literals
  - Destructuring
  - Fetch API (Promise-based)
  - DOM manipulation
- **Chức năng chính**:
  - Form validation
  - API communication
  - Dynamic UI updates
  - Event handling
  - Local storage management

---

#### 2.2.2. CSS Framework - Tailwind CSS

**Tailwind CSS**
```
CDN: https://cdn.tailwindcss.com
Phiên bản: Latest (loaded from CDN)
Kiểu: Utility-first CSS framework
```

**Chi tiết sử dụng**:

| Thành phần | CSS Classes | Ví dụ | Chức năng |
|-----------|-----------|--------|----------|
| **Layout** | flex, grid, container, max-w-* | `grid grid-cols-1 md:grid-cols-3 gap-6` | Grid layout responsive |
| **Spacing** | p-*, m-*, gap-* | `px-6 py-8 mb-4` | Padding, margin, gap |
| **Colors** | bg-*, text-*, border-* | `bg-[#ffd400] text-gray-800` | Background, text, border |
| **Typography** | font-bold, text-*, leading-* | `font-bold text-2xl text-gray-800` | Font styling |
| **Responsive** | md:, lg:, xl: | `md:col-span-2 lg:w-64` | Media queries |
| **State** | hover:, focus:, active: | `hover:bg-yellow-50 focus:ring-yellow-400` | Interactive states |
| **Effects** | shadow-*, rounded-*, blur- | `rounded-xl shadow-lg blur-sm` | Visual effects |
| **Transform** | scale-, rotate-, translate- | `group-hover:scale-105` | CSS transforms |

**Các Component được xây dựng**:
- **Card component**: `rounded-lg p-6 shadow-md border border-gray-100`
- **Button component**: `bg-black text-[#ffd400] py-3 rounded-lg hover:bg-gray-800`
- **Form input**: `w-full border rounded-lg px-4 py-3 outline-none focus:border-yellow-400`
- **Navigation**: `flex items-center gap-6 text-sm font-medium`
- **Grid layout**: `grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-6`
- **Sidebar**: `w-64 bg-[#202124] text-white flex flex-col`

**Responsive Breakpoints** (Tailwind built-in):
```
- sm: 640px
- md: 768px (tablet)
- lg: 1024px (desktop)
- xl: 1280px (large desktop)
```

---

#### 2.2.3. Icon Library - Font Awesome

**Font Awesome**
```
CDN: https://cdnjs.cloudflare.com/ajax/libs/font-awesome/
Phiên bản: 6.0.0 - 6.4.0
Kiểu: Icon font library
Format: CSS classes
```

**Cách sử dụng**:
```html
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
```

**Icon được sử dụng**:
| Icon | Lớp CSS | Ứng dụng |
|------|---------|----------|
| Search | `fa-search` | Search input |
| Shopping Cart | `fa-shopping-cart` | Cart button |
| User | `fa-user` | Profile icon |
| Menu | `fa-bars` | Navigation menu |
| Logout | `fa-sign-out-alt` | Logout button |
| Edit | `fa-edit` | Edit button |
| Delete | `fa-trash` | Delete button |
| Download | `fa-download` | Export button |
| Phone | `fa-mobile-alt` | Product category |
| Laptop | `fa-laptop` | Product category |
| Tablet | `fa-tablet-alt` | Product category |
| Dashboard | `fa-chart-pie` | Admin menu |
| Report | `fa-chart-line` | Analytics |
| Users | `fa-users` | User management |
| Orders | `fa-shopping-cart` | Order list |
| Products | `fa-mobile-alt` | Product management |
| Voucher | `fa-ticket-alt` | Promotion |
| Wallet | `fa-wallet` | Points |
| Crown | `fa-crown` | VIP tier |
| WiFi | `fa-wifi` | Status indicator |

**Số lượng icon sử dụng**: ~30+ icons khác nhau trong toàn hệ thống

---

#### 2.2.4. JavaScript API - Fetch API

**Fetch API**
- **Loại**: Built-in Web API (không cần external library)
- **Tiêu chuẩn**: WHATWG Fetch Standard
- **Phương pháp**: Promise-based HTTP client
- **Hỗ trợ**: GET, POST, PUT, DELETE, OPTIONS

**File tập trung**: `/backend/assets/api.js`

**Cấu trúc chính**:
```javascript
async function apiCall(endpoint, method = 'GET', data = null) {
    const options = {
        method,
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include'  // Gửi cookie session
    };
    
    if (data && method !== 'GET') {
        options.body = JSON.stringify(data);
    }
    
    try {
        const response = await fetch(`${API_BASE}${endpoint}`, options);
        const result = await response.json();
        return result;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}
```

**Các API endpoint gọi từ frontend**:
```
POST   /backend/api/auth/login.php          - Đăng nhập
POST   /backend/api/auth/register.php       - Đăng ký
POST   /backend/api/auth/logout.php         - Đăng xuất
GET    /backend/api/auth/me.php             - Lấy thông tin user
POST   /backend/api/auth/forgot_password.php - Quên mật khẩu
POST   /backend/api/products/list.php       - Danh sách sản phẩm
GET    /backend/api/products/detail.php     - Chi tiết sản phẩm
GET    /backend/api/cart/index.php          - Giỏ hàng
POST   /backend/api/orders/create.php       - Tạo đơn hàng
GET    /backend/api/orders/list.php         - Danh sách đơn
GET    /backend/api/profile/update.php      - Update profile
GET    /backend/api/admin/dashboard.php     - Admin dashboard
```

**Cách gửi request**:
```javascript
// GET request
const products = await apiCall('/products/list.php?category=1', 'GET');

// POST request
const result = await apiCall('/auth/login.php', 'POST', {
    phone: '0912345678',
    password: 'password123'
});

// Xử lý response
if (result.success) {
    console.log('Thành công:', result.data);
} else {
    console.error('Lỗi:', result.message);
}
```

---

#### 2.2.5. Third-Party Services Integration

**Google OAuth 2.0 - Social Login**
```html
<script src="https://accounts.google.com/gsi/client" async defer></script>
```

**Cách hoạt động**:
- User click button "Đăng nhập bằng Google"
- Mở popup xác thực Google
- Google trả về `id_token`
- Frontend gọi Google API để lấy userinfo
- Endpoint: `https://www.googleapis.com/oauth2/v3/userinfo`
- Backend xác minh token và tạo session

**Ứng dụng**:
- File: `1. Phân hệ Khách hàng/login.html` (dòng 147+)
- Button: "Đăng nhập bằng Google"

**Facebook Login** (framework sẵn sàng, chưa đầy đủ):
```html
<button onclick="loginWithFacebook()" class="...">
    <img src="https://www.svgrepo.com/show/475647/facebook-color.svg">
</button>
```

---

#### 2.2.6. Responsive Design

**Mobile-first Approach**:
```html
<meta name="viewport" content="width=device-width, initial-scale=1.0">
```

**Breakpoint Strategy**:
- **Mobile (< 768px)**: 1 cột
- **Tablet (768px - 1024px)**: 2-3 cột
- **Desktop (> 1024px)**: 4-6 cột

**Ví dụ thực tế**:
```html
<!-- 1 cột trên mobile, 3 cột trên tablet, 4 cột trên desktop -->
<div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-6">
```

---

#### 2.2.7. UI Components & Patterns

**1. Card Component**
```html
<div class="bg-white p-6 rounded-lg shadow-md border border-gray-100">
    <h3 class="font-bold text-lg">Tiêu đề</h3>
    <p class="text-gray-600 mt-2">Nội dung</p>
</div>
```

**2. Button Component**
```html
<button class="bg-black text-[#ffd400] font-bold py-3 rounded-lg 
               hover:bg-gray-800 transition shadow-lg">
    Hành động
</button>
```

**3. Form Input**
```html
<input type="text" 
       class="w-full border rounded-lg px-4 py-3 outline-none 
              focus:border-yellow-400 focus:ring-1 focus:ring-yellow-400" 
       placeholder="Nhập dữ liệu...">
```

**4. Navigation Sidebar**
```html
<aside class="w-64 bg-[#202124] text-white flex flex-col">
    <nav class="flex-1 py-4 space-y-1">
        <a href="#" class="flex items-center px-6 py-3 hover:bg-white/5">
            <i class="fas fa-icon w-6"></i> Menu Item
        </a>
    </nav>
</aside>
```

**5. Badge/Status Indicator**
```html
<span class="text-xs font-bold uppercase bg-yellow-100 
             text-yellow-800 px-2 py-1 rounded">
    Active
</span>
```

**6. Table Component**
```html
<table class="w-full text-left text-sm">
    <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
        <tr>
            <th class="p-4">Cột 1</th>
            <th class="p-4">Cột 2</th>
        </tr>
    </thead>
    <tbody class="border-t">
        <tr class="border-b hover:bg-gray-50">
            <td class="p-4">Dữ liệu</td>
        </tr>
    </tbody>
</table>
```

---

#### 2.2.8. Performance Optimizations

**1. Image Optimization**
- CDN images từ TGDĐ & Cellphones
- Lazy loading (hỗ trợ browser native)

**2. CSS Optimization**
- Tailwind CSS (production build có thể purge unused)
- Inline critical CSS

**3. JavaScript Optimization**
- Fetch API (native, không overhead)
- No framework (lightweight)
- Event delegation for performance

---

## PHẦN II: CÔNG NGHỆ BACKEND

### 2.3. Công Nghệ Backend - Chi Tiết

#### 2.3.1. Ngôn Ngữ Lập Trình

**PHP (PHP: Hypertext Preprocessor)**
```
Phiên bản: PHP 7.0+
Environment: XAMPP (Apache 2.4 + MySQL 5.7+)
Server: Apache HTTP Server
Port: 8080
```

**Tính năng PHP được sử dụng**:
- OOP (Object-Oriented Programming)
- Type hinting (PHP 7+)
- Exception handling
- Namespace
- Built-in functions
- Session management
- File operations

**Các file PHP chính**:
```
/backend/init.php                    - Bootstrap, CORS headers, common functions
/backend/setup.php                   - Setup script (optional)
/backend/config/database.php         - Database configuration
/backend/config/db_connect.php       - PDO connection (Singleton)
/backend/config/oauth_config.php     - OAuth settings
/backend/helpers/auth_middleware.php - Authentication
/backend/helpers/response.php        - Response formatting
/backend/helpers/mailer.php          - Email sending
/backend/assets/api.js               - Frontend API client
/backend/assets/admin-guard.js       - Admin access control
```

---

#### 2.3.2. Database Abstraction Layer - PDO

**PDO (PHP Data Objects)**
```
Loại: Database abstraction layer
Phiên bản: Built-in (PHP 5.1.0+)
Driver: MySQL/MySQLi
```

**Cấu hình PDO** (file: `/backend/config/db_connect.php`):
```php
class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . 
                   ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,  // Raw prepared statements
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit;
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->pdo;
    }
}
```

**PDO Features Sử Dụng**:

| Feature | Ứng dụng | Ví dụ |
|---------|----------|-------|
| **Prepared Statements** | Chống SQL injection | `$stmt = $db->prepare("SELECT * FROM users WHERE phone = ?")`<br/>`$stmt->execute([$phone])` |
| **Error Handling** | Exception throw/catch | `catch (PDOException $e)` |
| **Singleton Pattern** | Reuse connection | `Database::getInstance()` |
| **Fetch Modes** | Trả về array | `PDO::FETCH_ASSOC` |
| **Parameter Binding** | Safe query building | `$stmt->execute([$value])` |

**Các phương thức PDO sử dụng**:
```php
// Query (SELECT)
$stmt = $db->query("SELECT * FROM users");
$users = $stmt->fetchAll();  // Lấy tất cả

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();      // Lấy 1 dòng

$stmt = $db->query("SELECT COUNT(*) as total FROM orders");
$count = $stmt->fetch()['total'];

// Insert
$stmt = $db->prepare("INSERT INTO users (phone, email, password_hash) VALUES (?, ?, ?)");
$stmt->execute([$phone, $email, $hash]);

// Update
$stmt = $db->prepare("UPDATE users SET available_points = ? WHERE id = ?");
$stmt->execute([$points, $id]);

// Delete
$stmt = $db->prepare("DELETE FROM orders WHERE id = ?");
$stmt->execute([$id]);
```

---

#### 2.3.3. Database Management - MySQL

**MySQL Configuration**:
```
Database: loyalty_tgdd
Charset: utf8mb4 (hỗ trợ emoji, tiếng Việt)
Collation: utf8mb4_unicode_ci
Engine: InnoDB (support foreign keys)
```

**Database file**: `/database/schema.sql`

**Bảng chính trong database**:

| Bảng | Chức năng | Khóa chính |
|------|----------|-----------|
| `member_tiers` | Hạng thành viên (Silver, Gold, Diamond) | id |
| `users` | Người dùng (customer, employee, admin) | id, phone (unique) |
| `categories` | Danh mục sản phẩm | id |
| `products` | Sản phẩm | id, sku (unique) |
| `inventory` | Tồn kho | id |
| `user_addresses` | Địa chỉ khách hàng | id |
| `orders` | Đơn hàng | id |
| `order_items` | Chi tiết đơn hàng | id |
| `loyalty_transactions` | Giao dịch điểm | id |
| `vouchers` | Mã khuyến mãi | id |
| `user_vouchers` | Voucher của khách | id |
| `notifications` | Thông báo | id |

**Ví dụ Bảng `users`**:
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phone VARCHAR(15) NOT NULL UNIQUE,
    email VARCHAR(100) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    role ENUM('customer','employee','admin','warehouse') DEFAULT 'customer',
    tier_id INT DEFAULT 1,
    available_points INT DEFAULT 0,
    total_points_earned INT DEFAULT 0,
    year_spending DECIMAL(15,0) DEFAULT 0,
    status ENUM('active','inactive','banned') DEFAULT 'active',
    employee_code VARCHAR(20) DEFAULT NULL,
    branch VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tier_id) REFERENCES member_tiers(id)
) ENGINE=InnoDB;
```

**Data Types sử dụng**:
- `DECIMAL(15,0)`: Số tiền (không dấu phẩy)
- `DECIMAL(3,1)`: Tỷ lệ/Multiplier (1 chữ số sau dấu)
- `ENUM`: Status, role, type (tối ưu storage)
- `TIMESTAMP`: Tự động cập nhật
- `VARCHAR(n)`: Text có độ dài cố định
- `INT`: Số nguyên
- `TEXT`: Text dài

---

#### 2.3.4. Authentication & Authorization

**Session Management**:
```php
// File: /backend/helpers/auth_middleware.php

function requireAuth($allowedRoles = []) {
    session_start();
    
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập']);
        exit;
    }
    
    if (!empty($allowedRoles) && !in_array($_SESSION['user_role'], $allowedRoles)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Không có quyền']);
        exit;
    }
    
    return ['user_id' => $_SESSION['user_id'], 'role' => $_SESSION['user_role']];
}
```

**Tính năng**:
- Session lifetime: 86400 giây (24 giờ)
- Session storage: Server-side (PHP files)
- Cookie-based: `credentials: 'include'` từ frontend
- CORS: Cho phép all origins nhưng kiểm tra session

**Roles-Based Access Control (RBAC)**:
```
- customer      : Người dùng cuối
- employee      : Nhân viên POS
- admin         : Quản trị viên
- warehouse     : Quản lý kho
```

**Password Security**:
```php
// Hash password khi đăng ký
$hash = password_hash($password, PASSWORD_DEFAULT);

// Verify khi đăng nhập
if (!password_verify($password, $user['password_hash'])) {
    // Lỗi
}
```
Algorithm: bcrypt (PHP default)

---

#### 2.3.5. Email & Messaging - SMTP

**SMTP Configuration** (file: `/backend/config/database.php`):
```php
define('MAIL_DRIVER', 'smtp');
define('MAIL_FROM_ADDRESS', 'nhockakuk09@gmail.com');
define('MAIL_FROM_NAME', 'TGDD Loyalty');

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 465);
define('SMTP_SECURE', 'ssl');              // ssl | tls | none
define('SMTP_USERNAME', 'nhockakuk09@gmail.com');
define('SMTP_PASSWORD', 'igoy lqmz sutg gnam');  // App Password
define('SMTP_TIMEOUT', 20);

define('MAIL_ENABLE_OTP_DEBUG', 0);
```

**Email Library** (file: `/backend/helpers/mailer.php`):

**Chức năng chính**:
- `sendEmailViaSmtp()`: Gửi email via SMTP
- Socket-based connection: `stream_socket_client()`
- RFC 5321 & 5322 compliance
- Auth method: LOGIN (cho Gmail)

**Quy trình gửi email**:
```
1. Connect to SMTP (ssl://smtp.gmail.com:465)
2. Server greeting (220)
3. EHLO command (250)
4. AUTH LOGIN (334)
5. Base64(username) & Base64(password)
6. MAIL FROM
7. RCPT TO
8. DATA + message
9. QUIT
```

**Ứng dụng thực tế**:
- OTP verification email (đăng ký)
- Quên mật khẩu
- Order confirmation
- Promotion emails

**Ví dụ Debug Mode**:
```php
if (MAIL_ENABLE_OTP_DEBUG == 1) {
    // Trả về OTP debug code
    return ['otp_debug' => '123456'];
}
```

---

#### 2.3.6. REST API Architecture

**API Base Path**: `/backend/api/`

**Các API Module**:

**1. Authentication Module** (`/api/auth/`)
```
POST   /login.php
POST   /register.php
POST   /logout.php
GET    /me.php                    - Lấy thông tin user hiện tại
POST   /forgot_password.php       - Yêu cầu reset password
POST   /verify_email.php          - Xác thực email
POST   /social_login.php          - Đăng nhập Google/Facebook
```

**2. Product Module** (`/api/products/`)
```
GET    /list.php                  - Danh sách (hỗ trợ filter, search)
GET    /detail.php                - Chi tiết sản phẩm
```

**3. Cart Module** (`/api/cart/`)
```
GET    /index.php                 - Lấy giỏ hàng
POST   /add.php                   - Thêm sản phẩm
DELETE /remove.php                - Xóa sản phẩm
```

**4. Order Module** (`/api/orders/`)
```
POST   /create.php                - Tạo đơn hàng
GET    /list.php                  - Danh sách đơn
GET    /detail.php                - Chi tiết đơn
PUT    /update.php                - Cập nhật trạng thái
```

**5. Profile Module** (`/api/profile/`)
```
POST   /update.php                - Cập nhật thông tin
POST   /avatar.php                - Upload avatar
POST   /change_password.php       - Đổi mật khẩu
GET    /addresses.php             - Danh sách địa chỉ
```

**6. Admin Module** (`/api/admin/`)
```
GET    /dashboard.php             - Tổng quan
GET    /users.php                 - Quản lý người dùng
GET    /products.php              - Quản lý sản phẩm
GET    /orders.php                - Quản lý đơn hàng
GET    /reports.php               - Báo cáo
GET    /vouchers.php              - Quản lý voucher
GET    /config.php                - Cấu hình hệ thống
```

**7. POS Module** (`/api/pos/`)
```
POST   /login.php                 - Đăng nhập nhân viên
GET    /lookup.php                - Tra cứu khách hàng
POST   /sale.php                  - Bán hàng
POST   /returns.php               - Đổi trả
```

**8. Stock Module** (`/api/stock/`)
```
GET    /dashboard.php             - Tổng quan kho
GET    /check.php                 - Kiểm tra tồn kho
POST   /imports.php               - Nhập hàng
GET    /suppliers.php             - Danh sách nhà cung cấp
```

**9. Loyalty Module** (`/api/loyalty/`)
```
GET    /transactions.php          - Giao dịch điểm
```

**10. Notification Module** (`/api/notifications/`)
```
GET    /index.php                 - Danh sách thông báo
```

**11. Voucher Module** (`/api/vouchers/`)
```
GET    /list.php                  - Danh sách voucher
POST   /redeem.php                - Sử dụng voucher
```

**Request/Response Format**:

**Request Header**:
```
POST /backend/api/auth/login.php HTTP/1.1
Content-Type: application/json
Content-Length: 58
Cookie: PHPSESSID=abc123...

Body:
{
    "phone": "0912345678",
    "password": "password123"
}
```

**Response Format**:
```json
{
    "success": true,
    "data": {
        "user_id": 1,
        "phone": "0912345678",
        "email": "user@example.com",
        "full_name": "Nguyễn Văn A",
        "tier": "Gold",
        "available_points": 5000
    },
    "message": "Đăng nhập thành công"
}
```

**Error Response**:
```json
{
    "success": false,
    "message": "Số điện thoại hoặc mật khẩu không đúng"
}
```

---

#### 2.3.7. CORS Configuration

**CORS Headers** (file: `/backend/init.php`):
```php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
```

**Tính năng**:
- Allow all origins (`*`)
- Preflight support (OPTIONS requests)
- JSON content-type
- UTF-8 encoding (hỗ trợ tiếng Việt)

---

#### 2.3.8. Input Validation & Sanitization

**Hàm Validate** (file: `/backend/init.php`):

```php
function validateRequired($data, $fields) {
    $missing = [];
    foreach ($fields as $field) {
        if (!array_key_exists($field, $data)) {
            $missing[] = $field;
            continue;
        }
        
        $value = $data[$field];
        $isMissing = false;
        
        if (is_string($value)) {
            $isMissing = trim($value) === '';
        } elseif (is_array($value)) {
            $isMissing = empty($value);
        } else {
            $isMissing = $value === null;
        }
        
        if ($isMissing) {
            $missing[] = $field;
        }
    }
    
    if (!empty($missing)) {
        errorResponse('Thiếu trường bắt buộc: ' . implode(', ', $missing));
    }
}

function getJsonInput() {
    $input = file_get_contents('php://input');
    return json_decode($input, true) ?? [];
}
```

**Email Validation**:
```php
$isEmail = filter_var($login, FILTER_VALIDATE_EMAIL);
```

**SQL Injection Prevention**:
- Prepared Statements + Parameter Binding
- PDO handles escaping automatically

---

#### 2.3.9. Response Handler

**Helper Functions** (file: `/backend/helpers/response.php`):

```php
function successResponse($data = null, $message = 'Thành công', $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode([
        'success' => true,
        'data' => $data,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function errorResponse($message = 'Lỗi', $statusCode = 400) {
    http_response_code($statusCode);
    echo json_encode([
        'success' => false,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
```

**HTTP Status Codes sử dụng**:
| Code | Ý nghĩa | Ứng dụng |
|------|---------|----------|
| 200 | OK | Request thành công |
| 201 | Created | Tạo resource mới |
| 400 | Bad Request | Dữ liệu không hợp lệ |
| 401 | Unauthorized | Chưa đăng nhập |
| 403 | Forbidden | Không có quyền |
| 404 | Not Found | Không tìm thấy resource |
| 500 | Server Error | Lỗi server |

---

#### 2.3.10. Loyalty Points Logic

**Point Configuration** (file: `/backend/config/database.php`):
```php
define('POINTS_PER_DONG', 100000);  // 100,000đ = 1 điểm
define('POINT_VALUE', 1000);         // 1 điểm = 1,000đ
```

**Tier System** (bảng `member_tiers`):
```
Silver    : min_annual_spending = 0đ,      points_multiplier = 1.0x
Gold      : min_annual_spending = 10M đ,   points_multiplier = 1.2x
Diamond   : min_annual_spending = 50M đ,   points_multiplier = 1.5x
```

**Point Calculation**:
```
Khi mua hàng:
  Points Earned = (Tổng tiền / 100,000) × Multiplier × Loyalty Rate
  
Khi dùng điểm:
  Tiền nhận = Điểm dùng × 1,000
  
Ví dụ:
  - Mua 1,200,000đ × 1.0x = 12 điểm
  - Gold member: 12 × 1.2x = 14.4 ≈ 14 điểm
```

**Transaction Types**:
- `earn`: Kiếm điểm (mua hàng)
- `redeem`: Tiêu điểm (dùng voucher)
- `adjust`: Điều chỉnh (admin)
- `expire`: Hết hạn điểm

---

#### 2.3.11. Business Logic Implementation

**1. Tính Tỷ lệ Tích Điểm**:
```php
$loyaltyRate = $product['loyalty_rate'];      // 1.0, 1.2 (new), etc
$pointsMultiplier = $tier['points_multiplier']; // 1.0 (Silver), 1.2 (Gold), 1.5 (Diamond)
$calculatedPoints = floor(($totalAmount / 100000) * $pointsMultiplier * $loyaltyRate);
```

**2. Xác Định Hạng Thành Viên**:
```php
$yearSpending = $user['year_spending'];
if ($yearSpending >= 50000000) {
    $tier = 'Diamond';
} elseif ($yearSpending >= 10000000) {
    $tier = 'Gold';
} else {
    $tier = 'Silver';
}
```

**3. Kiểm Tra Tồn Kho**:
```php
$stmt = $db->prepare("SELECT quantity FROM inventory WHERE product_id = ?");
$stmt->execute([$productId]);
$stock = $stmt->fetch();
if ($stock['quantity'] < $requestedQty) {
    errorResponse('Sản phẩm không đủ tồn kho');
}
```

**4. Xử Lý Đơn Hàng**:
```php
// Tạo order
INSERT INTO orders (user_id, total_amount, order_status) VALUES (?, ?, 'pending')

// Thêm order items
INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)

// Cập nhật điểm
UPDATE users SET available_points = available_points + ? WHERE id = ?

// Ghi nhận transaction
INSERT INTO loyalty_transactions (user_id, transaction_type, points_amount) VALUES (?, 'earn', ?)
```

---

## PHẦN III: CÁC CÔNG CỤ & INFRASTRUCTURE

### 2.4. Công Cụ Phát Triển

#### 2.4.1. Docker & Containerization

**Docker Compose** (file: `docker-compose.yml`):
```yaml
services:
  db:
    image: postgres:15
    environment:
      POSTGRES_DB: pttkht
      POSTGRES_USER: postgres
      POSTGRES_PASSWORD: 123
    ports:
      - "5432:5432"

  java-env:
    image: eclipse-temurin:17-jdk
    volumes:
      - .:/app
    working_dir: /app
    tty: true
    stdin_open: true
```

**Chức năng**:
- PostgreSQL 15: Database alternative
- Java 17 JDK: Có thể mở rộng cho backend Java

**Cách sử dụng**:
```bash
docker-compose up -d      # Chạy services
docker-compose down       # Dừng services
```

#### 2.4.2. Web Server

**Apache HTTP Server** (XAMPP):
- Version: 2.4+
- Port: 8080
- Document Root: `/htdocs/Demo-main`
- Modules: mod_rewrite, mod_ssl

#### 2.4.3. Version Control

**Git**:
- Repository: Demo-main
- Branching strategy: Implicit

#### 2.4.4. File Structure

```
/Demo-main/
├── backend/
│   ├── api/
│   │   ├── admin/
│   │   ├── auth/
│   │   ├── cart/
│   │   ├── loyalty/
│   │   ├── notifications/
│   │   ├── orders/
│   │   ├── pos/
│   │   ├── products/
│   │   ├── profile/
│   │   ├── stock/
│   │   └── vouchers/
│   ├── assets/
│   │   ├── api.js
│   │   └── admin-guard.js
│   ├── config/
│   │   ├── database.php
│   │   ├── db_connect.php
│   │   └── oauth_config.php
│   ├── helpers/
│   │   ├── auth_middleware.php
│   │   ├── mailer.php
│   │   └── response.php
│   ├── init.php
│   └── setup.php
├── database/
│   ├── schema.sql
│   ├── seed.sql
│   └── migrate_oauth.php
├── 1. Phân hệ Khách hàng/
├── 2. POS (Nhân viên)/
├── 3. Admin (Quản trị)/
├── 4. Kho Đối tác/
├── 5. Trang phụ/
├── Image/
├── docker-compose.yml
├── context.xml
└── README.md
```

---

## PHẦN IV: TÓM TẮT CÔNG NGHỆ

### 2.5. Summary - Tech Stack

**Frontend Stack**:
```
┌─ Markup: HTML5
├─ Styling: CSS3 (Tailwind CSS 6.0.0)
├─ Icons: Font Awesome 6.0.0 - 6.4.0
├─ Language: JavaScript (ES6+)
├─ HTTP Client: Fetch API
├─ Auth: Google OAuth 2.0
└─ Deployment: Static HTML files
```

**Backend Stack**:
```
┌─ Language: PHP 7+
├─ Framework: None (Vanilla PHP)
├─ Architecture: RESTful API
├─ Database: MySQL InnoDB
├─ ORM/Query Builder: PDO
├─ Authentication: PHP Session + RBAC
├─ Email: SMTP (Gmail)
└─ Deployment: Apache XAMPP
```

**Infrastructure**:
```
┌─ Web Server: Apache 2.4+
├─ Database: MySQL 5.7+ / PostgreSQL 15
├─ Container: Docker + Docker Compose
├─ OS: Windows (XAMPP) / Linux (Docker)
└─ Port: 8080 (Apache), 5432 (PostgreSQL)
```

### 2.6. So Sánh với Các Công Nghệ Khác

| Aspect | Hiện tại | Có thể thay thế |
|--------|---------|-----------------|
| Frontend CSS | Tailwind CSS | Bootstrap, Foundation |
| Frontend JS | Vanilla | React, Vue, Angular |
| Backend | PHP Vanilla | Laravel, Symfony, Slim |
| Database | MySQL | PostgreSQL, MongoDB |
| Authentication | Session + RBAC | JWT, OAuth 2.0 |
| Email | SMTP | SendGrid, Mailgun |
| Hosting | XAMPP (Local) | AWS, Azure, Heroku |

### 2.7. Thế Mạnh & Hạn Chế

**Thế Mạnh**:
✓ Lightweight (không cần framework nặng)
✓ Responsive (Tailwind CSS mobile-first)
✓ Secure (PDO + prepared statements)
✓ Modular (tách biệt concerns)
✓ Easy to understand (vanilla code)
✓ Social login ready (Google OAuth)

**Hạn Chế**:
✗ Không có built-in routing (phải tạo URL paths)
✗ Không có ORM (phải viết SQL)
✗ Scalability (single process PHP)
✗ API documentation (chưa có Swagger)
✗ Unit testing (chưa có framework test)
✗ Type safety (PHP dynamic typing)

### 2.8. Khuyến Nghị Nâng Cấp

**Ngắn hạn**:
1. Thêm API documentation (Swagger/OpenAPI)
2. Implement unit testing (PHPUnit)
3. Add frontend build tool (Vite, Webpack)

**Dài hạn**:
1. Migrate to Laravel/Symfony
2. Add frontend framework (React/Vue)
3. Implement microservices
4. Add caching layer (Redis)
5. Database optimization (indexing, sharding)

---

## Kết Luận

Hệ thống sử dụng **tech stack hiện đại nhưng đơn giản**, phù hợp cho dự án demo/prototyping. Với Tailwind CSS + Vanilla JS ở frontend và Vanilla PHP + PDO ở backend, codebase dễ hiểu và bảo trì. Để scale lên sản phẩm thực tế, nên xem xét sử dụng framework backend (Laravel) và frontend framework (React/Vue).

