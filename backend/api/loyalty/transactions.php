<?php
/**
 * API: LOYALTY - SỐ DƯ & LỊCH SỬ GIAO DỊCH ĐIỂM
 * GET /backend/api/loyalty/transactions.php?page=1
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['customer']);
$db = Database::getInstance()->getConnection();
$userId = $auth['user_id'];

$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Số dư
$stmt = $db->prepare("
    SELECT available_points, total_points_earned, year_spending 
    FROM users WHERE id = ?
");
$stmt->execute([$userId]);
$balance = $stmt->fetch();

// Tổng
$countStmt = $db->prepare("SELECT COUNT(*) as total FROM loyalty_transactions WHERE user_id = ?");
$countStmt->execute([$userId]);
$total = $countStmt->fetch()['total'];

// Lịch sử
$stmt = $db->prepare("
    SELECT lt.*, o.order_number
    FROM loyalty_transactions lt
    LEFT JOIN orders o ON lt.order_id = o.id
    WHERE lt.user_id = ?
    ORDER BY lt.created_at DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute([$userId]);
$transactions = $stmt->fetchAll();

successResponse([
    'balance' => [
        'available_points' => $balance['available_points'],
        'total_earned' => $balance['total_points_earned'],
        'point_value' => $balance['available_points'] * POINT_VALUE,
        'year_spending' => $balance['year_spending']
    ],
    'transactions' => $transactions,
    'pagination' => [
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'total_pages' => ceil($total / $limit)
    ]
]);
