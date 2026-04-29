<?php
/**
 * API: UPLOAD AVATAR
 * POST /backend/api/profile/avatar.php
 * Body: multipart/form-data { avatar: file }
 */

require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../helpers/auth_middleware.php';

$auth = requireAuth();
$userId = $auth['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    errorResponse('Vui lòng chọn file ảnh');
}

$file = $_FILES['avatar'];

// Validate file type
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    errorResponse('Chỉ chấp nhận ảnh JPG, PNG, GIF, WebP');
}

// Validate file size (max 5MB)
if ($file['size'] > 5 * 1024 * 1024) {
    errorResponse('Ảnh tối đa 5MB');
}

// Generate unique filename
$ext = match($mimeType) {
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
    'image/webp' => 'webp',
    default => 'jpg'
};
$filename = 'avatar_' . $userId . '_' . time() . '.' . $ext;
$uploadDir = __DIR__ . '/../../uploads/avatars/';
$uploadPath = $uploadDir . $filename;

// Move uploaded file
if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
    errorResponse('Lỗi lưu file. Vui lòng thử lại.');
}

// Delete old avatar file if exists
$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("SELECT avatar FROM users WHERE id = ?");
$stmt->execute([$userId]);
$oldAvatar = $stmt->fetchColumn();

if ($oldAvatar) {
    $oldFile = $uploadDir . basename($oldAvatar);
    if (file_exists($oldFile)) {
        unlink($oldFile);
    }
}

// Update database
$avatarUrl = '/Demo-main/backend/uploads/avatars/' . $filename;
$stmt = $db->prepare("UPDATE users SET avatar = ? WHERE id = ?");
$stmt->execute([$avatarUrl, $userId]);

successResponse([
    'avatar' => $avatarUrl
], 'Cập nhật avatar thành công');
