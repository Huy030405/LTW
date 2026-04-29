<?php
/**
 * API: POS - ĐỔI/TRẢ HÀNG
 * GET  /backend/api/pos/returns.php?search=keyword
 * POST /backend/api/pos/returns.php  { id, reason }
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['employee']);
$db = Database::getInstance()->getConnection();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        $searchRaw = trim($_GET['search'] ?? '');
        $search = ltrim($searchRaw, '#');

        if ($searchRaw === '') {
            // Trả về danh sách đơn đã đổi/trả gần đây để theo dõi lịch sử
            $stmt = $db->prepare("\n                SELECT o.*, u.full_name as customer_name, u.phone as customer_phone\n                FROM orders o\n                JOIN users u ON o.user_id = u.id\n                WHERE o.order_status = 'cancelled'\n                  AND IFNULL(o.notes, '') LIKE '%POS tr%'
                ORDER BY COALESCE(o.updated_at, o.order_date) DESC\n                LIMIT 20\n            ");
            $stmt->execute();
            $orders = $stmt->fetchAll();
        } else {
            $likeRaw = '%' . $searchRaw . '%';
            $likeNoHash = '%' . $search . '%';

            $stmt = $db->prepare("\n                SELECT o.*, u.full_name as customer_name, u.phone as customer_phone\n                FROM orders o\n                JOIN users u ON o.user_id = u.id\n                WHERE (
                    o.order_number LIKE ?
                    OR o.order_number LIKE ?
                    OR IFNULL(o.delivery_phone, '') LIKE ?
                    OR IFNULL(u.phone, '') LIKE ?
                    OR CAST(o.id AS CHAR) = ?
                )
                  AND NOT (
                    o.order_status = 'cancelled'
                                        AND IFNULL(o.notes, '') LIKE '%POS tr%'
                  )
                ORDER BY o.order_date DESC\n                LIMIT 10\n            ");
            $stmt->execute([$likeRaw, $likeNoHash, $likeRaw, $likeRaw, $search]);
            $orders = $stmt->fetchAll();
        }

        foreach ($orders as &$order) {
            $itemStmt = $db->prepare("\n                SELECT oi.*, p.image_url, p.sku\n                FROM order_items oi\n                LEFT JOIN products p ON p.id = oi.product_id\n                WHERE oi.order_id = ?\n            ");
            $itemStmt->execute([$order['id']]);
            $order['items'] = $itemStmt->fetchAll();
        }

        successResponse([
            'orders' => $orders,
            'mode' => $searchRaw === '' ? 'returns' : 'search'
        ]);
        break;

    case 'POST':
        $data = getJsonInput();
        $orderId = intval($data['id'] ?? 0);
        $reason = trim($data['reason'] ?? 'defect');

        if ($orderId <= 0) {
            errorResponse('ID đơn hàng không hợp lệ');
        }
        if (!in_array($reason, ['defect', 'change_mind'])) {
            errorResponse('Lý do đổi/trả không hợp lệ');
        }

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("\n                SELECT * FROM orders\n                WHERE id = ?\n                FOR UPDATE\n            ");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();

            if (!$order) {
                throw new Exception('Không tìm thấy hóa đơn');
            }
            $isReturned = $order['order_status'] === 'cancelled' && stripos((string)$order['notes'], 'POS tr') !== false;
            if ($isReturned) {
                throw new Exception('Hóa đơn đã được trả/hủy trước đó');
            }

            // Hoàn kho
            $stmtItems = $db->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $stmtItems->execute([$orderId]);
            $items = $stmtItems->fetchAll();

            $stmtStock = $db->prepare("UPDATE inventory SET quantity = quantity + ? WHERE product_id = ?");
            foreach ($items as $item) {
                $stmtStock->execute([intval($item['quantity']), intval($item['product_id'])]);
            }

            // Tính tiền hoàn: đổi ý hoàn 80%, lỗi kỹ thuật hoàn 100%
            $refundAmount = floatval($order['total_amount']);
            if ($reason === 'change_mind') {
                $refundAmount = round($refundAmount * 0.8);
            }

            $earnedPoints = max(0, intval($order['points_earned']));
            $redeemedPoints = max(0, intval($order['points_redeemed']));
            $refundRedeemed = $reason === 'defect';
            $redeemedRefunded = $refundRedeemed ? $redeemedPoints : 0;

            $source = strtoupper((string)($order['order_source'] ?? 'unknown'));
            $redeemedNote = $refundRedeemed
                ? "hoàn điểm đã dùng: {$redeemedRefunded}"
                : "không hoàn điểm đã dùng";
            $noteLine = date('Y-m-d H:i') . " - POS trả hàng ({$reason}) [source:{$source}], hoàn: " . number_format($refundAmount) . "đ, trừ điểm: {$earnedPoints}, {$redeemedNote}";
            $stmtUpdate = $db->prepare("\n                UPDATE orders\n                SET order_status = 'cancelled',\n                    points_earned = CASE WHEN points_earned > 0 THEN -points_earned ELSE points_earned END,\n                    points_redeemed = 0,\n                    notes = CONCAT(IFNULL(notes,''), CASE WHEN IFNULL(notes,'')='' THEN '' ELSE '\\n' END, ?)\n                WHERE id = ?\n            ");
            $stmtUpdate->execute([$noteLine, $orderId]);

            // Rollback loyalty cho khách hàng
            $userId = intval($order['user_id']);
            if ($userId > 0) {
                if ($refundRedeemed && $redeemedRefunded > 0) {
                    $stmt = $db->prepare("\n                        UPDATE users\n                        SET available_points = available_points + ?\n                        WHERE id = ?\n                    ");
                    $stmt->execute([$redeemedRefunded, $userId]);
                }

                if ($earnedPoints > 0) {
                    $stmt = $db->prepare("\n                        UPDATE users\n                        SET available_points = GREATEST(0, available_points - ?),\n                            total_points_earned = GREATEST(0, total_points_earned - ?)\n                        WHERE id = ?\n                    ");
                    $stmt->execute([$earnedPoints, $earnedPoints, $userId]);
                }

                $stmt = $db->prepare("\n                    UPDATE users\n                    SET year_spending = GREATEST(0, year_spending - ?)\n                    WHERE id = ?\n                ");
                $stmt->execute([floatval($order['total_amount']), $userId]);

                $stmt = $db->prepare("SELECT available_points FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $newBalance = intval($stmt->fetchColumn());

                if ($refundRedeemed && $redeemedRefunded > 0) {
                    $stmt = $db->prepare("\n                        INSERT INTO loyalty_transactions (user_id, order_id, transaction_type, points_amount, balance_after, description)\n                        VALUES (?, ?, 'admin_adjust', ?, ?, ?)\n                    ");
                    $stmt->execute([$userId, $orderId, $redeemedRefunded, $newBalance, 'Hoàn điểm đã dùng do trả hàng lỗi kỹ thuật POS']);
                }

                if ($earnedPoints > 0) {
                    $stmt = $db->prepare("\n                        INSERT INTO loyalty_transactions (user_id, order_id, transaction_type, points_amount, balance_after, description)\n                        VALUES (?, ?, 'admin_adjust', ?, ?, ?)\n                    ");
                    $stmt->execute([$userId, $orderId, -$earnedPoints, $newBalance, 'Thu hồi điểm tích do trả hàng POS']);
                }
            }

            $db->commit();
            successResponse([
                'order_id' => $orderId,
                'refund_amount' => $refundAmount,
                'points_deducted' => $earnedPoints,
                'redeemed_points_refunded' => $redeemedRefunded,
                'reason' => $reason
            ], 'Xử lý trả hàng thành công');

        } catch (Exception $e) {
            $db->rollBack();
            errorResponse('Lỗi xử lý trả hàng: ' . $e->getMessage(), 500);
        }
        break;

    default:
        errorResponse('Method not allowed', 405);
}
