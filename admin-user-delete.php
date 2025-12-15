<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower(($_SESSION['role'] ?? '')) !== 'admin') {
  header('Location: login.php');
  exit;
}
require_once __DIR__ . '/config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: admin-users.php'); exit; }

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id <= 0) { header('Location: admin-users.php?err=invalid'); exit; }

if (isset($_SESSION['user_id']) && intval($_SESSION['user_id']) === $id) {
  header('Location: admin-users.php?err=cannot_delete_self');
  exit;
}

$ok = false;
if ($stmt = $koneksi->prepare('DELETE FROM users WHERE id=? LIMIT 1')) {
  $stmt->bind_param('i', $id);
  $ok = $stmt->execute();
  $stmt->close();
}

if ($ok) {
  header('Location: admin-users.php?msg=deleted');
} else {
  header('Location: admin-users.php?err=failed');
}
exit;
