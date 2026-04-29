<?php
/**
 * API: ADMIN - CẤU HÌNH HẠNG & TỶ LỆ TÍCH ĐIỂM
 * GET  - Lấy cấu hình
 * PUT  - Cập nhật cấu hình
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['admin']);
$db = Database::getInstance()->getConnection();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        // Cấu hình hạng
        $stmt = $db->query("SELECT * FROM member_tiers ORDER BY sort_order");
        $tiers = $stmt->fetchAll();

        // Cấu hình hệ thống
        $stmt = $db->query("SELECT * FROM system_config");
        $configs = [];
        foreach ($stmt->fetchAll() as $row) {
            $configs[$row['config_key']] = $row['config_value'];
        }

        successResponse([
            'tiers' => $tiers,
            'system_config' => $configs
        ]);
        break;

    case 'PUT':
        $data = getJsonInput();

        // Cập nhật tiers
        if (isset($data['tiers'])) {
            $stmt = $db->prepare("
                UPDATE member_tiers SET min_annual_spending = ?, points_multiplier = ?, description = ?
                WHERE id = ?
            ");
            foreach ($data['tiers'] as $tier) {
                $stmt->execute([
                    $tier['min_annual_spending'],
                    $tier['points_multiplier'],
                    $tier['description'] ?? '',
                    $tier['id']
                ]);
            }
        }

        // Cập nhật system config
        if (isset($data['system_config'])) {
            $stmt = $db->prepare("UPDATE system_config SET config_value = ? WHERE config_key = ?");
            foreach ($data['system_config'] as $key => $value) {
                $stmt->execute([$value, $key]);
            }
        }

        successResponse(null, 'Cập nhật cấu hình thành công');
        break;

    default:
        errorResponse('Method not allowed', 405);
}
