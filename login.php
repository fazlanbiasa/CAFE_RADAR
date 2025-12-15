<?php
/**
 * ============================================
 * HALAMAN LOGIN - CAFE RADAR
 * Halaman untuk login pengguna
 * 
 * @version 1.0.0
 * @last_updated 2023-11-18
 * ============================================
 */

// [INISIALISASI] ============================================
session_start();
// Cegah cache agar form tidak memuat data lama saat kembali/back
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

// Jika sudah login, arahkan ke halaman utama
if (isset($_SESSION['user_id'])) {
    header('Location: tampilan-awal.php');
    exit;
}
// Jika baru logout, kosongkan field dan hapus flag
if (isset($_SESSION['just_logged_out'])) {
    $username = '';
    unset($_SESSION['just_logged_out']);
}

require_once 'config/koneksi.php';

$error = '';
$username = '';
$loginSuccess = false; // kept for compatibility but not used to render overlay
$successTitle = '';
$successMessage = '';

// [PROSES LOGIN] ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi';
    } else {
        try {
            // Cari pengguna berdasarkan username/email (ikutkan kolom role)
            $query = "SELECT * FROM users WHERE (username = ? OR email = ?) LIMIT 1";
            $stmt = $koneksi->prepare($query);
            $stmt->bind_param("ss", $username, $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                // Verifikasi password
                if (password_verify($password, $user['password'])) {
                    // Regenerasi session ID untuk keamanan
                    session_regenerate_id(true);
                    // Set session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'] ?? 'user';
                    // Siapkan notifikasi untuk halaman berikutnya (tampilan-awal)
                    $successTitle = 'Login Berhasil';
                    $namaTampil = $user['username'] ?: ($user['email'] ?? '');
                    $successMessage = 'Selamat datang, ' . htmlspecialchars($namaTampil) . '!';
                    $_SESSION['success_title'] = $successTitle;
                    $_SESSION['success_message'] = $successMessage;
                    // Redirect berdasarkan role
                    if (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin') {
                        header('Location: dashboard_admin.php');
                    } else {
                        header('Location: tampilan-awal.php');
                    }
                    exit;
                }
            }
            
            if (!$loginSuccess) {
                $error = 'Username atau password salah';
            }
            
        } catch (Exception $e) {
            error_log("Kesalahan login: " . $e->getMessage());
            $error = 'Terjadi kesalahan. Silakan coba lagi nanti.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Login ke akun Cafe Radar">
    <title>Login - Café Radar</title>
    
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
        /* Custom styles for login page */
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-color: #f8f9fa;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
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
            margin: 0 auto;
            padding: 2.5rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        
        .auth-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .auth-header h1 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
        }
        
        .auth-header p {
            color: var(--text-muted);
            margin: 0;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-color);
        }
        
        .form-group input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        
        .form-group input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.1);
            outline: none;
        }
        
        .btn-login {
            width: 100%;
            padding: 0.85rem;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s, transform 0.1s;
        }
        
        .btn-login:hover {
            background: var(--primary-dark);
        }
        
        .btn-login:active {
            transform: translateY(1px);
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
        }
        
        .form-footer a:hover {
            text-decoration: underline;
        }
        
        .input-group {
            position: relative;
            display: flex;
            width: 100%;
        }
        
        .input-group .input-group-text {
            background-color: #f8f9fa;
            border: 1px solid var(--border-color);
            border-right: none;
            border-radius: 8px 0 0 8px;
            padding: 0 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
        }
        
        .input-group input {
            border-radius: 0 8px 8px 0 !important;
            border-left: none !important;
        }
        
    </style>
</head>
<body>
    
    <!-- [NAVBAR] -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="tampilan-awal.php" class="logo">
                    <i class="fas fa-coffee"></i>
                    Café Radar
                </a>
            </div>
            <div class="nav-right">
                <a href="tampilan-awal.php" class="nav-btn">
                    <i class="fas fa-arrow-left"></i>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </nav>

    <!-- [MAIN CONTENT] -->
    <main class="container">
        <div class="auth-container">
            <div class="auth-header">
                <h1>Masuk ke Akun</h1>
                <p>Silakan masuk dengan akun Anda</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="notification error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" autocomplete="off">
                <div class="form-group">
                    <label for="username">Username atau Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               autocomplete="off"
                               placeholder="Masukkan username atau email Anda"
                               value="<?= htmlspecialchars($username) ?>" 
                               required 
                               autofocus>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               autocomplete="new-password"
                               placeholder="Masukkan password Anda"
                               required>
                        <button type="button" id="togglePassword" class="input-group-text" style="border-left: none; border-radius: 0 8px 8px 0; cursor: pointer;">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <button type="submit" name="login" class="btn-login">
                    <i class="fas fa-sign-in-alt me-2"></i>Masuk
                </button>
                
                <div class="form-footer">
                    <p>Belum punya akun? <a href="register.php">Daftar Sekarang</a></p>
                </div>
            </form>
        </div>
    </main>

    <script>
        // no-op for login page (toast will be shown on tampilan-awal)
        // Toggle password visibility
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            if (togglePassword) {
                togglePassword.addEventListener('click', function() {
                    const password = document.getElementById('password');
                    const icon = this.querySelector('i');
                    if (password.type === 'password') {
                        password.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        password.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                });
            }

            // nothing here
        });
    </script>
</body>
</html>
