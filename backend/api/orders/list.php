<?php
/**
 * API: DANH SÁCH ĐƠN HÀNG CỦA USER
 * GET /backend/api/orders/list.php?status=&page=1
 */

require_once __DIR__ . '/../../init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('Method not allowed', 405);
}

$auth = requireAuth(['customer']);
$db = Database::getInstance()->getConnection();
$userId = $auth['user_id'];

$status = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$where = "o.user_id = ?";
$params = [$userId];

if ($status) {
    $where .= " AND o.order_status = ?";
    $params[] = $status;
}

$countStmt = $db->prepare("SELECT COUNT(*) as total FROM orders o WHERE $where");
$countStmt->execute($params);
$total = $countStmt->fetch()['total'];

$stmt = $db->prepare("
    SELECT o.*, 
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o
    WHERE $where
    ORDER BY o.order_date DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Lấy items cho mỗi order
foreach ($orders as &$order) {
    $stmt = $db->prepare("
        SELECT oi.*, p.image_url 
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order['id']]);
    $order['items'] = $stmt->fetchAll();
}

successResponse([
    'orders' => $orders,
    'pagination' => [
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'total_pages' => ceil($total / $limit)
    ]
]);
