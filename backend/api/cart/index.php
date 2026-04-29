<?php
/**
 * API: GIỎ HÀNG
 * GET    /backend/api/cart/index.php              - Xem giỏ hàng
 * POST   /backend/api/cart/index.php              - Thêm sản phẩm
 * PUT    /backend/api/cart/index.php              - Cập nhật số lượng
 * DELETE /backend/api/cart/index.php?product_id=1 - Xóa sản phẩm
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['customer']);
$db = Database::getInstance()->getConnection();
$userId = $auth['user_id'];

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        getCart($db, $userId);
        break;
    case 'POST':
        addToCart($db, $userId);
        break;
    case 'PUT':
        updateCart($db, $userId);
        break;
    case 'DELETE':
        removeFromCart($db, $userId);
        break;
    default:
        errorResponse('Method not allowed', 405);
}

function getCart($db, $userId) {
    $stmt = $db->prepare("
        SELECT ci.id, ci.product_id, ci.quantity,
               p.name, p.sku, p.price, p.image_url, p.loyalty_rate,
               i.quantity as stock_quantity
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.id
        LEFT JOIN inventory i ON p.id = i.product_id
        WHERE ci.user_id = ?
        ORDER BY ci.created_at DESC
    ");
    $stmt->execute([$userId]);
    $items = $stmt->fetchAll();

    $subtotal = 0;
    $totalPoints = 0;
    foreach ($items as &$item) {
        $item['subtotal'] = $item['price'] * $item['quantity'];
        $item['points_earn'] = floor($item['price'] / POINTS_PER_DONG * $item['loyalty_rate']) * $item['quantity'];
        $subtotal += $item['subtotal'];
        $totalPoints += $item['points_earn'];
    }

    successResponse([
        'items' => $items,
        'item_count' => count($items),
        'subtotal' => $subtotal,
        'total_points_earn' => $totalPoints
    ]);
}

function addToCart($db, $userId) {
    $data = getJsonInput();
    validateRequired($data, ['product_id']);

    $productId = intval($data['product_id']);
    $quantity = max(1, intval($data['quantity'] ?? 1));

    // Kiểm tra sản phẩm tồn tại
    $stmt = $db->prepare("SELECT id FROM products WHERE id = ? AND status != 'discontinued'");
    $stmt->execute([$productId]);
    if (!$stmt->fetch()) {
        errorResponse('Sản phẩm không tồn tại hoặc ngưng bán');
    }

    // Thêm hoặc cập nhật nếu đã có
    $stmt = $db->prepare("
        INSERT INTO cart_items (user_id, product_id, quantity) 
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE quantity = quantity + ?
    ");
    $stmt->execute([$userId, $productId, $quantity, $quantity]);

    successResponse(null, 'Đã thêm vào giỏ hàng');
}

function updateCart($db, $userId) {
    $data = getJsonInput();
    validateRequired($data, ['product_id', 'quantity']);

    $productId = intval($data['product_id']);
    $quantity = intval($data['quantity']);

    if ($quantity <= 0) {
        // Xóa nếu quantity = 0
        $stmt = $db->prepare("DELETE FROM cart_items WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
    } else {
        $stmt = $db->prepare("UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$quantity, $userId, $productId]);
    }

    successResponse(null, 'Đã cập nhật giỏ hàng');
}

function removeFromCart($db, $userId) {
    $productId = intval($_GET['product_id'] ?? 0);
    if ($productId <= 0) {
        errorResponse('Thiếu product_id');
    }

    $stmt = $db->prepare("DELETE FROM cart_items WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);

    successResponse(null, 'Đã xóa khỏi giỏ hàng');
}
