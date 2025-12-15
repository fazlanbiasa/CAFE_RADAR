<?php
// Proteksi halaman admin - hanya untuk role admin
session_start();
if (!isset($_SESSION['user_id']) || strtolower(($_SESSION['role'] ?? '')) !== 'admin') {
  header('Location: login.php');
  exit;
}
require_once __DIR__ . '/config/koneksi.php';

$users = [];
$totalUsers = 0;
if ($res = $koneksi->query("SELECT COUNT(*) AS c FROM users")) { $row=$res->fetch_assoc(); $totalUsers=intval($row['c']??0); $res->free(); }
if ($rs = $koneksi->query("SELECT id, username, email, role, created_at FROM users ORDER BY id DESC LIMIT 500")) {
  while ($r=$rs->fetch_assoc()) { $users[]=$r; }
  $rs->free();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin • Daftar Pengguna</title>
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
        <a class="active" href="admin-users.php"><span>👤</span> Pengguna</a>
        <a href="admin-cafes.php"><span>🏪</span> Cafe</a>
        <a href="logout.php"><span>🚪</span> Logout</a>
      </nav>
    </aside>
    <main class="main">
      <header class="header">
        <div class="logo"><span class="logo-icon">👤</span><h1>Pengguna</h1></div>
        <div>
          <span class="badge">Total: <?= number_format($totalUsers) ?></span>
        </div>
      </header>

      <section class="section">
        <div class="toolbar">
          <?php if(isset($_GET['msg']) && $_GET['msg']==='deleted'): ?>
            <span class="badge" style="background:#ECFDF5;color:#065F46;border-color:#A7F3D0;">Pengguna berhasil dihapus</span>
          <?php elseif(isset($_GET['err']) && $_GET['err']==='failed'): ?>
            <span class="badge" style="background:#FEF2F2;color:#991B1B;border-color:#FCA5A5;">Gagal menghapus pengguna</span>
          <?php elseif(isset($_GET['err']) && $_GET['err']==='cannot_delete_self'): ?>
            <span class="badge" style="background:#FEF2F2;color:#991B1B;border-color:#FCA5A5;">Tidak bisa menghapus akun sendiri</span>
          <?php endif; ?>
          <input id="filterInput" class="search-input" type="text" placeholder="Cari pengguna (username / email / role)" />
        </div>

        <div class="list" id="userList">
          <?php if (empty($users)): ?>
            <div class="list-item" style="justify-content:center;color:var(--muted);">Belum ada data pengguna.</div>
          <?php else: foreach ($users as $u): ?>
            <?php
              $uname = (string)($u['username'] ?? '');
              $email = (string)($u['email'] ?? '');
              $role  = strtolower((string)($u['role'] ?? ''));
              $initial = strtoupper(substr($uname, 0, 1));
            ?>
            <div class="list-item user-item" data-text="<?= htmlspecialchars($uname.' '.$email.' '.$role) ?>">
              <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                <div class="avatar" aria-hidden="true"><?= htmlspecialchars($initial) ?></div>
                <div style="display:flex;flex-direction:column;gap:2px;min-width:0;">
                  <strong style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:260px;"><?= htmlspecialchars($uname) ?></strong>
                  <span style="color:var(--muted);font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:360px;"><?= htmlspecialchars($email) ?></span>
                </div>
              </div>
              <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;justify-content:flex-end;">
                <span class="role-badge <?= $role==='admin' ? 'role-admin' : 'role-user' ?>"><?= htmlspecialchars(ucfirst($role)) ?></span>
                <span class="badge" title="Tanggal dibuat"><?= htmlspecialchars((string)($u['created_at'] ?? '')) ?></span>
                <a class="btn btn-outline" href="admin-user-edit.php?id=<?= (int)($u['id'] ?? 0) ?>">Edit</a>
                <form method="post" action="admin-user-delete.php" onsubmit="return confirm('Hapus pengguna ini? Tindakan tidak bisa dibatalkan.');" style="margin:0;">
                  <input type="hidden" name="id" value="<?= (int)($u['id'] ?? 0) ?>" />
                  <button class="btn btn-primary" type="submit" style="background:#B91C1C">Hapus</button>
                </form>
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>

        <script>
          (function(){
            var input = document.getElementById('filterInput');
            var list  = document.getElementById('userList');
            if(!input || !list) return;
            input.addEventListener('input', function(){
              var q = (this.value || '').toLowerCase();
              var items = list.getElementsByClassName('user-item');
              for (var i=0;i<items.length;i++){
                var t = (items[i].getAttribute('data-text')||'').toLowerCase();
                items[i].style.display = t.indexOf(q) !== -1 ? '' : 'none';
              }
            });
          })();
        </script>
      </section>
    </main>
  </div>
</body>
</html>
