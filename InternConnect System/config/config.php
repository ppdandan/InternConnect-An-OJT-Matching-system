<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'internconnect_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Session Configuration
function secureSessionStart() {
    $session_name = 'internconnect_sid';
    $secure = false; // Set to true if using HTTPS
    $httponly = true;
    
    ini_set('session.use_only_cookies', 1);
    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => $cookieParams["lifetime"],
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'],
        'secure' => $secure,
        'httponly' => $httponly,
        'samesite' => 'Lax'
    ]);
    
    session_name($session_name);
    session_start();
    session_regenerate_id(true);
}

// Database Connection
function getDBConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log("Database connection failed: ".$e->getMessage());
            die("Database connection error. Please try again later.");
        }
    }
    return $pdo;
}

// Security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");

// File upload validation
function validateUploadedFile($file) {
    $allowedTypes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip',
        'image/jpeg',
        'image/png'
    ];
    
    return in_array($file['type'], $allowedTypes);
}
?>