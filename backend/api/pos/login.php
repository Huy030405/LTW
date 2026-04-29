<?php
/**
 * API: POS - ĐĂNG NHẬP NHÂN VIÊN
 * POST /backend/api/pos/login.php
 * Body: { employee_code, password }
 */

require_once __DIR__ . '/../../init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

$data = getJsonInput();
validateRequired($data, ['employee_code', 'password']);

$db = Database::getInstance()->getConnection();

$stmt = $db->prepare("
    SELECT u.*, mt.tier_name 
    FROM users u 
    JOIN member_tiers mt ON u.tier_id = mt.id
    WHERE u.employee_code = ? AND u.role = 'employee' AND u.status = 'active'
");
$stmt->execute([trim($data['employee_code'])]);
$user = $stmt->fetch();

if (!$user || !password_verify($data['password'], $user['password_hash'])) {
    errorResponse('Mã nhân viên hoặc mật khẩu không đúng', 401);
}

session_start();
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_role'] = $user['role'];
$_SESSION['user_name'] = $user['full_name'];
$_SESSION['branch'] = $user['branch'];

unset($user['password_hash']);

successResponse([
    'user' => $user
], 'Đăng nhập POS thành công');
