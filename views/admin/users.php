<?php
// views/admin/users.php - daftar akun Guru BK & Wali Kelas (Read + pagination + search)
$judul = 'Kelola Pengguna'; $aktif = 'users';
require __DIR__ . '/../layout/header.php';

$q    = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';
$where = "role IN ('admin_bk','wali_kelas') AND (username LIKE ? OR nama_lengkap LIKE ?)";

$stmt = $koneksi->prepare("SELECT COUNT(*) FROM users WHERE $where");
$stmt->bind_param('ss', $like, $like);
$stmt->execute();
$p = paginasi((int) $stmt->get_result()->fetch_row()[0], (int) ($_GET['hal'] ?? 1));

$stmt = $koneksi->prepare("SELECT id_user, username, nama_lengkap, role, created_at FROM users WHERE $where ORDER BY role, nama_lengkap LIMIT ? OFFSET ?");
$stmt->bind_param('ssii', $like, $like, $p['per'], $p['offset']);
$stmt->execute();
$data = $stmt->get_result();
?>
<div class="toolbar">
  <form method="get">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari username / nama...">
    <button class="btn" type="submit">Cari</button>
  </form>
  <a class="btn" href="users_form.php">+ Tambah Pengguna</a>
</div>
<p><small>Akun siswa dikelola lewat menu <a href="siswa.php">Siswa</a>.</small></p>
<div class="tabel-wrap">
  <table>
    <tr><th>No</th><th>Username</th><th>Nama Lengkap</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr>
    <?php $no = $p['offset']; if ($data->num_rows === 0): ?>
      <tr><td colspan="6" class="kosong">Data tidak ditemukan.</td></tr>
    <?php endif; while ($r = $data->fetch_assoc()): ?>
      <tr>
        <td><?= ++$no ?></td>
        <td><?= e($r['username']) ?></td>
        <td><?= e($r['nama_lengkap']) ?></td>
        <td><span class="badge"><?= e($r['role']) ?></span></td>
        <td><?= e(date('d-m-Y', strtotime($r['created_at']))) ?></td>
        <td class="aksi">
          <a class="btn btn-edit" href="users_form.php?id=<?= (int) $r['id_user'] ?>">Edit</a>
          <?php if ((int) $r['id_user'] !== (int) $_SESSION['id_user']) echo tombol_hapus('users', (int) $r['id_user'], 'Hapus pengguna ini?'); ?>
        </td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php tampil_paginasi($p, ['q' => $q]); require __DIR__ . '/../layout/footer.php'; ?>
