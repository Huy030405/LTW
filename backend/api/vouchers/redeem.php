<?php
/**
 * API: ĐỔI ĐIỂM LẤY VOUCHER
 * POST /backend/api/vouchers/redeem.php
 * Body: { voucher_id }
 */

require_once __DIR__ . '/../../init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

$auth = requireAuth(['customer']);
$db = Database::getInstance()->getConnection();
$userId = $auth['user_id'];

$data = getJsonInput();
$voucherId = intval($data['voucher_id'] ?? 0);

if ($voucherId <= 0) {
    errorResponse('Voucher không hợp lệ');
}

// Lấy voucher
$stmt = $db->prepare("
    SELECT * FROM vouchers 
    WHERE id = ? AND status = 'active' AND expiry_date >= CURDATE()
    AND (usage_limit IS NULL OR usage_count < usage_limit)
");
$stmt->execute([$voucherId]);
$voucher = $stmt->fetch();

if (!$voucher) {
    errorResponse('Voucher không tồn tại hoặc đã hết hạn');
}

// Kiểm tra đã có chưa
$stmt = $db->prepare("SELECT id FROM user_vouchers WHERE user_id = ? AND voucher_id = ?");
$stmt->execute([$userId, $voucherId]);
if ($stmt->fetch()) {
    errorResponse('Bạn đã có voucher này');
}

// Kiểm tra đủ điểm
$stmt = $db->prepare("SELECT available_points FROM users WHERE id = ?");
$stmt->execute([$userId]);
$userPoints = $stmt->fetch()['available_points'];

if ($userPoints < $voucher['points_cost']) {
    errorResponse('Không đủ điểm để đổi voucher (cần ' . number_format($voucher['points_cost']) . ' điểm)');
}

$db->beginTransaction();
try {
    // Trừ điểm
    $stmt = $db->prepare("UPDATE users SET available_points = available_points - ? WHERE id = ?");
    $stmt->execute([$voucher['points_cost'], $userId]);

    // Lấy số dư mới
    $stmt = $db->prepare("SELECT available_points FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $newBalance = $stmt->fetch()['available_points'];

    // Ghi loyalty transaction
    $stmt = $db->prepare("
        INSERT INTO loyalty_transactions (user_id, transaction_type, points_amount, balance_after, description)
        VALUES (?, 'redeem', ?, ?, ?)
    ");
    $stmt->execute([$userId, -$voucher['points_cost'], $newBalance, "Đổi điểm lấy voucher: {$voucher['name']}"]);

    // Thêm voucher cho user
    $stmt = $db->prepare("INSERT INTO user_vouchers (user_id, voucher_id) VALUES (?, ?)");
    $stmt->execute([$userId, $voucherId]);

    $db->commit();
    successResponse(null, 'Đổi voucher thành công!');
} catch (Exception $e) {
    $db->rollBack();
    errorResponse('Lỗi đổi voucher', 500);
}
