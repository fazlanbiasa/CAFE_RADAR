<?php
/**
 * FILE: autoload.php
 * DESKRIPSI: Autoloader untuk class-class PHP
 * VERSI: 1.0.0
 * UPDATE: 2023-11-16
 */

spl_autoload_register(function ($class) {
    // Ubah namespace ke path file
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/app/';
    
    // Cek apakah class menggunakan namespace prefix
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        // Jika tidak, lanjut ke autoloader berikutnya
        return;
    }
    
    // Dapatkan path relatif class
    $relative_class = substr($class, $len);
    
    // Ganti namespace separator dengan directory separator
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    // Jika file ada, muat
    if (file_exists($file)) {
        require $file;
    }
});

// Fungsi untuk memuat file helper
function load_helper($helper) {
    $helper_file = __DIR__ . '/helpers/' . $helper . '_helper.php';
    if (file_exists($helper_file)) {
        require_once $helper_file;
        return true;
    }
    return false;
}
