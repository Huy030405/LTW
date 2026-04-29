<?php
/**
 * API: ADMIN - QUẢN LÝ SẢN PHẨM
 * GET    ?page=1&search= - Danh sách
 * POST   - Thêm sản phẩm
 * PUT    - Cập nhật sản phẩm
 * DELETE ?id=1 - Xóa sản phẩm
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['admin']);
$db = Database::getInstance()->getConnection();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        $search = $_GET['search'] ?? '';
        $category = $_GET['category'] ?? '';
        $status = $_GET['status'] ?? '';
        $page = max(1, intval($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $where = ['1=1'];
        $params = [];

        if ($search) {
            $where[] = "(p.name LIKE ? OR p.sku LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($category) {
            $where[] = "c.slug = ?";
            $params[] = $category;
        }
        if ($status) {
            $where[] = "p.status = ?";
            $params[] = $status;
        }

        $whereClause = implode(' AND ', $where);

        $countStmt = $db->prepare("
            SELECT COUNT(*) as total FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE $whereClause
        ");
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];

        $stmt = $db->prepare("
            SELECT p.*, c.name as category_name, i.quantity as stock_quantity
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN inventory i ON p.id = i.product_id
            WHERE $whereClause
            ORDER BY p.created_at DESC
            LIMIT $limit OFFSET $offset
        ");
        $stmt->execute($params);

        successResponse([
            'products' => $stmt->fetchAll(),
            'pagination' => ['total' => $total, 'page' => $page, 'limit' => $limit, 'total_pages' => ceil($total / $limit)]
        ]);
        break;

    case 'POST':
        $data = getJsonInput();
        validateRequired($data, ['sku', 'name', 'price']);
        $categoryId = $data['category_id'] ?? null;
        if (empty($categoryId) && !empty($data['category_slug'])) {
            $catStmt = $db->prepare("SELECT id FROM categories WHERE slug = ? LIMIT 1");
            $catStmt->execute([trim($data['category_slug'])]);
            $categoryId = $catStmt->fetchColumn() ?: null;
        }

        $stmt = $db->prepare("
            INSERT INTO products (sku, name, description, brand, category_id, price, original_price, image_url, loyalty_rate, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['sku'], $data['name'], $data['description'] ?? '',
            $data['brand'] ?? '', $categoryId,
            $data['price'], $data['original_price'] ?? null,
            $data['image_url'] ?? '', $data['loyalty_rate'] ?? 1.0,
            $data['status'] ?? 'on_sale'
        ]);
        $productId = $db->lastInsertId();

        // Tạo record tồn kho
        $stmt = $db->prepare("INSERT INTO inventory (product_id, quantity, min_threshold) VALUES (?, ?, ?)");
        $stmt->execute([$productId, intval($data['initial_stock'] ?? 0), intval($data['min_threshold'] ?? 10)]);

        successResponse(['id' => $productId], 'Thêm sản phẩm thành công');
        break;

    case 'PUT':
        $data = getJsonInput();
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) errorResponse('ID sản phẩm không hợp lệ');
        $categoryId = $data['category_id'] ?? null;
        if (empty($categoryId) && !empty($data['category_slug'])) {
            $catStmt = $db->prepare("SELECT id FROM categories WHERE slug = ? LIMIT 1");
            $catStmt->execute([trim($data['category_slug'])]);
            $categoryId = $catStmt->fetchColumn() ?: null;
        }

        $stmt = $db->prepare("
            UPDATE products SET name=?, description=?, brand=?, category_id=?, 
            price=?, original_price=?, image_url=?, loyalty_rate=?, status=?
            WHERE id=?
        ");
        $stmt->execute([
            $data['name'], $data['description'] ?? '', $data['brand'] ?? '',
            $categoryId, $data['price'], $data['original_price'] ?? null,
            $data['image_url'] ?? '', $data['loyalty_rate'] ?? 1.0, $data['status'] ?? 'on_sale',
            $id
        ]);

        successResponse(null, 'Cập nhật sản phẩm thành công');
        break;

    case 'DELETE':
        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) errorResponse('ID sản phẩm không hợp lệ');

        $stmt = $db->prepare("UPDATE products SET status = 'discontinued' WHERE id = ?");
        $stmt->execute([$id]);
        successResponse(null, 'Đã ngưng bán sản phẩm');
        break;

    default:
        errorResponse('Method not allowed', 405);
}
