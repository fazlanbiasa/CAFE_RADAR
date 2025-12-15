<?php
// Simple Detail Cafe: menampilkan gambar dan detail utama
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__.'/config/koneksi.php';

// Handler AJAX: Simpan ulasan (gabungan dari submit_review.php)
if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  header('Content-Type: application/json');
  $user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
  // Tentukan nama tampilan user dari session
  $respName = 'Pengguna';
  foreach (['username','name','nama','full_name','user_name'] as $k) {
    if (!empty($_SESSION[$k])) { $respName = (string)$_SESSION[$k]; break; }
  }
  if ($user_id <= 0) {
    http_response_code(401);
    echo json_encode(['success'=>false,'message'=>'Anda harus login untuk mengirim ulasan']);
    exit;
  }
  $cafe_id = isset($_POST['cafe_id']) ? intval($_POST['cafe_id']) : 0;
  $bintang  = isset($_POST['bintang']) ? intval($_POST['bintang']) : 0;
  $ulasan   = isset($_POST['ulasan']) ? trim((string)$_POST['ulasan']) : '';
  if ($cafe_id <= 0) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'ID kafe tidak valid']); exit; }
  if ($bintang < 1 || $bintang > 5) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Rating bintang tidak valid']); exit; }
  if (mb_strlen($ulasan) < 5) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Komentar minimal 5 karakter']); exit; }
  // simpan ke tabel reviews (rating, komentar)
  $sql = "INSERT INTO reviews (cafe_id, user_id, rating, komentar, created_at) VALUES (?,?,?,?,NOW())";
  if (!$st = $koneksi->prepare($sql)) { http_response_code(500); echo json_encode(['success'=>false,'message'=>'Gagal menyiapkan query','db_error'=>$koneksi->error]); exit; }
  $st->bind_param('iiis', $cafe_id, $user_id, $bintang, $ulasan);
  if ($st->execute()) {
    $insert_id = $st->insert_id;
    echo json_encode([
      'success'=>true,
      'message'=>'Komentar berhasil dikirim',
      'data'=>[
        'id'=>$insert_id,
        'cafe_id'=>$cafe_id,
        'user_id'=>$user_id,
        'username'=>$respName,
        'bintang'=>$bintang,
        'ulasan'=>$ulasan,
        'created_at'=>date('Y-m-d H:i:s')
      ]
    ]);
  } else {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Gagal menyimpan ulasan','db_error'=>$koneksi->error]);
  }
  $st->close();
  exit;
}

function resolveCafeTable($mysqli){
  foreach(['cafes','cafe','kafe','tb_cafe','tbl_cafe','data_cafe'] as $t){
    $s=$mysqli->real_escape_string($t);
    $r=$mysqli->query("SHOW TABLES LIKE '".$s."'");
    if($r && $r->num_rows>0){ if($r)$r->free(); return $t; }
    if($r)$r->free();
  }
  return null;
}
function pickCol($mysqli,$table,$cands){
  $cols=[]; if($rs=$mysqli->query("DESCRIBE `".$mysqli->real_escape_string($table)."`")){ while($row=$rs->fetch_assoc()){ $cols[]=$row['Field']; } $rs->free(); }
  foreach($cands as $c){ if(in_array($c,$cols,true)) return $c; }
  return $cands[0]??null;
}

$tbl = resolveCafeTable($koneksi);
$idCol   = $tbl? pickCol($koneksi,$tbl,['id','id_cafe','cafe_id','kode','kode_cafe']):'id';
$nameCol = $tbl? pickCol($koneksi,$tbl,['nama','nama_cafe','name','judul','title']):'nama';
$slugCol = $tbl? pickCol($koneksi,$tbl,['slug','nama_slug','permalink','link']):'slug';
$locCol  = $tbl? pickCol($koneksi,$tbl,['lokasi','alamat','address']):'lokasi';
$descCol = $tbl? pickCol($koneksi,$tbl,['deskripsi','description','desc']):'deskripsi';
$minCol  = $tbl? pickCol($koneksi,$tbl,['harga_min','min_price','hargaMin','price_min']):'harga_min';
$maxCol  = $tbl? pickCol($koneksi,$tbl,['harga_max','max_price','hargaMax','price_max']):'harga_max';
$telCol   = $tbl? pickCol($koneksi,$tbl,['telepon','phone','kontak']):'telepon';
$fasilCol = $tbl? pickCol($koneksi,$tbl,['fasilitas','amenities','tags','tag']):'fasilitas';
$menuCol  = $tbl? pickCol($koneksi,$tbl,['menu','daftar_menu','menu_items','menu_list']):'menu';
$openCol  = $tbl? pickCol($koneksi,$tbl,['jam_buka','open_time','buka','waktu_buka']):'jam_buka';
$closeCol = $tbl? pickCol($koneksi,$tbl,['jam_tutup','close_time','tutup','waktu_tutup']):'jam_tutup';
$hoursCol = $tbl? pickCol($koneksi,$tbl,['jam','jam_operasional','operasional']):'jam';

function getCafe($key){
  global $koneksi,$tbl,$idCol,$slugCol;
  if(!$tbl || $key==='') return null;
  $row=null;
  if(is_numeric($key)){
    $sql="SELECT * FROM `{$tbl}` WHERE `{$idCol}`=? LIMIT 1"; if($st=$koneksi->prepare($sql)){ $iid=intval($key); $st->bind_param('i',$iid); $st->execute(); $rs=method_exists($st,'get_result')?$st->get_result():null; $row=$rs?$rs->fetch_assoc():null; $st->close(); }
  }
  if(!$row){ $sql="SELECT * FROM `{$tbl}` WHERE `{$slugCol}`=? LIMIT 1"; if($st=$koneksi->prepare($sql)){ $s=(string)$key; $st->bind_param('s',$s); $st->execute(); $rs=method_exists($st,'get_result')?$st->get_result():null; $row=$rs?$rs->fetch_assoc():null; $st->close(); } }
  return $row;
}

