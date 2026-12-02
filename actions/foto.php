<?php
// actions/foto.php?id=.. - menyajikan foto bukti dengan pengecekan hak akses
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

$id   = (int) ($_GET['id'] ?? 0);
$stmt = $koneksi->prepare(
    'SELECT b.foto, b.status, s.id_user, k.id_wali_kelas
     FROM bukti_siswa b
     INNER JOIN siswa s ON s.id_siswa = b.id_siswa
     INNER JOIN kelas k ON k.id_kelas = s.id_kelas
     WHERE b.id_bukti = ?'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$b = $stmt->get_result()->fetch_assoc();

$uid  = (int) $_SESSION['id_user'];
$role = $_SESSION['role'];
$boleh = $b && (
    $role === 'admin_bk'
    || ($role === 'siswa' && (int) $b['id_user'] === $uid)
    // wali kelas hanya boleh melihat bukti kelasnya yang sudah diproses Guru BK
    || ($role === 'wali_kelas' && (int) $b['id_wali_kelas'] === $uid && $b['status'] !== 'menunggu')
);
if (!$boleh) {
    http_response_code(403);
    die('Anda tidak berhak mengakses foto ini.');
}

$path = dir_bukti() . '/' . basename($b['foto']);
if (!is_file($path)) {
    http_response_code(404);
    die('File tidak ditemukan.');
}
header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($path));
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
readfile($path);
