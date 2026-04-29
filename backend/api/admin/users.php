<?php
/**
 * API: ADMIN - QUẢN LÝ USERS
 * GET  /backend/api/admin/users.php?tier=&search=&page=1 - Danh sách
 * GET  /backend/api/admin/users.php?id=1                  - Chi tiết
 * PUT  /backend/api/admin/users.php                       - Cập nhật
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['admin']);
$db = Database::getInstance()->getConnection();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if (isset($_GET['id'])) {
            getUserDetail($db, intval($_GET['id']));
        } else {
            getUserList($db);
        }
        break;
    case 'PUT':
        updateUser($db);
        break;
    default:
        errorResponse('Method not allowed', 405);
}

function getUserList($db) {
    $tier = $_GET['tier'] ?? '';
    $search = $_GET['search'] ?? '';
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = 20;
    $offset = ($page - 1) * $limit;

    $where = ["u.role = 'customer'"];
    $params = [];

    if ($tier) {
        $where[] = "mt.tier_name = ?";
        $params[] = $tier;
    }
    if ($search) {
        $where[] = "(u.full_name LIKE ? OR u.phone LIKE ? OR u.email LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $whereClause = implode(' AND ', $where);

    $countStmt = $db->prepare("
        SELECT COUNT(*) as total 
        FROM users u JOIN member_tiers mt ON u.tier_id = mt.id 
        WHERE $whereClause
    ");
    $countStmt->execute($params);
    $total = $countStmt->fetch()['total'];

    $stmt = $db->prepare("
        SELECT u.id, u.full_name, u.phone, u.email, u.available_points, 
               u.total_points_earned, u.year_spending, u.status, u.created_at,
               mt.tier_name, mt.icon, mt.color_code
        FROM users u 
        JOIN member_tiers mt ON u.tier_id = mt.id
        WHERE $whereClause
        ORDER BY u.created_at DESC
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute($params);

    successResponse([
        'users' => $stmt->fetchAll(),
        'pagination' => [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil($total / $limit)
        ]
    ]);
}

function getUserDetail($db, $userId) {
    $stmt = $db->prepare("
        SELECT u.*, mt.tier_name, mt.points_multiplier, mt.icon, mt.color_code
        FROM users u 
        JOIN member_tiers mt ON u.tier_id = mt.id
        WHERE u.id = ?
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) errorResponse('User không tồn tại', 404);
    unset($user['password_hash']);

    // Đơn hàng gần đây
    $stmt = $db->prepare("
        SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC LIMIT 10
    ");
    $stmt->execute([$userId]);
    $user['recent_orders'] = $stmt->fetchAll();

    // Loyalty transactions gần đây
    $stmt = $db->prepare("
        SELECT lt.*, o.order_number 
        FROM loyalty_transactions lt 
        LEFT JOIN orders o ON lt.order_id = o.id
        WHERE lt.user_id = ? 
        ORDER BY lt.created_at DESC LIMIT 10
    ");
    $stmt->execute([$userId]);
    $user['recent_transactions'] = $stmt->fetchAll();

    successResponse($user);
}

function updateUser($db) {
    $data = getJsonInput();
    $userId = intval($data['id'] ?? 0);
    if ($userId <= 0) errorResponse('ID user không hợp lệ');

    $allowedFields = ['status', 'tier_id'];
    $sets = [];
    $params = [];

    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            $sets[] = "$field = ?";
            $params[] = $data[$field];
        }
    }

    // Admin adjust points
    if (isset($data['adjust_points']) && $data['adjust_points'] != 0) {
        $adjustPoints = intval($data['adjust_points']);
        $sets[] = "available_points = available_points + ?";
        $params[] = $adjustPoints;

        if ($adjustPoints > 0) {
            $sets[] = "total_points_earned = total_points_earned + ?";
            $params[] = $adjustPoints;
        }
    }

    if (empty($sets)) errorResponse('Không có dữ liệu để cập nhật');

    $params[] = $userId;
    $stmt = $db->prepare("UPDATE users SET " . implode(', ', $sets) . " WHERE id = ?");
    $stmt->execute($params);

    // Ghi loyalty nếu có adjust points
    if (isset($data['adjust_points']) && $data['adjust_points'] != 0) {
        $stmt = $db->prepare("SELECT available_points FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $newBalance = $stmt->fetch()['available_points'];

        $stmt = $db->prepare("
            INSERT INTO loyalty_transactions (user_id, transaction_type, points_amount, balance_after, description)
            VALUES (?, 'admin_adjust', ?, ?, ?)
        ");
        $stmt->execute([$userId, $data['adjust_points'], $newBalance, $data['adjust_reason'] ?? 'Admin điều chỉnh điểm']);
    }

    successResponse(null, 'Cập nhật thành công');
}