$id = trim((string)($_GET['id']??''));
$slug = trim((string)($_GET['slug']??''));
$cafe = null; $cafeId = 0;
if($tbl){ $row = getCafe($slug!==''?$slug:$id); if($row){ $cafe=$row; $cafeId=(int)($row[$idCol]??0); } }

$isLoggedIn = isset($_SESSION['user_id']) && $_SESSION['user_id'] !== '';
$isAdmin = isset($_SESSION['role']) && strtolower((string)$_SESSION['role']) === 'admin';
// Ambil nama/email user dari session jika tersedia
$userName = '';
$userEmail = '';
if ($isLoggedIn) {
  foreach (['username','name','nama','full_name','user_name'] as $k) {
    if (!empty($_SESSION[$k])) { $userName = (string)$_SESSION[$k]; break; }
  }
  foreach (['email','user_email'] as $k) {
    if (!empty($_SESSION[$k])) { $userEmail = (string)$_SESSION[$k]; break; }
  }
}

// Photos: table or uploads folder
$hero=''; $gallery=[];
$photoTbl=null; foreach(['cafe_photos','photos','cafe_fotos','tb_cafe_photos','tbl_cafe_photos'] as $pt){ $s=$koneksi->real_escape_string($pt); $r=$koneksi->query("SHOW TABLES LIKE '".$s."'"); if($r && $r->num_rows>0){ $photoTbl=$pt; $r->free(); break; } if($r)$r->free(); }
if($photoTbl && $cafe){
  $phCafeId = pickCol($koneksi,$photoTbl,['cafe_id','id_cafe','cafeId']);
  $phUrl    = pickCol($koneksi,$photoTbl,['url','path','gambar','image']);
  $phCover  = pickCol($koneksi,$photoTbl,['is_cover','cover','isCover']);
  $order = $phCover?" ORDER BY `".$koneksi->real_escape_string($phCover)."` DESC":"";
  $sql="SELECT * FROM `".$koneksi->real_escape_string($photoTbl)."` WHERE `".$koneksi->real_escape_string($phCafeId)."`=?".$order." LIMIT 12";
  if($st=$koneksi->prepare($sql)){ $st->bind_param('i',$cafeId); if($st->execute()){ $rs=method_exists($st,'get_result')?$st->get_result():null; if($rs){ while($r=$rs->fetch_assoc()){ if(!empty($r[$phUrl])) $gallery[]=$r[$phUrl]; } } } $st->close(); }
  if(!empty($gallery)) $hero=$gallery[0];
}
if(empty($gallery) && $cafe){
  $slugVal = (string)($cafe[$slugCol]??'');
  if($slugVal!==''){
    $dir=__DIR__.'/uploads/cafes/'.$slugVal;
    if(is_dir($dir)){
      foreach(['jpg','jpeg','png','webp'] as $ext){ $p=$dir.'/1.'.$ext; if(file_exists($p)){ $hero='uploads/cafes/'.$slugVal.'/1.'.$ext; break; } }
      for($i=1;$i<=6;$i++){ foreach(['jpg','jpeg','png','webp'] as $ext){ $p=$dir.'/'.$i.'.'.$ext; if(file_exists($p)){ $gallery[]='uploads/cafes/'.$slugVal.'/'.$i.'.'.$ext; break; } } }
    }
  }
}
if($hero==='') $hero = (string)($cafe['gambar'] ?? '');
// Siapkan dua foto galeri (selain hero) jika ada
$thumbs = [];
foreach ($gallery as $g) { if ($g !== $hero) { $thumbs[] = $g; if (count($thumbs) >= 2) break; } }
// Hitung harga min/max sekali untuk digunakan di beberapa tempat
$minVal = isset($cafe[$minCol]) ? (int)$cafe[$minCol] : null;
$maxVal = isset($cafe[$maxCol]) ? (int)$cafe[$maxCol] : null;

