<?php
/**
 * ============================================
 * TAMPILAN AWAL - CAFE RADAR
 * Halaman utama untuk menampilkan daftar kafe
 * 
 * @version 3.0.0
 * @last_updated 2023-11-16
 * ============================================
 */

// [INISIALISASI] ============================================
session_start();

// Fallback: jika diarahkan dari logout dengan query dan pesan session kosong,
// set pesan default agar toast tetap muncul
if (empty($_SESSION['success_message']) && isset($_GET['notice']) && $_GET['notice'] === 'logout') {
    $_SESSION['success_title'] = 'Logout Berhasil';
    $_SESSION['success_message'] = 'Anda telah berhasil logout.';
}

// [KONEKSI DATABASE & KONFIGURASI] ==========================
require_once 'config.php';
require_once 'error_handler.php';

// [FUNGSI] =================================================
/**
 * Mengambil gambar pertama dari folder kafe
 * @param string $folderName Nama folder kafe
 * @return string Path gambar
 */
function getCafeImage($folderName) {
    $basePath = rtrim($folderName, '/') . '/1.';
    $extensions = ['jpg', 'jpeg', 'png'];
    
    foreach ($extensions as $ext) {
        $path = $basePath . $ext;
        if (file_exists(__DIR__ . '/' . $path)) {
            return htmlspecialchars($path, ENT_QUOTES, 'UTF-8');
        }
    }
    return 'img/cafe1.jpg'; // fallback
}

/**
 * Mengambil semua foto dari folder kafe
 * @param string $folderName Nama folder kafe
 * @return array Daftar path foto
 */
function getCafePhotos($folderName) {
    $photos = [];
    $baseDir = rtrim($folderName, '/');
    
    for ($i = 1; $i <= 3; $i++) {
        $basePath = $baseDir . '/' . $i . '.';
        $extensions = ['jpg', 'jpeg', 'png'];
        
        foreach ($extensions as $ext) {
            $path = $basePath . $ext;
            if (file_exists(__DIR__ . '/' . $path)) {
                $photos[] = htmlspecialchars($path, ENT_QUOTES, 'UTF-8');
                break;
            }
        }
    }
    
    return $photos;
}

/**
 * Menghasilkan bintang rating
 * @param float $rating Nilai rating
 * @return string HTML bintang rating
 */
function generateStarRating($rating) {
    $fullStars = floor($rating);
    $halfStar = ($rating - $fullStars) >= 0.5 ? 1 : 0;
    $emptyStars = 5 - $fullStars - $halfStar;
    
    $output = '';
    $output .= str_repeat('<i class="fas fa-star"></i>', $fullStars);
    $output .= $halfStar ? '<i class="fas fa-star-half-alt"></i>' : '';
    $output .= str_repeat('<i class="far fa-star"></i>', $emptyStars);
    
    return $output;
}

