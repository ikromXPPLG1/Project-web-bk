<?php
// actions/login_proses.php - proses autentikasi
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header('Location: ' . BASE_URL . '/login.php?pesan=kosong');
    exit;
}

$stmt = $koneksi->prepare(
    'SELECT id_user, username, password, nama_lengkap, role FROM users WHERE username = ?'
);
$stmt->bind_param('s', $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user || !password_verify($password, $user['password'])) {
    header('Location: ' . BASE_URL . '/login.php?pesan=gagal');
    exit;
}

session_regenerate_id(true);
$_SESSION['id_user']      = $user['id_user'];
$_SESSION['username']     = $user['username'];
$_SESSION['nama_lengkap'] = $user['nama_lengkap'];
$_SESSION['role']         = $user['role'];

header('Location: ' . BASE_URL . HALAMAN_ROLE[$user['role']]);
exit;
