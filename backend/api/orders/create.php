<?php
/**
 * API: TẠO ĐƠN HÀNG (CHECKOUT)
 * POST /backend/api/orders/create.php
 * Body: { delivery_name, delivery_phone, delivery_address, payment_method, use_points?, voucher_code? }
 */

require_once __DIR__ . '/../../init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

$auth = requireAuth(['customer']);
$db = Database::getInstance()->getConnection();
$userId = $auth['user_id'];

$data = getJsonInput();
validateRequired($data, ['delivery_name', 'delivery_phone', 'delivery_address', 'payment_method']);

// Lấy giỏ hàng
$stmt = $db->prepare("
    SELECT ci.product_id, ci.quantity, p.name, p.price, p.loyalty_rate
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.user_id = ?
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    errorResponse('Giỏ hàng trống');
}

// Tính subtotal
$subtotal = 0;
$totalPointsEarn = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['price'] * $item['quantity'];
    $totalPointsEarn += floor($item['price'] / POINTS_PER_DONG * $item['loyalty_rate']) * $item['quantity'];
}

// Phí ship
$freeShipThreshold = 500000;
$defaultShipFee = 30000;
$shippingFee = $subtotal >= $freeShipThreshold ? 0 : $defaultShipFee;

// Xử lý voucher
$discountAmount = 0;
$voucherId = null;
if (!empty($data['voucher_code'])) {
    $stmt = $db->prepare("
        SELECT v.* FROM vouchers v
        JOIN user_vouchers uv ON v.id = uv.voucher_id
        WHERE v.code = ? AND uv.user_id = ? AND uv.is_used = 0 
        AND v.status = 'active' AND v.expiry_date >= CURDATE()
        AND v.min_order_value <= ?
    ");
    $stmt->execute([$data['voucher_code'], $userId, $subtotal]);
    $voucher = $stmt->fetch();

    if ($voucher) {
        $voucherId = $voucher['id'];
        if ($voucher['discount_type'] === 'percent') {
            $discountAmount = floor($subtotal * $voucher['discount_value'] / 100);
            if ($voucher['max_discount'] && $discountAmount > $voucher['max_discount']) {
                $discountAmount = $voucher['max_discount'];
            }
        } else {
            $discountAmount = $voucher['discount_value'];
        }
    }
}

// Xử lý dùng điểm
$pointsRedeemed = 0;
if (!empty($data['use_points'])) {
    $stmt = $db->prepare("SELECT available_points FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $userPoints = $stmt->fetch()['available_points'];

    $maxRedeemPercent = 50; // Max 50% đơn hàng
    $maxRedeemAmount = floor($subtotal * $maxRedeemPercent / 100);
    $maxRedeemPoints = floor($maxRedeemAmount / POINT_VALUE);

    $pointsRedeemed = min($userPoints, $maxRedeemPoints);
}

$pointsRedeemValue = $pointsRedeemed * POINT_VALUE;
$totalAmount = $subtotal + $shippingFee - $discountAmount - $pointsRedeemValue;
$totalAmount = max(0, $totalAmount);

// Lấy user info cho tính điểm theo tier
$stmt = $db->prepare("
    SELECT u.tier_id, mt.points_multiplier 
    FROM users u JOIN member_tiers mt ON u.tier_id = mt.id 
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$userTier = $stmt->fetch();
$tierMultiplier = $userTier['points_multiplier'];

// Apply tier multiplier
$totalPointsEarn = floor($totalPointsEarn * $tierMultiplier);

// BEGIN TRANSACTION
$db->beginTransaction();
try {
    // 1. Tạo order number
    $orderNumber = '#HD-' . date('Ymd') . '-' . str_pad(rand(0, 99999), 5, '0', STR_PAD_LEFT);

    // 2. Insert order
    $stmt = $db->prepare("
        INSERT INTO orders (order_number, user_id, delivery_name, delivery_phone, delivery_address,
                           subtotal, shipping_fee, discount_amount, total_amount,
                           payment_method, points_earned, points_redeemed, voucher_id, order_status, order_source)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'web')
    ");
    $stmt->execute([
        $orderNumber, $userId, $data['delivery_name'], $data['delivery_phone'],
        $data['delivery_address'], $subtotal, $shippingFee, $discountAmount,
        $totalAmount, $data['payment_method'], $totalPointsEarn, $pointsRedeemed, $voucherId
    ]);
    $orderId = $db->lastInsertId();

    // 3. Insert order items + giảm tồn kho
    $stmtItem = $db->prepare("
        INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, subtotal)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmtStock = $db->prepare("UPDATE inventory SET quantity = quantity - ? WHERE product_id = ? AND quantity >= ?");

    foreach ($cartItems as $item) {
        $itemSubtotal = $item['price'] * $item['quantity'];
        $stmtItem->execute([$orderId, $item['product_id'], $item['name'], $item['quantity'], $item['price'], $itemSubtotal]);

        $stmtStock->execute([$item['quantity'], $item['product_id'], $item['quantity']]);
    }

    // 4. Cộng điểm
    if ($totalPointsEarn > 0) {
        $stmt = $db->prepare("UPDATE users SET available_points = available_points + ?, total_points_earned = total_points_earned + ? WHERE id = ?");
        $stmt->execute([$totalPointsEarn, $totalPointsEarn, $userId]);

        $stmt = $db->prepare("SELECT available_points FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $newBalance = $stmt->fetch()['available_points'];

        $stmt = $db->prepare("
            INSERT INTO loyalty_transactions (user_id, order_id, transaction_type, points_amount, balance_after, description)
            VALUES (?, ?, 'earn', ?, ?, ?)
        ");
        $stmt->execute([$userId, $orderId, $totalPointsEarn, $newBalance, "Tích điểm từ đơn hàng $orderNumber"]);
    }

    // 5. Trừ điểm nếu sử dụng
    if ($pointsRedeemed > 0) {
        $stmt = $db->prepare("UPDATE users SET available_points = available_points - ? WHERE id = ?");
        $stmt->execute([$pointsRedeemed, $userId]);

        $stmt = $db->prepare("SELECT available_points FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $newBalance = $stmt->fetch()['available_points'];

        $stmt = $db->prepare("
            INSERT INTO loyalty_transactions (user_id, order_id, transaction_type, points_amount, balance_after, description)
            VALUES (?, ?, 'redeem', ?, ?, ?)
        ");
        $stmt->execute([$userId, $orderId, -$pointsRedeemed, $newBalance, "Sử dụng điểm cho đơn $orderNumber"]);
    }

    // 6. Cập nhật year_spending
    $stmt = $db->prepare("UPDATE users SET year_spending = year_spending + ? WHERE id = ?");
    $stmt->execute([$totalAmount, $userId]);

    // 7. Kiểm tra nâng hạng
    $stmt = $db->prepare("SELECT year_spending FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $currentSpending = $stmt->fetch()['year_spending'];

    $stmt = $db->prepare("
        SELECT id FROM member_tiers 
        WHERE min_annual_spending <= ? 
        ORDER BY min_annual_spending DESC 
        LIMIT 1
    ");
    $stmt->execute([$currentSpending]);
    $newTier = $stmt->fetch();
    if ($newTier) {
        $stmt = $db->prepare("UPDATE users SET tier_id = ? WHERE id = ? AND tier_id < ?");
        $stmt->execute([$newTier['id'], $userId, $newTier['id']]);
    }

    // 8. Đánh dấu voucher đã dùng
    if ($voucherId) {
        $stmt = $db->prepare("UPDATE user_vouchers SET is_used = 1, used_at = NOW() WHERE user_id = ? AND voucher_id = ?");
        $stmt->execute([$userId, $voucherId]);

        $stmt = $db->prepare("UPDATE vouchers SET usage_count = usage_count + 1 WHERE id = ?");
        $stmt->execute([$voucherId]);
    }

    // 9. Xóa giỏ hàng
    $stmt = $db->prepare("DELETE FROM cart_items WHERE user_id = ?");
    $stmt->execute([$userId]);

    // 10. Tạo thông báo
    $stmt = $db->prepare("
        INSERT INTO notifications (user_id, title, message, type)
        VALUES (?, 'Đặt hàng thành công', ?, 'order')
    ");
    $stmt->execute([$userId, "Đơn hàng $orderNumber đã được đặt. Tổng: " . number_format($totalAmount) . "đ"]);

    $db->commit();

    successResponse([
        'order_id' => $orderId,
        'order_number' => $orderNumber,
        'total_amount' => $totalAmount,
        'points_earned' => $totalPointsEarn,
        'points_redeemed' => $pointsRedeemed
    ], 'Đặt hàng thành công!');

} catch (Exception $e) {
    $db->rollBack();
    errorResponse('Lỗi xử lý đơn hàng: ' . $e->getMessage(), 500);
}
