<?php
// Admin-only endpoint untuk edit dan hapus komentar (reviews)
session_start();
if (!isset($_SESSION['user_id']) || strtolower(($_SESSION['role'] ?? '')) !== 'admin') {
  http_response_code(403);
  header('Content-Type: application/json');
  echo json_encode(['success'=>false,'message'=>'Hanya admin yang boleh mengelola komentar']);
  exit;
}

require_once __DIR__.'/config/koneksi.php';
header('Content-Type: application/json');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');
if ($method !== 'POST') {
  http_response_code(405);
  echo json_encode(['success'=>false,'message'=>'Metode tidak diizinkan']);
  exit;
}

$action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';
$reviewId = isset($_POST['id']) ? intval($_POST['id']) : 0;

if ($reviewId <= 0 || ($action !== 'delete' && $action !== 'update')) {
  http_response_code(400);
  echo json_encode(['success'=>false,'message'=>'Data permintaan tidak valid']);
  exit;
}

if ($action === 'delete') {
  if ($stmt = $koneksi->prepare('DELETE FROM reviews WHERE id = ? LIMIT 1')) {
    $stmt->bind_param('i', $reviewId);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
      echo json_encode(['success'=>true,'message'=>'Komentar berhasil dihapus']);
    } else {
      http_response_code(500);
      echo json_encode(['success'=>false,'message'=>'Gagal menghapus komentar']);
    }
  } else {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Gagal menyiapkan query hapus']);
  }
  exit;
}

// action === 'update'
$newText = isset($_POST['ulasan']) ? trim((string)$_POST['ulasan']) : '';
if (mb_strlen($newText) < 5) {
  http_response_code(400);
  echo json_encode(['success'=>false,'message'=>'Isi komentar minimal 5 karakter']);
  exit;
}
if ($stmt = $koneksi->prepare('UPDATE reviews SET komentar = ? WHERE id = ? LIMIT 1')) {
  $stmt->bind_param('si', $newText, $reviewId);
  $ok = $stmt->execute();
  $stmt->close();
  if ($ok) {
    echo json_encode(['success'=>true,'message'=>'Komentar berhasil diperbarui','data'=>['id'=>$reviewId,'ulasan'=>$newText]]);
  } else {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Gagal memperbarui komentar']);
  }
} else {
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>'Gagal menyiapkan query update']);
}
