<?php
/**
 * API: DANH SÁCH SẢN PHẨM
 * GET /backend/api/products/list.php
 * Params: ?category=&brand=&search=&sort=price_asc&page=1&limit=12
 */

require_once __DIR__ . '/../../init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('Method not allowed', 405);
}

$category = $_GET['category'] ?? '';
$brand = $_GET['brand'] ?? '';
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'newest';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = min(50, max(1, intval($_GET['limit'] ?? 12)));
$offset = ($page - 1) * $limit;

$db = Database::getInstance()->getConnection();

$where = ["p.status != 'discontinued'"];
$params = [];

if ($category) {
    $where[] = "c.slug = ?";
    $params[] = $category;
}
if ($brand) {
    $where[] = "p.brand = ?";
    $params[] = $brand;
}
if ($search) {
    $where[] = "(p.name LIKE ? OR p.sku LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = implode(' AND ', $where);

$orderBy = match($sort) {
    'price_asc' => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name' => 'p.name ASC',
    default => 'p.created_at DESC'
};

// Count total
$countStmt = $db->prepare("
    SELECT COUNT(*) as total 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE $whereClause
");
$countStmt->execute($params);
$total = $countStmt->fetch()['total'];

// Fetch products
$stmt = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug,
           i.quantity as stock_quantity
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN inventory i ON p.id = i.product_id
    WHERE $whereClause
    ORDER BY $orderBy
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$products = $stmt->fetchAll();

// Tính điểm tích lũy cho mỗi sản phẩm
foreach ($products as &$product) {
    $product['points_earn'] = floor($product['price'] / POINTS_PER_DONG * $product['loyalty_rate']);
}

successResponse([
    'products' => $products,
    'pagination' => [
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'total_pages' => ceil($total / $limit)
    ]
]);
