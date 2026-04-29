<?php
/**
 * CORS & Common Headers
 * Include file này ở đầu mỗi API endpoint
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/helpers/response.php';
require_once __DIR__ . '/helpers/auth_middleware.php';
require_once __DIR__ . '/helpers/mailer.php';

/**
 * Lấy dữ liệu JSON từ request body
 */
function getJsonInput() {
    $input = file_get_contents('php://input');
    return json_decode($input, true) ?? [];
}

/**
 * Validate required fields
 */
function validateRequired($data, $fields) {
    $missing = [];
    foreach ($fields as $field) {
        if (!array_key_exists($field, $data)) {
            $missing[] = $field;
            continue;
        }

        $value = $data[$field];
        $isMissing = false;

        if (is_string($value)) {
            $isMissing = trim($value) === '';
        } elseif (is_array($value)) {
            $isMissing = empty($value);
        } else {
            $isMissing = $value === null;
        }

        if ($isMissing) {
            $missing[] = $field;
        }
    }
    if (!empty($missing)) {
        errorResponse('Thiếu trường bắt buộc: ' . implode(', ', $missing));
    }
}
