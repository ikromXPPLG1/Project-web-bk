<?php
// views/admin/bukti.php - daftar bukti siswa untuk dikonfirmasi Guru BK
$judul = 'Verifikasi Bukti'; $aktif = 'bukti';
require __DIR__ . '/../layout/header.php';

$q      = trim($_GET['q'] ?? '');
$like   = '%' . $q . '%';
$status = array_key_exists('status', $_GET)
    ? (in_array($_GET['status'], ['menunggu', 'disetujui', 'ditolak'], true) ? $_GET['status'] : '')
    : 'menunggu';   // default: yang perlu diproses
$from = "FROM bukti_siswa b
         INNER JOIN siswa s ON s.id_siswa = b.id_siswa
         INNER JOIN kelas k ON k.id_kelas = s.id_kelas
         INNER JOIN jenis_poin j ON j.id_jenis = b.id_jenis
         WHERE s.nama_siswa LIKE ? AND (? = '' OR b.status = ?)";

$stmt = $koneksi->prepare("SELECT COUNT(*) $from");
$stmt->bind_param('sss', $like, $status, $status);
$stmt->execute();
$p = paginasi((int) $stmt->get_result()->fetch_row()[0], (int) ($_GET['hal'] ?? 1));

$stmt = $koneksi->prepare(
    "SELECT b.id_bukti, b.tanggal, b.keterangan, b.status, s.nama_siswa, k.nama_kelas, j.nama_jenis, j.poin
     $from ORDER BY (b.status = 'menunggu') DESC, b.created_at DESC LIMIT ? OFFSET ?"
);
$stmt->bind_param('sssii', $like, $status, $status, $p['per'], $p['offset']);
$stmt->execute();
$data = $stmt->get_result();
?>
<div class="toolbar">
  <form method="get">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama siswa...">
    <select name="status">
      <option value="">Semua status</option>
      <?php foreach (['menunggu', 'disetujui', 'ditolak'] as $st): ?>
        <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Cari</button>
  </form>
</div>
<div class="tabel-wrap">
  <table>
    <tr><th>Foto</th><th>Siswa</th><th>Kelas</th><th>Prestasi</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr>
    <?php if ($data->num_rows === 0): ?>
      <tr><td colspan="7" class="kosong">Tidak ada bukti.</td></tr>
    <?php endif; while ($r = $data->fetch_assoc()): ?>
      <tr>
        <td><img class="thumb" src="<?= BASE_URL ?>/actions/foto.php?id=<?= (int) $r['id_bukti'] ?>" alt="Foto bukti"></td>
        <td><?= e($r['nama_siswa']) ?></td>
        <td><?= e($r['nama_kelas']) ?></td>
        <td class="wrap"><?= e($r['nama_jenis']) ?> (+<?= (int) $r['poin'] ?>)</td>
        <td><?= e(date('d-m-Y', strtotime($r['tanggal']))) ?></td>
        <td><?= badge_status($r['status']) ?></td>
        <td><a class="btn <?= $r['status'] === 'menunggu' ? '' : 'btn-abu' ?>" href="bukti_detail.php?id=<?= (int) $r['id_bukti'] ?>"><?= $r['status'] === 'menunggu' ? 'Periksa' : 'Lihat' ?></a></td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php tampil_paginasi($p, ['q' => $q, 'status' => $status]); require __DIR__ . '/../layout/footer.php'; ?>
