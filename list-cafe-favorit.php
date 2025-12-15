<?php /* List Kafe Favorit (PHP wrapper of former HTML) */ if (session_status() === PHP_SESSION_NONE) { session_start(); } $uid = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0; $uname = ''; foreach(['username','nama_lengkap','name','nama','full_name','user_name'] as $k){ if(!empty($_SESSION[$k])){ $uname = (string)$_SESSION[$k]; break; } } ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Café Radar - Kafe Favorit</title>
  <link rel="stylesheet" href="modern-style.css?v=<?= time() ?>">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    /* Compact grid to show more cards */
    .cafes-container{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px;padding:0 14px 24px;align-items:start}
    .cafe-card{display:block;background:#fff;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.04);transition:.15s;}
    .cafe-card:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,.08)}
    .cafe-card .cafe-image{width:100%;aspect-ratio:4/3;object-fit:cover;display:block}
    .cafe-card .cafe-info{padding:10px}
    .cafe-card .cafe-name{font-size:14px;margin:0 0 6px;font-weight:600;color:#111827;line-height:1.3}
    .cafe-card .cafe-location{font-size:12px;margin:0 0 6px;color:#6b7280;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .cafe-card .cafe-rating{display:flex;align-items:center;gap:6px;font-size:12px;color:#374151}
    .cafe-card .stars{font-size:12px;color:#f59e0b}
    .cafe-card .cafe-price{font-size:12px;margin:6px 0;color:#374151}
    .facility-tag{display:inline-block;background:#f3f4f6;color:#4b5563;border:1px solid #e5e7eb;border-radius:6px;padding:2px 6px;font-size:11px;margin:3px 3px 0 0}
    .nav-btn{font-size:12px;padding:6px 8px;border:1px solid #e5e7eb;border-radius:8px;color:#374151}
  </style>
</head>
<body>
  <nav class="navbar">
    <div class="nav-container">
      <div class="logo">
        <i class="fas fa-coffee"></i>
        <span>Café Radar</span>
      </div>
      <div class="nav-links">
        <a href="#" id="btn-back" class="btn btn-outline">
          <i class="fas fa-arrow-left"></i>
          <span>Kembali</span>
        </a>
      </div>
    </div>
  </nav>

  <main>
    <section class="search-section">
      <div class="search-container">
        <h2 class="search-header">
          <i class="fas fa-heart"></i>
          Kafe Favorit Anda
        </h2>
        <p style="text-align:center;color:#6B7280">Kafe yang Anda tandai sebagai favorit akan tampil di sini.</p>
      </div>
    </section>

    <section class="cafes-container" id="favorites-list"></section>
  </main>

  <script>
    // Perbaiki tombol kembali: gunakan history.back() dengan fallback
    (function(){
      const btn = document.getElementById('btn-back');
      if (!btn) return;
      btn.addEventListener('click', function(e){
        e.preventDefault();
        try{
          if (document.referrer && document.referrer !== '') { window.history.back(); return; }
          if (window.history.length > 1) { window.history.back(); return; }
        }catch(err){}
        window.location.href = 'tampilan-awal.php';
      });
    })();
    // Sinkronisasi user login dari PHP session ke localStorage (fallback)
    (function(){
      var phpUserId = <?= json_encode($uid) ?>;
      var phpUserName = <?= json_encode($uname) ?>;
      if (phpUserId && phpUserId > 0){
        try{
          var curRaw = localStorage.getItem('cafeRadarCurrentUser');
          var cur = curRaw ? JSON.parse(curRaw) : null;
          if (!cur || !cur.id || cur.id !== phpUserId){
            localStorage.setItem('cafeRadarCurrentUser', JSON.stringify({ id: phpUserId, name: phpUserName || 'Pengguna' }));
          }
        }catch(e){}
      }
    })();
    // Ambil data user saat ini
    const currentUserRaw = localStorage.getItem('cafeRadarCurrentUser');
    const favoritesList = document.getElementById('favorites-list');
    const cafes = JSON.parse(localStorage.getItem('cafeRadarCafes')) || [];

    // Jika belum login: tampilkan pesan dan hentikan
    if (!currentUserRaw) {
      const container = document.querySelector('.search-container');
      if (container) {
        container.insertAdjacentHTML('beforeend', '<p class="no-results" style="margin-top:12px">Silakan login terlebih dahulu untuk melihat daftar kafe favorit Anda.</p>');
      }
      // kosongkan list
      favoritesList.innerHTML = '';
    } else {
      const currentUser = JSON.parse(currentUserRaw);
      const favKey = `cafeRadarFavorites_${currentUser.id}`;
      let favorites = [];
      try {
        const raw = localStorage.getItem(favKey);
        favorites = raw ? JSON.parse(raw) : [];
      } catch (e) {
        favorites = [];
      }

      function starString(rating) {
        const full = Math.floor(rating || 0);
        return '★'.repeat(full) + '☆'.repeat(5 - full);
      }

      function renderFavorites() {
        favoritesList.innerHTML = '';
        if (!favorites || favorites.length === 0) {
          favoritesList.innerHTML = '<p class="no-results">Anda belum menambahkan kafe apapun ke favorit.</p>';
          return;
        }

        const cafeMap = new Map(cafes.map(c => [c.id, c]));
        favorites.forEach(favId => {
          const cafe = cafeMap.get(favId);
          if (!cafe) return;

          const facilitiesHtml = (cafe.facilities || []).map(f => `<span class="facility-tag">${f}</span>`).join('');
          const imgSrc = (cafe.photos && cafe.photos[0]) ? cafe.photos[0] : 'fotocafe1.jpeg';

          const card = document.createElement('a');
          card.className = 'cafe-card';
          card.href = `detail-cafe-simple.php?id=${cafe.id}`;
          card.style.textDecoration = 'none';
          card.innerHTML = `
            <img src="${imgSrc}" alt="${cafe.name}" class="cafe-image" />
            <div class="cafe-info">
              <h3 class="cafe-name">${cafe.name}</h3>
              <p class="cafe-location">📍 ${cafe.location || '-'}</p>
              <div class="cafe-rating">
                <span class="stars">${starString(cafe.rating)}</span>
                <span>${cafe.rating || '-'}</span>
              </div>
              <p class="cafe-price">${cafe.price || '-'}</p>
              <div class="cafe-facilities">${facilitiesHtml}</div>
              <div style="margin-top:12px;color:#4B5563">
                <div><strong>Alamat:</strong> ${cafe.address || '-'}</div>
                <div><strong>Jam:</strong> ${cafe.hours || '-'}</div>
                <div><strong>Menu:</strong> ${cafe.menu || '-'}</div>
              </div>
              <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                <span class="nav-btn" style="display:inline-flex;gap:6px;align-items:center;">
                  <i class="fas fa-eye"></i> Lihat Detail
                </span>
              </div>
            </div>
          `;
          favoritesList.appendChild(card);
        });
      }

      renderFavorites();
    }
  </script>
</body>
</html>
