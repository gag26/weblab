<?php
// App settings. Change DB_USER / DB_PASS if your XAMPP MySQL login is different.
date_default_timezone_set('Asia/Kolkata');

// XAMPP uses localhost. Docker can override these with environment variables.
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_NAME', getenv('DB_NAME') ?: 'canteen_db');

define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_DIR', BASE_PATH . '/uploads/');
define('MAX_IMAGE_SIZE', 2 * 1024 * 1024); // 2 MB

// Start the session once, from any page that includes this file.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
