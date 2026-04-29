<?php
/**
 * API: KHO - DASHBOARD TỒN KHO
 * GET /backend/api/stock/dashboard.php
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['warehouse', 'admin']);
$db = Database::getInstance()->getConnection();

// Tổng quan
$stmt = $db->query("SELECT COUNT(*) as total_products, COALESCE(SUM(quantity), 0) as total_stock FROM inventory");
$overview = $stmt->fetch();

// Giá trị tồn kho
$stmt = $db->query("
    SELECT COALESCE(SUM(i.quantity * p.price), 0) as inventory_value 
    FROM inventory i JOIN products p ON i.product_id = p.id
");
$overview['inventory_value'] = $stmt->fetch()['inventory_value'];

// Sản phẩm dưới ngưỡng tồn kho
$stmt = $db->query("
    SELECT p.id, p.sku, p.name, i.quantity, i.min_threshold, i.warehouse_location
    FROM inventory i 
    JOIN products p ON i.product_id = p.id
    WHERE i.quantity <= i.min_threshold
    ORDER BY i.quantity ASC
");
$lowStock = $stmt->fetchAll();
$overview['critical_stock_count'] = count($lowStock);

// Phiếu nhập chờ xử lý
$stmt = $db->query("SELECT COUNT(*) as cnt FROM stock_imports WHERE status = 'pending'");
$overview['pending_imports'] = $stmt->fetch()['cnt'];

// Nhập kho gần đây
$stmt = $db->query("
    SELECT si.*, s.name as supplier_name, u.full_name as created_by_name
    FROM stock_imports si
    JOIN suppliers s ON si.supplier_id = s.id
    LEFT JOIN users u ON si.created_by = u.id
    ORDER BY si.import_date DESC
    LIMIT 10
");
$recentImports = $stmt->fetchAll();

successResponse([
    'overview' => $overview,
    'low_stock' => $lowStock,
    'recent_imports' => $recentImports
]);
