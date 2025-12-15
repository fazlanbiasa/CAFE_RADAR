<?php
/**
 * FILE: error_handler.php
 * DESKRIPSI: Penanganan error terpusat untuk aplikasi
 * VERSI: 1.0.0
 * UPDATE: 2023-11-16
 */

// Set error handler
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    // Log error ke file log
    $logMessage = sprintf(
        "[%s] Error %s: %s in %s on line %d\n",
        date('Y-m-d H:i:s'),
        $errno,
        $errstr,
        $errfile,
        $errline
    );
    
    error_log($logMessage, 3, __DIR__ . '/logs/error.log');
    
    // Tampilkan error hanya jika dalam mode debug
    if (defined('APP_DEBUG') && APP_DEBUG) {
        echo sprintf(
            '<div class="alert alert-danger">' .
            '<strong>Error %s:</strong> %s<br>' .
            '<small>File: %s (Line: %d)</small>' .
            '</div>',
            $errno,
            $errstr,
            $errfile,
            $errline
        );
    } else {
        // Di production, tampilkan pesan error yang ramah pengguna
        echo '<div class="alert alert-danger">' .
             'Terjadi kesalahan. Silakan coba lagi nanti atau hubungi administrator.' .
             '</div>';
    }
    
    // Jangan jalankan PHP internal error handler
    return true;
});

// Set exception handler
set_exception_handler(function($exception) {
    // Log exception
    error_log(
        '[' . date('Y-m-d H:i:s') . '] ' . 
        'Uncaught Exception: ' . $exception->getMessage() . "\n" .
        'Stack trace:\n' . $exception->getTraceAsString() . "\n\n",
        3,
        __DIR__ . '/logs/error.log'
    );
    
    // Tampilkan error hanya jika dalam mode debug
    if (defined('APP_DEBUG') && APP_DEBUG) {
        echo sprintf(
            '<div class="alert alert-danger">' .
            '<strong>Uncaught Exception:</strong> %s<br>' .
            '<small>File: %s (Line: %d)</small><br>' .
            '<pre>%s</pre>' .
            '</div>',
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString()
        );
    } else {
        // Di production, tampilkan pesan error yang ramah pengguna
        echo '<div class="alert alert-danger">' .
             'Terjadi kesalahan. Silakan coba lagi nanti atau hubungi administrator.' .
             '</div>';
    }
});

// Set shutdown function untuk menangani fatal error
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
        // Log error
        error_log(
            '[' . date('Y-m-d H:i:s') . '] ' .
            'Fatal Error: ' . $error['message'] . "\n" .
            'File: ' . $error['file'] . ' (Line: ' . $error['line'] . ')' . "\n\n",
            3,
            __DIR__ . '/logs/error.log'
        );
        
        // Tampilkan error hanya jika dalam mode debug
        if (defined('APP_DEBUG') && APP_DEBUG) {
            echo sprintf(
                '<div class="alert alert-danger">' .
                '<strong>Fatal Error:</strong> %s<br>' .
                '<small>File: %s (Line: %d)</small>' .
                '</div>',
                $error['message'],
                $error['file'],
                $error['line']
            );
        } else {
            // Di production, tampilkan halaman error
            http_response_code(500);
            include __DIR__ . '/views/errors/500.php';
        }
    }
});

// Buat direktori logs jika belum ada
if (!file_exists(__DIR__ . '/logs')) {
    mkdir(__DIR__ . '/logs', 0755, true);
}
