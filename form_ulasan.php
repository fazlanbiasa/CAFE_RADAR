<?php
// 🔹 Memulai session dan koneksi database
session_start();
require_once 'config.php';
header('Content-Type: application/json');

// 🔹 Validasi request method
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    echo json_encode(['success' => false, 'message' => 'Metode request tidak valid']);
    exit;
}

// 🔹 Validasi login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Anda harus login terlebih dahulu']);
    exit;
}

// 🔹 Ambil data dari form
$cafe_id = isset($_POST['cafe_id']) ? intval($_POST['cafe_id']) : 0;
$komentar = trim($_POST['komentar'] ?? '');
$rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
$user_id = $_SESSION['user_id'];

// 🔹 Validasi input
if ($cafe_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID kafe tidak valid']);
    exit;
}

if (empty($komentar)) {
    echo json_encode(['success' => false, 'message' => 'Komentar tidak boleh kosong']);
    exit;
}

if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Rating harus antara 1-5']);
    exit;
}

try {
    // 🔹 Mulai transaksi
    mysqli_begin_transaction($conn);
    
    // 🔹 Simpan komentar ke database
    $query = "INSERT INTO komen (cafe_id, user_id, komentar, rating, created_at) 
              VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iisi", $cafe_id, $user_id, $komentar, $rating);
    
    if ($stmt->execute()) {
        $komen_id = $conn->insert_id;
        
        // 🔹 Update rating rata-rata di tabel cafe
        $update_rating = "UPDATE cafe SET 
                         rating = (
                             SELECT AVG(rating) 
                             FROM komen 
                             WHERE cafe_id = ?
                         ) 
                         WHERE id = ?";
        $stmt = $conn->prepare($update_rating);
        $stmt->bind_param("ii", $cafe_id, $cafe_id);
        $stmt->execute();
        
        // 🔹 Commit transaksi
        mysqli_commit($conn);
        
        // 🔹 Ambil data user untuk respons
        $user_query = "SELECT username, foto_profil FROM users WHERE id = ?";
        $stmt = $conn->prepare($user_query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        // 🔹 Kirim respons sukses
        echo json_encode([
            'success' => true,
            'message' => 'Komentar berhasil disimpan',
            'data' => [
                'id' => $komen_id,
                'komentar' => $komentar,
                'rating' => $rating,
                'created_at' => date('d M Y H:i'),
                'username' => $user['username'] ?? 'Anonim',
                'foto_profil' => $user['foto_profil'] ?? 'default-avatar.jpg'
            ]
        ]);
    } else {
        throw new Exception('Gagal menyimpan komentar');
    }
} catch (Exception $e) {
    // 🔹 Rollback jika terjadi error
    mysqli_rollback($conn);
    echo json_encode([
        'success' => false, 
        'message' => 'Terjadi kesalahan: ' . $e->getMessage()
    ]);
}
?>