$v1=@filemtime(__DIR__.'/modern-style.css'); $v2=@filemtime(__DIR__.'/detail-style.css');
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo htmlspecialchars(($cafe[$nameCol]??'Detail Cafe').' - Cafe Radar'); ?></title>
<link rel="stylesheet" href="modern-style.css?v=<?php echo intval($v1?:time()); ?>">
<link rel="stylesheet" href="detail-style.css?v=<?php echo intval($v2?:time()); ?>">
<link rel="stylesheet" href="detail-simple-override.css?v=<?php echo time(); ?>">
<style>
  /* Favorit: ikon + teks, bentuk tetap, beda warna pada ikon saja */
  .fav-toggle{display:inline-flex;align-items:center;gap:8px;padding:6px 8px;border-radius:10px;cursor:pointer;color:#FFFFFF;background:transparent;border:0}
  .fav-toggle:hover{background:rgba(255,255,255,.08)}
  .fav-toggle .icon{font-size:14px;color:#FFFFFF}
  .fav-toggle.active .icon{color:#DC2626}
</style>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<!-- overrides moved to CSS file -->
</head>
<body>
  <header class="navbar">
    <div class="container">
      <a class="logo" href="tampilan-awal.php">
        <i class="fa-solid fa-mug-hot"></i>
        <span>Cafe Radar</span>
      </a>
      <div class="nav-right">
        <a class="nav-btn" href="tampilan-awal.php">
          <i class="fa-solid fa-house"></i>
          <span>Beranda</span>
        </a>
        <a class="nav-btn" href="list-cafe-favorit.php" title="Kafe Favorit">
          <i class="fa-solid fa-heart"></i>
          <span>Favorit</span>
        </a>
      </div>
    </div>
  </header>
  <main class="cafe-detail-section">
  <div class="container">
    <?php if(!$cafe): ?>
      <div class="empty-state">
        <h2>Data Kafe Tidak Ditemukan</h2>
        <p><a href="tampilan-awal.php">Kembali ke Beranda</a></p>
      </div>
    <?php else: ?>
    <header class="hero-detail" style="background: linear-gradient(180deg, rgba(0,0,0,.35), rgba(0,0,0,.35)), url('<?php echo htmlspecialchars($hero?:'https://placehold.co/1200x500?text=Foto+Kafe'); ?>') center/cover no-repeat;">
      <div class="container" style="padding: 40px 16px;">
        <h1 class="hero-title"><?php echo htmlspecialchars($cafe[$nameCol]??'Kafe'); ?></h1>
        <div style="margin-top:12px; display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
          <a class="btn btn-outline" href="tampilan-awal.php">← Kembali</a>
          <?php $telVal = isset($cafe[$telCol]) ? trim((string)$cafe[$telCol]) : ''; if ($telVal !== ''): ?>
            <a class="btn btn-primary" href="tel:<?php echo htmlspecialchars($telVal); ?>"><i class="fa-solid fa-phone"></i> Hubungi</a>
          <?php endif; ?>
          <?php $currentUserId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0; ?>
          <span id="btn-favorite" class="fav-toggle" data-cafe-id="<?php echo intval($cafeId); ?>" data-user-id="<?php echo $currentUserId; ?>">
            <i class="fa-regular fa-heart icon"></i> <span>Tambah ke Favorit</span>
          </span>
        </div>
      </div>
    </header>

    <div class="cafe-detail-container">
      <div class="cafe-detail-image">
        <img src="<?php echo htmlspecialchars($hero?:'https://placehold.co/960x540?text=Foto+Kafe'); ?>" alt="<?php echo htmlspecialchars($cafe[$nameCol]??'Kafe'); ?>" loading="eager" fetchpriority="high">
        <div class="photo-gallery">
          <div class="gallery-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;align-items:start;">
            <?php
              // tampilkan tepat dua slot
              $slot1 = $thumbs[0] ?? ($hero ?: 'https://placehold.co/600x400?text=Foto');
              $slot2 = $thumbs[1] ?? 'https://placehold.co/600x400?text=Foto';
              foreach ([$slot1,$slot2] as $ph): ?>
                <div class="gallery-item" style="border-radius:12px;">
                  <img class="lightbox-trigger" src="<?php echo htmlspecialchars($ph); ?>" alt="Foto Kafe" loading="lazy" data-large="<?php echo htmlspecialchars($ph); ?>" style="width:100%;height:auto;display:block;">
                </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="cafe-detail-info">
        <div class="cafe-detail-header">
          <h2 class="cafe-detail-name"><?php echo htmlspecialchars($cafe[$nameCol]??'Kafe'); ?></h2>
          <?php if(!empty($cafe[$locCol])): ?>
            <div class="cafe-detail-location"><i class="fas fa-map-marker-alt"></i> <span><?php echo htmlspecialchars($cafe[$locCol]); ?></span></div>
          <?php endif; ?>
        </div>
        <div class="cafe-detail-pricing">
          <?php if($minVal!==null && $maxVal!==null && $maxVal>=$minVal): ?>
            <div class="price-range"><span class="price">Rp<?php echo number_format($minVal,0,',','.'); ?> - Rp<?php echo number_format($maxVal,0,',','.'); ?></span></div>
          <?php elseif($minVal!==null): ?>
            <div class="price-range"><span class="price">mulai dari Rp<?php echo number_format($minVal,0,',','.'); ?></span></div>
          <?php endif; ?>
        </div>
        <div class="cafe-detail-rating" style="margin-top:8px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <span id="avg-stars" aria-hidden="true"></span>
          <strong id="avg-score" style="color:#111827;">-</strong>
          <small id="avg-count" class="muted" style="color:#6B7280;">0 komentar</small>
        </div>
        <?php if(!empty($cafe[$descCol])): ?>
          <div class="cafe-detail-description"><h3><i class="fa-solid fa-circle-info"></i> Deskripsi</h3><p><?php echo nl2br(htmlspecialchars($cafe[$descCol])); ?></p></div>
        <?php endif; ?>

        <?php
          $fasil = isset($cafe[$fasilCol])?(string)$cafe[$fasilCol]:'';
          $tags = array_filter(array_map('trim',explode(',',$fasil)));
        ?>
        <?php if(!empty($tags)): ?>
          <div class="cafe-detail-facilities" style="margin-top:12px;">
            <h3><i class="fa-solid fa-screwdriver-wrench"></i> Fasilitas</h3>
            <div class="cafe-tags">
              <?php foreach($tags as $tg): ?><span class="tag"><?php echo htmlspecialchars($tg); ?></span><?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php
          $menuRaw = isset($cafe[$menuCol]) ? (string)$cafe[$menuCol] : '';
          $menus = array_filter(array_map('trim', preg_split('/[,\n]+/',$menuRaw)));
        ?>
        <?php if(!empty($menus)): ?>
          <div class="cafe-detail-menu" style="margin-top:12px;">
            <h3><i class="fa-solid fa-utensils"></i> Menu</h3>
            <ul style="margin:0;padding-left:18px;line-height:1.7;">
              <?php foreach($menus as $m): ?>
                <li><i class="fa-solid fa-circle-dot" style="font-size:10px;margin-right:8px;color:#9CA3AF;"></i><?php echo htmlspecialchars($m); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <?php
          $openTxt  = isset($cafe[$openCol]) ? trim((string)$cafe[$openCol]) : '';
          $closeTxt = isset($cafe[$closeCol]) ? trim((string)$cafe[$closeCol]) : '';
          $hoursTxt = isset($cafe[$hoursCol]) ? trim((string)$cafe[$hoursCol]) : '';
        ?>
        <?php if($openTxt !== '' || $closeTxt !== '' || $hoursTxt !== ''): ?>
          <div class="cafe-detail-hours" style="margin-top:12px;">
            <h3><i class="fa-regular fa-clock"></i> Jam Operasional</h3>
            <?php if($openTxt !== '' || $closeTxt !== ''): ?>
              <p style="margin:0;"><i class="fa-solid fa-door-open" style="margin-right:6px;color:#10B981;"></i>Buka: <?php echo htmlspecialchars($openTxt ?: '-'); ?> &nbsp;–&nbsp; <i class="fa-solid fa-door-closed" style="margin:0 6px;color:#EF4444;"></i>Tutup: <?php echo htmlspecialchars($closeTxt ?: '-'); ?></p>
            <?php endif; ?>
            <?php if($hoursTxt !== ''): ?>
              <div style="margin-top:6px;white-space:pre-line;">&nbsp;&nbsp;<?php echo nl2br(htmlspecialchars($hoursTxt)); ?></div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <!-- Form komentar sederhana -->
    <section class="reviews-simple comment-column" style="margin-top:20px;">
      <?php if(!$isLoggedIn): ?>
        <div class="notification" style="background:#FFF7ED;border:1px solid #FED7AA;color:#7C2D12;border-radius:10px;display:flex;align-items:center;gap:10px;margin-bottom:12px;">
          <i class="fa-solid fa-lock"></i>
          <div>
            <strong>Login diperlukan</strong>
            <div style="font-size:13px;color:#7C2D12;opacity:.9;">Silakan login untuk mengirim komentar.</div>
          </div>
          <a class="btn btn-outline" href="login.php" style="margin-left:auto;">Login</a>
        </div>
      <?php endif; ?>
      <div class="reviews-header">
        <div class="avatar">💬</div>
        <div class="title-wrap">
          <h3>Kolom Komentar</h3>
          <small>Bagikan pengalaman dan pendapat Anda di sini</small>
        </div>
      </div>
      <form method="post" action="#" id="review-form" data-logged="<?= $isLoggedIn ? '1' : '0' ?>">
        <?php $dis = ''; // izinkan ketik/klik meski belum login; submit tetap diblokir JS ?>
        <?php if ($isLoggedIn): ?>
          <div class="form-control" style="display:flex;align-items:center;gap:8px;">
            <div class="avatar">👤</div>
            <div>
              <div style="font-weight:600;line-height:1.2;">Mengirim sebagai: <?= htmlspecialchars($userName !== '' ? $userName : 'Pengguna') ?></div>
              <?php if ($userEmail !== ''): ?><small style="color:#6B7280;"><?= htmlspecialchars($userEmail) ?></small><?php endif; ?>
            </div>
          </div>
          <input type="hidden" name="nama" value="<?= htmlspecialchars($userName !== '' ? $userName : 'Pengguna') ?>">
          <?php if ($userEmail !== ''): ?><input type="hidden" name="email" value="<?= htmlspecialchars($userEmail) ?>"><?php endif; ?>
        <?php else: ?>
          <!-- Saat belum login, tidak perlu input nama/email (submit diblokir) -->
        <?php endif; ?>
        <div class="form-control" style="margin-top:10px;">
          <label>Rating</label>
          <div class="stars" id="review-stars" data-value="0">
            <button type="button" class="star" data-val="1">★</button>
            <button type="button" class="star" data-val="2">★</button>
            <button type="button" class="star" data-val="3">★</button>
            <button type="button" class="star" data-val="4">★</button>
            <button type="button" class="star" data-val="5">★</button>
          </div>
          <input type="hidden" name="bintang" id="bintang-input" value="0">
        </div>
        <div class="form-control" style="margin-top:10px;">
          <label>Kolom Komentar</label>
          <textarea name="ulasan" rows="4" placeholder="Tulis di Kolom Komentar..." style="width:100%"></textarea>
        </div>
        <div class="actions" style="margin-top:12px;display:flex;gap:10px;justify-content:flex-end;">
          <button type="submit" class="btn btn-primary">Kirim Komentar</button>
        </div>
      </form>
      <div id="reviews-feed" class="reviews-feed" data-cafe-id="<?= intval($cafeId) ?>" data-user-id="<?= isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0 ?>" style="margin-top:16px;">
        <div class="feed-header">
          <h3>Kolom Komentar</h3>
          <small id="reviews-count" class="muted">Memuat...</small>
        </div>
        <div id="reviews-empty" class="empty">Belum ada komentar. Jadilah yang pertama!</div>
        <div id="reviews-list" class="list"></div>
      </div>
    </section>
    <?php endif; ?>
  </div>
</main>

<script>
(function(){
  const imgs=document.querySelectorAll('.lightbox-trigger'); if(!imgs.length) return;
  const overlay=document.createElement('div'); overlay.style.cssText='position:fixed;inset:0;background:rgba(0,0,0,.8);display:none;align-items:center;justify-content:center;z-index:2000;padding:16px;';
  const fig=document.createElement('img'); fig.style.cssText='max-width:90vw;max-height:85vh;border-radius:12px;box-shadow:0 12px 36px rgba(0,0,0,.45)';
  overlay.appendChild(fig); overlay.addEventListener('click',()=>overlay.style.display='none'); document.body.appendChild(overlay);
  imgs.forEach(im=> im.addEventListener('click',()=>{ fig.src=im.dataset.large||im.src; overlay.style.display='flex'; }));
})();

(function(){
  const btn = document.getElementById('btn-share-simple');
  if (!btn) return;
  btn.addEventListener('click', async ()=>{
    const url = location.href;
    const title = document.title || 'Cafe Radar';
    try{
      if (navigator.share) { await navigator.share({ title, url }); return; }
    }catch(e){}
    try{
      await navigator.clipboard.writeText(url);
      btn.textContent = 'Tautan Disalin';
      setTimeout(()=>{ btn.innerHTML = '<i class="fa-solid fa-share-alt"></i> Bagikan'; }, 1200);
    }catch(e){
      alert(url);
    }
  });
})();

(function(){
  const starsWrap = document.getElementById('review-stars');
  const input = document.getElementById('bintang-input');
  if (!starsWrap || !input) return;
  const stars = Array.from(starsWrap.querySelectorAll('.star'));
  function setActive(n){ stars.forEach((s,i)=> s.classList.toggle('active', i < n)); }
  stars.forEach(st=>{
    st.addEventListener('click',()=>{ const v = parseInt(st.dataset.val||'0'); input.value = String(v); setActive(v); });
  });
})();

(function(){
  const form = document.querySelector('.reviews-simple form');
  if (!form) return;
  const isLogged = (form.getAttribute('data-logged') === '1');
  const feed = document.getElementById('reviews-feed');
  const cafeId = feed ? parseInt(feed.getAttribute('data-cafe-id')||'0') : 0;
  const submitBtn = form.querySelector('button[type="submit"]');
  let submitting = false;
  function setLoading(on){
    if (!submitBtn) return;
    if (on){
      submitBtn.dataset.prevText = submitBtn.textContent || 'Kirim Komentar';
      submitBtn.textContent = 'Mengirim...';
      submitBtn.disabled = true;
      submitBtn.setAttribute('aria-busy','true');
    } else {
      submitBtn.textContent = submitBtn.dataset.prevText || 'Kirim Komentar';
      submitBtn.disabled = false;
      submitBtn.removeAttribute('aria-busy');
    }
  }
  function showError(el,msg){
    if (!el) return; el.classList.add('invalid');
    let e = el.parentElement.querySelector('.error-text');
    if (!e){ e = document.createElement('div'); e.className='error-text'; el.parentElement.appendChild(e); }
    e.textContent = msg;
  }
  function clearError(el){ if (!el) return; el.classList.remove('invalid'); const e = el.parentElement.querySelector('.error-text'); if (e) e.textContent=''; }
  function showLoginPrompt(){
    // overlay
    const ov = document.createElement('div');
    ov.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;z-index:2200;padding:16px;';
    // card
    const card = document.createElement('div');
    card.style.cssText = 'width:min(440px,92vw);background:#fff;border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.25);overflow:hidden;border:1px solid rgba(0,0,0,.06);';
    // header bar
    const head = document.createElement('div');
    head.style.cssText = 'background:linear-gradient(135deg, #A8682A, #7A5636);color:#fff;padding:14px 16px;font-weight:600;display:flex;align-items:center;gap:10px;';
    head.innerHTML = '<i class="fa-solid fa-lock"></i> Perlu Login';
    // content
    const body = document.createElement('div');
    body.style.cssText = 'padding:16px; color:#374151;';
    body.innerHTML = '<p style="margin:0 0 10px 0;line-height:1.6;">Anda harus login terlebih dahulu untuk mengirim ulasan. Silakan login untuk melanjutkan.</p>';
    // actions
    const actions = document.createElement('div');
    actions.style.cssText = 'display:flex;gap:10px;justify-content:flex-end;padding:0 16px 16px;';
    const btnClose = document.createElement('button');
    btnClose.className = 'btn btn-outline';
    btnClose.textContent = 'Tutup';
    btnClose.addEventListener('click', ()=> document.body.removeChild(ov));
    const btnLogin = document.createElement('a');
    btnLogin.className = 'btn btn-primary';
    btnLogin.textContent = 'Login Sekarang';
    btnLogin.href = 'login.php';
    actions.append(btnClose, btnLogin);
    card.append(head, body, actions);
    ov.append(card);
    ov.addEventListener('click', (e)=>{ if(e.target===ov) document.body.removeChild(ov); });
    document.body.appendChild(ov);
  }
  form.addEventListener('submit', async (ev)=>{
    ev.preventDefault();
    if (!isLogged) { showLoginPrompt(); return; }
    if (submitting) return;
    let ok = true;
    const ulasan = form.querySelector('textarea[name="ulasan"]');
    const rating = form.querySelector('input[name="bintang"]');
    clearError(ulasan);
    if (!ulasan || ulasan.value.trim().length < 5){ ok=false; showError(ulasan,'Komentar minimal 5 karakter'); }
    if (!rating || parseInt(rating.value||'0') < 1){ ok=false; alert('Pilih rating bintang'); }
    if (!ok) return;
    if (!cafeId) { alert('ID kafe tidak valid'); return; }
    try{
      submitting = true; setLoading(true);
      const fd = new FormData();
      fd.append('cafe_id', String(cafeId));
      fd.append('bintang', String(parseInt(rating.value||'0')));
      fd.append('ulasan', String(ulasan.value||''));
      const res = await fetch(location.pathname + location.search, { method:'POST', body: fd });
      const ct = (res.headers.get('Content-Type')||'').toLowerCase();
      const isJson = ct.includes('application/json');
      const data = isJson ? await res.json().catch(()=>null) : null;
      const rawText = data ? '' : await res.text().catch(()=> '');
      console.log('Submit review response:', { status: res.status, ok: res.ok, contentType: ct, data, rawText });
      if (data && data.success){
        // reset form
        ulasan.value = '';
        rating.value = '0';
        const starsWrap = document.getElementById('review-stars');
        if (starsWrap){ Array.from(starsWrap.querySelectorAll('.star')).forEach(s=>s.classList.remove('active')); }
        if (data.data && typeof window.addReviewItem === 'function') {
          window.addReviewItem(data.data);
        } else if (typeof window.loadReviews === 'function') {
          window.loadReviews();
        }
      } else {
        const msg = (data && data.message) ? (data.db_error ? `${data.message}: ${data.db_error}` : data.message) : (rawText ? ('Gagal: ' + rawText.substring(0,200)) : 'Gagal mengirim ulasan');
        showError(ulasan, msg);
      }
    }catch(e){
      showError(form.querySelector('textarea[name="ulasan"]'),'Terjadi kesalahan jaringan');
    }finally{
      setLoading(false); submitting = false;
    }
  });
})();
</script>

<script>
(function(){
  const feed = document.getElementById('reviews-feed');
  if (!feed) return;
  const cafeId = parseInt(feed.getAttribute('data-cafe-id')||'0');
  const currentUserId = parseInt(feed.getAttribute('data-user-id')||'0');
  const list = document.getElementById('reviews-list');
  const empty = document.getElementById('reviews-empty');
  const countEl = document.getElementById('reviews-count');
  const isAdmin = <?php echo $isAdmin ? 'true' : 'false'; ?>;
  function starHtml(n){
    const s = Math.max(0, Math.min(5, parseInt(n||0))); 
    return '★★★★★☆☆☆☆☆'.slice(5-s,10-s).replace(/./g,(ch,i)=> i<s?'<i class="fas fa-star" style="color:#F59E0B"></i>':'<i class="far fa-star" style="color:#D1D5DB"></i>');
  }
  function esc(v){ return String(v==null?'' : v).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;','\'':'&#39;'}[m] || m)); }
  function initials(name){
    const parts = String(name||'').trim().split(/\s+/).slice(0,2);
    return parts.map(p=>p.charAt(0).toUpperCase()).join('').slice(0,2)||'U';
  }
  function fmtDate(t){ try{ const d=new Date(t); return d.toLocaleDateString('id-ID',{year:'numeric',month:'short',day:'2-digit'});}catch(e){return t||'';} }
  function render(items){
    list.innerHTML='';
    // update rating summary
    const avgStarsEl = document.getElementById('avg-stars');
    const avgScoreEl = document.getElementById('avg-score');
    const avgCountEl = document.getElementById('avg-count');
    const total = (items && items.length) ? items.length : 0;
    const sum = (items||[]).reduce((a,b)=> a + (parseInt(b.bintang||0)||0), 0);
    const avg = total ? (sum/total) : 0;
    if (avgStarsEl) avgStarsEl.innerHTML = starHtml(Math.round(avg));
    if (avgScoreEl) avgScoreEl.textContent = total ? avg.toFixed(1) : '-';
    if (avgCountEl) avgCountEl.textContent = total + ' komentar';
    if (!items || !items.length){ empty.style.display='block'; countEl.textContent='0 komentar'; return; }
    empty.style.display='none'; countEl.textContent = items.length+" komentar";
    items.forEach(rv=>{
      const it = document.createElement('div');
      it.className = 'item'+(currentUserId && parseInt(rv.user_id||0)===currentUserId?' mine':'');
      it.dataset.id = rv.id;
      const uname = rv.username || 'Pengguna';
      const safeName = esc(uname);
      const safeText = esc(rv.ulasan||'');
      const safeDate = esc(fmtDate(rv.created_at||''));
      it.innerHTML = `
        <div class="avatar">${initials(uname)}</div>
        <div class="content">
          <div class="meta">
            <strong class="name">${safeName}</strong>
            <span class="stars">${starHtml(rv.bintang)}</span>
            <span class="date">${safeDate}</span>
            ${isAdmin ? '<div class="review-actions"><button type="button" class="review-edit">Edit</button><button type="button" class="review-delete">Hapus</button></div>' : ''}
          </div>
          <div class="text">${safeText}</div>
        </div>`;
      list.appendChild(it);
    });
  }
  function addOne(rv){
    if (!rv) return;
    empty.style.display='none';
    // update count
    const cur = parseInt((countEl.textContent||'0').replace(/[^0-9]/g,''))||0;
    countEl.textContent = (cur+1) + ' komentar';
    // update rating summary after new item
    try{
      const avgStarsEl = document.getElementById('avg-stars');
      const avgScoreEl = document.getElementById('avg-score');
      const avgCountEl = document.getElementById('avg-count');
      if (avgCountEl){
        const newTotal = (cur+1);
        // approximate new average by reading current score text when available
        const curAvg = parseFloat((avgScoreEl && avgScoreEl.textContent && avgScoreEl.textContent !== '-') ? avgScoreEl.textContent : '0') || 0;
        const prevTotal = Math.max(0, newTotal-1);
        const prevSum = curAvg * prevTotal;
        const newAvg = (prevSum + (parseInt(rv.bintang||0)||0)) / newTotal;
        if (avgStarsEl) avgStarsEl.innerHTML = starHtml(Math.round(newAvg));
        if (avgScoreEl) avgScoreEl.textContent = newAvg.toFixed(1);
        avgCountEl.textContent = newTotal + ' komentar';
      }
    }catch(e){}
    const it = document.createElement('div');
    it.className = 'item'+(currentUserId && parseInt(rv.user_id||0)===currentUserId?' mine':'');
    it.dataset.id = rv.id;
    const uname = rv.username || 'Pengguna';
    const safeName = esc(uname);
    const safeText = esc(rv.ulasan||'');
    const safeDate = esc(fmtDate(rv.created_at||''));
    it.innerHTML = `
      <div class="avatar">${initials(uname)}</div>
      <div class="content">
        <div class="meta">
          <strong class="name">${safeName}</strong>
          <span class="stars">${starHtml(rv.bintang)}</span>
          <span class="date">${safeDate}</span>
          ${isAdmin ? '<div class="review-actions"><button type="button" class="review-edit">Edit</button><button type="button" class="review-delete">Hapus</button></div>' : ''}
        </div>
        <div class="text">${safeText}</div>
      </div>`;
    if (list.firstChild) list.insertBefore(it, list.firstChild); else list.appendChild(it);
  }
  window.addReviewItem = addOne;
  async function load(){
    if (!cafeId){ render([]); return; }
    try{
      const res = await fetch(`get_reviews.php?cafe_id=${cafeId}`,{headers:{'Accept':'application/json'}});
      const data = await res.json();
      if (data && data.success && Array.isArray(data.data)) render(data.data); else render([]);
    }catch(e){ render([]); }
  }
  window.loadReviews = load;
  load();

  if (isAdmin) {
    async function handleReviewAction(e){
      const editBtn = e.target.closest('.review-edit');
      const delBtn = e.target.closest('.review-delete');
      const item = e.target && e.target.closest ? e.target.closest('.item') : null;
      if (!item) return;
      const id = parseInt(item.dataset.id || '0');
      if (!id) return;

      if (delBtn) {
        showConfirmModal('Hapus komentar ini?', 'Komentar yang dihapus tidak dapat dikembalikan.', async function(){
          try {
            const fd = new FormData();
            fd.append('action','delete');
            fd.append('id', String(id));
            const res = await fetch('admin-reviews.php',{method:'POST',body:fd});
            const data = await res.json().catch(()=>null);
            if (data && data.success) {
              item.parentNode.removeChild(item);
              if (!list.children.length) { empty.style.display='block'; }
            } else {
              alert((data && data.message) || 'Gagal menghapus komentar');
            }
          } catch(err) {
            alert('Terjadi kesalahan saat menghapus komentar');
          }
        });
      } else if (editBtn) {
        const textEl = item.querySelector('.text');
        if (!textEl) return;
        const current = textEl.textContent || '';
        showEditModal('Edit komentar', current, async function(trimmed){
          if (trimmed.length < 5) { alert('Komentar minimal 5 karakter'); return; }
          try {
            const fd = new FormData();
            fd.append('action','update');
            fd.append('id', String(id));
            fd.append('ulasan', trimmed);
            const res = await fetch('admin-reviews.php',{method:'POST',body:fd});
            const data = await res.json().catch(()=>null);
            if (data && data.success && data.data) {
              textEl.textContent = data.data.ulasan || trimmed;
            } else {
              alert((data && data.message) || 'Gagal memperbarui komentar');
            }
          } catch(err) {
            alert('Terjadi kesalahan saat memperbarui komentar');
          }
        });
      }
    }
    // Pasang event listener untuk tombol admin
    if (list) list.addEventListener('click', handleReviewAction, false);
  }
})();
</script>
<script>
// Modal util sederhana untuk admin (edit/hapus komentar)
(function(){
  function createBaseModal(){
    const overlay = document.createElement('div');
    overlay.className = 'modal-overlay';
    const modal = document.createElement('div');
    modal.className = 'modal-card';
    overlay.appendChild(modal);
    overlay.addEventListener('click', function(e){ if (e.target === overlay) document.body.removeChild(overlay); });
    return { overlay, modal };
  }

  window.showConfirmModal = function(title, message, onConfirm){
    const {overlay, modal} = createBaseModal();
    modal.innerHTML = '<h3 class="modal-title">'+title+'</h3>'+
      '<p class="modal-text">'+message+'</p>'+
      '<div class="modal-actions">'+
      '<button type="button" class="btn btn-outline modal-cancel">Batal</button>'+ 
      '<button type="button" class="btn btn-danger modal-ok">Hapus</button>'+ 
      '</div>';
    document.body.appendChild(overlay);
    const cancelBtn = modal.querySelector('.modal-cancel');
    const okBtn = modal.querySelector('.modal-ok');
    cancelBtn.addEventListener('click', function(){ document.body.removeChild(overlay); });
    okBtn.addEventListener('click', async function(){
      try { await onConfirm(); } finally { if (overlay.parentNode) overlay.parentNode.removeChild(overlay); }
    });
  };

  window.showEditModal = function(title, current, onSave){
    const {overlay, modal} = createBaseModal();
    const safe = current.replace(/</g,'&lt;').replace(/>/g,'&gt;');
    modal.innerHTML = '<h3 class="modal-title">'+title+'</h3>'+
      '<div class="modal-field">'+
        '<textarea class="modal-textarea" rows="4" maxlength="500" placeholder="Tulis perbaikan komentar Anda (min. 5 karakter, maks. 500)">'+safe+'</textarea>'+
        '<div class="modal-hint"><span class="char-counter">0/500</span></div>'+
      '</div>'+
      '<div class="modal-actions">'+
      '<button type="button" class="btn btn-outline modal-cancel">Batal</button>'+ 
      '<button type="button" class="btn btn-primary modal-ok" disabled>Simpan</button>'+ 
      '</div>';
    document.body.appendChild(overlay);
    const cancelBtn = modal.querySelector('.modal-cancel');
    const okBtn = modal.querySelector('.modal-ok');
    const textarea = modal.querySelector('.modal-textarea');
    const counter = modal.querySelector('.char-counter');
    function sync(){
      const val = (textarea.value||'');
      const len = val.trim().length;
      if (counter) counter.textContent = len + '/500';
      okBtn.disabled = len < 5;
    }
    textarea.addEventListener('input', sync);
    // init state after mount
    setTimeout(sync, 0);
    cancelBtn.addEventListener('click', function(){ document.body.removeChild(overlay); });
    okBtn.addEventListener('click', async function(){
      const val = (textarea.value || '').trim();
      if (!val){ textarea.focus(); return; }
      try { await onSave(val); } finally { if (overlay.parentNode) overlay.parentNode.removeChild(overlay); }
    });
  };
})();

