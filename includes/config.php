<?php
// Darajani Configuration
// This file contains sensitive settings. Keep it outside public_html in production.

// Database settings
define('DB_HOST', 'localhost');
define('DB_NAME', 'africadi_darajani');
define('DB_USER', 'africadi_darajani');        // Change for production
define('DB_PASS', 'LZzjVQQW5SyS8m6yeJxp');            // Change for production

// Site settings
define('SITE_NAME', 'Darajani');
define('SITE_URL', 'https://darajani.africadigitalclinic.com');  // Change for production
define('ADMIN_EMAIL', 'kijanamendeleo@gmail.com');

// AI API Keys (server-side only — never exposed to browser)
define('AI_API_KEY', '');          // Add your key when ready
define('AI_API_ENDPOINT', '');     // Add your endpoint when ready

// File upload settings
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// Session settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 1); // Set to 1 if using HTTPS

// Timezone
date_default_timezone_set('Africa/Dar_es_Salaam');

// Error reporting (disable display_errors in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
