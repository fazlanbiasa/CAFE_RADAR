<?php
// Admin • Tambah Cafe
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

$table = detect_cafe_table($koneksi);
if (!$table) { die('Tabel cafe tidak ditemukan. Mohon buat tabel cafe terlebih dahulu.'); }

$nameCol = cafe_pick_col($koneksi, $table, ['nama','nama_cafe','name','judul','title']);
$addrCol = cafe_pick_col($koneksi, $table, ['alamat','address','lokasi']);
$minCol  = cafe_pick_col($koneksi, $table, ['harga_min','min_price','hargaMin','price_min']);
$maxCol  = cafe_pick_col($koneksi, $table, ['harga_max','max_price','hargaMax','price_max']);
$slugCol = cafe_pick_col($koneksi, $table, ['slug','nama_slug','permalink','link']);
$descCol = cafe_pick_col($koneksi, $table, ['deskripsi','description','desc']);
$fasilCol= cafe_pick_col($koneksi, $table, ['fasilitas','amenities','tags','tag']);
$menuCol = cafe_pick_col($koneksi, $table, ['menu','daftar_menu','menu_items','menu_list']);
$crtCol  = cafe_pick_col($koneksi, $table, ['created_at','dibuat','tanggal_buat']);

// Deteksi tabel foto jika tersedia
$photoTable = detect_cafe_table($koneksi); // default to same detect, we will try explicit names below
// Lebih spesifik untuk foto
foreach (['cafe_photos','photos','cafe_fotos','tb_cafe_photos','tbl_cafe_photos'] as $pt) {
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

$err = '';$ok='';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nama = trim($_POST['nama'] ?? '');
  $alamat = trim($_POST['alamat'] ?? '');
  $harga_min = isset($_POST['harga_min']) && $_POST['harga_min'] !== '' ? (int)$_POST['harga_min'] : null;
  $harga_max = isset($_POST['harga_max']) && $_POST['harga_max'] !== '' ? (int)$_POST['harga_max'] : null;
  $deskripsi = trim($_POST['deskripsi'] ?? '');
  $fasilitas = trim($_POST['fasilitas'] ?? '');
  $menu      = trim($_POST['menu'] ?? '');
  $slugIn   = trim($_POST['slug'] ?? '');

  if ($nama === '') {
    $err = 'Nama cafe wajib diisi';
  } else {
    // Validasi file: cover wajib 1 gambar; galeri minimal 1 gambar
    $coverOk = isset($_FILES['cover']) && is_uploaded_file($_FILES['cover']['tmp_name']);
    $galleryCount = 0;
    if (!empty($_FILES['gallery']['name']) && is_array($_FILES['gallery']['name'])) {
      foreach ($_FILES['gallery']['name'] as $i => $n) {
        if (isset($_FILES['gallery']['tmp_name'][$i]) && is_uploaded_file($_FILES['gallery']['tmp_name'][$i])) { $galleryCount++; }
      }
    }
    if (!$coverOk) {
      $err = 'Foto tampilan depan wajib diunggah.';
    } elseif ($galleryCount < 1) {
      $err = 'Galeri foto minimal 1 gambar.';
    }

    // buat slug/folder name dari nama jika tidak diisi
    $slug = $slugIn !== '' ? $slugIn : strtolower(preg_replace('/[^a-z0-9\-]+/','', str_replace(' ','-', iconv('UTF-8','ASCII//TRANSLIT',$nama))));

    // Build dynamic columns/values based on available columns
    $cols = [];$phs = [];$vals = [];$types='';
    if ($nameCol) { $cols[] = "`$nameCol`"; $phs[]='?'; $vals[]=$nama; $types.='s'; }
    if ($addrCol) { $cols[] = "`$addrCol`"; $phs[]='?'; $vals[]=$alamat; $types.='s'; }
    if ($minCol)  { $cols[] = "`$minCol`";  $phs[]='?'; $vals[]=$harga_min; $types.='i'; }
    if ($maxCol)  { $cols[] = "`$maxCol`";  $phs[]='?'; $vals[]=$harga_max; $types.='i'; }
    if ($descCol) { $cols[] = "`$descCol`"; $phs[]='?'; $vals[]=$deskripsi; $types.='s'; }
    if ($fasilCol){ $cols[] = "`$fasilCol`"; $phs[]='?'; $vals[]=$fasilitas; $types.='s'; }
    if ($menuCol){  $cols[] = "`$menuCol`";  $phs[]='?'; $vals[]=$menu;      $types.='s'; }
    if ($slugCol) { $cols[] = "`$slugCol`"; $phs[]='?'; $vals[]=$slug; $types.='s'; }

    if (!$err && empty($cols)) {
      $err = 'Tidak ada kolom yang dapat diisi pada tabel cafe.';
    } elseif (!$err) {
      $sql = "INSERT INTO `".$koneksi->real_escape_string($table)."` (".implode(',', $cols).") VALUES (".implode(',', $phs).")";
      $stmt = $koneksi->prepare($sql);
      if ($stmt) {
        // perbaiki types untuk nilai NULL (gunakan s/i tetapi set null via bind_param masih ok jika menggunakan nulls?)
        // Jika ada int null, bind_param mengharuskan nilai numeric atau null. Itu diperbolehkan.
        $stmt->bind_param($types, ...$vals);
        if ($stmt->execute()) {
          $newId = $koneksi->insert_id;
          // Proses upload file - folder pakai nama/slug cafe agar mudah diakses public
          $folderName = $slug !== '' ? $slug : ('cafe-'.$newId);
          $baseDir = __DIR__ . '/uploads/cafes/'. $folderName;
          if (!is_dir($baseDir)) { @mkdir($baseDir, 0777, true); }

          // helper simpan
          $saved = [];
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

          // Simpan cover
          $coverUrl = $save_file($_FILES['cover']['tmp_name'], $_FILES['cover']['name'], 'cover');
          if ($coverUrl && $photoTable && $photoCafeIdCol && $photoUrlCol) {
            $q = "INSERT INTO `".$koneksi->real_escape_string($photoTable)."` (`$photoCafeIdCol`,`$photoUrlCol`".($photoCoverCol?",`$photoCoverCol`":'').") VALUES (?,?,".($photoCoverCol?'?':'1').")";
            if ($ps = $koneksi->prepare($q)) {
              if ($photoCoverCol) { $one = 1; $ps->bind_param('isi', $newId, $coverUrl, $one); }
              else { $ps->bind_param('is', $newId, $coverUrl); }
              $ps->execute(); $ps->close();
            }
          }

          // Simpan galeri (minimal 1 valid file sudah divalidasi)
          if (!empty($_FILES['gallery']['name']) && is_array($_FILES['gallery']['name'])) {
            foreach ($_FILES['gallery']['name'] as $i => $n) {
              if (!isset($_FILES['gallery']['tmp_name'][$i]) || !is_uploaded_file($_FILES['gallery']['tmp_name'][$i])) continue;
              $url = $save_file($_FILES['gallery']['tmp_name'][$i], $_FILES['gallery']['name'][$i], 'galeri');
              if ($url && $photoTable && $photoCafeIdCol && $photoUrlCol) {
                $q2 = "INSERT INTO `".$koneksi->real_escape_string($photoTable)."` (`$photoCafeIdCol`,`$photoUrlCol`".($photoCoverCol?",`$photoCoverCol`":'').") VALUES (?,? ,".($photoCoverCol?'?':'0').")";
                if ($ps2 = $koneksi->prepare($q2)) {
                  if ($photoCoverCol) { $zero = 0; $ps2->bind_param('isi', $newId, $url, $zero); }
                  else { $ps2->bind_param('is', $newId, $url); }
                  $ps2->execute(); $ps2->close();
                }
              }
            }
          }

          // Simpan foto tambahan tunggal (opsional)
          if (isset($_FILES['extra_photo']) && is_uploaded_file($_FILES['extra_photo']['tmp_name'])) {
            $exUrl = $save_file($_FILES['extra_photo']['tmp_name'], $_FILES['extra_photo']['name'], 'extra');
            if ($exUrl && $photoTable && $photoCafeIdCol && $photoUrlCol) {
              $q3 = "INSERT INTO `".$koneksi->real_escape_string($photoTable)."` (`$photoCafeIdCol`,`$photoUrlCol`".($photoCoverCol?",`$photoCoverCol`":'').") VALUES (?,? ,".($photoCoverCol?'?':'0').")";
              if ($ps3 = $koneksi->prepare($q3)) {
                if ($photoCoverCol) { $zero2 = 0; $ps3->bind_param('isi', $newId, $exUrl, $zero2); }
                else { $ps3->bind_param('is', $newId, $exUrl); }
                $ps3->execute(); $ps3->close();
              }
            }
          }

          header('Location: admin-cafes.php?msg=added');
          exit;
        } else { $err = 'Gagal menyimpan data cafe.'; }
        $stmt->close();
      } else { $err = 'Gagal menyiapkan query.'; }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin • Tambah Cafe</title>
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
        <a class="active" href="admin-cafe-add.php"><span>➕</span> Tambah Cafe</a>
        <a href="admin-cafes.php"><span>🏪</span> Cafe</a>
        <a href="logout.php"><span>🚪</span> Logout</a>
      </nav>
    </aside>
    <main class="main">
      <header class="header">
        <div class="logo"><span class="logo-icon">➕</span><h1>Tambah Cafe</h1></div>
        <div></div>
      </header>

      <section class="section" style="max-width:720px;">
        <?php if ($err): ?>
          <div class="badge" style="background:#FEF2F2;color:#991B1B;border-color:#FCA5A5;"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>
        <div class="card">
          <form method="post" enctype="multipart/form-data">
            <div style="display:flex;flex-direction:column;gap:12px;">
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Nama Cafe</span>
                <input type="text" name="nama" required placeholder="cth: Kopi Nusantara" style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;">
              </label>
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Slug (opsional)</span>
                <input type="text" name="slug" placeholder="cth: kopi-nusantara" style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;">
              </label>
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Alamat</span>
                <input type="text" name="alamat" placeholder="cth: Jl. Merdeka No. 1" style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;">
              </label>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <label style="display:flex;flex-direction:column;gap:6px;">
                  <span>Harga Min (opsional)</span>
                  <input type="number" name="harga_min" min="0" step="1" placeholder="15000" style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;">
                </label>
                <label style="display:flex;flex-direction:column;gap:6px;">
                  <span>Harga Max (opsional)</span>
                  <input type="number" name="harga_max" min="0" step="1" placeholder="45000" style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;">
                </label>
              </div>
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Deskripsi (opsional)</span>
                <textarea name="deskripsi" rows="4" style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;"></textarea>
              </label>
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Fasilitas (opsional) — pisahkan dengan koma, cth: WiFi, AC, Parkir</span>
                <input type="text" name="fasilitas" placeholder="WiFi, AC, Parkir" style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;">
              </label>
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Menu (opsional) — pisahkan dengan koma atau baris baru</span>
                <textarea name="menu" rows="3" placeholder="Kopi Hitam, Cappuccino, Latte\nRoti Bakar, Donat" style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;"></textarea>
              </label>
              <div style="height:1px;background:var(--border);"></div>
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Foto Tampilan Depan (cover)</span>
                <input type="file" name="cover" accept="image/*" required />
              </label>
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Galeri Foto (minimal 1 gambar)</span>
                <input type="file" name="gallery[]" accept="image/*" multiple required />
              </label>
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Foto Tambahan (opsional)</span>
                <input type="file" name="extra_photo" accept="image/*" />
              </label>
              <div style="display:flex;gap:10px;justify-content:flex-end;">
                <a class="btn btn-outline" href="admin-cafes.php">Batal</a>
                <button class="btn btn-primary" type="submit">Simpan</button>
              </div>
            </div>
          </form>
        </div>
      </section>
    </main>
  </div>
</body>
</html>
