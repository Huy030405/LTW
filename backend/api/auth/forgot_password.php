<?php
/**
 * API: QUÊN MẬT KHẨU
 * POST /backend/api/auth/forgot_password.php
 * 
 * Actions:
 *   { action: "send", method: "email|phone", target: "email@..|09xx" }  → gửi OTP
 *   { action: "verify", target: "...", otp: "123456" }                   → xác thực OTP
 *   { action: "reset", target: "...", otp: "123456", new_password: "..." } → đổi mật khẩu
 */

require_once __DIR__ . '/../../init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

$data = getJsonInput();
$action = $data['action'] ?? '';
$db = Database::getInstance()->getConnection();

try {
    // Tự tạo bảng OTP nếu chưa có (tránh lỗi runtime khi chưa migrate)
    $db->exec("CREATE TABLE IF NOT EXISTS otp_codes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT DEFAULT NULL,
        target VARCHAR(100) NOT NULL,
        otp_code VARCHAR(6) NOT NULL,
        purpose ENUM('verify_email','reset_password') NOT NULL,
        expires_at DATETIME NOT NULL,
        is_used TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(target, purpose)
    ) ENGINE=InnoDB");

if ($action === 'send') {
    $method = $data['method'] ?? '';
    $target = trim($data['target'] ?? '');

    if (!$target) {
        errorResponse('Vui lòng nhập email hoặc số điện thoại');
    }

    // Tìm user
    if ($method === 'email') {
        if (!filter_var($target, FILTER_VALIDATE_EMAIL)) {
            errorResponse('Email không hợp lệ');
        }
        $stmt = $db->prepare("SELECT id, email FROM users WHERE email = ? AND status = 'active'");
        $stmt->execute([$target]);
    } else {
        if (!preg_match('/^0[0-9]{9}$/', $target)) {
            errorResponse('Số điện thoại không hợp lệ');
        }
        $stmt = $db->prepare("SELECT id, email, phone FROM users WHERE phone = ? AND status = 'active'");
        $stmt->execute([$target]);
    }

    $user = $stmt->fetch();
    if (!$user) {
        errorResponse('Không tìm thấy tài khoản với thông tin này');
    }

    // Rate limit: dùng thời gian DB để tránh lệch timezone
    $stmt = $db->prepare("\n        SELECT GREATEST(0, 60 - TIMESTAMPDIFF(SECOND, created_at, NOW())) AS retry_after\n        FROM otp_codes\n        WHERE target = ? AND purpose = 'reset_password'\n        ORDER BY id DESC\n        LIMIT 1\n    ");
    $stmt->execute([$target]);
    $last = $stmt->fetch();
    $retryAfter = (int)($last['retry_after'] ?? 0);
    if ($retryAfter > 0) {
        jsonResponse([
            'success' => false,
            'message' => 'Vui lòng đợi ' . $retryAfter . ' giây trước khi gửi lại',
            'data' => ['retry_after' => $retryAfter]
        ], 429);
    }

    $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    // Dùng thời gian DB để tránh OTP hết hạn sai do lệch timezone.
    $stmt = $db->prepare("INSERT INTO otp_codes (user_id, target, otp_code, purpose, expires_at) VALUES (?, ?, ?, 'reset_password', DATE_ADD(NOW(), INTERVAL 5 MINUTE))");
    $stmt->execute([$user['id'], $target, $otp]);

    // Send email if method = email
    if ($method === 'email') {
        $to = $target;
        $subject = 'Đặt lại mật khẩu - TGDĐ';
        $message = "
        <html>
        <body style='font-family:Arial,sans-serif;max-width:500px;margin:0 auto;'>
            <div style='background:#ffd400;padding:20px;text-align:center;'>
                <h2 style='margin:0;'>Thế Giới Di Động</h2>
            </div>
            <div style='padding:30px;background:#fff;border:1px solid #eee;'>
                <p>Xin chào,</p>
                <p>Bạn yêu cầu đặt lại mật khẩu. Mã OTP của bạn là:</p>
                <div style='text-align:center;margin:20px 0;'>
                    <span style='font-size:32px;font-weight:bold;letter-spacing:8px;background:#f5f5f5;padding:15px 30px;border-radius:8px;'>$otp</span>
                </div>
                <p style='color:#666;font-size:13px;'>Mã có hiệu lực trong 5 phút. Nếu bạn không yêu cầu, hãy bỏ qua email này.</p>
            </div>
        </body>
        </html>";

        $mailResult = sendSystemEmail($to, $subject, $message);
        if (!$mailResult['success']) {
            if (!shouldExposeOtpDebug()) {
                errorResponse('Không gửi được email OTP. Hãy cấu hình SMTP_USERNAME và SMTP_PASSWORD trong backend/config/database.php');
            }
        }
    }

    $masked = $method === 'email' 
        ? preg_replace('/(.{2})(.*)(@.*)/', '$1***$3', $target)
        : substr($target, 0, 3) . '****' . substr($target, 7);

    $responseData = [
        'masked_target' => $masked,
    ];
    if (shouldExposeOtpDebug()) {
        $responseData['otp_debug'] = $otp;
    }
    successResponse($responseData, "Mã OTP đã được gửi đến $masked");

} elseif ($action === 'verify') {
    $target = trim($data['target'] ?? '');
    $otp = trim($data['otp'] ?? '');

    if (!$target || !$otp || strlen($otp) !== 6) {
        errorResponse('Thông tin không hợp lệ');
    }

    $stmt = $db->prepare("
        SELECT id FROM otp_codes 
        WHERE target = ? AND otp_code = ? AND purpose = 'reset_password' 
        AND is_used = 0 AND expires_at > NOW()
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->execute([$target, $otp]);

    if (!$stmt->fetch()) {
        errorResponse('Mã OTP không đúng hoặc đã hết hạn');
    }

    successResponse(null, 'Mã OTP hợp lệ');

} elseif ($action === 'reset') {
    $target = trim($data['target'] ?? '');
    $otp = trim($data['otp'] ?? '');
    $newPassword = $data['new_password'] ?? '';

    if (!$target || !$otp || !$newPassword) {
        errorResponse('Vui lòng nhập đầy đủ thông tin');
    }

    if (strlen($newPassword) < 8) {
        errorResponse('Mật khẩu phải có ít nhất 8 ký tự');
    }

    // Verify OTP lần nữa
    $stmt = $db->prepare("
        SELECT id FROM otp_codes 
        WHERE target = ? AND otp_code = ? AND purpose = 'reset_password' 
        AND is_used = 0 AND expires_at > NOW()
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->execute([$target, $otp]);
    $otpRow = $stmt->fetch();

    if (!$otpRow) {
        errorResponse('Mã OTP không đúng hoặc đã hết hạn');
    }

    // Tìm user by target (email hoặc phone)
    $stmt = $db->prepare("SELECT id FROM users WHERE (email = ? OR phone = ?) AND status = 'active'");
    $stmt->execute([$target, $target]);
    $user = $stmt->fetch();

    if (!$user) {
        errorResponse('Không tìm thấy tài khoản');
    }

    // Cập nhật mật khẩu
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $stmt->execute([$hash, $user['id']]);

    // Đánh dấu OTP đã dùng
    $stmt = $db->prepare("UPDATE otp_codes SET is_used = 1 WHERE id = ?");
    $stmt->execute([$otpRow['id']]);

    successResponse(null, 'Đổi mật khẩu thành công! Vui lòng đăng nhập lại.');

} else {
    errorResponse('Action không hợp lệ');
}

} catch (Throwable $e) {
    errorResponse('Lỗi xử lý quên mật khẩu: ' . $e->getMessage(), 500);
}
