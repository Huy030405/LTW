<?php
/**
 * API: CHI TIẾT ĐƠN HÀNG
 * GET /backend/api/orders/detail.php?id=1
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth();
$db = Database::getInstance()->getConnection();

$orderId = intval($_GET['id'] ?? 0);
if ($orderId <= 0) {
    errorResponse('ID đơn hàng không hợp lệ');
}

$where = "o.id = ?";
$params = [$orderId];

// Customer chỉ xem được đơn của mình
if ($auth['role'] === 'customer') {
    $where .= " AND o.user_id = ?";
    $params[] = $auth['user_id'];
}

$stmt = $db->prepare("
    SELECT o.*, u.full_name as customer_name, u.phone as customer_phone
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE $where
");
$stmt->execute($params);
$order = $stmt->fetch();

if (!$order) {
    errorResponse('Đơn hàng không tồn tại', 404);
}

$stmt = $db->prepare("
    SELECT oi.*, p.image_url, p.sku
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->execute([$orderId]);
$order['items'] = $stmt->fetchAll();

// Loyalty transactions liên quan
$stmt = $db->prepare("
    SELECT * FROM loyalty_transactions WHERE order_id = ? ORDER BY created_at
");
$stmt->execute([$orderId]);
$order['loyalty_transactions'] = $stmt->fetchAll();

successResponse($order);
