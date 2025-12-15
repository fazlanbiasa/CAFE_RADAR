<?php
// Halaman Admin • Edit Cafe
session_start();
if (!isset($_SESSION['user_id']) || strtolower(($_SESSION['role'] ?? '')) !== 'admin') {
  header('Location: login.php');
  exit;
}
require_once __DIR__ . '/config/koneksi.php';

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

function cafe_pick_col($mysqli, $table, $cands) {
  $cols = [];
  if ($rs = $mysqli->query("DESCRIBE `".$mysqli->real_escape_string($table)."`")) {
    while ($r = $rs->fetch_assoc()) { $cols[] = $r['Field']; }
    $rs->free();
  }
  foreach ($cands as $c) { if (in_array($c, $cols, true)) return $c; }
  return null;
}

$cafeTable = detect_cafe_table($koneksi);
if (!$cafeTable) {
  die('Tabel cafe tidak ditemukan.');
}

$idCol   = cafe_pick_col($koneksi, $cafeTable, ['id','id_cafe','cafe_id','kode','kode_cafe']);
$nameCol = cafe_pick_col($koneksi, $cafeTable, ['nama','nama_cafe','name','judul','title']);
$slugCol = cafe_pick_col($koneksi, $cafeTable, ['slug','nama_slug','permalink','link']);
$locCol  = cafe_pick_col($koneksi, $cafeTable, ['lokasi','alamat','address']);
$minCol  = cafe_pick_col($koneksi, $cafeTable, ['harga_min','min_price','hargaMin','price_min']);
$maxCol  = cafe_pick_col($koneksi, $cafeTable, ['harga_max','max_price','hargaMax','price_max']);
// Tambahan kolom opsional
$descCol = cafe_pick_col($koneksi, $cafeTable, ['deskripsi','description','desc']);
$fasilCol= cafe_pick_col($koneksi, $cafeTable, ['fasilitas','amenities','tags','tag']);
$menuCol = cafe_pick_col($koneksi, $cafeTable, ['menu','daftar_menu','menu_items','menu_list']);

// Deteksi tabel foto untuk simpan upload tambahan
$photoTable = null; foreach (['cafe_photos','photos','cafe_fotos','tb_cafe_photos','tbl_cafe_photos'] as $pt) {
  $safe = $koneksi->real_escape_string($pt);
  $chk = $koneksi->query("SHOW TABLES LIKE '".$safe."'");
  if ($chk && $chk->num_rows > 0) { $photoTable = $pt; $chk->free(); break; }
  if ($chk) $chk->free();
}
$photoCafeIdCol = $photoUrlCol = $photoCoverCol = null;
if ($photoTable) {
  $photoCafeIdCol = cafe_pick_col($koneksi, $photoTable, ['cafe_id','id_cafe','cafeId']);
  $photoUrlCol    = cafe_pick_col($koneksi, $photoTable, ['url','path','gambar','image']);
  $photoCoverCol  = cafe_pick_col($koneksi, $photoTable, ['is_cover','cover','isCover']);
}

if (!$idCol || !$nameCol) {
  die('Kolom kunci tidak lengkap.');
}

$errors = [];
$success = false;

// Ambil data awal
$id = $_GET['id'] ?? '';
$id = is_string($id) ? $id : '';
if ($id === '') { header('Location: admin-cafes.php'); exit; }

