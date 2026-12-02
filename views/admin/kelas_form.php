<?php
// views/admin/kelas_form.php - form tambah / edit kelas
$aktif = 'kelas';
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/helpers.php';
wajib_role(['admin_bk']);

$id  = (int) ($_GET['id'] ?? 0);
$row = ['nama_kelas' => '', 'tahun_ajaran' => '2026/2027', 'id_wali_kelas' => ''];
if ($id > 0) {
    $stmt = $koneksi->prepare('SELECT nama_kelas, tahun_ajaran, id_wali_kelas FROM kelas WHERE id_kelas = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) { flash_set('error', 'Kelas tidak ditemukan.'); redirect(BASE_URL . '/views/admin/kelas.php'); }
}
$judul = $id ? 'Edit Kelas' : 'Tambah Kelas';
require __DIR__ . '/../layout/header.php';
$wali_dipilih = (int) old('id_wali_kelas', $row['id_wali_kelas']);
$walis = $koneksi->query("SELECT id_user, nama_lengkap FROM users WHERE role = 'wali_kelas' ORDER BY nama_lengkap");
?>
<form class="form-card" method="post" action="<?= BASE_URL ?>/actions/kelas.php">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="simpan">
  <input type="hidden" name="id" value="<?= $id ?>">

  <label for="nama_kelas">Nama Kelas</label>
  <input type="text" id="nama_kelas" name="nama_kelas" value="<?= e(old('nama_kelas', $row['nama_kelas'])) ?>" placeholder="XI PPLG 1" required>

  <label for="tahun_ajaran">Tahun Ajaran</label>
  <input type="text" id="tahun_ajaran" name="tahun_ajaran" value="<?= e(old('tahun_ajaran', $row['tahun_ajaran'])) ?>" placeholder="2026/2027" required>

  <label for="id_wali_kelas">Wali Kelas</label>
  <select id="id_wali_kelas" name="id_wali_kelas">
    <option value="0">- Belum ditentukan -</option>
    <?php while ($w = $walis->fetch_assoc()): ?>
      <option value="<?= (int) $w['id_user'] ?>" <?= (int) $w['id_user'] === $wali_dipilih ? 'selected' : '' ?>><?= e($w['nama_lengkap']) ?></option>
    <?php endwhile; ?>
  </select>

  <div class="form-aksi">
    <button class="btn" type="submit">Simpan</button>
    <a class="btn btn-abu" href="kelas.php">Batal</a>
  </div>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
