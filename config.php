<?php
/**
 * FILE: config.php
 * DESKRIPSI: File konfigurasi aplikasi dan koneksi database
 * VERSI: 1.0.0
 * UPDATE: 2023-11-16
 */

// Muat file .env
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        if (!array_key_exists($name, $_ENV)) {
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
        }
    }
}

// Konfigurasi Database
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'cafe_radar');

// Konfigurasi Aplikasi
define('APP_NAME', getenv('APP_NAME') ?: 'CafeRadar');
define('APP_ENV', getenv('APP_ENV') ?: 'production');
define('APP_DEBUG', filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN) ?: false);

// Set error reporting berdasarkan environment
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Fungsi untuk koneksi database dengan PDO
function getDbConnection() {
    static $pdo;
    
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Koneksi database gagal: ' . $e->getMessage());
            if (APP_DEBUG) {
                die('Koneksi database gagal: ' . $e->getMessage());
            } else {
                die('Terjadi kesalahan. Silakan coba lagi nanti.');
            }
        }
    }
    
    return $pdo;
}

// Fungsi untuk mengeksekusi query dengan parameter aman
function dbQuery($sql, $params = []) {
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log('Query Error: ' . $e->getMessage() . '\nSQL: ' . $sql);
        if (APP_DEBUG) {
            throw $e;
        }
        return false;
    }
}

// Fungsi untuk memformat pesan error
function formatError($message) {
    return sprintf(
        '<div class="alert alert-danger">%s</div>',
        htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
    );
}