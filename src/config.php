<?php
/**
 * Application Configuration
 * AWS Cognito + LAMP Stack Login System
 */

// AWS Cognito Configuration
define('AWS_REGION', 'ap-south-1');
define('COGNITO_USER_POOL_ID', 'ap-south-1_OpFHqxQqw');
define('COGNITO_APP_CLIENT_ID', '3m4riha55mcr741456uc4padv7');

// Application Settings
define('APP_NAME', 'SecureAuth Portal');
define('APP_VERSION', '1.0.0');

// Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

// MySQL Configuration (local MariaDB on EC2)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'cognito_app');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Get PDO database connection
 */
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            // DB is optional - log and continue
            error_log("DB connection failed: " . $e->getMessage());
            return null;
        }
    }
    return $pdo;
}

/**
 * Log user activity to MySQL
 */
function logActivity($email, $action) {
    $db = getDB();
    if ($db) {
        try {
            $stmt = $db->prepare("INSERT INTO activity_log (user_email, action, ip_address) VALUES (?, ?, ?)");
            $stmt->execute([$email, $action, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
        } catch (Exception $e) {
            error_log("Activity log failed: " . $e->getMessage());
        }
    }
}

/**
 * Get recent activity for a user
 */
function getRecentActivity($email, $limit = 10) {
    $db = getDB();
    if ($db) {
        try {
            $stmt = $db->prepare("SELECT action, ip_address, created_at FROM activity_log WHERE user_email = ? ORDER BY created_at DESC LIMIT ?");
            $stmt->execute([$email, $limit]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Activity fetch failed: " . $e->getMessage());
            return [];
        }
    }
    return [];
}
