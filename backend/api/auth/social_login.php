<?php
/**
 * API: ĐĂNG NHẬP BẰNG MẠNG XÃ HỘI (Google / Facebook)
 * POST /backend/api/auth/social_login.php
 * Body: { provider: "google"|"facebook", token: "..." }
 * 
 * Flow:
 *  1. Frontend dùng Google/Facebook SDK lấy access_token/id_token
 *  2. Gửi token lên API này
 *  3. Backend verify token với provider → lấy email, name, oauth_id
 *  4. Tìm user theo oauth_id hoặc email → login hoặc tạo mới
 */

require_once __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../config/oauth_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    errorResponse('Method not allowed', 405);
}

$data = getJsonInput();
validateRequired($data, ['provider', 'token']);

$provider = strtolower(trim($data['provider']));
$token = trim($data['token']);

if (!in_array($provider, ['google', 'facebook'])) {
    errorResponse('Provider không hợp lệ. Chỉ hỗ trợ: google, facebook');
}

// ==========================================
// VERIFY TOKEN VỚI PROVIDER
// ==========================================

$socialUser = null; // { id, email, name, avatar }

if ($provider === 'google') {
    $socialUser = verifyGoogleToken($token);
} elseif ($provider === 'facebook') {
    $socialUser = verifyFacebookToken($token);
}

if (!$socialUser || empty($socialUser['id'])) {
    errorResponse('Xác thực với ' . ucfirst($provider) . ' thất bại. Token không hợp lệ.', 401);
}

// Email có thể null nếu user không cấp quyền (Facebook)

// ==========================================
// TÌM HOẶC TẠO USER
// ==========================================

$db = Database::getInstance()->getConnection();

// 1. Tìm theo oauth_provider + oauth_id
$stmt = $db->prepare("
    SELECT u.*, mt.tier_name, mt.points_multiplier, mt.icon, mt.color_code
    FROM users u 
    JOIN member_tiers mt ON u.tier_id = mt.id 
    WHERE u.oauth_provider = ? AND u.oauth_id = ? AND u.status = 'active'
");
$stmt->execute([$provider, $socialUser['id']]);
$user = $stmt->fetch();

// 2. Nếu chưa có → tìm theo email (link account)
if (!$user && !empty($socialUser['email'])) {
    $stmt = $db->prepare("
        SELECT u.*, mt.tier_name, mt.points_multiplier, mt.icon, mt.color_code
        FROM users u 
        JOIN member_tiers mt ON u.tier_id = mt.id 
        WHERE u.email = ? AND u.status = 'active'
    ");
    $stmt->execute([$socialUser['email']]);
    $user = $stmt->fetch();

    // Nếu tìm thấy → cập nhật oauth info để lần sau login nhanh
    if ($user) {
        $stmt = $db->prepare("UPDATE users SET oauth_provider = ?, oauth_id = ? WHERE id = ?");
        $stmt->execute([$provider, $socialUser['id'], $user['id']]);
    }
}

// 3. Nếu vẫn chưa có → tạo user mới
if (!$user) {
    $stmt = $db->prepare("
        INSERT INTO users (email, full_name, avatar, role, tier_id, available_points, oauth_provider, oauth_id)
        VALUES (?, ?, ?, 'customer', 1, 0, ?, ?)
    ");
    $stmt->execute([
        $socialUser['email'],
        $socialUser['name'] ?: 'User',
        $socialUser['avatar'] ?: null,
        $provider,
        $socialUser['id']
    ]);

    $newUserId = $db->lastInsertId();

    // Tạo thông báo chào mừng
    try {
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, type, title, message)
            VALUES (?, 'system', 'Chào mừng!', 'Chào mừng bạn đến với chương trình Loyalty TGDĐ!')
        ");
        $stmt->execute([$newUserId]);
    } catch (Exception $e) {}

    // Fetch lại user vừa tạo
    $stmt = $db->prepare("
        SELECT u.*, mt.tier_name, mt.points_multiplier, mt.icon, mt.color_code
        FROM users u 
        JOIN member_tiers mt ON u.tier_id = mt.id 
        WHERE u.id = ?
    ");
    $stmt->execute([$newUserId]);
    $user = $stmt->fetch();
}

// ==========================================
// TẠO SESSION
// ==========================================

session_start();
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_role'] = $user['role'];
$_SESSION['user_name'] = $user['full_name'];

unset($user['password_hash']);

successResponse([
    'user' => $user
], 'Đăng nhập thành công');


// ==========================================
// HÀM VERIFY TOKEN
// ==========================================

/**
 * Verify Google Token (hỗ trợ cả id_token và access_token)
 */
function verifyGoogleToken($token) {
    // Thử id_token trước
    $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($token);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && !empty($response)) {
        $payload = json_decode($response, true);
        if (isset($payload['aud']) && $payload['aud'] === GOOGLE_CLIENT_ID) {
            return [
                'id'     => $payload['sub'] ?? null,
                'email'  => $payload['email'] ?? null,
                'name'   => $payload['name'] ?? null,
                'avatar' => $payload['picture'] ?? null,
            ];
        }
    }

    // Nếu không phải id_token → thử access_token (Google OAuth2 userinfo)
    $url = 'https://www.googleapis.com/oauth2/v3/userinfo';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token],
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || empty($response)) {
        return null;
    }

    $payload = json_decode($response, true);
    return [
        'id'     => $payload['sub'] ?? null,
        'email'  => $payload['email'] ?? null,
        'name'   => $payload['name'] ?? null,
        'avatar' => $payload['picture'] ?? null,
    ];
}

/**
 * Verify Facebook Access Token
 * Gọi Graph API /me để lấy thông tin user
 */
function verifyFacebookToken($accessToken) {
    // Verify token is valid
    $debugUrl = 'https://graph.facebook.com/debug_token?input_token=' . urlencode($accessToken) 
              . '&access_token=' . urlencode(FACEBOOK_APP_ID . '|' . FACEBOOK_APP_SECRET);
    
    $ch = curl_init($debugUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $debugResponse = curl_exec($ch);
    curl_close($ch);
    
    $debugData = json_decode($debugResponse, true);
    if (empty($debugData['data']['is_valid'])) {
        return null;
    }

    // Get user info
    $url = 'https://graph.facebook.com/me?fields=id,name,email,picture.type(large)&access_token=' . urlencode($accessToken);
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || empty($response)) {
        return null;
    }

    $payload = json_decode($response, true);

    return [
        'id'     => $payload['id'] ?? null,
        'email'  => $payload['email'] ?? null,
        'name'   => $payload['name'] ?? null,
        'avatar' => $payload['picture']['data']['url'] ?? null,
    ];
}
