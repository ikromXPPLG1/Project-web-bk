<?php
// views/layout/header.php - layout bersama (sekaligus session guard). Default role: admin_bk.
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/helpers.php';

$role_wajib = $role_wajib ?? 'admin_bk';
wajib_role([$role_wajib]);

$judul = $judul ?? 'Halaman';
$aktif = $aktif ?? '';
$semua_menu = [
    'admin_bk' => [
        'dashboard'  => ['Dashboard',        '/views/admin/dashboard.php'],
        'users'      => ['Pengguna',         '/views/admin/users.php'],
        'kelas'      => ['Kelas',            '/views/admin/kelas.php'],
        'siswa'      => ['Siswa',            '/views/admin/siswa.php'],
        'jenis_poin' => ['Jenis Poin',       '/views/admin/jenis_poin.php'],
        'bukti'      => ['Verifikasi Bukti', '/views/admin/bukti.php'],
        'pelanggaran' => ['Pelanggaran', '/views/admin/pelanggaran.php'],
        'riwayat' => ['Riwayat Poin', '/views/admin/riwayat.php'],
        'konseling' => ['Konseling', '/views/admin/konseling.php'],
        'sp'        => ['Surat Peringatan', '/views/admin/sp.php'],
        'laporan'   => ['Laporan', '/views/admin/laporan.php'],
    ],
    'wali_kelas' => [
        'dashboard' => ['Dashboard',    '/views/wali/dashboard.php'],
        'status'    => ['Status Siswa', '/views/wali/status.php'],
        'riwayat'   => ['Riwayat Poin', '/views/wali/riwayat.php'],
        'konseling' => ['Konseling', '/views/wali/konseling.php'],
        'sp'        => ['Surat Peringatan', '/views/wali/sp.php'],
        'laporan'   => ['Laporan', '/views/wali/laporan.php'],
    ],
    'siswa' => [
        'dashboard' => ['Dashboard',  '/views/siswa/dashboard.php'],
        'bukti'     => ['Bukti Prestasi', '/views/siswa/bukti.php'],
        'pelanggaran' => ['Lapor Pelanggaran', '/views/siswa/pelanggaran.php'],
        'riwayat' => ['Riwayat Poin', '/views/siswa/riwayat.php'],
        'konseling' => ['Konseling', '/views/siswa/konseling.php'],
        'sp'        => ['Surat Peringatan', '/views/siswa/sp.php'],
    ],
];
$menu = $semua_menu[$role_wajib];

// Jumlah bukti yang menunggu konfirmasi (badge menu admin)
$jml_menunggu = 0;
$jml_konseling = 0;
if ($role_wajib === 'admin_bk') {
    try {
        $jml_konseling = (int) $koneksi->query("SELECT COUNT(*) FROM konseling WHERE status = 'menunggu'")->fetch_row()[0];
        $jml_menunggu = (int) $koneksi->query("SELECT COUNT(*) FROM bukti_siswa WHERE status = 'menunggu'")->fetch_row()[0];
    } catch (mysqli_sql_exception $ex) {
        // tabel bukti_siswa belum dibuat (update_bukti.sql belum dijalankan)
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> - Sistem Informasi BK</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
  <header class="topbar">
    <strong class="brand"><span class="logo">BK</span> Sistem Informasi BK</strong>
    <span class="user">
      <span class="avatar"><?= e(mb_strtoupper(mb_substr($_SESSION['nama_lengkap'], 0, 1))) ?></span>
      <?= e($_SESSION['nama_lengkap']) ?>
      <em><?= e(['admin_bk' => 'Guru BK', 'wali_kelas' => 'Wali Kelas', 'siswa' => 'Siswa'][$_SESSION['role']] ?? $_SESSION['role']) ?></em>
      <a href="<?= BASE_URL ?>/actions/logout.php">Logout</a>
    </span>
  </header>
  <nav class="menu">
    <?php foreach ($menu as $kunci => [$label, $url]): ?>
      <a href="<?= BASE_URL . $url ?>" class="<?= $kunci === $aktif ? 'aktif' : '' ?>"><?= e($label) ?><?php if ($kunci === 'bukti' && $jml_menunggu > 0): ?> <span class="notif"><?= $jml_menunggu ?></span><?php endif; ?><?php if ($kunci === 'konseling' && $jml_konseling > 0): ?> <span class="notif"><?= $jml_konseling ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <main class="container">
    <h2><?= e($judul) ?></h2>
    <?php flash_tampil(); ?>