(function(){
  // Data cafe untuk disimpan ke localStorage agar halaman favorit bisa menampilkannya
  const cafeInfo = <?php echo json_encode([
    'id' => (int)$cafeId,
    'name' => (string)($cafe[$nameCol] ?? 'Kafe'),
    'location' => (string)($cafe[$locCol] ?? ''),
    'rating' => null,
    'photos' => array_values(array_filter(array_unique([$hero]))),
    'price' => ($minVal!==null && $maxVal!==null && $maxVal>=$minVal)
      ? ('Rp'.number_format($minVal,0,',','.').' - Rp'.number_format($maxVal,0,',','.'))
      : ($minVal!==null ? ('mulai dari Rp'.number_format($minVal,0,',','.')) : ''),
    'address' => (string)($cafe[$locCol] ?? ''),
    'hours' => (string)(($hoursTxt ?? '') !== '' ? $hoursTxt : ''),
    'menu' => (!empty($menus) ? implode(', ', $menus) : ''),
    'facilities' => $tags,
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
  window.cafeInfo = cafeInfo;

  const favBtn = document.getElementById('btn-favorite');
  if (!favBtn) return;
  const cafeId = parseInt(favBtn.getAttribute('data-cafe-id')||'0');
  const userId = parseInt(favBtn.getAttribute('data-user-id')||'0');
  if (!cafeId) return;
  const keyFav = `cafeRadarFavorites_${userId}`;

  function getFavs(){ try { const raw = localStorage.getItem(keyFav); return raw ? JSON.parse(raw) : []; } catch(e){ return []; } }
  function setFavs(arr){ try { localStorage.setItem(keyFav, JSON.stringify(Array.from(new Set(arr)))); } catch(e){} }
  function isFav(arr){ return Array.isArray(arr) && arr.includes(cafeId); }
  function upsertCafe(){
    let cafes = [];
    try { const raw = localStorage.getItem('cafeRadarCafes'); cafes = raw ? JSON.parse(raw) : []; } catch(e){ cafes = []; }
    const idx = cafes.findIndex(c => parseInt(c.id||0) === cafeId);
    if (idx >= 0) { cafes[idx] = Object.assign({}, cafes[idx], cafeInfo); }
    else { cafes.push(cafeInfo); }
    try { localStorage.setItem('cafeRadarCafes', JSON.stringify(cafes)); } catch(e){}
  }
  function render(){
    const favs = getFavs();
    const active = isFav(favs);
    favBtn.classList.toggle('active', active);
    // hanya ubah ikon, bukan ukuran/label
    const icon = favBtn.querySelector('.icon');
    if (icon){
      icon.classList.toggle('fa-regular', !active);
      icon.classList.toggle('fa-solid', active);
    }
  }
  // simple toast helper
  function showToast(msg, type){
    const wrapId = 'toast-wrap-simple';
    let wrap = document.getElementById(wrapId);
    if (!wrap){
      wrap = document.createElement('div');
      wrap.id = wrapId;
      wrap.style.cssText = 'position:fixed;top:16px;left:50%;transform:translateX(-50%);display:flex;flex-direction:column;gap:8px;z-index:2500;align-items:center;';
      document.body.appendChild(wrap);
    }
    const it = document.createElement('div');
    it.style.cssText = 'background:#111827;color:#fff;padding:10px 12px;border-radius:10px;box-shadow:0 10px 24px rgba(0,0,0,.25);min-width:220px;display:flex;align-items:center;gap:8px;opacity:0;transform:translateY(-8px);transition:.2s';
    it.innerHTML = type==='remove' ? '<i class="fa-solid fa-heart-crack" style="color:#FCA5A5"></i>' : '<i class="fa-solid fa-heart" style="color:#F59E0B"></i>';
    const span = document.createElement('span'); span.textContent = msg; span.style.flex='1';
    it.appendChild(span); wrap.appendChild(it);
    requestAnimationFrame(()=>{ it.style.opacity='1'; it.style.transform='translateY(0)'; });
    setTimeout(()=>{ it.style.opacity='0'; it.style.transform='translateY(-8px)'; setTimeout(()=>wrap.removeChild(it),220); }, 1600);
  }
  favBtn.addEventListener('click', ()=>{
    if (!userId){
      // tampilkan prompt login yang sama seperti form komentar
      if (typeof showLoginPrompt === 'function') { showLoginPrompt(); return; }
      // fallback prompt sederhana
      const ov = document.createElement('div');
      ov.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;z-index:2200;padding:16px;';
      const card = document.createElement('div');
      card.style.cssText = 'width:min(440px,92vw);background:#fff;border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.25);overflow:hidden;border:1px solid rgba(0,0,0,.06);';
      const head = document.createElement('div'); head.style.cssText='background:linear-gradient(135deg, #A8682A, #7A5636);color:#fff;padding:14px 16px;font-weight:600;display:flex;gap:10px;align-items:center;'; head.innerHTML='<i class="fa-solid fa-lock"></i> Perlu Login';
      const body = document.createElement('div'); body.style.cssText='padding:16px;color:#374151;'; body.innerHTML='<p style="margin:0 0 10px 0;line-height:1.6;">Silakan login untuk menambahkan kafe ke favorit.</p>';
      const actions = document.createElement('div'); actions.style.cssText='display:flex;gap:10px;justify-content:flex-end;padding:0 16px 16px;';
      const btnClose = document.createElement('button'); btnClose.className='btn btn-outline'; btnClose.textContent='Tutup'; btnClose.addEventListener('click',()=>document.body.removeChild(ov));
      const btnLogin = document.createElement('a'); btnLogin.className='btn btn-primary'; btnLogin.textContent='Login Sekarang'; btnLogin.href='login.php';
      actions.append(btnClose, btnLogin); card.append(head, body, actions); ov.append(card); ov.addEventListener('click',(e)=>{ if(e.target===ov) document.body.removeChild(ov); }); document.body.appendChild(ov);
      return;
    }
    let favs = getFavs();
    if (isFav(favs)) { favs = favs.filter(id => id !== cafeId); showToast('Dihapus dari Favorit', 'remove'); }
    else { favs.push(cafeId); upsertCafe(); showToast('Ditambahkan ke Favorit', 'add'); }
    setFavs(favs);
    render();
  });
  // Inisialisasi
  if (userId){ upsertCafe(); }
  render();
})();
</script>
</html>