$stmt = $koneksi->prepare("SELECT * FROM `".$koneksi->real_escape_string($cafeTable)."` WHERE `".$koneksi->real_escape_string($idCol)."` = ? LIMIT 1");
$stmt->bind_param('s', $id);
$stmt->execute();
$res = $stmt->get_result();
$cafe = $res->fetch_assoc();
$stmt->close();
if (!$cafe) { header('Location: admin-cafes.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nama = trim($_POST['nama'] ?? '');
  $slug = trim($_POST['slug'] ?? '');
  $lokasi = trim($_POST['lokasi'] ?? '');
  $harga_min = trim($_POST['harga_min'] ?? '');
  $harga_max = trim($_POST['harga_max'] ?? '');
  $deskripsi = trim($_POST['deskripsi'] ?? '');
  $fasilitas = trim($_POST['fasilitas'] ?? '');
  $menu      = trim($_POST['menu'] ?? '');

  if ($nama === '') { $errors[] = 'Nama wajib diisi'; }
  if ($slug === '' && $slugCol) { // jika kolom slug ada, wajibkan
    $errors[] = 'Slug wajib diisi';
  }
  if ($harga_min !== '' && !ctype_digit($harga_min)) $errors[] = 'Harga min harus angka';
  if ($harga_max !== '' && !ctype_digit($harga_max)) $errors[] = 'Harga max harus angka';
  if ($harga_min !== '' && $harga_max !== '' && intval($harga_min) > intval($harga_max)) $errors[] = 'Harga min tidak boleh lebih besar dari harga max';

  if (empty($errors)) {
    // Build update dinamis hanya untuk kolom yang tersedia
    $sets = [];
    $params = [];
    $types = '';

    $sets[] = "`".$koneksi->real_escape_string($nameCol)."` = ?"; $types .= 's'; $params[] = $nama;
    if ($slugCol) { $sets[] = "`".$koneksi->real_escape_string($slugCol)."` = ?"; $types .= 's'; $params[] = $slug; }
    if ($locCol)  { $sets[] = "`".$koneksi->real_escape_string($locCol)."` = ?"; $types .= 's'; $params[] = $lokasi; }
    if ($minCol)  { $sets[] = "`".$koneksi->real_escape_string($minCol)."` = ?"; $types .= 's'; $params[] = ($harga_min === '' ? null : $harga_min); }
    if ($maxCol)  { $sets[] = "`".$koneksi->real_escape_string($maxCol)."` = ?"; $types .= 's'; $params[] = ($harga_max === '' ? null : $harga_max); }
    if ($descCol) { $sets[] = "`".$koneksi->real_escape_string($descCol)."` = ?"; $types .= 's'; $params[] = $deskripsi; }
    if ($fasilCol){ $sets[] = "`".$koneksi->real_escape_string($fasilCol)."` = ?"; $types .= 's'; $params[] = $fasilitas; }
    if ($menuCol) { $sets[] = "`".$koneksi->real_escape_string($menuCol)."` = ?"; $types .= 's'; $params[] = $menu; }

    $sql = "UPDATE `".$koneksi->real_escape_string($cafeTable)."` SET ".implode(', ', $sets)." WHERE `".$koneksi->real_escape_string($idCol)."` = ? LIMIT 1";
    $types .= 's';
    $params[] = $id;

    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param($types, ...$params);
    if ($stmt->execute()) {
      $stmt->close();

      // Proses upload foto cover & galeri baru (opsional)
      $hasCover   = isset($_FILES['cover']) && is_uploaded_file($_FILES['cover']['tmp_name']);
      $files      = ['gallery1','gallery2','gallery3'];
      $hasGallery = false;
      foreach ($files as $fx) {
        if (isset($_FILES[$fx]) && is_uploaded_file($_FILES[$fx]['tmp_name'])) { $hasGallery = true; break; }
      }

      if ($hasCover || $hasGallery) {
        // Tentukan folder berdasarkan slug (jika ada) atau fallback id
        $folderName = '';
        if ($slugCol) {
          $newSlug = ($slug !== '') ? $slug : (string)($cafe[$slugCol] ?? '');
          if ($newSlug !== '') { $folderName = $newSlug; }
        }
        if ($folderName === '') { $folderName = 'cafe-'.preg_replace('/[^a-zA-Z0-9_-]/','',$id); }
        $baseDir = __DIR__ . '/uploads/cafes/' . $folderName;
        if (!is_dir($baseDir)) { @mkdir($baseDir, 0777, true); }

        $save_file = function($tmp, $orig, $prefix) use ($baseDir) {
          $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
          if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) { $ext = 'jpg'; }
          $name = $prefix . '_' . uniqid() . '.' . $ext;
          $target = $baseDir . '/' . $name;
          if (@move_uploaded_file($tmp, $target)) {
            return 'uploads/cafes/'.basename(dirname($target)).'/' . $name;
          }
          return null;
        };

        // Hapus semua foto lama (cover & galeri) jika ada foto baru
        if ($photoTable && $photoCafeIdCol && $photoUrlCol) {
          $cid = (int)$id;
          $selQ = "SELECT `".$koneksi->real_escape_string($photoUrlCol)."` FROM `".$koneksi->real_escape_string($photoTable)."` WHERE `".$koneksi->real_escape_string($photoCafeIdCol)."` = ?";
          if ($ps = $koneksi->prepare($selQ)) {
            $ps->bind_param('i', $cid);
            if ($ps->execute()) {
              $rs = $ps->get_result();
              if ($rs) {
                while ($row = $rs->fetch_assoc()) {
                  $rel = (string)($row[$photoUrlCol] ?? '');
                  if ($rel !== '') {
                    $full = __DIR__ . '/' . ltrim($rel, '/');
                    if (is_file($full)) { @unlink($full); }
                  }
                }
                $rs->free();
              }
            }
            $ps->close();
          }

          $delQ = "DELETE FROM `".$koneksi->real_escape_string($photoTable)."` WHERE `".$koneksi->real_escape_string($photoCafeIdCol)."` = ?";
          if ($pd = $koneksi->prepare($delQ)) {
            $pd->bind_param('i', $cid);
            $pd->execute();
            $pd->close();
          }
        }

        // Simpan cover baru jika diupload
        $coverUrl = null;
        if ($hasCover) {
          $coverUrl = $save_file($_FILES['cover']['tmp_name'], $_FILES['cover']['name'], 'cover');
          if ($coverUrl && $photoTable && $photoCafeIdCol && $photoUrlCol) {
            $cid = (int)$id;
            $q = "INSERT INTO `".$koneksi->real_escape_string($photoTable)."` (`$photoCafeIdCol`,`$photoUrlCol`".($photoCoverCol?",`$photoCoverCol`":'').") VALUES (?,? ,".($photoCoverCol?'?':'1').")";
            if ($ps = $koneksi->prepare($q)) {
              if ($photoCoverCol) { $one = 1; $ps->bind_param('isi', $cid, $coverUrl, $one); }
              else { $ps->bind_param('is', $cid, $coverUrl); }
              $ps->execute();
              $ps->close();
            }
          }
        }

        // Simpan galeri baru (jika ada). Jika tidak ada cover baru, foto galeri pertama akan jadi cover.
        $firstAsCover = !$coverUrl && $hasGallery;
        $firstInserted = false;
        foreach ($files as $fx) {
          if (!isset($_FILES[$fx]) || !is_uploaded_file($_FILES[$fx]['tmp_name'])) { continue; }
          $url = $save_file($_FILES[$fx]['tmp_name'], $_FILES[$fx]['name'], 'galeri');
          if ($url && $photoTable && $photoCafeIdCol && $photoUrlCol) {
            $cid = (int)$id;
            $isCover = 0;
            if ($firstAsCover && !$firstInserted) {
              $isCover = 1;
              $firstInserted = true;
            }
            $q = "INSERT INTO `".$koneksi->real_escape_string($photoTable)."` (`$photoCafeIdCol`,`$photoUrlCol`".($photoCoverCol?",`$photoCoverCol`":'').") VALUES (?,? ,".($photoCoverCol?'?':($isCover ? '1' : '0')).")";
            if ($ps = $koneksi->prepare($q)) {
              if ($photoCoverCol) { $ps->bind_param('isi', $cid, $url, $isCover); }
              else { $ps->bind_param('is', $cid, $url); }
              $ps->execute();
              $ps->close();
            }
          }
        }
      }

      header('Location: admin-cafes.php?msg=updated');
      exit;
    } else {
      $errors[] = 'Gagal mengupdate data.';
      $stmt->close();
    }
  }
}

