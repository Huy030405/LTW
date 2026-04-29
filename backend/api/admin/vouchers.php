<?php
/**
 * API: ADMIN - QUẢN LÝ VOUCHER
 * GET    - Danh sách
 * POST   - Thêm voucher
 * PUT    - Sửa voucher
 * DELETE - Xóa voucher
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['admin']);
$db = Database::getInstance()->getConnection();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        $stmt = $db->query("
            SELECT v.*, c.name as category_name,
                   (SELECT COUNT(*) FROM user_vouchers WHERE voucher_id = v.id) as total_redeemed
            FROM vouchers v
            LEFT JOIN categories c ON v.applicable_category_id = c.id
            ORDER BY v.created_at DESC
        ");
        successResponse($stmt->fetchAll());
        break;

    case 'POST':
        $data = getJsonInput();
        validateRequired($data, ['code', 'name', 'discount_type', 'discount_value']);

        // Kiểm tra code trùng
        $stmt = $db->prepare("SELECT id FROM vouchers WHERE code = ?");
        $stmt->execute([$data['code']]);
        if ($stmt->fetch()) errorResponse('Mã voucher đã tồn tại');

        $stmt = $db->prepare("
            INSERT INTO vouchers (code, name, description, discount_type, discount_value, max_discount, 
                                 min_order_value, points_cost, applicable_category_id, start_date, expiry_date, usage_limit, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            strtoupper($data['code']), $data['name'], $data['description'] ?? '',
            $data['discount_type'], $data['discount_value'], $data['max_discount'] ?? null,
            $data['min_order_value'] ?? 0, $data['points_cost'] ?? 0,
            $data['applicable_category_id'] ?? null,
            $data['start_date'] ?? date('Y-m-d'), $data['expiry_date'] ?? null,
            $data['usage_limit'] ?? null, 'active'
        ]);
        successResponse(['id' => $db->lastInsertId()], 'Tạo voucher thành công');
        break;

    case 'PUT':
        $data = getJsonInput();
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) errorResponse('ID voucher không hợp lệ');

        $stmt = $db->prepare("
            UPDATE vouchers SET name=?, description=?, discount_type=?, discount_value=?, 
            max_discount=?, min_order_value=?, points_cost=?, expiry_date=?, usage_limit=?, status=?
            WHERE id=?
        ");
        $stmt->execute([
            $data['name'], $data['description'] ?? '', $data['discount_type'],
            $data['discount_value'], $data['max_discount'] ?? null,
            $data['min_order_value'] ?? 0, $data['points_cost'] ?? 0,
            $data['expiry_date'] ?? null, $data['usage_limit'] ?? null,
            $data['status'] ?? 'active', $id
        ]);
        successResponse(null, 'Cập nhật voucher thành công');
        break;

    case 'DELETE':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) errorResponse('ID voucher không hợp lệ');

        $stmt = $db->prepare("UPDATE vouchers SET status = 'disabled' WHERE id = ?");
        $stmt->execute([$id]);
        successResponse(null, 'Đã vô hiệu voucher');
        break;

    default:
        errorResponse('Method not allowed', 405);
}
