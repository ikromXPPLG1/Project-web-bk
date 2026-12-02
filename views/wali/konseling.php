<?php
// views/wali/konseling.php - pantau konseling siswa kelas binaan (hanya lihat)
$role_wajib = 'wali_kelas'; $judul = 'Konseling Siswa Kelas'; $aktif = 'konseling';
require __DIR__ . '/../layout/header.php';

$q      = trim($_GET['q'] ?? '');
$like   = '%' . $q . '%';
$status = in_array($_GET['status'] ?? '', ['menunggu', 'disetujui', 'ditolak', 'selesai'], true) ? $_GET['status'] : '';
$from   = "FROM konseling k
           INNER JOIN siswa s ON s.id_siswa = k.id_siswa
           INNER JOIN kelas kl ON kl.id_kelas = s.id_kelas
           WHERE kl.id_wali_kelas = ? AND (s.nama_siswa LIKE ? OR s.nis LIKE ?) AND (? = '' OR k.status = ?)";

$st = $koneksi->prepare("SELECT COUNT(*) $from");
$st->bind_param('issss', $_SESSION['id_user'], $like, $like, $status, $status);
$st->execute();
$p = paginasi((int) $st->get_result()->fetch_row()[0], (int) ($_GET['hal'] ?? 1));

$st = $koneksi->prepare("SELECT k.tanggal, k.jam, k.topik, k.status, k.catatan_bk, s.nama_siswa, s.nis, kl.nama_kelas $from ORDER BY k.tanggal DESC, k.jam DESC LIMIT ? OFFSET ?");
$st->bind_param('issssii', $_SESSION['id_user'], $like, $like, $status, $status, $p['per'], $p['offset']);
$st->execute();
$data = $st->get_result();
?>
<div class="toolbar">
  <form method="get">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama / NIS...">
    <select name="status">
      <option value="">Semua status</option>
      <?php foreach (['menunggu', 'disetujui', 'ditolak', 'selesai'] as $s): ?>
        <option value="<?= $s ?>" <?= $s === $status ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Cari</button>
  </form>
</div>
<div class="tabel-wrap">
  <table>
    <tr><th>Jadwal</th><th>Siswa</th><th>Topik</th><th>Status</th><th>Catatan Guru BK</th></tr>
    <?php if ($data->num_rows === 0): ?>
      <tr><td colspan="5" class="kosong">Belum ada konseling untuk kelas binaan.</td></tr>
    <?php endif; while ($r = $data->fetch_assoc()): ?>
      <tr>
        <td><?= e(date('d-m-Y', strtotime($r['tanggal']))) ?><div class="muted"><?= e(substr($r['jam'], 0, 5)) ?></div></td>
        <td><?= e($r['nama_siswa']) ?><div class="muted"><?= e($r['nis']) ?> · <?= e($r['nama_kelas']) ?></div></td>
        <td class="wrap"><?= e($r['topik']) ?></td>
        <td><?= badge_status($r['status']) ?></td>
        <td class="wrap"><?= e($r['catatan_bk'] ?? '-') ?></td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php tampil_paginasi($p, ['q' => $q, 'status' => $status]); require __DIR__ . '/../layout/footer.php'; ?>