// Prefill
$val_nama = htmlspecialchars($_POST['nama'] ?? ($cafe[$nameCol] ?? ''), ENT_QUOTES, 'UTF-8');
$val_slug = htmlspecialchars($_POST['slug'] ?? ($slugCol ? ($cafe[$slugCol] ?? '') : ''), ENT_QUOTES, 'UTF-8');
$val_lok  = htmlspecialchars($_POST['lokasi'] ?? ($locCol ? ($cafe[$locCol] ?? '') : ''), ENT_QUOTES, 'UTF-8');
$val_min  = htmlspecialchars($_POST['harga_min'] ?? ($minCol ? ($cafe[$minCol] ?? '') : ''), ENT_QUOTES, 'UTF-8');
$val_max  = htmlspecialchars($_POST['harga_max'] ?? ($maxCol ? ($cafe[$maxCol] ?? '') : ''), ENT_QUOTES, 'UTF-8');
$val_desc = htmlspecialchars($_POST['deskripsi'] ?? ($descCol ? ($cafe[$descCol] ?? '') : ''), ENT_QUOTES, 'UTF-8');
$val_fas  = htmlspecialchars($_POST['fasilitas'] ?? ($fasilCol ? ($cafe[$fasilCol] ?? '') : ''), ENT_QUOTES, 'UTF-8');
$val_menu = htmlspecialchars($_POST['menu'] ?? ($menuCol ? ($cafe[$menuCol] ?? '') : ''), ENT_QUOTES, 'UTF-8');

