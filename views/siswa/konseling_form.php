<?php
// views/siswa/konseling_form.php - form pengajuan jadwal konseling
$role_wajib = 'siswa'; $judul = 'Ajukan Konseling'; $aktif = 'konseling';
require __DIR__ . '/../layout/header.php';
?>
<p>Pilih tanggal dan jam (07:00–15:00). Pengajuan akan diperiksa Guru BK.</p>
<form class="form-card" method="post" action="<?= BASE_URL ?>/actions/konseling.php" id="formKonseling">
  <?= csrf_field() ?><input type="hidden" name="aksi" value="ajukan">
  <label for="tanggal">Tanggal konseling</label>
  <input type="date" id="tanggal" name="tanggal" min="<?= date('Y-m-d') ?>" required>
  <label for="jam">Jam</label>
  <input type="time" id="jam" name="jam" min="07:00" max="15:00" required>
  <label for="topik">Topik / keperluan konseling</label>
  <textarea id="topik" name="topik" rows="3" maxlength="150" placeholder="Contoh: Ingin berkonsultasi tentang kesulitan belajar" required></textarea>
  <div class="form-aksi"><button class="btn" type="submit">Kirim Pengajuan</button><a class="btn btn-abu" href="konseling.php">Batal</a></div>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
