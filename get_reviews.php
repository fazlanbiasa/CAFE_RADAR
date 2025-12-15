<?php
// 🔹 Koneksi ke database (samakan dengan detail-cafe-simple.php)
require_once __DIR__ . '/config/koneksi.php';

// 🔹 Validasi input
$cafe_id = isset($_GET['cafe_id']) ? intval($_GET['cafe_id']) : 0;

if ($cafe_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID kafe tidak valid']);
    exit;
}

// 🔹 Siapkan join ke tabel users secara dinamis (username fleksibel)
$usersExists = false; $unameCol = null;
if ($rs = $koneksi->query("SHOW TABLES LIKE 'users'")) { $usersExists = ($rs->num_rows > 0); $rs->free(); }
if ($usersExists) {
    $cols = [];
    if ($ds = $koneksi->query("DESCRIBE `users`")) { while ($row = $ds->fetch_assoc()) { $cols[] = $row['Field']; } $ds->free(); }
    foreach (['nama_lengkap','username','nama','name','full_name','email'] as $c) { if (in_array($c, $cols, true)) { $unameCol = $c; break; } }
}

if ($usersExists && $unameCol) {
    $sql = "SELECT r.*, u.`$unameCol` AS username
            FROM reviews r
            LEFT JOIN users u ON r.user_id = u.id
            WHERE r.cafe_id = ?
            ORDER BY r.created_at DESC";
} else {
    // Tanpa join users (tetap tampil, nama default 'Pengguna')
    $sql = "SELECT r.* FROM reviews r WHERE r.cafe_id = ? ORDER BY r.created_at DESC";
}

$stmt = $koneksi->prepare($sql);
if ($stmt) { $stmt->bind_param('i', $cafe_id); }

$response = [];

if ($stmt && $stmt->execute()) {
    $result = method_exists($stmt, 'get_result') ? $stmt->get_result() : null;
    $reviews = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $reviews[] = [
                'id' => $row['id'],
                'cafe_id' => $row['cafe_id'],
                'user_id' => $row['user_id'],
                'username' => (isset($row['username']) && $row['username'] !== '' ? $row['username'] : 'Pengguna'),
                'bintang' => intval($row['rating']),
                'ulasan' => $row['komentar'],
                'created_at' => $row['created_at']
            ];
        }
    }
    $response = [ 'success' => true, 'data' => $reviews ];
} else {
    $response = [
        'success' => false,
        'message' => 'Gagal mengambil data ulasan' . ($koneksi->error ? (': ' . $koneksi->error) : '')
    ];
}

if ($stmt) { $stmt->close(); }
if ($koneksi) { $koneksi->close(); }

// 🔹 Mengembalikan response dalam format JSON
header('Content-Type: application/json');
echo json_encode($response);
?>