// [PROSES DATA] ============================================
$cafes = [];
try {
    $pdo = getDbConnection();
    $candidates = ['cafes','cafe','tb_cafe','tbl_cafe','data_cafe','kafe'];
    $table = null;
    foreach ($candidates as $t) {
        $stmt = $pdo->query("SHOW TABLES LIKE '".$t."'");
        if ($stmt && $stmt->rowCount() > 0) { $table = $t; break; }
    }
    if ($table) {
        $cols = [];
        $rs = $pdo->query("DESCRIBE `".$table."`");
        while ($r = $rs->fetch(PDO::FETCH_ASSOC)) { $cols[] = $r['Field']; }
        $pick = function(array $cands) use ($cols) { foreach ($cands as $c) { if (in_array($c, $cols, true)) return $c; } return null; };
        $idCol   = $pick(['id','id_cafe','cafe_id','kode','kode_cafe']);
        $nameCol = $pick(['nama','nama_cafe','name','judul','title']);
        $locCol  = $pick(['lokasi','alamat','address']);
        $slugCol = $pick(['slug','nama_slug','permalink','link']);
        $minCol  = $pick(['harga_min','min_price','hargaMin','price_min']);
        $maxCol  = $pick(['harga_max','max_price','hargaMax','price_max']);
        $sel = array_filter([$idCol,$nameCol,$locCol,$slugCol,$minCol,$maxCol]);
        if (!empty($sel)) {
            $parts = array_map(function($c){ return "`".$c."`"; }, $sel);
            $sql = "SELECT ".implode(',', $parts)." FROM `".$table."` ORDER BY ".($idCol? ("`".$idCol."` DESC") : '1')." LIMIT 200";
            $stmt = $pdo->query($sql);
            // detect photos table
            $photoTable = null; $photoCols = [];
            foreach (['cafe_photos','photos','cafe_fotos','tb_cafe_photos','tbl_cafe_photos'] as $pt) {
                $st = $pdo->query("SHOW TABLES LIKE '".$pt."'");
                if ($st && $st->rowCount() > 0) { $photoTable = $pt; break; }
            }
            if ($photoTable) {
                $rs2 = $pdo->query("DESCRIBE `".$photoTable."`");
                while ($r2 = $rs2->fetch(PDO::FETCH_ASSOC)) { $photoCols[] = $r2['Field']; }
            }
            $pCafeId = $photoTable ? (in_array('cafe_id',$photoCols,true)?'cafe_id':(in_array('id_cafe',$photoCols,true)?'id_cafe':null)) : null;
            $pUrl    = $photoTable ? (in_array('url',$photoCols,true)?'url':(in_array('path',$photoCols,true)?'path':(in_array('gambar',$photoCols,true)?'gambar':(in_array('image',$photoCols,true)?'image':null)))) : null;
            $pCover  = $photoTable ? (in_array('is_cover',$photoCols,true)?'is_cover':(in_array('cover',$photoCols,true)?'cover':(in_array('isCover',$photoCols,true)?'isCover':null))) : null;
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $id    = $idCol ? $row[$idCol] : null;
                $nama  = $nameCol ? (string)$row[$nameCol] : '';
                $lok   = $locCol ? (string)$row[$locCol] : '';
                $slug  = $slugCol ? (string)$row[$slugCol] : '';
                $gambar = 'img/cafe1.jpg';
                if ($photoTable && $pCafeId && $pUrl) {
                    if ($pCover) {
                        $q = dbQuery("SELECT `".$pUrl."` AS u FROM `".$photoTable."` WHERE `".$pCafeId."`=? AND `".$pCover."`=1 ORDER BY id DESC LIMIT 1", [$id]);
                        $ph = $q ? $q->fetch(PDO::FETCH_ASSOC) : false;
                        if ($ph && !empty($ph['u'])) { $gambar = $ph['u']; }
                    }
                    if ($gambar === 'img/cafe1.jpg') {
                        $q2 = dbQuery("SELECT `".$pUrl."` AS u FROM `".$photoTable."` WHERE `".$pCafeId."`=? ORDER BY id ASC LIMIT 1", [$id]);
                        $ph2 = $q2 ? $q2->fetch(PDO::FETCH_ASSOC) : false;
                        if ($ph2 && !empty($ph2['u'])) { $gambar = $ph2['u']; }
                    }
                } elseif ($slug !== '') {
                    $try = 'uploads/cafes/'.$slug; // fallback folder by slug
                    if (is_dir(__DIR__.'/'.$try)) { $gambar = $try; }
                }
                $cafes[] = [
                    'id' => $id ?? md5($nama),
                    'nama' => $nama,
                    'lokasi' => $lok,
                    'gambar' => $gambar,
                    'rating' => 4.5,
                    'harga_min' => $minCol && isset($row[$minCol]) ? (int)$row[$minCol] : null,
                    'harga_max' => $maxCol && isset($row[$maxCol]) ? (int)$row[$maxCol] : null
                ];
            }
        }
    }
} catch (Exception $e) {}
if (empty($cafes)) $cafeData = [
    'Alunan Kopi' => [
        'lokasi' => 'Jakarta', 
        'deskripsi' => 'Kafe dengan suasana alunan musik yang mentenangkan', 
        'rating' => 4.5,
        'harga' => 'Rp25.000 - Rp75.000',
        'jam_buka' => '08:00 - 22:00',
        'fasilitas' => 'WiFi, AC, Tempat Nyaman',
        'kategori' => 'Kafe, Tempat Nongkrong',
        'kontak' => '08123456789',
        'kapasitas' => 50,
        'menu_unggulan' => 'Kopi Tubruk, Latte, Croissant',
        'waktu_operasional' => 'Setiap hari',
        'status' => 'Buka Sekarang',
        'latitude' => -6.2088,
        'longitude' => 106.8456,
        'instagram' => '@alunankopi',
        'website' => 'www.alunankopi.com',
        'hari_operasional' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']
    ],
    'Breeze & Beans' => [
        'lokasi' => 'Bandung', 
        'deskripsi' => 'Kafe modern dengan angin sejuk dan kopi berkualitas', 
        'rating' => 4.7,
        'harga' => 'Rp30.000 - Rp85.000',
        'jam_buka' => '09:00 - 23:00',
        'fasilitas' => 'WiFi, AC, Ruang Merokok, Live Music',
        'kategori' => 'Kafe, Tempat Kerja',
        'kontak' => '08234567890',
        'kapasitas' => 75,
        'menu_unggulan' => 'V60, Cold Brew, Sandwich',
        'waktu_operasional' => 'Setiap hari',
        'status' => 'Buka Sekarang',
        'latitude' => -6.9175,
        'longitude' => 107.6191,
        'instagram' => '@breezeandbeans',
        'website' => 'www.breezeandbeans.com',
        'hari_operasional' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']
    ],
    'Cafe Vista' => [
        'lokasi' => 'Surabaya', 
        'deskripsi' => 'Kafe dengan pemandangan indah dan kopi pilihan', 
        'rating' => 4.6,
        'harga' => 'Rp20.000 - Rp65.000',
        'jam_buka' => '07:00 - 21:00',
        'fasilitas' => 'WiFi, AC, Area Outdoor',
        'kategori' => 'Kafe, Tempat Santai',
        'kontak' => '08345678901',
        'kapasitas' => 60,
        'menu_unggulan' => 'Espresso, Cappuccino, Brownies',
        'waktu_operasional' => 'Setiap hari',
        'status' => 'Buka Sekarang',
        'latitude' => -7.2575,
        'longitude' => 112.7521,
        'instagram' => '@cafevista',
        'website' => 'www.cafevista.com',
        'hari_operasional' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']
    ],
    'Kopi Laut Biru' => [
        'lokasi' => 'Bali', 
        'deskripsi' => 'Kafe tepi pantai dengan kopi khas nusantara', 
        'rating' => 4.8,
        'harga' => 'Rp35.000 - Rp90.000',
        'jam_buka' => '08:00 - 23:00',
        'fasilitas' => 'WiFi, Area Outdoor, View Pantai, Parkir Luas',
        'kategori' => 'Kafe, Tempat Wisata',
        'kontak' => '08456789012',
        'kapasitas' => 100,
        'menu_unggulan' => 'Kopi Luwak, Es Kopi Kelapa, Seafood',
        'waktu_operasional' => 'Setiap hari',
        'status' => 'Buka Sekarang',
        'latitude' => -8.4095,
        'longitude' => 115.1889,
        'instagram' => '@kopilautbiru',
        'website' => 'www.kopilautbiru.com',
        'hari_operasional' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']
    ],
    'Kopi Pelabuhan' => [
        'lokasi' => 'Makassar', 
        'deskripsi' => 'Kafe dengan nuansa pelabuhan dan kopi tradisional', 
        'rating' => 4.4,
        'harga' => 'Rp15.000 - Rp50.000',
        'jam_buka' => '07:30 - 22:30',
        'fasilitas' => 'WiFi, AC, Area Merokok',
        'kategori' => 'Kafe, Tempat Nongkrong',
        'kontak' => '08567890123',
        'kapasitas' => 45,
        'menu_unggulan' => 'Kopi Toraja, Pisang Ijo, Pisang Epe',
        'waktu_operasional' => 'Setiap hari',
        'status' => 'Buka Sekarang',
        'latitude' => -5.1477,
        'longitude' => 119.4327,
        'instagram' => '@kopipelabuhan',
        'website' => 'www.kopipelabuhan.com',
        'hari_operasional' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']
    ],
    'Kopi-Teman-Lama' => [
        'lokasi' => 'Yogyakarta', 
        'deskripsi' => 'Kafe nostalgia dengan kopi teman lama', 
        'rating' => 4.5,
        'harga' => 'Rp18.000 - Rp55.000',
        'jam_buka' => '08:00 - 21:00',
        'fasilitas' => 'WiFi, AC, Perpustakaan',
        'kategori' => 'Kafe, Tempat Baca',
        'kontak' => '08678901234',
        'kapasitas' => 40,
        'menu_unggulan' => 'Kopi Joss, Gudeg, Bakpia',
        'waktu_operasional' => 'Setiap hari',
        'status' => 'Buka Sekarang',
        'latitude' => -7.7956,
        'longitude' => 110.3695,
        'instagram' => '@kopitemanlama',
        'website' => 'www.kopitemanlama.com',
        'hari_operasional' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']
    ],
    'Senja Coffee House' => [
        'lokasi' => 'Jakarta', 
        'deskripsi' => 'Kafe senja dengan suasana romantis', 
        'rating' => 4.6,
        'harga' => 'Rp30.000 - Rp80.000',
        'jam_buka' => '10:00 - 23:00',
        'fasilitas' => 'WiFi, AC, Live Music, Area Outdoor',
        'kategori' => 'Kafe, Tempat Nongkrong',
        'kontak' => '08789012345',
        'kapasitas' => 80,
        'menu_unggulan' => 'Affogato, Red Velvet, Pasta',
        'waktu_operasional' => 'Setiap hari',
        'status' => 'Buka Sekarang',
        'latitude' => -6.2275,
        'longitude' => 106.8076,
        'instagram' => '@senjacoffeehouse',
        'website' => 'www.senjacoffee.com',
        'hari_operasional' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']
    ],
    'Warung Kopi Nusantara' => [
        'lokasi' => 'Jakarta', 
        'deskripsi' => 'Warung kopi tradisional dengan cita rasa nusantara', 
        'rating' => 4.3,
        'harga' => 'Rp10.000 - Rp40.000',
        'jam_buka' => '06:00 - 20:00',
        'fasilitas' => 'Area Merokok, Tempat Parkir',
        'kategori' => 'Warung Kopi, Tempat Makan',
        'kontak' => '08890123456',
        'kapasitas' => 30,
        'menu_unggulan' => 'Kopi Tubruk, Nasi Goreng, Mie Goreng',
        'waktu_operasional' => 'Setiap hari',
        'status' => 'Buka Sekarang',
        'latitude' => -6.2000,
        'longitude' => 106.8167,
        'instagram' => '@warungkopinus',
        'website' => 'www.warungkopinus.com',
        'hari_operasional' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']
    ]
];

