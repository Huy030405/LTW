<?php
/**
 * API: ĐỔI MẬT KHẨU
 * POST /backend/api/profile/change_password.php
 * Body: { current_password, new_password }
 */

require_once __DIR__ . '/../../init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

$auth = requireAuth();
$userId = $auth['user_id'];
$data = getJsonInput();

$currentPassword = $data['current_password'] ?? '';
$newPassword = $data['new_password'] ?? '';

if (!$currentPassword || !$newPassword) {
    errorResponse('Vui lòng nhập đầy đủ thông tin');
}

if (strlen($newPassword) < 8) {
    errorResponse('Mật khẩu mới phải có ít nhất 8 ký tự');
}

$db = Database::getInstance()->getConnection();

// Lấy password hash hiện tại
$stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
    errorResponse('Mật khẩu hiện tại không đúng');
}

// Cập nhật mật khẩu mới
$newHash = password_hash($newPassword, PASSWORD_DEFAULT);
$stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
$stmt->execute([$newHash, $userId]);

successResponse(null, 'Đổi mật khẩu thành công');
