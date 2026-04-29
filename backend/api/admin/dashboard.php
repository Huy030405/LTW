<?php
/**
 * API: ADMIN DASHBOARD - TỔNG QUAN
 * GET /backend/api/admin/dashboard.php
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['admin']);
$db = Database::getInstance()->getConnection();

// Doanh thu hôm nay
$stmt = $db->query("
    SELECT COALESCE(SUM(total_amount), 0) as today_revenue,
           COUNT(*) as today_orders
    FROM orders 
    WHERE DATE(order_date) = CURDATE() AND order_status != 'cancelled'
");
$today = $stmt->fetch();

// Doanh thu hôm qua (để tính growth)
$stmt = $db->query("
    SELECT COALESCE(SUM(total_amount), 0) as yesterday_revenue
    FROM orders 
    WHERE DATE(order_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND order_status != 'cancelled'
");
$yesterday = $stmt->fetch();

$growth = $yesterday['yesterday_revenue'] > 0
    ? round(($today['today_revenue'] - $yesterday['yesterday_revenue']) / $yesterday['yesterday_revenue'] * 100, 1)
    : 0;

// Điểm phát hành & sử dụng hôm nay
$stmt = $db->query("
    SELECT 
        COALESCE(SUM(CASE WHEN transaction_type='earn' THEN points_amount ELSE 0 END), 0) as points_earned,
        COALESCE(SUM(CASE WHEN transaction_type='redeem' THEN ABS(points_amount) ELSE 0 END), 0) as points_redeemed
    FROM loyalty_transactions
    WHERE DATE(created_at) = CURDATE()
");
$pointsToday = $stmt->fetch();

// Thành viên mới hôm nay
$stmt = $db->query("
    SELECT COUNT(*) as new_members FROM users 
    WHERE role = 'customer' AND DATE(created_at) = CURDATE()
");
$newMembers = $stmt->fetch()['new_members'];

// Phân bố hạng
$stmt = $db->query("
    SELECT mt.tier_name, COUNT(u.id) as member_count
    FROM member_tiers mt
    LEFT JOIN users u ON u.tier_id = mt.id AND u.role = 'customer'
    GROUP BY mt.id, mt.tier_name
    ORDER BY mt.sort_order
");
$tierDistribution = $stmt->fetchAll();

// Giao dịch loyalty gần đây
$stmt = $db->query("
    SELECT lt.*, u.full_name, o.order_number
    FROM loyalty_transactions lt
    JOIN users u ON lt.user_id = u.id
    LEFT JOIN orders o ON lt.order_id = o.id
    ORDER BY lt.created_at DESC
    LIMIT 10
");
$recentTransactions = $stmt->fetchAll();

// Đơn hàng gần đây
$stmt = $db->query("
    SELECT o.*, u.full_name as customer_name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.order_date DESC
    LIMIT 10
");
$recentOrders = $stmt->fetchAll();

// Tổng quan tháng
$stmt = $db->query("
    SELECT COALESCE(SUM(total_amount), 0) as month_revenue,
           COUNT(*) as month_orders
    FROM orders 
    WHERE MONTH(order_date) = MONTH(CURDATE()) 
    AND YEAR(order_date) = YEAR(CURDATE())
    AND order_status != 'cancelled'
");
$monthStats = $stmt->fetch();

successResponse([
    'today' => [
        'revenue' => $today['today_revenue'],
        'orders' => $today['today_orders'],
        'growth_percent' => $growth,
        'points_earned' => $pointsToday['points_earned'],
        'points_redeemed' => $pointsToday['points_redeemed'],
        'new_members' => $newMembers
    ],
    'month' => $monthStats,
    'tier_distribution' => $tierDistribution,
    'recent_transactions' => $recentTransactions,
    'recent_orders' => $recentOrders
]);
