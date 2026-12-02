<?php
// views/admin/dashboard.php - ringkasan data master
$judul = 'Dashboard Admin / Guru BK'; $aktif = 'dashboard';
require __DIR__ . '/../layout/header.php';

$hitung = fn(string $sql): int => (int) $koneksi->query($sql)->fetch_row()[0];
$kartu = [
    'Pengguna (BK & Wali)' => $hitung("SELECT COUNT(*) FROM users WHERE role IN ('admin_bk','wali_kelas')"),
    'Kelas'                => $hitung('SELECT COUNT(*) FROM kelas'),
    'Siswa'                => $hitung('SELECT COUNT(*) FROM siswa'),
    'Jenis Poin'           => $hitung('SELECT COUNT(*) FROM jenis_poin'),
    'Bukti Menunggu'       => $jml_menunggu,   // dihitung di layout/header.php
    'Konseling Menunggu'   => $jml_konseling,  // dihitung di layout/header.php
    'SP Terbit'            => $hitung('SELECT COUNT(*) FROM sanksi'),
];
?>
<p>Selamat datang, <?= e($_SESSION['nama_lengkap']) ?>. Kelola data master lewat menu di atas.</p>
<div class="kartu-grid">
  <?php foreach ($kartu as $label => $jumlah): ?>
    <div class="kartu"><b><?= $jumlah ?></b><?= e($label) ?></div>
  <?php endforeach; ?>
</div>
<p><a class="btn" href="riwayat.php">Lihat Riwayat Poin Seluruh Siswa</a> <a class="btn btn-abu" href="pelanggaran.php">Kelola Pelanggaran</a> <a class="btn btn-ok" href="laporan.php">Laporan Rekap</a></p>
<?php require __DIR__ . '/../layout/footer.php'; ?>
