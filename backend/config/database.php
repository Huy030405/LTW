<?php
/**
 * CẤU HÌNH DATABASE - HỆ THỐNG LOYALTY TGDĐ
 * Sử dụng XAMPP (MySQL)
 */

define('DB_HOST', 'localhost');
define('DB_PORT', '8080');
define('DB_NAME', 'loyalty_tgdd');
define('DB_USER', 'root');
define('DB_PASS', '');         // XAMPP mặc định không có password
define('DB_CHARSET', 'utf8mb4');

// Session config
define('SESSION_LIFETIME', 86400); // 24 giờ

// Loyalty config
define('POINTS_PER_DONG', 100000);  // 100.000đ = 1 điểm
define('POINT_VALUE', 1000);         // 1 điểm = 1.000đ

// CORS cho frontend
define('ALLOWED_ORIGIN', '*');

// Mail config
// - MAIL_DRIVER: auto | smtp | mail
// - For Gmail SMTP: use an App Password (not your normal Gmail password)
// - To send OTP to real Gmail, keep MAIL_DRIVER = 'smtp'
define('MAIL_DRIVER', 'smtp');
define('MAIL_FROM_ADDRESS', 'nhockakuk09@gmail.com');
define('MAIL_FROM_NAME', 'TGDD Loyalty');

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 465);
define('SMTP_SECURE', 'ssl'); // ssl | tls | none
define('SMTP_USERNAME', 'nhockakuk09@gmail.com');
define('SMTP_PASSWORD', 'igoy lqmz sutg gnam');
define('SMTP_TIMEOUT', 20);

// Disable OTP debug so users must receive code from real email.
define('MAIL_ENABLE_OTP_DEBUG', 0);
