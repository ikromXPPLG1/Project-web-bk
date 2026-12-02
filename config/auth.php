<?php
// config/auth.php - session guard / middleware
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// BASE_URL otomatis, jadi aplikasi bisa dibuka lewat http://localhost/bk-app
// maupun http://bk-app.test (virtual host Laragon) tanpa mengubah kode.
$root = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$proj = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
define('BASE_URL', rtrim(($root !== '' && stripos($proj, $root) === 0) ? substr($proj, strlen($root)) : '/bk-app', '/'));
unset($root, $proj);

// Dashboard tujuan untuk tiap role
const HALAMAN_ROLE = [
    'admin_bk'   => '/views/admin/dashboard.php',
    'wali_kelas' => '/views/wali/dashboard.php',
    'siswa'      => '/views/siswa/dashboard.php',
];

// Wajib login: kalau belum, redirect ke login.php
function wajib_login(): void
{
    if (empty($_SESSION['id_user'])) {
        header('Location: ' . BASE_URL . '/login.php?pesan=belum_login');
        exit;
    }
}

// Wajib punya role tertentu: kalau tidak cocok, kembalikan ke dashboard miliknya
function wajib_role(array $role_diizinkan): void
{
    wajib_login();
    if (!in_array($_SESSION['role'], $role_diizinkan, true)) {
        header('Location: ' . BASE_URL . HALAMAN_ROLE[$_SESSION['role']]);
        exit;
    }
}
