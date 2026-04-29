<?php
/**
 * API: POS - TẠO ĐƠN BÁN HÀNG TẠI QUẦY
 * POST /backend/api/pos/sale.php
 * Body: { customer_phone?, items: [{product_id, quantity}], payment_method, use_points? }
 */

require_once __DIR__ . '/../../init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

$auth = requireAuth(['employee']);
$db = Database::getInstance()->getConnection();

$data = getJsonInput();
validateRequired($data, ['items', 'payment_method']);

if (empty($data['items'])) {
    errorResponse('Danh sách sản phẩm trống');
}

// Tìm khách hàng (nếu có)
$customerId = null;
$tierMultiplier = 1.0;

if (!empty($data['customer_id'])) {
    $stmt = $db->prepare("
        SELECT u.id, u.phone, mt.points_multiplier 
        FROM users u JOIN member_tiers mt ON u.tier_id = mt.id
        WHERE u.id = ? AND u.role = 'customer' AND u.status = 'active'
    ");
    $stmt->execute([intval($data['customer_id'])]);
    $customer = $stmt->fetch();
    if ($customer) {
        $customerId = $customer['id'];
        $tierMultiplier = $customer['points_multiplier'];
        if (empty($data['customer_phone'])) {
            $data['customer_phone'] = $customer['phone'];
        }
    }
}

if (!$customerId && !empty($data['customer_phone'])) {
    $stmt = $db->prepare("
        SELECT u.id, mt.points_multiplier 
        FROM users u JOIN member_tiers mt ON u.tier_id = mt.id
        WHERE u.phone = ? AND u.role = 'customer' AND u.status = 'active'
    ");
    $stmt->execute([trim($data['customer_phone'])]);
    $customer = $stmt->fetch();
    if ($customer) {
        $customerId = $customer['id'];
        $tierMultiplier = $customer['points_multiplier'];
    }
}

// Nếu không có customer → tạo khách vãng lai
if (!$customerId) {
    // Sử dụng account đặc biệt hoặc skip points
    $tierMultiplier = 0; // Không tích điểm cho khách vãng lai
}

// Tính toán items
$subtotal = 0;
$totalPointsEarn = 0;
$orderItems = [];

foreach ($data['items'] as $item) {
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ? AND status != 'discontinued'");
    $stmt->execute([intval($item['product_id'])]);
    $product = $stmt->fetch();

    if (!$product) {
        errorResponse("Sản phẩm ID {$item['product_id']} không tồn tại");
    }

    $qty = max(1, intval($item['quantity']));
    $itemSubtotal = $product['price'] * $qty;
    $subtotal += $itemSubtotal;

    if ($tierMultiplier > 0) {
        $totalPointsEarn += floor($product['price'] / POINTS_PER_DONG * $product['loyalty_rate']) * $qty;
    }

    $orderItems[] = [
        'product_id' => $product['id'],
        'name' => $product['name'],
        'price' => $product['price'],
        'quantity' => $qty,
        'subtotal' => $itemSubtotal
    ];
}

$totalPointsEarn = floor($totalPointsEarn * $tierMultiplier);

// Xử lý dùng điểm
$pointsRedeemed = 0;
if ($customerId && !empty($data['use_points'])) {
    $stmt = $db->prepare("SELECT available_points FROM users WHERE id = ?");
    $stmt->execute([$customerId]);
    $userPoints = intval($stmt->fetch()['available_points']);

    $maxRedeemAmount = floor($subtotal * 0.5);
    $maxRedeemPoints = floor($maxRedeemAmount / POINT_VALUE);

    if (is_bool($data['use_points'])) {
        $requestedPoints = $data['use_points'] ? $userPoints : 0;
    } else {
        $requestedPoints = max(0, intval($data['use_points']));
    }

    $pointsRedeemed = min($requestedPoints, $userPoints, $maxRedeemPoints);
}

$pointsRedeemValue = $pointsRedeemed * POINT_VALUE;
$totalAmount = max(0, $subtotal - $pointsRedeemValue);

// BEGIN TRANSACTION
$db->beginTransaction();
try {
    $orderNumber = '#POS-' . date('Ymd') . '-' . str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);

    // Nếu không có customer, tạo user_id 0 hoặc guest user
    $orderUserId = $customerId ?: 1; // Fallback

    $stmt = $db->prepare("
        INSERT INTO orders (order_number, user_id, delivery_name, delivery_phone, delivery_address,
                           subtotal, shipping_fee, total_amount, payment_method, 
                           points_earned, points_redeemed, order_status, order_source, pos_employee_id)
        VALUES (?, ?, 'Mua tại quầy', ?, 'Mua tại cửa hàng', ?, 0, ?, ?, ?, ?, 'completed', 'pos', ?)
    ");
    $stmt->execute([
        $orderNumber, $orderUserId, $data['customer_phone'] ?? '',
        $subtotal, $totalAmount, $data['payment_method'],
        $totalPointsEarn, $pointsRedeemed, $auth['user_id']
    ]);
    $orderId = $db->lastInsertId();

    // Insert order items + giảm tồn kho
    foreach ($orderItems as $item) {
        $stmt = $db->prepare("
            INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, subtotal)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$orderId, $item['product_id'], $item['name'], $item['quantity'], $item['price'], $item['subtotal']]);

        $stmt = $db->prepare("UPDATE inventory SET quantity = quantity - ? WHERE product_id = ? AND quantity >= ?");
        $stmt->execute([$item['quantity'], $item['product_id'], $item['quantity']]);
    }

    // Cập nhật loyalty cho customer
    if ($customerId) {
        if ($totalPointsEarn > 0) {
            $stmt = $db->prepare("UPDATE users SET available_points = available_points + ?, total_points_earned = total_points_earned + ? WHERE id = ?");
            $stmt->execute([$totalPointsEarn, $totalPointsEarn, $customerId]);

            $stmt = $db->prepare("SELECT available_points FROM users WHERE id = ?");
            $stmt->execute([$customerId]);
            $bal = $stmt->fetch()['available_points'];

            $stmt = $db->prepare("
                INSERT INTO loyalty_transactions (user_id, order_id, transaction_type, points_amount, balance_after, description)
                VALUES (?, ?, 'earn', ?, ?, ?)
            ");
            $stmt->execute([$customerId, $orderId, $totalPointsEarn, $bal, "Tích điểm POS: $orderNumber"]);
        }

        if ($pointsRedeemed > 0) {
            $stmt = $db->prepare("UPDATE users SET available_points = available_points - ? WHERE id = ?");
            $stmt->execute([$pointsRedeemed, $customerId]);

            $stmt = $db->prepare("SELECT available_points FROM users WHERE id = ?");
            $stmt->execute([$customerId]);
            $bal = $stmt->fetch()['available_points'];

            $stmt = $db->prepare("
                INSERT INTO loyalty_transactions (user_id, order_id, transaction_type, points_amount, balance_after, description)
                VALUES (?, ?, 'redeem', ?, ?, ?)
            ");
            $stmt->execute([$customerId, $orderId, -$pointsRedeemed, $bal, "Dùng điểm POS: $orderNumber"]);
        }

        $stmt = $db->prepare("UPDATE users SET year_spending = year_spending + ? WHERE id = ?");
        $stmt->execute([$totalAmount, $customerId]);
    }

    $db->commit();

    successResponse([
        'order_id' => $orderId,
        'order_number' => $orderNumber,
        'subtotal' => $subtotal,
        'total_amount' => $totalAmount,
        'points_earned' => $totalPointsEarn,
        'points_redeemed' => $pointsRedeemed,
        'items' => $orderItems
    ], 'Thanh toán thành công!');

} catch (Exception $e) {
    $db->rollBack();
    errorResponse('Lỗi xử lý thanh toán: ' . $e->getMessage(), 500);
}
