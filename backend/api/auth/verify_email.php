<?php
/**
 * API: GỬI & XÁC THỰC OTP EMAIL
 * POST /backend/api/auth/verify_email.php   { action: "send", email?: "abc@gmail.com" }  → gửi OTP về email hiện tại hoặc email nhập từ form
 * POST /backend/api/auth/verify_email.php   { action: "verify", otp: "123456", email?: "abc@gmail.com" } → xác thực
 */

require_once __DIR__ . '/../../init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

$auth = requireAuth();
$userId = $auth['user_id'];
$data = getJsonInput();
$db = Database::getInstance()->getConnection();

$action = $data['action'] ?? '';

try {
    // Tự tạo bảng OTP nếu chưa có (tránh lỗi khi chưa chạy migrate)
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

    // Tự thêm cột email_verified nếu thiếu
    $checkCol = $db->query("SHOW COLUMNS FROM users LIKE 'email_verified'");
    if (!$checkCol || !$checkCol->fetch()) {
        $db->exec("ALTER TABLE users ADD COLUMN email_verified TINYINT(1) DEFAULT 0 AFTER email");
    }

// Lấy email hiện tại của user
$stmt = $db->prepare("SELECT email, email_verified FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    errorResponse('Không tìm thấy thông tin người dùng');
}

if ($action === 'send') {
    $requestEmail = strtolower(trim((string)($data['email'] ?? '')));
    $currentEmail = (string)($user['email'] ?? '');
    $targetEmail = $requestEmail !== '' ? $requestEmail : $currentEmail;

    if ($targetEmail === '') {
        errorResponse('Vui lòng nhập email để xác thực');
    }
    if (!filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
        errorResponse('Email không hợp lệ');
    }

    // Nếu gửi OTP cho email khác email hiện tại, chỉ kiểm tra trùng và chờ xác thực thành công mới cập nhật.
    if (strcasecmp($targetEmail, $currentEmail) !== 0) {
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
        $stmt->execute([$targetEmail, $userId]);
        if ($stmt->fetch()) {
            errorResponse('Email này đã được sử dụng bởi tài khoản khác');
        }
    } elseif ((int)$user['email_verified'] === 1) {
        errorResponse('Email đã được xác thực');
    }

    // Rate limit: 1 OTP / 60 giây (dùng thời gian DB để tránh lệch timezone PHP/MySQL)
    $stmt = $db->prepare("\n        SELECT GREATEST(0, 60 - TIMESTAMPDIFF(SECOND, created_at, NOW())) AS retry_after\n        FROM otp_codes\n        WHERE target = ? AND purpose = 'verify_email'\n        ORDER BY id DESC\n        LIMIT 1\n    ");
    $stmt->execute([$targetEmail]);
    $last = $stmt->fetch();
    $retryAfter = (int)($last['retry_after'] ?? 0);
    if ($retryAfter > 0) {
        jsonResponse([
            'success' => false,
            'message' => 'Vui lòng đợi ' . $retryAfter . ' giây trước khi gửi lại',
            'data' => ['retry_after' => $retryAfter]
        ], 429);
    }

    // Tạo OTP 6 chữ số
    $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    // Dùng thời gian DB để tránh lệch timezone khiến OTP vừa gửi đã hết hạn.
    $stmt = $db->prepare("INSERT INTO otp_codes (user_id, target, otp_code, purpose, expires_at) VALUES (?, ?, ?, 'verify_email', DATE_ADD(NOW(), INTERVAL 5 MINUTE))");
    $stmt->execute([$userId, $targetEmail, $otp]);

    // Send OTP email (SMTP preferred if configured)
    $to = $targetEmail;
    $subject = 'Mã xác thực email - TGDĐ';
    $message = "
    <html>
    <body style='font-family:Arial,sans-serif;max-width:500px;margin:0 auto;'>
        <div style='background:#ffd400;padding:20px;text-align:center;'>
            <h2 style='margin:0;'>Thế Giới Di Động</h2>
        </div>
        <div style='padding:30px;background:#fff;border:1px solid #eee;'>
            <p>Xin chào,</p>
            <p>Mã xác thực email của bạn là:</p>
            <div style='text-align:center;margin:20px 0;'>
                <span style='font-size:32px;font-weight:bold;letter-spacing:8px;background:#f5f5f5;padding:15px 30px;border-radius:8px;'>$otp</span>
            </div>
            <p style='color:#666;font-size:13px;'>Mã có hiệu lực trong 5 phút. Không chia sẻ mã này với bất kỳ ai.</p>
        </div>
    </body>
    </html>";

    $mailResult = sendSystemEmail($to, $subject, $message);
    if (!$mailResult['success']) {
        if (shouldExposeOtpDebug()) {
            successResponse([
                'message' => 'Không gửi được email thật. Đang dùng OTP debug để test.',
                'otp_debug' => $otp,
                'mail_warning' => $mailResult['error'] ?? 'unknown'
            ], 'Đã tạo mã xác thực (chế độ debug)');
        }

        errorResponse('Không gửi được email xác thực. Hãy cấu hình SMTP_USERNAME và SMTP_PASSWORD trong backend/config/database.php');
    }

    // Ghi nhớ email mục tiêu trong session để bước verify không cần truyền lại email.
    $_SESSION['verify_email_target'] = $targetEmail;

    $resp = [
        'message' => 'Mã OTP đã được gửi đến ' . $targetEmail,
        'target_email' => $targetEmail,
        'sent_via' => $mailResult['transport'] ?? 'unknown',
    ];
    if (shouldExposeOtpDebug()) {
        $resp['otp_debug'] = $otp;
    }
    successResponse($resp, 'Đã gửi mã xác thực');

} elseif ($action === 'verify') {
    $otp = trim((string)($data['otp'] ?? ''));
    if ($otp === '' || strlen($otp) !== 6) {
        errorResponse('Mã OTP không hợp lệ');
    }

    $currentEmail = (string)($user['email'] ?? '');
    $requestEmail = strtolower(trim((string)($data['email'] ?? '')));
    $sessionTarget = strtolower(trim((string)($_SESSION['verify_email_target'] ?? '')));

    $activeEmail = $requestEmail !== ''
        ? $requestEmail
        : ($sessionTarget !== '' ? $sessionTarget : $currentEmail);

    if ($activeEmail === '') {
        errorResponse('Bạn chưa cập nhật email');
    }

    $stmt = $db->prepare("
        SELECT id FROM otp_codes 
        WHERE target = ? AND otp_code = ? AND purpose = 'verify_email' 
        AND is_used = 0 AND expires_at > NOW()
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->execute([$activeEmail, $otp]);
    $valid = $stmt->fetch();

    if (!$valid) {
        errorResponse('Mã OTP không đúng hoặc đã hết hạn');
    }

    // Đánh dấu OTP đã dùng
    $stmt = $db->prepare("UPDATE otp_codes SET is_used = 1 WHERE id = ?");
    $stmt->execute([$valid['id']]);

    // Nếu xác thực email mới, kiểm tra trùng trước khi cập nhật.
    if (strcasecmp($activeEmail, $currentEmail) !== 0) {
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
        $stmt->execute([$activeEmail, $userId]);
        if ($stmt->fetch()) {
            errorResponse('Email này đã được sử dụng bởi tài khoản khác');
        }
    }

    // Chỉ cập nhật email vào tài khoản sau khi OTP hợp lệ.
    $stmt = $db->prepare("UPDATE users SET email = ?, email_verified = 1 WHERE id = ?");
    $stmt->execute([$activeEmail, $userId]);

    if ($sessionTarget !== '' && strcasecmp($sessionTarget, $activeEmail) === 0) {
        unset($_SESSION['verify_email_target']);
    }

    successResponse([
        'verified_email' => $activeEmail
    ], 'Xác thực email thành công!');

} else {
    errorResponse('Action không hợp lệ. Sử dụng "send" hoặc "verify"');
}

} catch (Throwable $e) {
    errorResponse('Lỗi xử lý xác thực email: ' . $e->getMessage(), 500);
}
