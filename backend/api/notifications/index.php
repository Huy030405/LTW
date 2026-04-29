<?php
/**
 * API: THÔNG BÁO
 * GET  /backend/api/notifications/index.php       - Danh sách thông báo
 * PUT  /backend/api/notifications/index.php        - Đánh dấu đã đọc
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth();
$db = Database::getInstance()->getConnection();
$userId = $auth['user_id'];

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        // Số chưa đọc
        $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        $unread = $stmt->fetch()['cnt'];

        $stmt = $db->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT $limit OFFSET $offset
        ");
        $stmt->execute([$userId]);
        $notifications = $stmt->fetchAll();

        successResponse([
            'unread_count' => $unread,
            'notifications' => $notifications
        ]);
        break;

    case 'PUT':
        $data = getJsonInput();
        if (isset($data['id'])) {
            $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([intval($data['id']), $userId]);
        } else {
            // Đánh dấu tất cả đã đọc
            $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
            $stmt->execute([$userId]);
        }
        successResponse(null, 'Đã đánh dấu đã đọc');
        break;

    default:
        errorResponse('Method not allowed', 405);
}
