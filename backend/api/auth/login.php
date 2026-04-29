<?php
/**
 * API: ĐĂNG NHẬP
 * POST /backend/api/auth/login.php
 * Body: { phone, password }
 */

require_once __DIR__ . '/../../init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

$data = getJsonInput();
validateRequired($data, ['phone', 'password']);

$login = trim($data['phone']);
$password = $data['password'];

$db = Database::getInstance()->getConnection();

// Hỗ trợ đăng nhập bằng SĐT hoặc Email
$isEmail = filter_var($login, FILTER_VALIDATE_EMAIL);
$stmt = $db->prepare("
    SELECT u.*, mt.tier_name, mt.points_multiplier, mt.icon, mt.color_code
    FROM users u 
    JOIN member_tiers mt ON u.tier_id = mt.id 
    WHERE (" . ($isEmail ? "u.email = ?" : "u.phone = ?") . ") AND u.status = 'active'
");
$stmt->execute([$login]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    errorResponse('Số điện thoại hoặc mật khẩu không đúng', 401);
}

// Tạo session
session_start();
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_role'] = $user['role'];
$_SESSION['user_name'] = $user['full_name'];

// Trả về thông tin user (không trả password)
unset($user['password_hash']);

successResponse([
    'user' => $user
], 'Đăng nhập thành công');
