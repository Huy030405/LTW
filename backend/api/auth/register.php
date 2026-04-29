<?php
/**
 * API: ĐĂNG KÝ
 * POST /backend/api/auth/register.php
 * Body: { full_name, phone, email?, password, confirm_password }
 */

require_once __DIR__ . '/../../init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

$data = getJsonInput();
validateRequired($data, ['full_name', 'phone', 'password', 'confirm_password']);

$fullName = trim($data['full_name']);
$phone = trim($data['phone']);
$email = isset($data['email']) ? trim($data['email']) : null;
$password = $data['password'];
$confirmPassword = $data['confirm_password'];

// Validate
if (!preg_match('/^[\p{L}\s]+$/u', $fullName)) {
    errorResponse('Họ tên chỉ được chứa chữ cái và khoảng trắng');
}

if (!preg_match('/^0[0-9]{9}$/', $phone)) {
    errorResponse('Số điện thoại không hợp lệ (10 chữ số, bắt đầu bằng 0)');
}

if (strlen($password) < 8) {
    errorResponse('Mật khẩu phải có ít nhất 8 ký tự');
}

if ($password !== $confirmPassword) {
    errorResponse('Mật khẩu xác nhận không khớp');
}

if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    errorResponse('Email không hợp lệ');
}

$db = Database::getInstance()->getConnection();

// Kiểm tra phone đã tồn tại
$stmt = $db->prepare("SELECT id FROM users WHERE phone = ?");
$stmt->execute([$phone]);
if ($stmt->fetch()) {
    errorResponse('Số điện thoại đã được đăng ký');
}

// Tạo user mới
$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $db->prepare("
    INSERT INTO users (phone, email, password_hash, full_name, role, tier_id, available_points) 
    VALUES (?, ?, ?, ?, 'customer', 1, 0)
");
$stmt->execute([$phone, $email, $passwordHash, $fullName]);

$userId = $db->lastInsertId();

// Tạo thông báo chào mừng
$stmt = $db->prepare("
    INSERT INTO notifications (user_id, title, message, type)
    VALUES (?, 'Chào mừng bạn!', 'Chào mừng bạn đến với chương trình Loyalty TGDĐ. Hãy mua sắm để tích điểm nhé!', 'system')
");
$stmt->execute([$userId]);

successResponse([
    'user_id' => $userId
], 'Đăng ký thành công! Vui lòng đăng nhập.');
