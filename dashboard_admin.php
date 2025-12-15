<?php
// Proteksi halaman admin - hanya untuk role admin
session_start();
if (!isset($_SESSION['user_id']) || strtolower(($_SESSION['role'] ?? '')) !== 'admin') {
  header('Location: login.php');
  exit;
}
require_once __DIR__ . '/config/koneksi.php';

// Tentukan nama admin untuk sapaan selamat datang
$adminName = 'Admin';
foreach (['username','name','nama','full_name','user_name'] as $k) {
  if (!empty($_SESSION[$k])) { $adminName = (string)$_SESSION[$k]; break; }
}

// Ambil metrik sederhana
$totalUsers = 0;
$totalCafes = 0;
$users = [];

// Hitung total users
if ($res = $koneksi->query("SELECT COUNT(*) AS c FROM users")) {
  $row = $res->fetch_assoc();
  $totalUsers = intval($row['c'] ?? 0);
  $res->free();
}

// Deteksi cepat nama tabel cafe dan hitung
function detect_cafe_table($mysqli) {
  $candidates = ['cafes','cafe','tb_cafe','tbl_cafe','data_cafe','kafe'];
  foreach ($candidates as $t) {
    $safe = $mysqli->real_escape_string($t);
    $chk = $mysqli->query("SHOW TABLES LIKE '".$safe."'");
    if ($chk && $chk->num_rows > 0) { $chk->free(); return $t; }
    if ($chk) $chk->free();
  }
  return null;
}
$cafeTable = detect_cafe_table($koneksi);
if ($cafeTable) {
  if ($res = $koneksi->query("SELECT COUNT(*) AS c FROM `".$koneksi->real_escape_string($cafeTable)."`")) {
    $row = $res->fetch_assoc();
    $totalCafes = intval($row['c'] ?? 0);
    $res->free();
  }
}

// Ambil daftar users (batasi 200 baris)
if ($rs = $koneksi->query("SELECT id, username, email, password, role, created_at FROM users ORDER BY id DESC LIMIT 200")) {
  while ($r = $rs->fetch_assoc()) { $users[] = $r; }
  $rs->free();
}

// Ambil daftar cafes (batasi 200 baris) dengan skema fleksibel
$cafes = [];
function cafe_pick_col($mysqli, $table, $cands) {
  $cols = [];
  if ($rs = $mysqli->query("DESCRIBE `".$mysqli->real_escape_string($table)."`")) {
    while ($r = $rs->fetch_assoc()) { $cols[] = $r['Field']; }
    $rs->free();
  }
  foreach ($cands as $c) { if (in_array($c, $cols, true)) return $c; }
  return null;
}
if ($cafeTable) {
  $idCol = cafe_pick_col($koneksi, $cafeTable, ['id','id_cafe','cafe_id','kode','kode_cafe']);
  $nameCol = cafe_pick_col($koneksi, $cafeTable, ['nama','nama_cafe','name','judul','title']);
  $slugCol = cafe_pick_col($koneksi, $cafeTable, ['slug','nama_slug','permalink','link']);
  $locCol  = cafe_pick_col($koneksi, $cafeTable, ['lokasi','alamat','address']);
  $minCol  = cafe_pick_col($koneksi, $cafeTable, ['harga_min','min_price','hargaMin','price_min']);
  $maxCol  = cafe_pick_col($koneksi, $cafeTable, ['harga_max','max_price','hargaMax','price_max']);
  $crtCol  = cafe_pick_col($koneksi, $cafeTable, ['created_at','createdAt','dibuat','tanggal_buat']);
  $selCols = array_filter([$idCol,$nameCol,$slugCol,$locCol,$minCol,$maxCol,$crtCol]);
  if (!empty($selCols)) {
    $parts = array_map(fn($c)=>"`".$koneksi->real_escape_string($c)."`", $selCols);
    $sql = "SELECT ".implode(',', $parts)." FROM `".$koneksi->real_escape_string($cafeTable)."` ORDER BY ".($idCol?("`".$koneksi->real_escape_string($idCol)."` DESC"):'1')." LIMIT 200";
    if ($rs = $koneksi->query($sql)) {
      while ($r = $rs->fetch_assoc()) { $cafes[] = $r; }
      $rs->free();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Cafe Radar Dashboard</title>
  <link rel="stylesheet" href="admin.css?v=<?= time() ?>" />
</head>
<body>
  <div class="admin-layout">
    <aside class="sidebar">
      <div class="logo" style="display:flex;align-items:center;gap:10px;">
        <span class="logo-icon">☕</span>
        <strong>Cafe Radar</strong>
      </div>
      <nav class="nav">
        <a href="tampilan-awal.php"><span>🏠</span> Beranda</a>
        <a class="active" href="dashboard_admin.php"><span>📊</span> Dashboard</a>
        <a href="admin-users.php"><span>👤</span> Pengguna</a>
        <a href="admin-cafes.php"><span>🏪</span> Cafe</a>
        <a href="logout.php"><span>🚪</span> Logout</a>
      </nav>
    </aside>
    <main class="main">
      <header class="header">
        <div class="logo"><span class="logo-icon">📊</span><h1>Dashboard</h1></div>
        <div></div>
      </header>

      <section class="section">
        <div class="welcome-banner" aria-live="polite">
          <div class="welcome-icon">👋</div>
          <div class="welcome-text">
            <div class="welcome-title">Selamat datang kembali, <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong></div>
            <div class="welcome-subtitle">Kelola cafe dan pengguna dengan mudah dari satu tempat.</div>
          </div>
        </div>
      </section>

      <section class="cards">
        <a href="admin-users.php" class="card-link" aria-label="Lihat daftar pengguna">
          <div class="card">
            <p>Total Users</p>
            <h3><?= number_format($totalUsers) ?></h3>
            <span class="icon">👤</span>
          </div>
        </a>
        <a href="admin-cafes.php" class="card-link" aria-label="Lihat daftar cafe">
          <div class="card">
            <p>Total Cafes</p>
            <h3><?= number_format($totalCafes) ?></h3>
            <span class="icon">🏆</span>
          </div>
        </a>
      </section>

    
    </main>
  </div>
</body>
</html>
