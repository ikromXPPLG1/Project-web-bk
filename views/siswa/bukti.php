<?php
// views/siswa/bukti.php - riwayat bukti milik siswa yang login
$role_wajib = 'siswa'; $judul = 'Bukti Saya'; $aktif = 'bukti';
require __DIR__ . '/../layout/header.php';

$status = in_array($_GET['status'] ?? '', ['menunggu', 'disetujui', 'ditolak'], true) ? $_GET['status'] : '';
$where  = "s.id_user = ? AND (? = '' OR b.status = ?)";

$stmt = $koneksi->prepare("SELECT COUNT(*) FROM bukti_siswa b INNER JOIN siswa s ON s.id_siswa = b.id_siswa WHERE $where");
$stmt->bind_param('iss', $_SESSION['id_user'], $status, $status);
$stmt->execute();
$p = paginasi((int) $stmt->get_result()->fetch_row()[0], (int) ($_GET['hal'] ?? 1));

$stmt = $koneksi->prepare(
    "SELECT b.id_bukti, b.tanggal, b.keterangan, b.status, b.catatan_bk, j.nama_jenis, j.poin
     FROM bukti_siswa b
     INNER JOIN siswa s ON s.id_siswa = b.id_siswa
     INNER JOIN jenis_poin j ON j.id_jenis = b.id_jenis
     WHERE $where
     ORDER BY b.created_at DESC
     LIMIT ? OFFSET ?"
);
$stmt->bind_param('issii', $_SESSION['id_user'], $status, $status, $p['per'], $p['offset']);
$stmt->execute();
$data = $stmt->get_result();
?>
<div class="toolbar">
  <form method="get">
    <select name="status">
      <option value="">Semua status</option>
      <?php foreach (['menunggu', 'disetujui', 'ditolak'] as $st): ?>
        <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
  </form>
  <a class="btn" href="bukti_form.php">+ Kirim Bukti</a>
</div>
<div class="tabel-wrap">
  <table>
    <tr><th>Foto</th><th>Tanggal</th><th>Prestasi</th><th>Keterangan</th><th>Status</th><th>Catatan BK</th><th>Aksi</th></tr>
    <?php if ($data->num_rows === 0): ?>
      <tr><td colspan="7" class="kosong">Belum ada bukti.</td></tr>
    <?php endif; while ($r = $data->fetch_assoc()): ?>
      <tr>
        <td><a href="<?= BASE_URL ?>/actions/foto.php?id=<?= (int) $r['id_bukti'] ?>" target="_blank"><img class="thumb" src="<?= BASE_URL ?>/actions/foto.php?id=<?= (int) $r['id_bukti'] ?>" alt="Foto bukti"></a></td>
        <td><?= e(date('d-m-Y', strtotime($r['tanggal']))) ?></td>
        <td class="wrap"><?= e($r['nama_jenis']) ?> (+<?= (int) $r['poin'] ?>)</td>
        <td class="wrap"><?= e($r['keterangan']) ?></td>
        <td><?= badge_status($r['status']) ?></td>
        <td class="wrap"><?= e($r['catatan_bk'] ?? '-') ?></td>
        <td class="aksi"><?php if ($r['status'] === 'menunggu') echo tombol_hapus('bukti', (int) $r['id_bukti'], 'Hapus bukti ini?'); else echo '-'; ?></td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php tampil_paginasi($p, ['status' => $status]); require __DIR__ . '/../layout/footer.php'; ?>
