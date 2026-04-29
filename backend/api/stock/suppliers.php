<?php
/**
 * API: KHO - QUẢN LÝ NHÀ CUNG CẤP
 * GET    - Danh sách
 * POST   - Thêm NCC
 * PUT    - Cập nhật NCC
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['warehouse', 'admin']);
$db = Database::getInstance()->getConnection();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        $stmt = $db->query("
            SELECT s.*, 
                   (SELECT COUNT(*) FROM stock_imports WHERE supplier_id = s.id) as total_imports,
                   (SELECT MAX(import_date) FROM stock_imports WHERE supplier_id = s.id) as last_import_date
            FROM suppliers s 
            ORDER BY s.name
        ");
        successResponse($stmt->fetchAll());
        break;

    case 'POST':
        $data = getJsonInput();
        validateRequired($data, ['name', 'phone']);

        $stmt = $db->prepare("
            INSERT INTO suppliers (name, contact_person, phone, email, address)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['name'], $data['contact_person'] ?? '',
            $data['phone'], $data['email'] ?? '', $data['address'] ?? ''
        ]);
        successResponse(['id' => $db->lastInsertId()], 'Thêm nhà cung cấp thành công');
        break;

    case 'PUT':
        $data = getJsonInput();
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) errorResponse('ID NCC không hợp lệ');

        $stmt = $db->prepare("
            UPDATE suppliers SET name=?, contact_person=?, phone=?, email=?, address=?, status=?
            WHERE id=?
        ");
        $stmt->execute([
            $data['name'], $data['contact_person'] ?? '',
            $data['phone'], $data['email'] ?? '', $data['address'] ?? '',
            $data['status'] ?? 'active', $id
        ]);
        successResponse(null, 'Cập nhật NCC thành công');
        break;

    default:
        errorResponse('Method not allowed', 405);
}
