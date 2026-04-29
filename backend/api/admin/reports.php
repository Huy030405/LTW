<?php
/**
 * API: ADMIN - BÁO CÁO DOANH THU & LOYALTY
 * GET /backend/api/admin/reports.php?type=revenue&from=&to=
 * GET /backend/api/admin/reports.php?type=loyalty
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['admin']);
$db = Database::getInstance()->getConnection();

$reportType = $_GET['type'] ?? 'revenue';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

if ($reportType === 'revenue') {
    // Tổng GMV
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(total_amount), 0) as total_gmv,
               COUNT(*) as total_orders,
               COALESCE(AVG(total_amount), 0) as avg_order_value
        FROM orders 
        WHERE DATE(order_date) BETWEEN ? AND ? AND order_status != 'cancelled'
    ");
    $stmt->execute([$from, $to]);
    $summary = $stmt->fetch();

    // Điểm thống kê
    $stmt = $db->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN transaction_type='earn' THEN points_amount ELSE 0 END), 0) as total_earned,
            COALESCE(SUM(CASE WHEN transaction_type='redeem' THEN ABS(points_amount) ELSE 0 END), 0) as total_redeemed
        FROM loyalty_transactions
        WHERE DATE(created_at) BETWEEN ? AND ?
    ");
    $stmt->execute([$from, $to]);
    $pointsStats = $stmt->fetch();

    // Doanh thu theo ngày
    $stmt = $db->prepare("
        SELECT DATE(order_date) as date, 
               SUM(total_amount) as revenue,
               COUNT(*) as orders,
               SUM(points_earned) as points_earned,
               SUM(points_redeemed) as points_redeemed
        FROM orders
        WHERE DATE(order_date) BETWEEN ? AND ? AND order_status != 'cancelled'
        GROUP BY DATE(order_date)
        ORDER BY date
    ");
    $stmt->execute([$from, $to]);
    $dailyData = $stmt->fetchAll();

    // Top sản phẩm
    $stmt = $db->prepare("
        SELECT oi.product_name, p.sku, SUM(oi.quantity) as total_qty, SUM(oi.subtotal) as total_revenue
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        LEFT JOIN products p ON oi.product_id = p.id
        WHERE DATE(o.order_date) BETWEEN ? AND ? AND o.order_status != 'cancelled'
        GROUP BY oi.product_id, oi.product_name, p.sku
        ORDER BY total_revenue DESC
        LIMIT 10
    ");
    $stmt->execute([$from, $to]);
    $topProducts = $stmt->fetchAll();

    successResponse([
        'summary' => $summary,
        'points' => $pointsStats,
        'daily' => $dailyData,
        'top_products' => $topProducts,
        'period' => ['from' => $from, 'to' => $to]
    ]);

} elseif ($reportType === 'loyalty') {
    // Tổng quan loyalty
    $stmt = $db->query("SELECT COUNT(*) as total_members FROM users WHERE role = 'customer' AND status = 'active'");
    $totalMembers = $stmt->fetch()['total_members'];

    $stmt = $db->query("
        SELECT mt.tier_name, COUNT(u.id) as count, mt.color_code
        FROM member_tiers mt
        LEFT JOIN users u ON u.tier_id = mt.id AND u.role = 'customer'
        GROUP BY mt.id, mt.tier_name, mt.color_code
        ORDER BY mt.sort_order
    ");
    $tierStats = $stmt->fetchAll();

    $stmt = $db->prepare("
        SELECT transaction_type, SUM(ABS(points_amount)) as total_points, COUNT(*) as transactions
        FROM loyalty_transactions
        WHERE DATE(created_at) BETWEEN ? AND ?
        GROUP BY transaction_type
    ");
    $stmt->execute([$from, $to]);
    $transactionStats = $stmt->fetchAll();

    // Top users by points
    $stmt = $db->query("
        SELECT u.full_name, u.phone, u.total_points_earned, u.year_spending, mt.tier_name
        FROM users u
        JOIN member_tiers mt ON u.tier_id = mt.id
        WHERE u.role = 'customer'
        ORDER BY u.total_points_earned DESC
        LIMIT 10
    ");
    $topUsers = $stmt->fetchAll();

    successResponse([
        'total_members' => $totalMembers,
        'tier_distribution' => $tierStats,
        'transaction_stats' => $transactionStats,
        'top_users' => $topUsers,
        'period' => ['from' => $from, 'to' => $to]
    ]);
}
