<?php
// views/siswa/bukti_form.php - form kirim bukti prestasi (upload foto)
$role_wajib = 'siswa'; $judul = 'Kirim Bukti Prestasi'; $aktif = 'bukti';
require __DIR__ . '/../layout/header.php';

$jenis = $koneksi->query("SELECT id_jenis, nama_jenis, poin FROM jenis_poin WHERE kategori = 'prestasi' ORDER BY poin, nama_jenis");
$dipilih = (int) old('id_jenis', 0);
?>
<form class="form-card" id="formBukti" method="post" enctype="multipart/form-data" action="<?= BASE_URL ?>/actions/bukti.php">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="kirim">

  <label for="id_jenis">Jenis Prestasi</label>
  <select id="id_jenis" name="id_jenis" required>
    <option value="">- Pilih jenis prestasi -</option>
    <?php while ($j = $jenis->fetch_assoc()): ?>
      <option value="<?= (int) $j['id_jenis'] ?>" <?= (int) $j['id_jenis'] === $dipilih ? 'selected' : '' ?>><?= e($j['nama_jenis']) ?> (+<?= (int) $j['poin'] ?> poin)</option>
    <?php endwhile; ?>
  </select>

  <label for="tanggal">Tanggal Kegiatan</label>
  <input type="date" id="tanggal" name="tanggal" max="<?= date('Y-m-d') ?>" value="<?= e(old('tanggal', date('Y-m-d'))) ?>" required>

  <label for="keterangan">Keterangan</label>
  <textarea id="keterangan" name="keterangan" rows="3" maxlength="255" placeholder="Contoh: Juara 2 lomba web design tingkat kota" required><?= e(old('keterangan')) ?></textarea>

  <label for="foto">Foto Bukti <small>(JPG / PNG / WEBP, maks 2 MB)</small></label>
  <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" required>
  <img id="preview" class="preview" alt="Pratinjau foto">

  <p><small>Bukti akan diperiksa Guru BK. Poin bertambah setelah bukti disetujui.</small></p>
  <div class="form-aksi">
    <button class="btn" type="submit">Kirim</button>
    <a class="btn btn-abu" href="bukti.php">Batal</a>
  </div>
</form>
<script>
  // Validasi client-side: tipe & ukuran foto + pratinjau
  var input = document.getElementById('foto'), prev = document.getElementById('preview');
  input.addEventListener('change', function () {
    var f = this.files[0];
    prev.style.display = 'none';
    if (!f) return;
    if (['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) === -1) { alert('Format foto harus JPG, PNG, atau WEBP.'); this.value = ''; return; }
    if (f.size > 2 * 1024 * 1024) { alert('Ukuran foto maksimal 2 MB.'); this.value = ''; return; }
    prev.src = URL.createObjectURL(f); prev.style.display = 'block';
  });
  document.getElementById('formBukti').addEventListener('submit', function (e) {
    if (!input.files.length) { e.preventDefault(); alert('Foto bukti wajib dipilih.'); input.focus(); }
  });
</script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