?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin • Edit Cafe</title>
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
        <div class="logo"><span class="logo-icon">✏️</span><h1>Edit Cafe</h1></div>
      </header>

      <section class="section">
        <?php if (!empty($errors)): ?>
          <div class="card" style="border-left:4px solid #FCA5A5;color:#991B1B;background:#FEF2F2;">
            <ul style="margin:0 0 0 16px;">
              <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <div class="card">
          <form method="post" enctype="multipart/form-data">
            <div class="form-grid">
              <div class="form-control">
                <label>Nama Cafe</label>
                <input type="text" name="nama" value="<?= $val_nama ?>" required />
              </div>
              <?php if ($slugCol): ?>
              <div class="form-control">
                <label>Slug</label>
                <input type="text" name="slug" value="<?= $val_slug ?>" required />
              </div>
              <?php endif; ?>
              <?php if ($locCol): ?>
              <div class="form-control">
                <label>Lokasi/Alamat</label>
                <input type="text" name="lokasi" value="<?= $val_lok ?>" />
              </div>
              <?php endif; ?>
              <?php if ($minCol): ?>
              <div class="form-control">
                <label>Harga Min</label>
                <input type="number" name="harga_min" value="<?= $val_min ?>" min="0" />
              </div>
              <?php endif; ?>
              <?php if ($maxCol): ?>
              <div class="form-control">
                <label>Harga Max</label>
                <input type="number" name="harga_max" value="<?= $val_max ?>" min="0" />
              </div>
              <?php endif; ?>
            </div>
            <?php if ($descCol): ?>
            <div class="form-control">
              <label>Deskripsi</label>
              <textarea name="deskripsi" rows="4"><?= $val_desc ?></textarea>
            </div>
            <?php endif; ?>
            <?php if ($fasilCol): ?>
            <div class="form-control">
              <label>Fasilitas (pisahkan dengan koma)</label>
              <input type="text" name="fasilitas" value="<?= $val_fas ?>" />
            </div>
            <?php endif; ?>
            <?php if ($menuCol): ?>
            <div class="form-control">
              <label>Menu (pisahkan dengan koma atau baris baru)</label>
              <textarea name="menu" rows="3"><?= $val_menu ?></textarea>
            </div>
            <?php endif; ?>
            <div class="form-grid">
              <div class="form-control">
                <label>Ganti Foto Cover (opsional)</label>
                <input type="file" name="cover" accept="image/*" />
              </div>
              <div class="form-control">
                <label>Upload Foto Galeri 1 (opsional)</label>
                <input type="file" name="gallery1" accept="image/*" />
              </div>
              <div class="form-control">
                <label>Upload Foto Galeri 2 (opsional)</label>
                <input type="file" name="gallery2" accept="image/*" />
              </div>
              <div class="form-control">
                <label>Upload Foto Galeri 3 (opsional)</label>
                <input type="file" name="gallery3" accept="image/*" />
              </div>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
              <a class="btn" href="admin-cafes.php">Batal</a>
              <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
          </form>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
