<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

define('DB_HOST', 'localhost');
define('DB_NAME', 'talk_scheduler');
define('DB_USER', 'root');
define('DB_PASS', '');

// Change these before deployment.
define('APP_NAME', 'Talk Theme Scheduler');

// Secret URL key. Use a long random value.
define('ADMIN_SECRET', 'CHANGE-THIS-TO-A-LONG-RANDOM-SECRET');

// Generate a password hash using PHP password_hash().
define('ADMIN_PASSWORD_HASH', 'PASTE-YOUR-PASSWORD-HASH-HERE');

define('COOLDOWN_MONTHS', 6);

define('BASE_URL', '');

session_name('talk_scheduler_session');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax'
    ]);

    session_start();
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST .
        ';dbname=' . DB_NAME .
        ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Database connection failed.');
}
