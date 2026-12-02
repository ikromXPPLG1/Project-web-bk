<?php
// views/admin/siswa_form.php - form tambah / edit siswa
$aktif = 'siswa';
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/helpers.php';
wajib_role(['admin_bk']);

$id  = (int) ($_GET['id'] ?? 0);
$row = ['nis' => '', 'nama_siswa' => '', 'jenis_kelamin' => 'L', 'id_kelas' => 0, 'nama_ortu' => '', 'no_hp_ortu' => '', 'username' => ''];
if ($id > 0) {
    $stmt = $koneksi->prepare(
        'SELECT s.nis, s.nama_siswa, s.jenis_kelamin, s.id_kelas, s.nama_ortu, s.no_hp_ortu, u.username
         FROM siswa s INNER JOIN users u ON u.id_user = s.id_user WHERE s.id_siswa = ?'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) { flash_set('error', 'Siswa tidak ditemukan.'); redirect(BASE_URL . '/views/admin/siswa.php'); }
}
$judul = $id ? 'Edit Siswa' : 'Tambah Siswa';
require __DIR__ . '/../layout/header.php';
$jk    = old('jenis_kelamin', $row['jenis_kelamin']);
$kelas_dipilih = (int) old('id_kelas', $row['id_kelas']);
$kelas = $koneksi->query('SELECT id_kelas, nama_kelas, tahun_ajaran FROM kelas ORDER BY nama_kelas');
?>
<form class="form-card" method="post" action="<?= BASE_URL ?>/actions/siswa.php">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="simpan">
  <input type="hidden" name="id" value="<?= $id ?>">

  <div class="baris">
    <div>
      <label for="nis">NIS</label>
      <input type="text" id="nis" name="nis" value="<?= e(old('nis', $row['nis'])) ?>" required>
    </div>
    <div>
      <label for="jenis_kelamin">Jenis Kelamin</label>
      <select id="jenis_kelamin" name="jenis_kelamin">
        <option value="L" <?= $jk === 'L' ? 'selected' : '' ?>>Laki-laki</option>
        <option value="P" <?= $jk === 'P' ? 'selected' : '' ?>>Perempuan</option>
      </select>
    </div>
  </div>

  <label for="nama_siswa">Nama Siswa</label>
  <input type="text" id="nama_siswa" name="nama_siswa" value="<?= e(old('nama_siswa', $row['nama_siswa'])) ?>" required>

  <label for="id_kelas">Kelas</label>
  <select id="id_kelas" name="id_kelas" required>
    <option value="">- Pilih kelas -</option>
    <?php while ($k = $kelas->fetch_assoc()): ?>
      <option value="<?= (int) $k['id_kelas'] ?>" <?= (int) $k['id_kelas'] === $kelas_dipilih ? 'selected' : '' ?>><?= e($k['nama_kelas'] . ' (' . $k['tahun_ajaran'] . ')') ?></option>
    <?php endwhile; ?>
  </select>

  <div class="baris">
    <div>
      <label for="nama_ortu">Nama Orang Tua / Wali</label>
      <input type="text" id="nama_ortu" name="nama_ortu" value="<?= e(old('nama_ortu', $row['nama_ortu'])) ?>">
    </div>
    <div>
      <label for="no_hp_ortu">No. HP Orang Tua</label>
      <input type="text" id="no_hp_ortu" name="no_hp_ortu" value="<?= e(old('no_hp_ortu', $row['no_hp_ortu'])) ?>">
    </div>
  </div>

  <label for="username">Username Login</label>
  <input type="text" id="username" name="username" value="<?= e(old('username', $row['username'])) ?>" <?= $id ? 'readonly' : 'required' ?>>

  <label for="password">Password <?= $id ? '<small>(kosongkan jika tidak diganti)</small>' : '' ?></label>
  <input type="password" id="password" name="password" <?= $id ? '' : 'required' ?>>

  <div class="form-aksi">
    <button class="btn" type="submit">Simpan</button>
    <a class="btn btn-abu" href="siswa.php">Batal</a>
  </div>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
