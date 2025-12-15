<?php
// Halaman Admin • Hapus Cafe (aksi)
session_start();
if (!isset($_SESSION['user_id']) || strtolower(($_SESSION['role'] ?? '')) !== 'admin') {
  header('Location: login.php');
  exit;
}
require_once __DIR__ . '/config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: admin-cafes.php');
  exit;
}

$id = $_POST['id'] ?? '';
$id = is_string($id) ? trim($id) : '';
if ($id === '') {
  header('Location: admin-cafes.php?msg=del_invalid');
  exit;
}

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
  header('Location: admin-cafes.php?msg=del_fail');
  exit;
}
$idCol = cafe_pick_col($koneksi, $cafeTable, ['id','id_cafe','cafe_id','kode','kode_cafe']);
if (!$idCol) {
  header('Location: admin-cafes.php?msg=del_fail');
  exit;
}

$sql = "DELETE FROM `".$koneksi->real_escape_string($cafeTable)."` WHERE `".$koneksi->real_escape_string($idCol)."` = ? LIMIT 1";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param('s', $id);
if ($stmt->execute() && $stmt->affected_rows > 0) {
  $stmt->close();
  header('Location: admin-cafes.php?msg=deleted');
  exit;
}
$stmt->close();
header('Location: admin-cafes.php?msg=del_fail');
exit;
