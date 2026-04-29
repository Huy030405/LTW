<?php
/**
 * HELPER: Authentication Middleware
 * Kiểm tra đăng nhập qua session
 */

function requireAuth($allowedRoles = []) {
    session_start();

    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!empty($allowedRoles) && !in_array($_SESSION['user_role'], $allowedRoles)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    return [
        'user_id' => $_SESSION['user_id'],
        'role' => $_SESSION['user_role'],
        'name' => $_SESSION['user_name']
    ];
}

function getCurrentUser() {
    session_start();
    if (isset($_SESSION['user_id'])) {
        return [
            'user_id' => $_SESSION['user_id'],
            'role' => $_SESSION['user_role'],
            'name' => $_SESSION['user_name']
        ];
    }
    return null;
}