// Generate cafe data from array
if (empty($cafes)) foreach ($cafeData as $name => $data) {
    $folderName = str_replace(' ', '-', $name);
    // coba estimasi min/max dari string harga fallback
    $hargaStr = (string)($data['harga'] ?? '');
    $m = [];
    $minParsed = null; $maxParsed = null;
    if (preg_match_all('/\d+[\.]?\d*/', str_replace([',','Rp',' '],'', $hargaStr), $m)) {
        if (isset($m[0][0])) $minParsed = (int)$m[0][0];
        if (isset($m[0][1])) $maxParsed = (int)$m[0][1];
    }
    $cafes[] = [
        'id' => md5($name),
        'name' => $name,
        'nama' => $name,
        'location' => $data['lokasi'],
        'lokasi' => $data['lokasi'],
        'description' => $data['deskripsi'],
        'deskripsi' => $data['deskripsi'],
        'rating' => $data['rating'],
        'image' => getCafeImage($folderName),
        'gambar' => getCafeImage($folderName),
        'photos' => getCafePhotos($folderName),
        'price_range' => $data['harga'],
        'harga' => $data['harga'],
        'harga_min' => $minParsed,
        'harga_max' => $maxParsed,
        'opening_hours' => $data['jam_buka'],
        'jam_buka' => $data['jam_buka'],
        'tags' => $data['kategori'],
        'kategori' => $data['kategori'],
        'fasilitas' => $data['fasilitas'],
        'kontak' => $data['kontak'],
        'kapasitas' => $data['kapasitas'],
        'menu_unggulan' => $data['menu_unggulan'],
        'waktu_operasional' => $data['waktu_operasional'],
        'status' => $data['status'],
        'latitude' => $data['latitude'],
        'longitude' => $data['longitude'],
        'instagram' => $data['instagram'],
        'website' => $data['website'],
        'hari_operasional' => $data['hari_operasional']
    ];
}

