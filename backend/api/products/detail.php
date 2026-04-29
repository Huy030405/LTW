<?php
/**
 * API: CHI TIẾT SẢN PHẨM
 * GET /backend/api/products/detail.php?id=1
 */

require_once __DIR__ . '/../../init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    errorResponse('Method not allowed', 405);
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    errorResponse('ID sản phẩm không hợp lệ');
}

$db = Database::getInstance()->getConnection();

$stmt = $db->prepare("
    SELECT p.*, c.name as category_name, c.slug as category_slug,
           i.quantity as stock_quantity
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN inventory i ON p.id = i.product_id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    errorResponse('Sản phẩm không tồn tại', 404);
}

$product['points_earn'] = floor($product['price'] / POINTS_PER_DONG * $product['loyalty_rate']);

// Sản phẩm liên quan (cùng category)
$stmt = $db->prepare("
    SELECT p.id, p.name, p.price, p.original_price, p.image_url, p.loyalty_rate,
           floor(p.price / ? * p.loyalty_rate) as points_earn
    FROM products p 
    WHERE p.category_id = ? AND p.id != ? AND p.status != 'discontinued'
    LIMIT 4
");
$stmt->execute([POINTS_PER_DONG, $product['category_id'], $id]);
$related = $stmt->fetchAll();

successResponse([
    'product' => $product,
    'related_products' => $related
]);
