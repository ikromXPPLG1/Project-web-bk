<?php
// views/admin/users_form.php - form tambah / edit pengguna
$aktif = 'users';
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/helpers.php';
wajib_role(['admin_bk']);

$id  = (int) ($_GET['id'] ?? 0);
$row = ['username' => '', 'nama_lengkap' => '', 'role' => 'wali_kelas'];
if ($id > 0) {
    $stmt = $koneksi->prepare("SELECT username, nama_lengkap, role FROM users WHERE id_user = ? AND role IN ('admin_bk','wali_kelas')");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) { flash_set('error', 'Pengguna tidak ditemukan.'); redirect(BASE_URL . '/views/admin/users.php'); }
}
$judul = $id ? 'Edit Pengguna' : 'Tambah Pengguna';
require __DIR__ . '/../layout/header.php';
$role = old('role', $row['role']);
?>
<form class="form-card" method="post" action="<?= BASE_URL ?>/actions/users.php">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="simpan">
  <input type="hidden" name="id" value="<?= $id ?>">

  <label for="username">Username</label>
  <input type="text" id="username" name="username" value="<?= e(old('username', $row['username'])) ?>" required>

  <label for="nama_lengkap">Nama Lengkap</label>
  <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= e(old('nama_lengkap', $row['nama_lengkap'])) ?>" required>

  <label for="role">Role</label>
  <select id="role" name="role">
    <option value="admin_bk"   <?= $role === 'admin_bk' ? 'selected' : '' ?>>Admin / Guru BK</option>
    <option value="wali_kelas" <?= $role === 'wali_kelas' ? 'selected' : '' ?>>Wali Kelas</option>
  </select>

  <label for="password">Password <?= $id ? '<small>(kosongkan jika tidak diganti)</small>' : '' ?></label>
  <input type="password" id="password" name="password" <?= $id ? '' : 'required' ?>>

  <div class="form-aksi">
    <button class="btn" type="submit">Simpan</button>
    <a class="btn btn-abu" href="users.php">Batal</a>
  </div>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
