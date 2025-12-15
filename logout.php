<?php
ob_start();
session_start();
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}
session_destroy();
session_start();
$_SESSION['success_title'] = 'Logout Berhasil';
$_SESSION['success_message'] = 'Anda telah berhasil logout.';
$_SESSION['just_logged_out'] = true;
ob_end_clean();
header('Location: tampilan-awal.php?notice=logout');
exit;
