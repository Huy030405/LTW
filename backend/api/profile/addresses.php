<?php
/**
 * API: PROFILE - ĐỊA CHỈ
 * GET    - Danh sách địa chỉ
 * POST   - Thêm địa chỉ mới
 * PUT    - Cập nhật địa chỉ
 * DELETE - Xóa địa chỉ
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['customer']);
$db = Database::getInstance()->getConnection();
$userId = $auth['user_id'];

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        $stmt = $db->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
        $stmt->execute([$userId]);
        successResponse($stmt->fetchAll());
        break;

    case 'POST':
        $data = getJsonInput();
        validateRequired($data, ['full_name', 'phone', 'province', 'address_detail']);

        // Nếu đặt làm mặc định, bỏ mặc định cũ
        if (!empty($data['is_default'])) {
            $stmt = $db->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?");
            $stmt->execute([$userId]);
        }

        $stmt = $db->prepare("
            INSERT INTO user_addresses (user_id, full_name, phone, province, district, ward, address_detail, is_default)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $userId, $data['full_name'], $data['phone'], $data['province'],
            $data['district'] ?? '', $data['ward'] ?? '', $data['address_detail'],
            !empty($data['is_default']) ? 1 : 0
        ]);
        successResponse(['id' => $db->lastInsertId()], 'Thêm địa chỉ thành công');
        break;

    case 'PUT':
        $data = getJsonInput();
        $addressId = intval($data['id'] ?? 0);
        if ($addressId <= 0) errorResponse('ID địa chỉ không hợp lệ');

        if (!empty($data['is_default'])) {
            $stmt = $db->prepare("UPDATE user_addresses SET is_default = 0 WHERE user_id = ?");
            $stmt->execute([$userId]);
        }

        $stmt = $db->prepare("
            UPDATE user_addresses 
            SET full_name = ?, phone = ?, province = ?, district = ?, ward = ?, address_detail = ?, is_default = ?
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([
            $data['full_name'], $data['phone'], $data['province'],
            $data['district'] ?? '', $data['ward'] ?? '', $data['address_detail'],
            !empty($data['is_default']) ? 1 : 0,
            $addressId, $userId
        ]);
        successResponse(null, 'Cập nhật địa chỉ thành công');
        break;

    case 'DELETE':
        $addressId = intval($_GET['id'] ?? 0);
        if ($addressId <= 0) errorResponse('ID địa chỉ không hợp lệ');

        $stmt = $db->prepare("DELETE FROM user_addresses WHERE id = ? AND user_id = ?");
        $stmt->execute([$addressId, $userId]);
        successResponse(null, 'Đã xóa địa chỉ');
        break;

    default:
        errorResponse('Method not allowed', 405);
}
