<?php
/**
 * HALAMAN REGISTRASI - CAFE RADAR
 * Versi yang Sudah Diperbaiki
 */

// Aktifkan output buffering dan session
ob_start();
session_start();

// Debug: Log session start
error_log('Session started: ' . session_id());

// Generate CSRF token jika belum ada
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Jika sudah login, arahkan ke halaman utama
if (isset($_SESSION['user_id'])) {
    header('Location: tampilan-awal.php');
    exit;
}

// Include koneksi database
require_once 'config/koneksi.php';

// Inisialisasi variabel
$error = '';
$success = '';
$input_values = [
    'username' => '',
    'email' => ''
];

// Proses form jika ada request POST (tanpa bergantung pada nama tombol submit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validasi CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Token security tidak valid. Silakan refresh halaman.';
    } else {
        // Ambil dan bersihkan data dari form
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Simpan nilai input untuk ditampilkan kembali
        $input_values = [
            'username' => $username,
            'email' => $email
        ];
        
        // Validasi input
        if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
            $error = 'Semua field harus diisi';
        } 
        elseif (strlen($username) < 3) {
            $error = 'Username minimal 3 karakter';
        }
        elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = 'Username hanya boleh mengandung huruf, angka, dan underscore';
        }
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid';
        } 
        elseif (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter';
        } 
        elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $error = 'Password harus mengandung huruf besar dan angka';
        } 
        elseif ($password !== $confirm_password) {
            $error = 'Konfirmasi password tidak sesuai';
        } 
        
        // Jika tidak ada error, lanjut ke proses database
        if (empty($error)) {
            try {
                // Pastikan autocommit aktif
                if (method_exists($koneksi, 'autocommit')) {
                    $koneksi->autocommit(true);
                }

                // Deteksi kolom yang tersedia pada tabel users
                $hasUsername = false;
                $hasCreatedAt = false;
                $hasRole = false;
                if ($resCols = $koneksi->query("SHOW COLUMNS FROM users LIKE 'username'")) {
                    $hasUsername = $resCols->num_rows > 0;
                    $resCols->free();
                }
                if ($resCols2 = $koneksi->query("SHOW COLUMNS FROM users LIKE 'created_at'")) {
                    $hasCreatedAt = $resCols2->num_rows > 0;
                    $resCols2->free();
                }
                if ($resCols3 = $koneksi->query("SHOW COLUMNS FROM users LIKE 'role'")) {
                    $hasRole = $resCols3->num_rows > 0;
                    $resCols3->free();
                }

                // Cek duplikasi berdasarkan kolom yang ada
                if ($hasUsername) {
                    $checkSql = "SELECT COUNT(*) FROM users WHERE username = ? OR email = ?";
                    $stmt = $koneksi->prepare($checkSql);
                    $stmt->bind_param("ss", $username, $email);
                } else {
                    $checkSql = "SELECT COUNT(*) FROM users WHERE email = ?";
                    $stmt = $koneksi->prepare($checkSql);
                    $stmt->bind_param("s", $email);
                }

                $stmt->execute();
                $stmt->bind_result($count);
                $stmt->fetch();
                $stmt->close();

                if ((int)$count > 0) {
                    // Jika tidak ada kolom username, fokus ke email saja
                    $error = $hasUsername ? 'Username atau email sudah terdaftar' : 'Email sudah terdaftar';
                } else {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    // Bangun query INSERT dinamis sesuai kolom yang tersedia
                    $cols = [];
                    $values = [];
                    $types = '';
                    $binds = [];

                    if ($hasUsername) {
                        $cols[] = 'username';
                        $values[] = '?';
                        $types .= 's';
                        $binds[] = $username;
                    }

                    $cols[] = 'email';
                    $values[] = '?';
                    $types .= 's';
                    $binds[] = $email;

                    $cols[] = 'password';
                    $values[] = '?';
                    $types .= 's';
                    $binds[] = $hashed_password;

                    if ($hasRole) {
                        $cols[] = 'role';
                        $values[] = '?';
                        $types .= 's';
                        $binds[] = 'user';
                    }

                    if ($hasCreatedAt) {
                        $cols[] = 'created_at';
                        $values[] = 'NOW()'; // literal, bukan parameter
                    }

                    $query = "INSERT INTO users (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $values) . ")";
                    $stmt = $koneksi->prepare($query);
                    if ($types !== '') {
                        $stmt->bind_param($types, ...$binds);
                    }

                    if ($stmt->execute()) {
                        // Verifikasi apakah baris benar-benar bertambah
                        $affected = $stmt->affected_rows;
                        $newId = $koneksi->insert_id ?? 0;
                        if ($affected < 1) {
                            throw new Exception('Insert berhasil dieksekusi tapi tidak menambah baris. AffectedRows=' . $affected . ', InsertId=' . $newId);
                        }
                        // Regenerate session ID untuk security
                        session_regenerate_id(true);
                        
                        // Hapus CSRF token lama
                        unset($_SESSION['csrf_token']);
                        
                        // Clear output buffer sebelum redirect
                        ob_end_clean();
                        
                        // Set pesan sukses di session (user melakukan login manual)
                        $_SESSION['success_title'] = 'Registrasi Berhasil';
                        $_SESSION['success_message'] = 'Registrasi berhasil! Silakan login untuk melanjutkan.';
                        
                        // Redirect ke halaman utama
                        header('Location: tampilan-awal.php');
                        exit;
                    } else {
                        throw new Exception('Database error: ' . ($stmt->error ?: $koneksi->error));
                    }
                }
            } catch (Exception $e) {
                error_log('Registration error: ' . $e->getMessage());
                $error = 'Terjadi kesalahan sistem. Silakan coba lagi nanti.';
            }
        }
    }
    
    // Generate CSRF token baru setelah POST
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Daftar akun baru di Cafe Radar">
    <title>Daftar Akun - Café Radar</title>
    
    <!-- Favicon -->
    <link rel="apple-touch-icon" sizes="180x180" href="assets/favicon/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/favicon/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/favicon/favicon-16x16.png">
    <link rel="manifest" href="assets/favicon/site.webmanifest">
    
    <!-- Stylesheets -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="modern-style.css">
    
    <style>
        /* Custom styles for registration page */
        :root {
            --primary-color: #8B4513;    /* Brown */
            --primary-dark: #6B3410;     /* Darker Brown */
            --primary-light: #A0522D;    /* Sienna */
            --primary-rgb: 139, 69, 19;  /* RGB for primary color */
            --text-color: #2D3748;       /* Gray 800 */
            --text-muted: #718096;       /* Gray 500 */
            --border-color: #E2E8F0;     /* Gray 200 */
            --white: #FFFFFF;
            --error: #E53E3E;            /* Red 600 */
            --success: #38A169;          /* Green 600 */
            --radius: 0.5rem;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        /* Navbar Styles */
        .navbar {
            background: linear-gradient(135deg, rgba(107, 52, 16, 0.95) 0%, rgba(160, 82, 45, 0.95) 100%);
            backdrop-filter: blur(10px);
            padding: 0.8rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        
        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }
        
        .navbar-brand .logo {
            display: flex;
            align-items: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .navbar-brand .logo:hover {
            transform: translateY(-2px);
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-brand .logo i {
            margin-right: 10px;
            font-size: 1.8rem;
        }
        
        .nav-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .nav-btn {
            display: inline-flex;
            align-items: center;
            padding: 0.6rem 1.5rem;
            border-radius: 50px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            border: 2px solid white;
            color: white;
            background: transparent;
        }
        
        .nav-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .nav-btn i {
            margin-right: 8px;
            font-size: 1rem;
        }
        
        .nav-btn-outline {
            border: 2px solid white;
            color: white;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .nav-btn-outline:hover {
            background: white;
            color: var(--primary-color);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .mobile-menu-toggle {
            display: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--primary-color);
        }
        
        @media (max-width: 768px) {
            .nav-right {
                display: none;
            }
            
            .mobile-menu-toggle {
                display: block;
            }
        }
        
        /* Gaya dasar untuk halaman registrasi */
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: linear-gradient(135deg, #f5f0e6 0%, #e8d9c5 50%, #f5f0e6 100%);
            background-attachment: fixed;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: var(--text-color);
            line-height: 1.6;
            padding-top: 0 !important;
        }
        
        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        
        .auth-container {
            width: 100%;
            max-width: 500px;
            margin: 2rem auto;
            padding: 2.5rem;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(107, 52, 16, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(10px);
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .auth-header h1 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 2rem;
            line-height: 2.25rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .auth-header p {
            color: var(--text-muted);
            margin: 0;
            font-size: 1.1rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-color);
            font-size: 0.875rem;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.2s, box-shadow 0.2s;
            background-color: var(--white);
            color: var(--text-color);
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(139, 69, 19, 0.1);
            outline: none;
        }
        
        .btn-register {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.85rem 2rem;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s ease;
            width: 100%;
            position: relative;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .btn-register:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(139, 69, 19, 0.2);
        }
        
        .btn-register:active {
            transform: translateY(1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .btn-register:disabled {
            background-color: var(--gray-300);
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            color: var(--text-muted);
            font-size: 0.9375rem;
        }
        
        .login-link a {
            color: var(--primary-color);
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border-bottom: 2px solid transparent;
            padding-bottom: 2px;
        }
        
        .login-link a:hover {
            color: var(--primary-dark);
            border-bottom-color: var(--primary-color);
            text-decoration: none;
        }
        
        .form-footer {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border-color);
        }
        
        .form-footer p {
            margin: 0;
            color: var(--text-muted);
        }
        
        .form-footer a {
            color: var(--primary-color);
            font-weight: 500;
            text-decoration: none;
            transition: color 0.2s;
        }
        
        .form-footer a:hover {
            color: var(--primary-hover);
            text-decoration: underline;
        }
        
        .input-group {
            position: relative;
            display: flex;
            width: 100%;
        }
        
        .input-group .input-group-text {
            background-color: #f1f5f9;
            border: 2px solid #e2e8f0;
            border-right: none;
            border-radius: var(--radius) 0 0 var(--radius);
            padding: 0 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            transition: all 0.3s ease;
        }
        
        .input-group input {
            border-radius: 0 var(--radius) var(--radius) 0 !important;
            border-left: none !important;
        }
        
        .input-group:focus-within .input-group-text {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .password-requirements {
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius);
            padding: 1rem;
            margin-top: 0.5rem;
        }
        
        .password-requirements ul {
            margin: 0;
            padding-left: 1.2rem;
            color: var(--text-muted);
            font-size: 0.875rem;
        }
        
        .password-requirements li {
            margin-bottom: 0.25rem;
        }
        
        .requirement-met {
            color: var(--success);
        }
        
        .requirement-met::before {
            content: '✓';
            margin-right: 0.5rem;
            color: var(--success);
        }
        
        .password-strength {
            margin-top: 0.5rem;
            height: 4px;
            border-radius: 2px;
            background: #e2e8f0;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }
        
        .strength-weak { background: #ef4444; width: 33%; }
        .strength-medium { background: #f59e0b; width: 66%; }
        .strength-strong { background: #10b981; width: 100%; }
        
        @media (max-width: 576px) {
            .auth-container {
                padding: 2rem 1.5rem;
                margin: 1rem;
            }
            
            .auth-header h1 {
                font-size: 1.75rem;
            }
        }
    </style>
</head>
<body>
    <!-- [NAVBAR] -->
    <nav class="navbar" id="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="tampilan-awal.php" class="logo">
                    <i class="fas fa-coffee"></i>
                    Café Radar
                </a>
            </div>
            
            <div class="nav-right">
                <a href="login.php" class="nav-btn">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Login</span>
                </a>
                <a href="tampilan-awal.php" class="nav-btn nav-btn-outline">
                    <i class="fas fa-arrow-left"></i>
                    <span>Kembali</span>
                </a>
            </div>
            
            <div class="mobile-menu-toggle" id="mobile-menu-toggle">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>

    <!-- [MAIN CONTENT] -->
    <main class="container">
        <div class="auth-container">
            <div class="auth-header">
                <h1>Bergabung dengan Café Radar</h1>
                <p>Buat akun baru untuk mulai menjelajahi</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> 
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form id="registerForm" action="register.php" method="POST" class="mt-4">
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                
                <!-- Input Username -->
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" 
                               class="form-control" 
                               id="username" 
                               name="username" 
                               value="<?php echo htmlspecialchars($input_values['username']); ?>"
                               placeholder="Masukkan username"
                               minlength="3"
                               maxlength="30"
                               pattern="[a-zA-Z0-9_]+"
                               title="Hanya huruf, angka, dan underscore (_)"
                               required>
                    </div>
                    <small class="text-muted">3-30 karakter, hanya huruf, angka, dan underscore</small>
                </div>
                
                <!-- Input Email -->
                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" 
                               class="form-control" 
                               id="email" 
                               name="email" 
                               value="<?php echo htmlspecialchars($input_values['email']); ?>"
                               placeholder="contoh@email.com"
                               required>
                    </div>
                </div>
                
                <!-- Input Password -->
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-group">
                        <input type="password" 
                               class="form-control" 
                               id="password" 
                               name="password" 
                               placeholder="Minimal 6 karakter"
                               minlength="6"
                               required>
                        <button type="button" 
                                class="input-group-text" 
                                onclick="togglePassword('password', this)"
                                style="cursor: pointer; border-left: 2px solid #e2e8f0;">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="strength-bar" id="passwordStrength"></div>
                    </div>
                    <div class="password-requirements">
                        <ul>
                            <li id="reqLength"><i class="fas fa-check requirement-not-met"></i> Minimal 6 karakter</li>
                            <li id="reqUppercase"><i class="fas fa-check requirement-not-met"></i> Mengandung huruf besar</li>
                            <li id="reqNumber"><i class="fas fa-check requirement-not-met"></i> Mengandung angka</li>
                        </ul>
                    </div>
                </div>
                
                <!-- Input Konfirmasi Password -->
                <div class="form-group">
                    <label for="confirm_password">Konfirmasi Password</label>
                    <div class="input-group">
                        <input type="password" 
                               class="form-control" 
                               id="confirm_password" 
                               name="confirm_password" 
                               placeholder="Ketik ulang password"
                               minlength="6"
                               required>
                        <button type="button" 
                                class="input-group-text" 
                                onclick="togglePassword('confirm_password', this)"
                                style="cursor: pointer; border-left: 2px solid #e2e8f0;">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <small id="confirmMessage" class="text-muted"></small>
                </div>
                
                <!-- Tombol Daftar -->
                <button type="submit" class="btn-register" name="register" id="registerBtn">
                    <i class="fas fa-user-plus me-2"></i>Daftar Sekarang
                </button>
                
                <!-- Link ke Halaman Login -->
                <div class="form-footer">
                    <p>Sudah punya akun? <a href="login.php">Login disini</a></p>
                </div>
            </form>
        </div>
    </main>

    <!-- [JAVASCRIPT] -->
    <script>
        // Fungsi untuk menampilkan/menyembunyikan password
        function togglePassword(inputId, button) {
            const input = document.getElementById(inputId);
            const icon = button.querySelector('i');
            
            // Toggle tipe input
            input.type = input.type === 'password' ? 'text' : 'password';
            
            // Toggle ikon mata
            const isPasswordVisible = input.type === 'text';
            icon.className = isPasswordVisible ? 'fas fa-eye-slash' : 'fas fa-eye';
            button.title = isPasswordVisible ? 'Sembunyikan password' : 'Tampilkan password';
        }
        
        // Fungsi untuk mengecek kekuatan password
        function checkPasswordStrength(password) {
            let strength = 0;
            const requirements = {
                length: password.length >= 6,
                uppercase: /[A-Z]/.test(password),
                number: /[0-9]/.test(password)
            };
            
            // Update requirement indicators
            document.getElementById('reqLength').className = requirements.length ? 'requirement-met' : 'requirement-not-met';
            document.getElementById('reqUppercase').className = requirements.uppercase ? 'requirement-met' : 'requirement-not-met';
            document.getElementById('reqNumber').className = requirements.number ? 'requirement-met' : 'requirement-not-met';
            
            // Calculate strength
            if (requirements.length) strength += 1;
            if (requirements.uppercase) strength += 1;
            if (requirements.number) strength += 1;
            
            // Update strength bar
            const strengthBar = document.getElementById('passwordStrength');
            strengthBar.className = 'strength-bar';
            
            if (password.length === 0) {
                strengthBar.style.width = '0%';
                strengthBar.className = 'strength-bar';
            } else if (strength === 1) {
                strengthBar.className += ' strength-weak';
            } else if (strength === 2) {
                strengthBar.className += ' strength-medium';
            } else if (strength === 3) {
                strengthBar.className += ' strength-strong';
            }
            
            return strength === 3;
        }
        
        // Fungsi untuk memvalidasi konfirmasi password
        function validatePasswordConfirm() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const message = document.getElementById('confirmMessage');
            
            if (confirmPassword.length === 0) {
                message.textContent = '';
                message.style.color = '#64748b';
            } else if (password === confirmPassword) {
                message.textContent = '✓ Password cocok';
                message.style.color = '#10b981';
            } else {
                message.textContent = '✗ Password tidak cocok';
                message.style.color = '#ef4444';
            }
        }
        
        // Event listeners
        document.getElementById('password').addEventListener('input', function() {
            checkPasswordStrength(this.value);
            validatePasswordConfirm();
        });
        
        document.getElementById('confirm_password').addEventListener('input', validatePasswordConfirm);
        
        // Validasi form sebelum submit
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const isStrongPassword = checkPasswordStrength(password);
            
            if (!isStrongPassword) {
                e.preventDefault();
                alert('Password belum memenuhi semua requirement!');
                return;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Konfirmasi password tidak sesuai!');
                return;
            }
            
            // Disable button selama proses submit
            const submitBtn = document.getElementById('registerBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mendaftarkan...';
        });
        
        // Real-time validation
        document.addEventListener('DOMContentLoaded', function() {
            const inputs = document.querySelectorAll('input[required]');
            inputs.forEach(input => {
                input.addEventListener('blur', function() {
                    if (!this.value) {
                        this.style.borderColor = '#ef4444';
                    } else {
                        this.style.borderColor = '#e2e8f0';
                    }
                });
            });
        });
    </script>
</body>
</html>