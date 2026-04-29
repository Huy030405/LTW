<?php
/**
 * API: KHO - NHẬP KHO
 * GET  - Danh sách phiếu nhập
 * POST - Tạo phiếu nhập mới
 * PUT  - Hoàn thành phiếu nhập (cộng tồn kho)
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['warehouse', 'admin']);
$db = Database::getInstance()->getConnection();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if (isset($_GET['id'])) {
            // Chi tiết phiếu nhập
            $stmt = $db->prepare("
                SELECT si.*, s.name as supplier_name, u.full_name as created_by_name
                FROM stock_imports si
                JOIN suppliers s ON si.supplier_id = s.id
                LEFT JOIN users u ON si.created_by = u.id
                WHERE si.id = ?
            ");
            $stmt->execute([intval($_GET['id'])]);
            $import = $stmt->fetch();
            if (!$import) errorResponse('Phiếu nhập không tồn tại', 404);

            $stmt = $db->prepare("
                SELECT sii.*, p.name as product_name, p.sku
                FROM stock_import_items sii
                JOIN products p ON sii.product_id = p.id
                WHERE sii.import_id = ?
            ");
            $stmt->execute([$import['id']]);
            $import['items'] = $stmt->fetchAll();

            successResponse($import);
        } else {
            // Danh sách
            $stmt = $db->query("
                SELECT si.*, s.name as supplier_name, u.full_name as created_by_name,
                       (SELECT COUNT(*) FROM stock_import_items WHERE import_id = si.id) as item_count
                FROM stock_imports si
                JOIN suppliers s ON si.supplier_id = s.id
                LEFT JOIN users u ON si.created_by = u.id
                ORDER BY si.import_date DESC
            ");
            successResponse($stmt->fetchAll());
        }
        break;

    case 'POST':
        $data = getJsonInput();
        validateRequired($data, ['supplier_id', 'items']);

        if (empty($data['items'])) errorResponse('Danh sách sản phẩm trống');

        $db->beginTransaction();
        try {
            $importNumber = 'NK-' . date('Ymd') . '-' . str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
            $totalAmount = 0;

            $stmt = $db->prepare("
                INSERT INTO stock_imports (import_number, supplier_id, total_amount, status, notes, created_by)
                VALUES (?, ?, 0, 'pending', ?, ?)
            ");
            $stmt->execute([$importNumber, intval($data['supplier_id']), $data['notes'] ?? '', $auth['user_id']]);
            $importId = $db->lastInsertId();

            $stmtItem = $db->prepare("
                INSERT INTO stock_import_items (import_id, product_id, quantity, unit_cost, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($data['items'] as $item) {
                $qty = intval($item['quantity']);
                $cost = floatval($item['unit_cost']);
                $subtotal = $qty * $cost;
                $totalAmount += $subtotal;

                $stmtItem->execute([$importId, intval($item['product_id']), $qty, $cost, $subtotal]);
            }

            $stmt = $db->prepare("UPDATE stock_imports SET total_amount = ? WHERE id = ?");
            $stmt->execute([$totalAmount, $importId]);

            $db->commit();
            successResponse(['id' => $importId, 'import_number' => $importNumber], 'Tạo phiếu nhập thành công');
        } catch (Exception $e) {
            $db->rollBack();
            errorResponse('Lỗi tạo phiếu nhập', 500);
        }
        break;

    case 'PUT':
        $data = getJsonInput();
        $importId = intval($data['id'] ?? 0);
        $action = $data['action'] ?? '';

        if ($importId <= 0) errorResponse('ID phiếu nhập không hợp lệ');

        if ($action === 'complete') {
            // Hoàn thành phiếu nhập → cộng tồn kho
            $stmt = $db->prepare("SELECT status FROM stock_imports WHERE id = ?");
            $stmt->execute([$importId]);
            $import = $stmt->fetch();

            if (!$import || $import['status'] !== 'pending') {
                errorResponse('Phiếu nhập không ở trạng thái chờ xử lý');
            }

            $db->beginTransaction();
            try {
                // Lấy items
                $stmt = $db->prepare("SELECT * FROM stock_import_items WHERE import_id = ?");
                $stmt->execute([$importId]);
                $items = $stmt->fetchAll();

                foreach ($items as $item) {
                    $stmt = $db->prepare("
                        UPDATE inventory SET quantity = quantity + ? WHERE product_id = ?
                    ");
                    $stmt->execute([$item['quantity'], $item['product_id']]);
                }

                $stmt = $db->prepare("UPDATE stock_imports SET status = 'completed' WHERE id = ?");
                $stmt->execute([$importId]);

                $db->commit();
                successResponse(null, 'Nhập kho thành công');
            } catch (Exception $e) {
                $db->rollBack();
                errorResponse('Lỗi nhập kho', 500);
            }
        } elseif ($action === 'cancel') {
            $stmt = $db->prepare("UPDATE stock_imports SET status = 'cancelled' WHERE id = ? AND status = 'pending'");
            $stmt->execute([$importId]);
            successResponse(null, 'Đã hủy phiếu nhập');
        } else {
            errorResponse('Action không hợp lệ');
        }
        break;

    default:
        errorResponse('Method not allowed', 405);
}
