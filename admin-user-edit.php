<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower(($_SESSION['role'] ?? '')) !== 'admin') {
  header('Location: login.php');
  exit;
}
require_once __DIR__ . '/config/koneksi.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { header('Location: admin-users.php'); exit; }

$err = '';
$ok  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $email    = trim($_POST['email'] ?? '');
  $role     = strtolower(trim($_POST['role'] ?? ''));
  $newPass  = (string)($_POST['new_password'] ?? '');
  $newPass2 = (string)($_POST['confirm_password'] ?? '');
  if ($username === '' || $email === '' || ($role !== 'admin' && $role !== 'user')) {
    $err = 'Data tidak valid.';
  } else {
    if ($stmt = $koneksi->prepare('UPDATE users SET username=?, email=?, role=? WHERE id=?')) {
      $stmt->bind_param('sssi', $username, $email, $role, $id);
      if ($stmt->execute()) { $ok = 'Berhasil disimpan.'; } else { $err = 'Gagal menyimpan.'; }
      $stmt->close();
    } else { $err = 'Gagal menyiapkan query.'; }

    // Optional password update
    if (!$err && ($newPass !== '' || $newPass2 !== '')) {
      if ($newPass !== $newPass2) {
        $err = 'Konfirmasi password tidak sama.';
      } elseif (strlen($newPass) < 6) {
        $err = 'Password minimal 6 karakter.';
      } else {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        if ($stmt = $koneksi->prepare('UPDATE users SET password=? WHERE id=?')) {
          $stmt->bind_param('si', $hash, $id);
          if ($stmt->execute()) { $ok = $ok ? ($ok.' Password diperbarui.') : 'Password diperbarui.'; } else { $err = 'Gagal memperbarui password.'; }
          $stmt->close();
        } else {
          $err = 'Gagal menyiapkan update password.';
        }
      }
    }
  }
}

$user = null;
if ($stmt = $koneksi->prepare('SELECT id, username, email, role, created_at FROM users WHERE id=? LIMIT 1')) {
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $res = $stmt->get_result();
  $user = $res->fetch_assoc();
  $stmt->close();
}
if (!$user) { header('Location: admin-users.php'); exit; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin • Edit Pengguna</title>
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
        <a href="logout.php"><span>🚪</span> Logout</a>
      </nav>
    </aside>
    <main class="main">
      <header class="header">
        <div class="logo"><span class="logo-icon">✏️</span><h1>Edit Pengguna</h1></div>
        <div></div>
      </header>

      <section class="section" style="max-width:560px">
        <?php if ($err): ?>
          <div class="badge" style="background:#FEF2F2;color:#991B1B;border-color:#FCA5A5;"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>
        <?php if ($ok): ?>
          <div class="badge" style="background:#ECFDF5;color:#065F46;border-color:#A7F3D0;"><?= htmlspecialchars($ok) ?></div>
        <?php endif; ?>

        <div class="card">
          <form method="post">
            <div style="display:flex;flex-direction:column;gap:12px;">
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Username</span>
                <input type="text" name="username" value="<?= htmlspecialchars((string)($user['username'] ?? '')) ?>" required style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;" />
              </label>
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Email</span>
                <input type="email" name="email" value="<?= htmlspecialchars((string)($user['email'] ?? '')) ?>" required style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;" />
              </label>
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Role</span>
                <select name="role" required style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;">
                  <?php $r=strtolower((string)($user['role'] ?? 'user')); ?>
                  <option value="user" <?= $r==='user'?'selected':'' ?>>User</option>
                  <option value="admin" <?= $r==='admin'?'selected':'' ?>>Admin</option>
                </select>
              </label>
              <div style="height:1px;background:var(--border);margin:4px 0;"></div>
              <div style="font-size:14px;color:var(--muted);">Password lama tidak dapat ditampilkan. Kosongkan jika tidak ingin mengubah password.</div>
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Password baru</span>
                <input id="npw" type="password" name="new_password" autocomplete="new-password" placeholder="(opsional)" style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;" />
              </label>
              <label style="display:flex;flex-direction:column;gap:6px;">
                <span>Konfirmasi password</span>
                <input id="cpw" type="password" name="confirm_password" autocomplete="new-password" placeholder="(opsional)" style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;" />
              </label>
              <label style="display:flex;align-items:center;gap:8px;font-size:14px;color:var(--muted);user-select:none;">
                <input type="checkbox" id="showPw" /> Tampilkan password
              </label>
              <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:6px;">
                <a class="btn btn-outline" href="admin-users.php">Batal</a>
                <button class="btn btn-primary" type="submit">Simpan</button>
              </div>
            </div>
          </form>
        </div>
        <script>
          (function(){
            var cb=document.getElementById('showPw');
            var np=document.getElementById('npw');
            var cp=document.getElementById('cpw');
            if(cb && np && cp){
              cb.addEventListener('change',function(){
                var t=this.checked?'text':'password';
                np.type=t; cp.type=t;
              });
            }
          })();
        </script>
      </section>
    </main>
  </div>
</body>
</html>
