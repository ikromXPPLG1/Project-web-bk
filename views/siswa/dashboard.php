<?php
// views/siswa/dashboard.php - ringkasan poin & status bukti siswa
$role_wajib = 'siswa'; $judul = 'Dashboard Siswa / Orang Tua'; $aktif = 'dashboard';
require __DIR__ . '/../layout/header.php';

$stmt = $koneksi->prepare('SELECT s.id_siswa, s.nama_siswa, s.nis, s.total_poin, k.nama_kelas FROM siswa s INNER JOIN kelas k ON k.id_kelas = s.id_kelas WHERE s.id_user = ?');
$stmt->bind_param('i', $_SESSION['id_user']);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();
?>
<?php if (!$siswa): ?>
  <p>Data siswa untuk akun ini belum dibuat. Hubungi Guru BK.</p>
<?php else:
  $st = ['menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0];
  try {
      $q = $koneksi->prepare('SELECT status, COUNT(*) FROM bukti_siswa WHERE id_siswa = ? GROUP BY status');
      $q->bind_param('i', $siswa['id_siswa']);
      $q->execute();
      foreach ($q->get_result()->fetch_all() as [$status, $jml]) $st[$status] = (int) $jml;
  } catch (mysqli_sql_exception $ex) { /* tabel bukti_siswa belum ada */ }
?>
  <p><b><?= e($siswa['nama_siswa']) ?></b> &middot; NIS <?= e($siswa['nis']) ?> &middot; <?= e($siswa['nama_kelas']) ?></p>
  <div class="kartu-grid">
    <div class="kartu"><b><?= (int) $siswa['total_poin'] ?></b>Total Poin</div>
    <div class="kartu"><b><?= $st['menunggu'] ?></b>Bukti Menunggu</div>
    <div class="kartu"><b><?= $st['disetujui'] ?></b>Bukti Disetujui</div>
    <div class="kartu"><b><?= $st['ditolak'] ?></b>Bukti Ditolak</div>
  </div>
  <p><a class="btn" href="bukti_form.php">+ Kirim Bukti Prestasi</a> <a class="btn btn-abu" href="pelanggaran_form.php">+ Laporkan Pelanggaran</a> <a class="btn btn-ok" href="riwayat.php">Lihat Riwayat Poin</a> <a class="btn" href="konseling_form.php">+ Ajukan Konseling</a></p>
<?php endif; require __DIR__ . '/../layout/footer.php'; ?>
