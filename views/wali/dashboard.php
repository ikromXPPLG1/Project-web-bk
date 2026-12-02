<?php
// views/wali/dashboard.php - ringkasan kelas yang diampu
$role_wajib = 'wali_kelas'; $judul = 'Dashboard Wali Kelas'; $aktif = 'dashboard';
require __DIR__ . '/../layout/header.php';

$stmt = $koneksi->prepare('SELECT k.nama_kelas, k.tahun_ajaran, (SELECT COUNT(*) FROM siswa s WHERE s.id_kelas = k.id_kelas) AS jml FROM kelas k WHERE k.id_wali_kelas = ? ORDER BY k.nama_kelas');
$stmt->bind_param('i', $_SESSION['id_user']);
$stmt->execute();
$kelas = $stmt->get_result();
?>
<p>Selamat datang, <?= e($_SESSION['nama_lengkap']) ?>.</p>
<?php if ($kelas->num_rows === 0): ?>
  <p>Anda belum ditetapkan sebagai wali kelas. Hubungi Guru BK.</p>
<?php else: ?>
  <div class="kartu-grid">
    <?php while ($k = $kelas->fetch_assoc()): ?>
      <div class="kartu"><b><?= (int) $k['jml'] ?></b><?= e($k['nama_kelas']) ?> (<?= e($k['tahun_ajaran']) ?>)</div>
    <?php endwhile; ?>
  </div>
  <p><a class="btn" href="status.php">Lihat Status Siswa</a> <a class="btn btn-abu" href="riwayat.php">Riwayat Poin Kelas</a></p>
<?php endif; require __DIR__ . '/../layout/footer.php'; ?>
