<?php
// views/admin/siswa.php - daftar siswa (JOIN kelas & users) + search, filter kelas, pagination
$judul = 'Kelola Siswa'; $aktif = 'siswa';
require __DIR__ . '/../layout/header.php';

$q        = trim($_GET['q'] ?? '');
$id_kelas = (int) ($_GET['kelas'] ?? 0);
$like     = '%' . $q . '%';
$where    = '(s.nama_siswa LIKE ? OR s.nis LIKE ?) AND (? = 0 OR s.id_kelas = ?)';

$stmt = $koneksi->prepare("SELECT COUNT(*) FROM siswa s WHERE $where");
$stmt->bind_param('ssii', $like, $like, $id_kelas, $id_kelas);
$stmt->execute();
$p = paginasi((int) $stmt->get_result()->fetch_row()[0], (int) ($_GET['hal'] ?? 1));

$stmt = $koneksi->prepare(
    "SELECT s.id_siswa, s.nis, s.nama_siswa, s.jenis_kelamin, s.total_poin, k.nama_kelas, u.username
     FROM siswa s
     INNER JOIN kelas k ON k.id_kelas = s.id_kelas
     INNER JOIN users u ON u.id_user = s.id_user
     WHERE $where
     ORDER BY k.nama_kelas, s.nama_siswa
     LIMIT ? OFFSET ?"
);
$stmt->bind_param('ssiiii', $like, $like, $id_kelas, $id_kelas, $p['per'], $p['offset']);
$stmt->execute();
$data  = $stmt->get_result();
$kelas = $koneksi->query('SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas');
?>
<div class="toolbar">
  <form method="get" data-live-url="<?= BASE_URL ?>/actions/cari_siswa.php">
    <input type="text" name="q" autocomplete="off" value="<?= e($q) ?>" placeholder="Cari nama / NIS...">
    <select name="kelas">
      <option value="0">Semua kelas</option>
      <?php while ($k = $kelas->fetch_assoc()): ?>
        <option value="<?= (int) $k['id_kelas'] ?>" <?= (int) $k['id_kelas'] === $id_kelas ? 'selected' : '' ?>><?= e($k['nama_kelas']) ?></option>
      <?php endwhile; ?>
    </select>
    <button class="btn" type="submit">Cari</button>
  </form>
  <a class="btn" href="siswa_form.php">+ Tambah Siswa</a>
</div>
<div class="tabel-wrap">
  <table id="tabelLive">
    <tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th>L/P</th><th>Kelas</th><th>Username</th><th>Total Poin</th><th>Aksi</th></tr>
    <?php $no = $p['offset']; if ($data->num_rows === 0): ?>
      <tr><td colspan="8" class="kosong">Data tidak ditemukan.</td></tr>
    <?php endif; while ($r = $data->fetch_assoc()): ?>
      <tr>
        <td><?= ++$no ?></td>
        <td><?= e($r['nis']) ?></td>
        <td><?= e($r['nama_siswa']) ?></td>
        <td><?= e($r['jenis_kelamin']) ?></td>
        <td><?= e($r['nama_kelas']) ?></td>
        <td><?= e($r['username']) ?></td>
        <td><?= (int) $r['total_poin'] ?></td>
        <td class="aksi">
          <a class="btn btn-edit" href="siswa_form.php?id=<?= (int) $r['id_siswa'] ?>">Edit</a>
          <?= tombol_hapus('siswa', (int) $r['id_siswa'], 'Hapus siswa ini beserta akun dan riwayat poinnya?') ?>
        </td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php tampil_paginasi($p, ['q' => $q, 'kelas' => $id_kelas]); require __DIR__ . '/../layout/footer.php'; ?>
