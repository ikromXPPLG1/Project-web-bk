<?php
// views/admin/jenis_poin_form.php - form tambah / edit jenis poin
$aktif = 'jenis_poin';
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/helpers.php';
wajib_role(['admin_bk']);

$id  = (int) ($_GET['id'] ?? 0);
$row = ['nama_jenis' => '', 'kategori' => 'pelanggaran', 'poin' => ''];
if ($id > 0) {
    $stmt = $koneksi->prepare('SELECT nama_jenis, kategori, poin FROM jenis_poin WHERE id_jenis = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) { flash_set('error', 'Jenis poin tidak ditemukan.'); redirect(BASE_URL . '/views/admin/jenis_poin.php'); }
}
$judul = $id ? 'Edit Jenis Poin' : 'Tambah Jenis Poin';
require __DIR__ . '/../layout/header.php';
$kat = old('kategori', $row['kategori']);
?>
<form class="form-card" method="post" action="<?= BASE_URL ?>/actions/jenis_poin.php">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="simpan">
  <input type="hidden" name="id" value="<?= $id ?>">

  <label for="nama_jenis">Nama Pelanggaran / Prestasi</label>
  <input type="text" id="nama_jenis" name="nama_jenis" value="<?= e(old('nama_jenis', $row['nama_jenis'])) ?>" required>

  <div class="baris">
    <div>
      <label for="kategori">Kategori</label>
      <select id="kategori" name="kategori">
        <option value="pelanggaran" <?= $kat === 'pelanggaran' ? 'selected' : '' ?>>Pelanggaran (mengurangi poin)</option>
        <option value="prestasi" <?= $kat === 'prestasi' ? 'selected' : '' ?>>Prestasi (menambah poin)</option>
      </select>
    </div>
    <div>
      <label for="poin">Nilai Poin</label>
      <input type="number" id="poin" name="poin" min="1" max="100" value="<?= e(old('poin', $row['poin'])) ?>" required>
    </div>
  </div>

  <div class="form-aksi">
    <button class="btn" type="submit">Simpan</button>
    <a class="btn btn-abu" href="jenis_poin.php">Batal</a>
  </div>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
