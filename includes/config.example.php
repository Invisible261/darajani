<?php
// Darajani Configuration — EXAMPLE FILE
// Copy this to config.php and fill in your real values

define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');

define('SITE_NAME', 'Darajani');
define('SITE_URL', 'https://yourdomain.com');
define('ADMIN_EMAIL', 'admin@yourdomain.com');

define('AI_API_KEY', '');
define('AI_API_ENDPOINT', '');

define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0);

date_default_timezone_set('Africa/Dar_es_Salaam');
error_reporting(E_ALL);
ini_set('display_errors', 1);
