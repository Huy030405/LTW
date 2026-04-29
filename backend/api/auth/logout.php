<?php
/**
 * API: ĐĂNG XUẤT
 * POST /backend/api/auth/logout.php
 */

require_once __DIR__ . '/../../init.php';

session_start();
session_unset();
session_destroy();

successResponse(null, 'Đăng xuất thành công');
