<?php
/**
 * API: POS - TRA CỨU KHÁCH HÀNG
 * GET /backend/api/pos/lookup.php?keyword=0901234567
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['employee']);
$db = Database::getInstance()->getConnection();

$keyword = trim($_GET['keyword'] ?? ($_GET['phone'] ?? ''));
if (empty($keyword)) {
    errorResponse('Vui lòng nhập số điện thoại hoặc email');
}

$stmt = $db->prepare("
    SELECT u.id, u.full_name, u.phone, u.email, u.available_points, 
           u.total_points_earned, u.year_spending,
           mt.tier_name, mt.points_multiplier, mt.icon, mt.color_code
    FROM users u
    JOIN member_tiers mt ON u.tier_id = mt.id
    WHERE u.role = 'customer' AND u.status = 'active'
      AND (
          u.phone = ?
          OR LOWER(IFNULL(u.email, '')) = LOWER(?)
          OR CAST(u.id AS CHAR) = ?
      )
    LIMIT 1
");
$stmt->execute([$keyword, $keyword, $keyword]);
$customer = $stmt->fetch();

// Fallback cho tra cứu gần đúng: email chứa chuỗi, SĐT chứa số, hoặc tên khách hàng
if (!$customer) {
    $digitsOnly = preg_replace('/\D+/', '', $keyword);
    $likeKeyword = '%' . $keyword . '%';
    $phoneLike = '%' . ($digitsOnly !== '' ? $digitsOnly : $keyword) . '%';

    $stmt = $db->prepare("
        SELECT u.id, u.full_name, u.phone, u.email, u.available_points,
               u.total_points_earned, u.year_spending,
               mt.tier_name, mt.points_multiplier, mt.icon, mt.color_code
        FROM users u
        JOIN member_tiers mt ON u.tier_id = mt.id
        WHERE u.role = 'customer' AND u.status = 'active'
          AND (
              LOWER(IFNULL(u.email, '')) LIKE LOWER(?)
              OR REPLACE(IFNULL(u.phone, ''), ' ', '') LIKE ?
              OR u.full_name LIKE ?
          )
        ORDER BY u.id DESC
        LIMIT 1
    ");
    $stmt->execute([$likeKeyword, $phoneLike, $likeKeyword]);
    $customer = $stmt->fetch();
}

if (!$customer) {
    errorResponse('Không tìm thấy khách hàng với SĐT/email này', 404);
}

// Lịch sử mua gần đây
$stmt = $db->prepare("
    SELECT order_number, total_amount, points_earned, order_date, order_status
    FROM orders WHERE user_id = ? ORDER BY order_date DESC LIMIT 5
");
$stmt->execute([$customer['id']]);
$customer['recent_orders'] = $stmt->fetchAll();

successResponse($customer);
