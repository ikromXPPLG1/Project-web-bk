<?php
// views/admin/jenis_poin.php - master pelanggaran & prestasi
$judul = 'Kelola Jenis Poin'; $aktif = 'jenis_poin';
require __DIR__ . '/../layout/header.php';

$q        = trim($_GET['q'] ?? '');
$kategori = in_array($_GET['kategori'] ?? '', ['pelanggaran', 'prestasi'], true) ? $_GET['kategori'] : '';
$like     = '%' . $q . '%';
$where    = 'nama_jenis LIKE ? AND (? = \'\' OR kategori = ?)';

$stmt = $koneksi->prepare("SELECT COUNT(*) FROM jenis_poin WHERE $where");
$stmt->bind_param('sss', $like, $kategori, $kategori);
$stmt->execute();
$p = paginasi((int) $stmt->get_result()->fetch_row()[0], (int) ($_GET['hal'] ?? 1));

$stmt = $koneksi->prepare("SELECT id_jenis, nama_jenis, kategori, poin FROM jenis_poin WHERE $where ORDER BY kategori, poin, nama_jenis LIMIT ? OFFSET ?");
$stmt->bind_param('sssii', $like, $kategori, $kategori, $p['per'], $p['offset']);
$stmt->execute();
$data = $stmt->get_result();
?>
<div class="toolbar">
  <form method="get">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama jenis...">
    <select name="kategori">
      <option value="">Semua kategori</option>
      <option value="pelanggaran" <?= $kategori === 'pelanggaran' ? 'selected' : '' ?>>Pelanggaran</option>
      <option value="prestasi" <?= $kategori === 'prestasi' ? 'selected' : '' ?>>Prestasi</option>
    </select>
    <button class="btn" type="submit">Cari</button>
  </form>
  <a class="btn" href="jenis_poin_form.php">+ Tambah Jenis Poin</a>
</div>
<div class="tabel-wrap">
  <table>
    <tr><th>No</th><th>Nama Jenis</th><th>Kategori</th><th>Poin</th><th>Aksi</th></tr>
    <?php $no = $p['offset']; if ($data->num_rows === 0): ?>
      <tr><td colspan="5" class="kosong">Data tidak ditemukan.</td></tr>
    <?php endif; while ($r = $data->fetch_assoc()): ?>
      <tr>
        <td><?= ++$no ?></td>
        <td><?= e($r['nama_jenis']) ?></td>
        <td><span class="badge badge-<?= e($r['kategori']) ?>"><?= e($r['kategori']) ?></span></td>
        <td><?= $r['kategori'] === 'pelanggaran' ? '-' : '+' ?><?= (int) $r['poin'] ?></td>
        <td class="aksi">
          <a class="btn btn-edit" href="jenis_poin_form.php?id=<?= (int) $r['id_jenis'] ?>">Edit</a>
          <?= tombol_hapus('jenis_poin', (int) $r['id_jenis'], 'Hapus jenis poin ini?') ?>
        </td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php tampil_paginasi($p, ['q' => $q, 'kategori' => $kategori]); require __DIR__ . '/../layout/footer.php'; ?>
