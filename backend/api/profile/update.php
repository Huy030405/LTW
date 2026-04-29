<?php
/**
 * API: CẬP NHẬT THÔNG TIN CÁ NHÂN
 * PUT /backend/api/profile/update.php
 * Body: { full_name?, date_of_birth?, cccd?, gender?, email?, phone? }
 */

require_once __DIR__ . '/../../init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
    errorResponse('Method not allowed', 405);
}

$auth = requireAuth();
$userId = $auth['user_id'];
$data = getJsonInput();
$db = Database::getInstance()->getConnection();

$fields = [];
$params = [];

// Họ tên - chỉ chữ cái và khoảng trắng
if (isset($data['full_name'])) {
    $name = trim($data['full_name']);
    if (!preg_match('/^[\p{L}\s]+$/u', $name)) {
        errorResponse('Họ tên chỉ được chứa chữ cái và khoảng trắng');
    }
    $fields[] = 'full_name = ?';
    $params[] = $name;
}

// Ngày sinh
if (isset($data['date_of_birth'])) {
    $dob = trim($data['date_of_birth']);
    if ($dob && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
        errorResponse('Ngày sinh không hợp lệ');
    }
    $fields[] = 'date_of_birth = ?';
    $params[] = $dob ?: null;
}

// CCCD
if (isset($data['cccd'])) {
    $cccd = trim($data['cccd']);
    if ($cccd && !preg_match('/^\d{12}$/', $cccd)) {
        errorResponse('CCCD phải là 12 chữ số');
    }
    $fields[] = 'cccd = ?';
    $params[] = $cccd ?: null;
}

// Giới tính
if (isset($data['gender'])) {
    $gender = $data['gender'];
    if ($gender && !in_array($gender, ['male', 'female', 'other'])) {
        errorResponse('Giới tính không hợp lệ');
    }
    $fields[] = 'gender = ?';
    $params[] = $gender ?: null;
}

// Email - chỉ cập nhật nếu thay đổi, reset verified
if (isset($data['email'])) {
    $email = trim($data['email']);
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        errorResponse('Email không hợp lệ');
    }
    // Kiểm tra email đã dùng bởi user khác chưa
    if ($email) {
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $userId]);
        if ($stmt->fetch()) {
            errorResponse('Email đã được sử dụng bởi tài khoản khác');
        }
    }
    // Lấy email cũ để so sánh
    $stmt = $db->prepare("SELECT email FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $oldEmail = $stmt->fetchColumn();
    
    $fields[] = 'email = ?';
    $params[] = $email ?: null;
    
    // Reset verified nếu email thay đổi
    if ($email !== $oldEmail) {
        $fields[] = 'email_verified = 0';
    }
}

// Số điện thoại
if (isset($data['phone'])) {
    $phone = trim($data['phone']);
    if (!preg_match('/^0[0-9]{9}$/', $phone)) {
        errorResponse('Số điện thoại không hợp lệ (10 chữ số, bắt đầu bằng 0)');
    }
    $stmt = $db->prepare("SELECT id FROM users WHERE phone = ? AND id != ?");
    $stmt->execute([$phone, $userId]);
    if ($stmt->fetch()) {
        errorResponse('Số điện thoại đã được sử dụng bởi tài khoản khác');
    }
    $fields[] = 'phone = ?';
    $params[] = $phone;
}

if (empty($fields)) {
    errorResponse('Không có dữ liệu cần cập nhật');
}

$params[] = $userId;
$sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->execute($params);

successResponse(null, 'Cập nhật thông tin thành công');
