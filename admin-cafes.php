<?php
// Halaman Admin • Daftar Cafe
session_start();
if (!isset($_SESSION['user_id']) || strtolower(($_SESSION['role'] ?? '')) !== 'admin') {
  header('Location: login.php');
  exit;
}
require_once __DIR__ . '/config/koneksi.php';

$totalCafes = 0;
$cafes = [];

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

function cafe_pick_col($mysqli, $table, $cands) {
  $cols = [];
  if ($rs = $mysqli->query("DESCRIBE `".$mysqli->real_escape_string($table)."`")) {
    while ($r = $rs->fetch_assoc()) { $cols[] = $r['Field']; }
    $rs->free();
  }
  foreach ($cands as $c) { if (in_array($c, $cols, true)) return $c; }
  return null;
}

$nameCol = $slugCol = $locCol = $minCol = $maxCol = $crtCol = null;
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
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin • Daftar Cafe</title>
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
        <a href="dashboard_admin.php"><span>📊</span> Dashboard</a>
        <a href="admin-users.php"><span>👤</span> Pengguna</a>
        <a class="active" href="admin-cafes.php"><span>🏪</span> Cafe</a>
        <a href="logout.php"><span>🚪</span> Logout</a>
      </nav>
    </aside>
    <main class="main">
      <header class="header">
        <div class="logo"><span class="logo-icon">🏪</span><h1>Daftar Cafe</h1></div>
        <div><span class="badge">Total: <?= number_format($totalCafes) ?></span></div>
      </header>

      <section class="section">
        <?php if(isset($_GET['msg'])): $m = $_GET['msg']; ?>
          <div class="toast-container" aria-live="polite">
            <?php if($m==='added'): ?>
              <div class="toast toast-success">
                <div class="toast-icon">✅</div>
                <div class="toast-body">
                  <div class="toast-title">Cafe berhasil ditambahkan</div>
                  <div class="toast-text">Data cafe baru sudah tersimpan dan tampil di daftar.</div>
                </div>
                <button type="button" class="toast-close" aria-label="Tutup">×</button>
              </div>
            <?php elseif($m==='updated'): ?>
              <div class="toast toast-success">
                <div class="toast-icon">✏️</div>
                <div class="toast-body">
                  <div class="toast-title">Perubahan cafe tersimpan</div>
                  <div class="toast-text">Informasi cafe telah diperbarui dengan sukses.</div>
                </div>
                <button type="button" class="toast-close" aria-label="Tutup">×</button>
              </div>
            <?php elseif($m==='deleted'): ?>
              <div class="toast toast-danger">
                <div class="toast-icon">🗑️</div>
                <div class="toast-body">
                  <div class="toast-title">Cafe berhasil dihapus</div>
                  <div class="toast-text">Cafe dan datanya telah dihapus dari daftar.</div>
                </div>
                <button type="button" class="toast-close" aria-label="Tutup">×</button>
              </div>
            <?php elseif($m==='del_fail'): ?>
              <div class="toast toast-danger">
                <div class="toast-icon">⚠️</div>
                <div class="toast-body">
                  <div class="toast-title">Gagal menghapus cafe</div>
                  <div class="toast-text">Terjadi kendala saat menghapus cafe. Coba lagi beberapa saat.</div>
                </div>
                <button type="button" class="toast-close" aria-label="Tutup">×</button>
              </div>
            <?php elseif($m==='del_invalid'): ?>
              <div class="toast toast-danger">
                <div class="toast-icon">⚠️</div>
                <div class="toast-body">
                  <div class="toast-title">Permintaan hapus tidak valid</div>
                  <div class="toast-text">Data yang dikirim tidak lengkap atau tidak valid.</div>
                </div>
                <button type="button" class="toast-close" aria-label="Tutup">×</button>
              </div>
            <?php endif; ?>
          </div>
          <script>
            (function(){
              var container = document.querySelector('.toast-container');
              if (!container) return;
              var toast = container.querySelector('.toast');
              if (!toast) return;
              var closeBtn = toast.querySelector('.toast-close');
              function hide(){ toast.classList.add('toast-hide'); setTimeout(function(){ if (container && container.parentNode) { container.parentNode.removeChild(container); } }, 250); }
              if (closeBtn) closeBtn.addEventListener('click', hide);
              setTimeout(hide, 2000);
            })();
          </script>
        <?php endif; ?>

        <div class="toolbar">
          <div style="flex:1"></div>
          <a class="btn btn-primary" href="admin-cafe-add.php">➕ Tambah Cafe</a>
        </div>
        <div class="list" id="cafeList">
          <?php if (empty($cafes)): ?>
            <div class="list-item" style="justify-content:center;color:var(--muted);">Belum ada data cafe.</div>
          <?php else: foreach ($cafes as $c): ?>
            <?php
              $nameKey = isset($nameCol) && $nameCol ? $nameCol : (array_key_first($c) ?? '');
              $title   = (string)($c[$nameKey] ?? 'Cafe');
              $initial = strtoupper(substr($title,0,1));
              $locText = '';
              if (isset($locCol) && $locCol && isset($c[$locCol])) { $locText = (string)$c[$locCol]; }
              $priceText = '';
              if (isset($minCol) && $minCol && isset($c[$minCol])) { $priceText = 'Min: '.(string)$c[$minCol]; }
              if (isset($maxCol) && $maxCol && isset($c[$maxCol])) { $priceText .= ($priceText?' • ':'').'Max: '.(string)$c[$maxCol]; }
              $createdText = '';
              if (isset($crtCol) && $crtCol && isset($c[$crtCol])) { $createdText = (string)$c[$crtCol]; }
            ?>
            <div class="list-item">
              <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                <div class="avatar" aria-hidden="true"><?= htmlspecialchars($initial) ?></div>
                <div style="display:flex;flex-direction:column;gap:2px;min-width:0;">
                  <strong style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:360px;">
                    <?= htmlspecialchars($title) ?>
                  </strong>
                  <?php if ($locText !== ''): ?>
                    <span style="color:var(--muted);font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:560px;">
                      <?= htmlspecialchars($locText) ?>
                    </span>
                  <?php endif; ?>
                </div>
              </div>
              <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;justify-content:flex-end;">
                <?php if ($priceText !== ''): ?>
                  <span class="badge" title="Rentang harga"><?= htmlspecialchars($priceText) ?></span>
                <?php endif; ?>
                <?php if ($createdText !== ''): ?>
                  <span class="badge" title="Tanggal dibuat"><?= htmlspecialchars($createdText) ?></span>
                <?php endif; ?>
                <?php 
                  $idVal = isset($idCol) && $idCol && isset($c[$idCol]) ? $c[$idCol] : null;
                  if ($idVal !== null):
                ?>
                  <a class="btn" href="admin-cafe-edit.php?id=<?= urlencode((string)$idVal) ?>" title="Edit">✏️ Edit</a>
                  <form action="admin-cafe-delete.php" method="post" style="display:inline" onsubmit="return confirm('Yakin hapus cafe ini?');">
                    <input type="hidden" name="id" value="<?= htmlspecialchars((string)$idVal) ?>" />
                    <button type="submit" class="btn btn-danger">🗑️ Hapus</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
