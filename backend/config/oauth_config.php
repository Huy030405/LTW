<?php
/**
 * CẤU HÌNH OAUTH - Google & Facebook
 * 
 * Hướng dẫn lấy credentials:
 * 
 * GOOGLE:
 * 1. Vào https://console.cloud.google.com/apis/credentials
 * 2. Tạo project mới → Create Credentials → OAuth 2.0 Client ID
 * 3. Application type: Web application
 * 4. Authorized JavaScript origins: http://localhost
 * 5. Copy Client ID vào đây
 * 
 * FACEBOOK:
 * 1. Vào https://developers.facebook.com/apps/
 * 2. Tạo App → Settings → Basic → copy App ID
 * 3. Products → Facebook Login → Settings
 * 4. Valid OAuth Redirect URIs: http://localhost
 * 5. Copy App ID vào đây
 */

define('GOOGLE_CLIENT_ID', '387138402103-je6cb57goakioq5c1eiuou9k889il9g6.apps.googleusercontent.com');
define('FACEBOOK_APP_ID', '940135635607504');
define('FACEBOOK_APP_SECRET', '435d9d9ffd30e4eb3a18cc11386ee0b1');
