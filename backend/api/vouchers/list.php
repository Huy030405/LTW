<?php
/**
 * API: VOUCHER - DANH SÁCH VOUCHER CỦA USER
 * GET /backend/api/vouchers/list.php
 */

require_once __DIR__ . '/../../init.php';

$auth = requireAuth(['customer']);
$db = Database::getInstance()->getConnection();
$userId = $auth['user_id'];

$stmt = $db->prepare("
    SELECT v.*, uv.is_used, uv.redeemed_at, uv.used_at
    FROM user_vouchers uv
    JOIN vouchers v ON uv.voucher_id = v.id
    WHERE uv.user_id = ?
    ORDER BY uv.is_used ASC, v.expiry_date ASC
");
$stmt->execute([$userId]);
$vouchers = $stmt->fetchAll();

successResponse($vouchers);
