<?php
/**
 * API: ADMIN - QUẢN LÝ ĐƠN HÀNG
 * GET /backend/api/admin/orders.php?status=&search=&page=1 - Danh sách
 * PUT /backend/api/admin/orders.php                         - Cập nhật trạng thái
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['admin']);
$db = Database::getInstance()->getConnection();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if (isset($_GET['id'])) {
            $orderId = intval($_GET['id']);
            if ($orderId <= 0) {
                errorResponse('ID đơn hàng không hợp lệ');
            }

            $stmt = $db->prepare("\n                SELECT o.*, u.full_name as customer_name, u.phone as customer_phone, u.email as customer_email,\n                       u.tier_id\n                FROM orders o\n                JOIN users u ON o.user_id = u.id\n                WHERE o.id = ?\n                LIMIT 1\n            ");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            if (!$order) {
                errorResponse('Không tìm thấy đơn hàng', 404);
            }

            $itemStmt = $db->prepare("\n                SELECT oi.*, p.image_url, p.sku\n                FROM order_items oi\n                LEFT JOIN products p ON p.id = oi.product_id\n                WHERE oi.order_id = ?\n                ORDER BY oi.id ASC\n            ");
            $itemStmt->execute([$orderId]);
            $order['items'] = $itemStmt->fetchAll();

            successResponse($order);
            break;
        }

        $status = $_GET['status'] ?? '';
        $search = $_GET['search'] ?? '';
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $where = ['1=1'];
        $params = [];

        if ($status) {
            $where[] = "o.order_status = ?";
            $params[] = $status;
        }
        if ($search) {
            $where[] = "(o.order_number LIKE ? OR u.full_name LIKE ? OR u.phone LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $whereClause = implode(' AND ', $where);

        $countStmt = $db->prepare("
            SELECT COUNT(*) as total FROM orders o JOIN users u ON o.user_id = u.id WHERE $whereClause
        ");
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];

        $stmt = $db->prepare("
            SELECT o.*, u.full_name as customer_name, u.phone as customer_phone,
                   (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
            FROM orders o
            JOIN users u ON o.user_id = u.id
            WHERE $whereClause
            ORDER BY o.order_date DESC
            LIMIT $limit OFFSET $offset
        ");
        $stmt->execute($params);

        successResponse([
            'orders' => $stmt->fetchAll(),
            'pagination' => ['total' => $total, 'page' => $page, 'limit' => $limit, 'total_pages' => ceil($total / $limit)]
        ]);
        break;

    case 'PUT':
        $data = getJsonInput();
        $orderId = intval($data['id'] ?? 0);
        if ($orderId <= 0) errorResponse('ID đơn hàng không hợp lệ');

        $allowedStatuses = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];
        if (!in_array($data['order_status'] ?? '', $allowedStatuses)) {
            errorResponse('Trạng thái không hợp lệ');
        }

        $stmt = $db->prepare("UPDATE orders SET order_status = ?, notes = CONCAT(IFNULL(notes,''), '\n', ?) WHERE id = ?");
        $stmt->execute([
            $data['order_status'],
            date('Y-m-d H:i') . " - Admin cập nhật: " . $data['order_status'],
            $orderId
        ]);

        // Nếu hủy đơn, hoàn điểm đã trừ
        if ($data['order_status'] === 'cancelled') {
            $stmt = $db->prepare("SELECT user_id, points_earned, points_redeemed FROM orders WHERE id = ?");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();

            if ($order['points_redeemed'] > 0) {
                $stmt = $db->prepare("UPDATE users SET available_points = available_points + ? WHERE id = ?");
                $stmt->execute([$order['points_redeemed'], $order['user_id']]);
            }
            if ($order['points_earned'] > 0) {
                $stmt = $db->prepare("UPDATE users SET available_points = available_points - ?, total_points_earned = total_points_earned - ? WHERE id = ?");
                $stmt->execute([$order['points_earned'], $order['points_earned'], $order['user_id']]);
            }
        }

        // Tạo thông báo cho customer
        $stmt = $db->prepare("SELECT user_id, order_number FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $orderInfo = $stmt->fetch();

        $statusLabels = [
            'processing' => 'đang xử lý',
            'shipped' => 'đang giao hàng',
            'completed' => 'đã hoàn thành',
            'cancelled' => 'đã bị hủy'
        ];
        $label = $statusLabels[$data['order_status']] ?? $data['order_status'];

        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, title, message, type)
            VALUES (?, ?, ?, 'order')
        ");
        $stmt->execute([
            $orderInfo['user_id'],
            "Cập nhật đơn hàng",
            "Đơn hàng {$orderInfo['order_number']} {$label}"
        ]);

        successResponse(null, 'Cập nhật đơn hàng thành công');
        break;

    default:
        errorResponse('Method not allowed', 405);
}
