<?php
// views/admin/kelas.php - daftar kelas (JOIN wali kelas + jumlah siswa)
$judul = 'Kelola Kelas'; $aktif = 'kelas';
require __DIR__ . '/../layout/header.php';

$q    = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';

$stmt = $koneksi->prepare('SELECT COUNT(*) FROM kelas WHERE nama_kelas LIKE ? OR tahun_ajaran LIKE ?');
$stmt->bind_param('ss', $like, $like);
$stmt->execute();
$p = paginasi((int) $stmt->get_result()->fetch_row()[0], (int) ($_GET['hal'] ?? 1));

$stmt = $koneksi->prepare(
    'SELECT k.id_kelas, k.nama_kelas, k.tahun_ajaran, u.nama_lengkap AS wali_kelas,
            (SELECT COUNT(*) FROM siswa s WHERE s.id_kelas = k.id_kelas) AS jml_siswa
     FROM kelas k
     LEFT JOIN users u ON u.id_user = k.id_wali_kelas
     WHERE k.nama_kelas LIKE ? OR k.tahun_ajaran LIKE ?
     ORDER BY k.tahun_ajaran DESC, k.nama_kelas
     LIMIT ? OFFSET ?'
);
$stmt->bind_param('ssii', $like, $like, $p['per'], $p['offset']);
$stmt->execute();
$data = $stmt->get_result();
?>
<div class="toolbar">
  <form method="get">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari kelas / tahun ajaran...">
    <button class="btn" type="submit">Cari</button>
  </form>
  <a class="btn" href="kelas_form.php">+ Tambah Kelas</a>
</div>
<div class="tabel-wrap">
  <table>
    <tr><th>No</th><th>Kelas</th><th>Tahun Ajaran</th><th>Wali Kelas</th><th>Jml Siswa</th><th>Aksi</th></tr>
    <?php $no = $p['offset']; if ($data->num_rows === 0): ?>
      <tr><td colspan="6" class="kosong">Data tidak ditemukan.</td></tr>
    <?php endif; while ($r = $data->fetch_assoc()): ?>
      <tr>
        <td><?= ++$no ?></td>
        <td><?= e($r['nama_kelas']) ?></td>
        <td><?= e($r['tahun_ajaran']) ?></td>
        <td><?= e($r['wali_kelas'] ?? '-') ?></td>
        <td><?= (int) $r['jml_siswa'] ?></td>
        <td class="aksi">
          <a class="btn btn-edit" href="kelas_form.php?id=<?= (int) $r['id_kelas'] ?>">Edit</a>
          <?= tombol_hapus('kelas', (int) $r['id_kelas'], 'Hapus kelas ini?') ?>
        </td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php tampil_paginasi($p, ['q' => $q]); require __DIR__ . '/../layout/footer.php'; ?>
