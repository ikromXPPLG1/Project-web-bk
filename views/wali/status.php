<?php
// views/wali/status.php - bukti siswa kelas binaan yang SUDAH dikonfirmasi Guru BK
$role_wajib = 'wali_kelas'; $judul = 'Status Siswa'; $aktif = 'status';
require __DIR__ . '/../layout/header.php';

$q      = trim($_GET['q'] ?? '');
$like   = '%' . $q . '%';
$status = in_array($_GET['status'] ?? '', ['disetujui', 'ditolak'], true) ? $_GET['status'] : '';
// status 'menunggu' tidak pernah ditampilkan: Guru BK harus konfirmasi dulu
$from  = "FROM bukti_siswa b
          INNER JOIN siswa s ON s.id_siswa = b.id_siswa
          INNER JOIN kelas k ON k.id_kelas = s.id_kelas
          INNER JOIN jenis_poin j ON j.id_jenis = b.id_jenis
          WHERE k.id_wali_kelas = ? AND b.status IN ('disetujui','ditolak')
            AND s.nama_siswa LIKE ? AND (? = '' OR b.status = ?)";

$stmt = $koneksi->prepare("SELECT COUNT(*) $from");
$stmt->bind_param('isss', $_SESSION['id_user'], $like, $status, $status);
$stmt->execute();
$p = paginasi((int) $stmt->get_result()->fetch_row()[0], (int) ($_GET['hal'] ?? 1));

$stmt = $koneksi->prepare(
    "SELECT b.id_bukti, b.tanggal, b.keterangan, b.status, b.catatan_bk, b.diproses_at,
            s.nama_siswa, s.total_poin, k.nama_kelas, j.nama_jenis, j.poin
     $from ORDER BY b.diproses_at DESC LIMIT ? OFFSET ?"
);
$stmt->bind_param('isssii', $_SESSION['id_user'], $like, $status, $status, $p['per'], $p['offset']);
$stmt->execute();
$data = $stmt->get_result();
?>
<p><small>Hanya bukti yang sudah dikonfirmasi Guru BK yang ditampilkan di sini.</small></p>
<div class="toolbar">
  <form method="get">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama siswa...">
    <select name="status">
      <option value="">Disetujui &amp; ditolak</option>
      <option value="disetujui" <?= $status === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
      <option value="ditolak" <?= $status === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
    </select>
    <button class="btn" type="submit">Cari</button>
  </form>
</div>
<div class="tabel-wrap">
  <table>
    <tr><th>Foto</th><th>Siswa</th><th>Kelas</th><th>Prestasi</th><th>Keterangan</th><th>Status</th><th>Catatan BK</th><th>Total Poin</th></tr>
    <?php if ($data->num_rows === 0): ?>
      <tr><td colspan="8" class="kosong">Belum ada bukti yang dikonfirmasi.</td></tr>
    <?php endif; while ($r = $data->fetch_assoc()): ?>
      <tr>
        <td><a href="<?= BASE_URL ?>/actions/foto.php?id=<?= (int) $r['id_bukti'] ?>" target="_blank"><img class="thumb" src="<?= BASE_URL ?>/actions/foto.php?id=<?= (int) $r['id_bukti'] ?>" alt="Foto bukti"></a></td>
        <td><?= e($r['nama_siswa']) ?></td>
        <td><?= e($r['nama_kelas']) ?></td>
        <td class="wrap"><?= e($r['nama_jenis']) ?> (+<?= (int) $r['poin'] ?>)</td>
        <td class="wrap"><?= e($r['keterangan']) ?></td>
        <td><?= badge_status($r['status']) ?></td>
        <td class="wrap"><?= e($r['catatan_bk'] ?? '-') ?></td>
        <td><?= (int) $r['total_poin'] ?></td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php tampil_paginasi($p, ['q' => $q, 'status' => $status]); require __DIR__ . '/../layout/footer.php'; ?>
