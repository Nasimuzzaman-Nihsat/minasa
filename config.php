<?php
// ============================================
// MINASA — CONFIG (XAMPP default settings)
// ============================================
date_default_timezone_set('Asia/Dhaka');
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'minasa_db');
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP e default password faka thake

// htdocs er vitore folder er nam. http://localhost/minasa hole '/minasa'
define('BASE_URL', '/minasa');

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. XAMPP e MySQL start koreso? database.sql import koreso? <br><small>' . htmlspecialchars($e->getMessage()) . '</small>');
}
