<?php
/**
 * API: KHO - KIỂM TRA TỒN KHO
 * GET /backend/api/stock/check.php?search=&category=
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['warehouse', 'admin']);
$db = Database::getInstance()->getConnection();

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

$where = ['1=1'];
$params = [];

if ($search) {
    $where[] = "(p.name LIKE ? OR p.sku LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($category) {
    $where[] = "c.slug = ?";
    $params[] = $category;
}

$whereClause = implode(' AND ', $where);

$stmt = $db->prepare("
        SELECT p.id, p.sku, p.name, p.brand, p.price, p.status,
            c.name as category_name,
            c.slug as category_slug,
           i.quantity, i.min_threshold, i.warehouse_location,
           CASE WHEN i.quantity <= i.min_threshold THEN 1 ELSE 0 END as is_low_stock
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN inventory i ON p.id = i.product_id
    WHERE $whereClause
    ORDER BY is_low_stock DESC, p.name ASC
");
$stmt->execute($params);

successResponse($stmt->fetchAll());