// [PENGATURAN TAMBAHAN] ====================================
$pageTitle = 'Cafe Radar - Temukan Kafe Terbaik di Sekitarmu';
$pageDescription = 'Temukan kafe terbaik dengan suasana yang nyaman dan kopi berkualitas di berbagai kota di Indonesia.';

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Set header untuk mencegah cache
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Inisialisasi variabel pesan
$loginError = '';
$registerError = '';
$registerSuccess = false;
$registerSuccessName = '';

// [Autentikasi] Proses Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: tampilan-awal.php");
    exit;
}

// [Autentikasi] Proses Registrasi
if (isset($_POST['register'])) {
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama'] ?? ''));
    $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    
    if (!empty($nama) && !empty($email) && !empty($password)) {
        $check_sql = "SELECT id FROM users WHERE email = ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($check_stmt, "s", $email);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        
        if (mysqli_num_rows($check_result) > 0) {
            $registerError = "Akun dengan email ini sudah terdaftar. Silakan login atau gunakan email lain untuk mendaftar.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (nama_lengkap, email, password, role) VALUES (?, ?, ?, 'user')";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sss", $nama, $email, $hashedPassword);
            
            if (mysqli_stmt_execute($stmt)) {
                $registerSuccess = true;
                $registerSuccessName = $nama;
            } else {
                $registerError = "Registrasi gagal! Silakan coba lagi.";
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_stmt_close($check_stmt);
    }
}

// [Autentikasi] Proses Login
if (isset($_POST['login']) && isset($_POST['email'])) {
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = $_POST['password'] ?? '';
    
    if (!empty($email) && !empty($password)) {
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['nama'] = $row['nama_lengkap'];
                $_SESSION['username'] = $row['nama_lengkap'];
                $_SESSION['role'] = $row['role'];
                header("Location: tampilan-awal.php");
                exit;
            } else {
                $loginError = "Email atau password salah!";
            }
        } else {
            $loginError = "Email atau password salah!";
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <!-- [META] Informasi Dasar -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Temukan kafe terbaik di sekitar Anda dengan Cafe Radar - Platform pencarian kafe terbesar di Indonesia">
    <meta name="keywords" content="kafe, kopi, tempat nongkrong, cafe, coffee shop, tempat kerja, wifi gratis">
    <meta name="author" content="Cafe Radar Team">
    <meta name="theme-color" content="#8B4513">
    <title>Café Radar | Temukan Kafe Terbaik di Sekitarmu</title>
    
    <!-- [STYLESHEETS] -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="modern-style.css">
    
    <!-- [FAVICON] -->
    <link rel="apple-touch-icon" sizes="180x180" href="assets/favicon/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/favicon/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/favicon/favicon-16x16.png">
    <link rel="manifest" href="assets/favicon/site.webmanifest">
    <link rel="mask-icon" href="assets/favicon/safari-pinned-tab.svg" color="#8B4513">
    
    <!-- [OPEN GRAPH] -->
    <meta property="og:title" content="Café Radar | Temukan Kafe Terbaik">
    <meta property="og:description" content="Temukan kafe terbaik di sekitar Anda dengan Cafe Radar - Platform pencarian kafe terbesar di Indonesia">
    <meta property="og:image" content="https://example.com/assets/images/og-image.jpg">
    <meta property="og:url" content="https://example.com">
    <meta name="twitter:card" content="summary_large_image">
</head>
<body class="loading">

    <?php if (!empty($_SESSION['success_message'])): ?>
    <div class="toast toast-success" id="globalToast" role="status" aria-live="polite">
        <div class="toast-icon"><i class="fas fa-check"></i></div>
        <div class="toast-content">
            <h4><?php echo htmlspecialchars($_SESSION['success_title'] ?? 'Berhasil'); ?></h4>
            <p><?php echo htmlspecialchars($_SESSION['success_message']); ?></p>
        </div>
        <button class="toast-close" type="button" aria-label="Tutup" onclick="closeGlobalNotif()">&times;</button>
    </div>
    <?php unset($_SESSION['success_message'], $_SESSION['success_title']); endif; ?>

    <!-- [NAVBAR] -->
    <nav class="navbar" id="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="tampilan-awal.php" class="logo">
                    <i class="fas fa-coffee"></i>
                    Café Radar
                </a>
            </div>
            
            <div class="nav-right">
                <?php if(!isset($_SESSION['user_id'])): ?>
                    <a href="login.php" class="nav-btn">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Login</span>
                    </a>
                    <a href="register.php" class="nav-btn nav-btn-outline">
                        <i class="fas fa-user-plus"></i>
                        <span>Daftar</span>
                    </a>
                <?php else: ?>
                    <a href="list-cafe-favorit.php" class="nav-btn" id="favorite-link">
                        <i class="fas fa-heart"></i>
                        <span>Favorit</span>
                    </a>
                    <button class="nav-btn" id="logout-btn" type="button">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout (<?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>)</span>
                    </button>
                <?php endif; ?>
            </div>
            
            <div class="mobile-menu-toggle" id="mobile-menu-toggle">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>
    <main>
        <!-- HERO SECTION -->
        <section class="hero-section" id="home">
            <div class="container">
                <div class="hero-content">
                    <h1 class="hero-title">Temukan Kafe Terbaik</h1>
                    <p class="hero-subtitle">
                        Nikmati pengalaman ngopi terbaik di berbagai kafe pilihan kami
                    </p>
                </div>
            </div>
        </section>

        <!-- SEARCH SECTION -->
        <section class="search-section">
            <div class="container">
                <h2 class="section-title">Cari Kafe Impian Anda</h2>
                <div class="search-grid">
                    <div class="search-group">
                        <label for="search-name">Nama Kafe</label>
                        <div class="input-wrapper">
                            <i class="fas fa-coffee"></i>
                            <input type="text" class="search-input" id="search-name" placeholder="Cari berdasarkan nama...">
                        </div>
                    </div>
                    <div class="search-group">
                        <label for="search-location">Lokasi</label>
                        <div class="input-wrapper">
                            <i class="fas fa-map-marker-alt"></i>
                            <input type="text" class="search-input" id="search-location" placeholder="Cari berdasarkan lokasi...">
                        </div>
                    </div>
                    <div class="search-group">
                        <label for="search-rating">Rating</label>
                        <div class="select-wrapper">
                            <i class="fas fa-star"></i>
                            <select class="search-select" id="search-rating">
                                <option value="">Semua Rating</option>
                                <option value="5">5 bintang</option>
                                <option value="4">4 bintang ke atas</option>
                                <option value="3">3 bintang ke atas</option>
                                <option value="2">2 bintang ke atas</option>
                                <option value="1">1 bintang ke atas</option>
                            </select>
                        </div>
                    </div>
                    <div class="search-group">
                        <label for="search-price">Harga</label>
                        <div class="select-wrapper">
                            <i class="fas fa-money-bill-wave"></i>
                            <select class="search-select" id="search-price">
                                <option value="">Semua Harga</option>
                                <option value="murah">Murah (Rp. 0 - 50.000)</option>
                                <option value="sedang">Sedang (Rp. 50.000 - 100.000)</option>
                                <option value="mahal">Mahal (Rp. 100.000+)</option>
                            </select>
                        </div>
                    </div>
                    <div class="search-group">
                        <label>Fasilitas</label>
                        <div class="select-wrapper" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                            <style>
                              /* modern pills for facility filters */
                              .facility-filter{position:absolute;opacity:0;pointer-events:none}
                              .facility-label{display:inline-flex;align-items:center}
                              .facility-label .pill{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;border:1px solid #E5E7EB;background:#F9FAFB;color:#374151;font-size:13px;cursor:pointer;transition:.15s;}
                              .facility-label .pill:hover{background:#F3F4F6}
                              .facility-label input:checked + .pill{background:#111827;color:#FFFFFF;border-color:#111827}
                              .facility-label input:checked + .pill::before{content:'\f00c';font-family:'Font Awesome 6 Free';font-weight:900;display:inline-block}
                            </style>
                            <label class="facility-label"><input type="checkbox" class="facility-filter" value="wifi"><span class="pill"><i class="fas fa-wifi"></i> WiFi</span></label>
                            <label class="facility-label"><input type="checkbox" class="facility-filter" value="parkir"><span class="pill">Parkir</span></label>
                            <label class="facility-label"><input type="checkbox" class="facility-filter" value="outdoor"><span class="pill">Area Outdoor</span></label>
                            <label class="facility-label"><input type="checkbox" class="facility-filter" value="ac"><span class="pill">AC</span></label>
                            <label class="facility-label"><input type="checkbox" class="facility-filter" value="smoking"><span class="pill">Area Merokok</span></label>
                        </div>
                    </div>
                    <div class="search-group">
                        <label for="sort-by">Urutkan</label>
                        <div class="select-wrapper">
                            <i class="fas fa-sort"></i>
                            <select class="search-select" id="sort-by">
                                <option value="rating_desc">Rating tertinggi</option>
                                <option value="price_asc">Harga termurah</option>
                                <option value="price_desc">Harga termahal</option>
                            </select>
                        </div>
                    </div>
                </div>
                <button class="search-btn" id="search-button">
                    <i class="fas fa-search"></i>
                    <span>Cari Kafe</span>
                </button>
            </div>
        </section>

        <!-- Daftar Kafe -->
        <section class="cafes-section" id="cafes-list-section">
            <div class="container">
                <h2 class="section-title">Daftar Kafe Terbaik</h2>
                </div>
                
                <div id="loadingIndicator" class="loading-indicator">
                    <div class="spinner"></div>
                    <p>Memuat data kafe...</p>
                </div>
                
                <div class="cafes-grid" id="cafes-list">
                    <?php if (empty($cafes)): ?>
                        <div class="no-results">
                            <i class="fas fa-coffee"></i>
                            <p>Belum ada kafe yang tersedia saat ini.</p>
                            <a href="tambah-kafe.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Tambah Kafe Pertama
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($cafes as $cafe): 
                            $rating = $cafe['rating'];
                            $fullStars = floor($rating);
                            $hasHalfStar = ($rating - $fullStars) >= 0.5;
                            $facilities = ['WiFi', 'Parkir', 'AC', 'Area Merokok'];
                            $facilitiesAttr = strtolower(implode(',', $facilities));
                            $min = isset($cafe['harga_min']) ? (int)$cafe['harga_min'] : null;
                            $max = isset($cafe['harga_max']) ? (int)$cafe['harga_max'] : null;
                            $priceValue = $min !== null ? $min : null;
                        ?>
                        <div class="cafe-card" data-rating="<?php echo $rating; ?>" 
                             data-location="<?php echo htmlspecialchars($cafe['lokasi']); ?>"
                             data-facilities="<?php echo $facilitiesAttr; ?>"
                             data-price="<?php echo $priceValue !== null ? $priceValue : 0; ?>">
                            <!-- Gambar Kafe -->
                            <div class="cafe-card-image">
                              <img src="<?php echo htmlspecialchars($cafe['gambar']); ?>" 
                                   alt="<?php echo htmlspecialchars($cafe['nama']); ?>"
                                   loading="lazy">
                            </div>
                            
                            <!-- Informasi Kafe -->
                            <div class="cafe-details">
                                <div class="cafe-header">
                                    <h3 class="cafe-name"><?php echo htmlspecialchars($cafe['nama']); ?></h3>
                                    <div class="cafe-rating">
                                        <i class="fas fa-star"></i>
                                        <?php echo number_format($rating, 1); ?>
                                    </div>
                                </div>
                                
                                <div class="cafe-location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($cafe['lokasi']); ?>
                                </div>
                                
                                <div class="cafe-footer">
                                    <?php if ($priceValue !== null): ?>
                                    <div class="price-badge">
                                        <span>mulai dari</span>
                                        Rp<?php echo number_format($priceValue, 0, ',', '.'); ?>
                                    </div>
                                    <?php endif; ?>
                                    <a href="detail-cafe-simple.php?id=<?php echo $cafe['id']; ?>" 
                                       class="btn-detail">
                                        Lihat <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

    </main>

    <!-- [FOOTER] -->
    <footer class="simple-footer">
        <div class="simple-footer-content">
            <div class="footer-message">
                <i class="fas fa-heart"></i>
                <h3>Terima Kasih Telah Mengunjungi Café Radar</h3>
                <p>Kami berharap Anda menikmati pengalaman menjelajahi kafe-kafe terbaik di sekitar Anda.</p>
                <p class="copyright">&copy; <?php echo date('Y'); ?> Café Radar. All rights reserved.</p>
            </div>
        </div>
    </footer>


    <!-- [JAVASCRIPT] -->
    <script>
        // Notifikasi global: tutup overlay atau toast
        function closeGlobalNotif() {
            const overlay = document.getElementById('globalNotifOverlay');
            const toast = document.getElementById('globalToast');
            if (overlay) {
                overlay.classList.add('fade-out');
                setTimeout(() => overlay.remove(), 300);
            }
            if (toast) {
                toast.classList.add('fade-out');
                setTimeout(() => toast.remove(), 300);
            }
        }
        // [FUNGSI] Toggle Password Visibility
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = document.querySelector(`#${inputId} + .toggle-password i`);
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // [FUNGSI] Toggle Password Visibility
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = document.querySelector(`#${inputId} + .toggle-password i`);
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // [INISIALISASI] =================================
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Aplikasi Cafe Radar siap digunakan!');
            
            // Inisialisasi menu mobile
            initMobileMenu();
            
            // Event listener untuk tombol logout
            const logoutBtn = document.getElementById('logout-btn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    // Tambahkan logika logout di sini
                    window.location.href = 'logout.php';
                });
            }
            
            // Sembunyikan loading indicator setelah konten dimuat
            const loadingIndicator = document.getElementById('loadingIndicator');
            if (loadingIndicator) {
                setTimeout(() => {
                    loadingIndicator.style.display = 'none';
                }, 500);
            }
            
            // Inisialisasi komponen
            initTooltips();
            initFavorites();
            initSearch();
            initFilters();
            
            // Auto-hide toast (1500ms)
            const toast = document.getElementById('globalToast');
            if (toast) {
                setTimeout(() => {
                    toast.classList.add('fade-out');
                    setTimeout(() => { if (toast && toast.parentNode) toast.remove(); }, 300);
                }, 1500);
            }
        });
        
        // [FUNGSI] Inisialisasi Tooltip
        function initTooltips() {
            const tooltips = document.querySelectorAll('[data-tooltip]');
            
            tooltips.forEach(tooltip => {
                const tooltipText = tooltip.getAttribute('data-tooltip');
                const tooltipElement = document.createElement('span');
                tooltipElement.className = 'tooltip';
                tooltipElement.textContent = tooltipText;
                tooltip.appendChild(tooltipElement);
                
                tooltip.addEventListener('mouseenter', () => {
                    tooltipElement.classList.add('show');
                });
                
                tooltip.addEventListener('mouseleave', () => {
                    tooltipElement.classList.remove('show');
                });
            });
        }
        
        // [FUNGSI] Inisialisasi Favorit
        function initFavorites() {
            const favoriteButtons = document.querySelectorAll('.favorite-btn, .save-to-favorites');
            
            // Muat favorit dari localStorage
            const favorites = JSON.parse(localStorage.getItem('cafeFavorites')) || {};
            
            favoriteButtons.forEach(button => {
                const cafeId = button.getAttribute('data-cafe-id');
                const icon = button.querySelector('i');
                
                // Set status awal tombol favorit
                if (favorites[cafeId]) {
                    button.classList.add('active');
                    if (icon) {
                        icon.classList.remove('far');
                        icon.classList.add('fas', 'text-danger');
                    }
                }
                
                // Tambahkan event listener
                button.addEventListener('click', function() {
                    const isActive = this.classList.toggle('active');
                    
                    // Update ikon
                    if (icon) {
                        if (isActive) {
                            icon.classList.remove('far');
                            icon.classList.add('fas', 'text-danger');
                            showNotification('Ditambahkan ke favorit', 'success');
                        } else {
                            icon.classList.remove('fas', 'text-danger');
                            icon.classList.add('far');
                            showNotification('Dihapus dari favorit', 'info');
                        }
                    }
                    
                    // Simpan ke localStorage
                    saveFavorite(cafeId, isActive);
                });
            });
        }
        
        // [FUNGSI] Simpan Favorit
        function saveFavorite(cafeId, isFavorite) {
            let favorites = JSON.parse(localStorage.getItem('cafeFavorites')) || {};
            favorites[cafeId] = isFavorite;
            localStorage.setItem('cafeFavorites', JSON.stringify(favorites));
        }
        
        // [FUNGSI] Inisialisasi Pencarian
        function initSearch() {
            const nameInput = document.getElementById('search-name');
            const locationInput = document.getElementById('search-location');
            const searchBtn = document.getElementById('search-button');

            const onSearch = () => applySearchAndFilters();

            if (nameInput) nameInput.addEventListener('input', onSearch);
            if (locationInput) locationInput.addEventListener('input', onSearch);
            if (searchBtn) searchBtn.addEventListener('click', onSearch);
        }
        
        // [FUNGSI] Inisialisasi Filter
        function initFilters() {
            const ratingSelect = document.getElementById('search-rating');
            const priceSelect = document.getElementById('search-price');
            const sortSelect = document.getElementById('sort-by');
            const facilityChecks = Array.from(document.querySelectorAll('.facility-filter'));

            const onChange = () => applySearchAndFilters();

            if (ratingSelect) ratingSelect.addEventListener('change', onChange);
            if (priceSelect) ratingSelect && priceSelect.addEventListener('change', onChange);
            if (sortSelect) sortSelect.addEventListener('change', onChange);
            facilityChecks.forEach(cb => cb.addEventListener('change', onChange));
        }
        
        // [FUNGSI] Terapkan Pencarian + Filter + Sortir
        function applySearchAndFilters() {
            const nameTerm = (document.getElementById('search-name')?.value || '').toLowerCase();
            const locationTerm = (document.getElementById('search-location')?.value || '').toLowerCase();
            const ratingFilter = document.getElementById('search-rating')?.value || '';
            const priceFilter = document.getElementById('search-price')?.value || '';
            const facilitySelected = Array.from(document.querySelectorAll('.facility-filter:checked')).map(el => el.value.toLowerCase());
            const sortBy = document.getElementById('sort-by')?.value || 'rating_desc';

            const cafesList = document.getElementById('cafes-list');
            const cards = Array.from(document.querySelectorAll('.cafe-card'));

            // Filter
            const filtered = cards.filter(card => {
                const cafeName = card.querySelector('.cafe-name')?.textContent.toLowerCase() || '';
                const cafeLocation = card.getAttribute('data-location')?.toLowerCase() || '';
                const cardRating = parseFloat(card.getAttribute('data-rating')) || 0;
                const cardPrice = parseInt(card.getAttribute('data-price')) || 0;
                const cardFacilities = card.getAttribute('data-facilities') || '';

                const matchName = !nameTerm || cafeName.includes(nameTerm);
                const matchLocation = !locationTerm || cafeLocation.includes(locationTerm);

                // Rating minimal
                let matchRating = true;
                if (ratingFilter) {
                    const min = parseInt(ratingFilter, 10);
                    if (!isNaN(min)) matchRating = cardRating >= min;
                }

                // Harga rentang
                let matchPrice = true;
                if (priceFilter) {
                    if (priceFilter === 'murah') matchPrice = cardPrice <= 50000;
                    else if (priceFilter === 'sedang') matchPrice = cardPrice > 50000 && cardPrice <= 100000;
                    else if (priceFilter === 'mahal') matchPrice = cardPrice > 100000;
                }

                // Fasilitas: wajib mencakup SEMUA yang dicentang
                let matchFacility = true;
                if (facilitySelected.length > 0) {
                    matchFacility = facilitySelected.every(f => cardFacilities.includes(f));
                }

                return matchName && matchLocation && matchRating && matchPrice && matchFacility;
            });

            // Sortir
            const sorted = filtered.sort((a, b) => {
                const aPrice = parseInt(a.getAttribute('data-price')) || 0;
                const bPrice = parseInt(b.getAttribute('data-price')) || 0;
                const aRating = parseFloat(a.getAttribute('data-rating')) || 0;
                const bRating = parseFloat(b.getAttribute('data-rating')) || 0;

                if (sortBy === 'price_asc') return aPrice - bPrice;
                if (sortBy === 'price_desc') return bPrice - aPrice;
                // default rating_desc
                return bRating - aRating;
            });

            // Render
            cards.forEach(card => card.style.display = 'none');
            sorted.forEach(card => {
                cafesList.appendChild(card);
                card.style.display = '';
            });

            // No results handling
            const existingNo = document.querySelector('.no-results');
            if (sorted.length === 0) {
                if (!existingNo) {
                    const message = document.createElement('div');
                    message.className = 'no-results';
                    message.innerHTML = `
                        <i class="fas fa-coffee"></i>
                        <p>Tidak ada kafe yang sesuai dengan filter/pencarian</p>
                    `;
                    cafesList.parentNode.insertBefore(message, cafesList.nextSibling);
                }
            } else if (existingNo) {
                existingNo.remove();
            }
        }
        
        // [FUNGSI] Tampilkan Notifikasi
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification ${type} show`;
            notification.innerHTML = `
                <i class="fas ${getNotificationIcon(type)}"></i>
                <span>${message}</span>
                <button class="close-notification">&times;</button>
            `;
            
            document.body.appendChild(notification);
            
            // Tutup notifikasi saat tombol close diklik
            const closeBtn = notification.querySelector('.close-notification');
            closeBtn.addEventListener('click', () => {
                notification.classList.remove('show');
                setTimeout(() => notification.remove(), 300);
            });
            
            // Sembunyikan notifikasi setelah 3 detik
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }
        
        // [FUNGSI] Dapatkan ikon notifikasi
        function getNotificationIcon(type) {
            const icons = {
                'success': 'fa-check-circle',
                'error': 'fa-exclamation-circle',
                'warning': 'fa-exclamation-triangle',
                'info': 'fa-info-circle'
            };
            return icons[type] || 'fa-info-circle';
        }
        
        // [FUNGSI] Tampilkan Modal Login
        function showLoginModal() {
            const modal = document.getElementById('loginModal');
            if (modal) {
                // Sembunyikan modal register jika terbuka
                const registerModal = document.getElementById('registerModal');
                if (registerModal) {
                    registerModal.classList.remove('show');
                }
                
                modal.classList.add('show');
                document.body.style.overflow = 'hidden';
            }
        }
        
        // [FUNGSI] Tampilkan Modal Daftar
        function showRegisterModal() {
            const modal = document.getElementById('registerModal');
            if (modal) {
                // Sembunyikan modal login jika terbuka
                const loginModal = document.getElementById('loginModal');
                if (loginModal) {
                    loginModal.classList.remove('show');
                }
                
                modal.classList.add('show');
                document.body.style.overflow = 'hidden';
            }
        }
        
        // [FUNGSI] Sembunyikan Modal Daftar
        function hideRegisterModal() {
            const modal = document.getElementById('registerModal');
            if (modal) {
                modal.classList.remove('show');
                document.body.style.overflow = 'auto';
            }
        }
        
        // [FUNGSI] Inisialisasi Menu Mobile
        function initMobileMenu() {
            const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
            if (mobileMenuToggle) {
                mobileMenuToggle.addEventListener('click', function() {
                    document.body.classList.toggle('mobile-menu-visible');
                });
            }
            
            // Tutup menu mobile saat mengklik di luar menu
            document.addEventListener('click', function(e) {
                const navRight = document.querySelector('.nav-right');
                const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
                
                if (navRight && mobileMenuToggle && 
                    !navRight.contains(e.target) && 
                    !mobileMenuToggle.contains(e.target)) {
                    closeMobileMenu();
                }
            });
        }
        
        // [FUNGSI] Tutup Menu Mobile
        function closeMobileMenu() {
            document.body.classList.remove('mobile-menu-visible');
        }
        
        // [FUNGSI] Sembunyikan Modal Login
        function hideLoginModal() {
            const modal = document.getElementById('loginModal');
            if (modal) {
                modal.classList.remove('show');
                document.body.style.overflow = 'auto';
            }
        }
        
        // [FUNGSI] Toggle Password Visibility
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = document.querySelector(`#${inputId} + .toggle-password i`);
            
            if (input && icon) {
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            }
        }
    </script>
</body>
</html>
