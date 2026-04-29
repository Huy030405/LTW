<?php
/**
 * API: THÔNG TIN USER HIỆN TẠI
 * GET /backend/api/auth/me.php
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth();

$expectedRole = trim($_GET['role'] ?? '');
if ($expectedRole !== '' && $auth['role'] !== $expectedRole) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Phiên đăng nhập không phù hợp với phân hệ hiện tại'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT u.id, u.phone, u.email, u.email_verified, u.full_name, u.avatar,
           u.date_of_birth, u.cccd, u.gender, u.role,
           u.available_points, u.total_points_earned, u.year_spending,
           u.employee_code, u.branch, u.status, u.created_at,
           mt.tier_name, mt.points_multiplier, mt.icon, mt.color_code,
           mt.min_annual_spending
    FROM users u 
    JOIN member_tiers mt ON u.tier_id = mt.id 
    WHERE u.id = ?
");
$stmt->execute([$auth['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    errorResponse('User không tồn tại', 404);
}

// Tính tiến trình lên hạng kế tiếp
$stmt = $db->prepare("
    SELECT tier_name, min_annual_spending 
    FROM member_tiers 
    WHERE min_annual_spending > ? 
    ORDER BY min_annual_spending ASC 
    LIMIT 1
");
$stmt->execute([$user['min_annual_spending']]);
$nextTier = $stmt->fetch();

$user['next_tier'] = $nextTier;
if ($nextTier) {
    $remaining = $nextTier['min_annual_spending'] - $user['year_spending'];
    $user['upgrade_remaining'] = max(0, $remaining);
    $user['upgrade_progress'] = min(100, round($user['year_spending'] / $nextTier['min_annual_spending'] * 100));
} else {
    $user['upgrade_remaining'] = 0;
    $user['upgrade_progress'] = 100;
}

// Đếm số đơn hàng & voucher
$stmt = $db->prepare("SELECT COUNT(*) as cnt FROM orders WHERE user_id = ?");
$stmt->execute([$auth['user_id']]);
$user['total_orders'] = $stmt->fetch()['cnt'];

$stmt = $db->prepare("SELECT COUNT(*) as cnt FROM user_vouchers WHERE user_id = ? AND is_used = 0");
$stmt->execute([$auth['user_id']]);
$user['available_vouchers'] = $stmt->fetch()['cnt'];

successResponse($user);
