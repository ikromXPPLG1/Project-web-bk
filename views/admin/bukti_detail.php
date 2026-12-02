<?php
// views/admin/bukti_detail.php - periksa foto bukti, lalu setujui / tolak
$aktif = 'bukti';
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/helpers.php';
wajib_role(['admin_bk']);

$id   = (int) ($_GET['id'] ?? 0);
$stmt = $koneksi->prepare(
    'SELECT b.id_bukti, b.tanggal, b.keterangan, b.status, b.catatan_bk, b.created_at, b.diproses_at,
            s.nama_siswa, s.nis, s.total_poin, k.nama_kelas, j.nama_jenis, j.poin, u.nama_lengkap AS guru
     FROM bukti_siswa b
     INNER JOIN siswa s ON s.id_siswa = b.id_siswa
     INNER JOIN kelas k ON k.id_kelas = s.id_kelas
     INNER JOIN jenis_poin j ON j.id_jenis = b.id_jenis
     LEFT JOIN users u ON u.id_user = b.id_guru_bk
     WHERE b.id_bukti = ?'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$b = $stmt->get_result()->fetch_assoc();
if (!$b) { flash_set('error', 'Bukti tidak ditemukan.'); redirect(BASE_URL . '/views/admin/bukti.php'); }

$judul = 'Periksa Bukti';
require __DIR__ . '/../layout/header.php';
?>
<div class="detail">
  <dl>
    <dt>Siswa</dt><dd><?= e($b['nama_siswa']) ?> (NIS <?= e($b['nis']) ?>)</dd>
    <dt>Kelas</dt><dd><?= e($b['nama_kelas']) ?></dd>
    <dt>Prestasi</dt><dd><?= e($b['nama_jenis']) ?> (+<?= (int) $b['poin'] ?> poin)</dd>
    <dt>Tanggal</dt><dd><?= e(date('d-m-Y', strtotime($b['tanggal']))) ?></dd>
    <dt>Keterangan</dt><dd><?= e($b['keterangan']) ?></dd>
    <dt>Poin saat ini</dt><dd><?= (int) $b['total_poin'] ?></dd>
    <dt>Status</dt><dd><?= badge_status($b['status']) ?></dd>
    <?php if ($b['status'] !== 'menunggu'): ?>
      <dt>Diproses oleh</dt><dd><?= e($b['guru'] ?? '-') ?> pada <?= e(date('d-m-Y H:i', strtotime($b['diproses_at']))) ?></dd>
      <dt>Catatan BK</dt><dd><?= e($b['catatan_bk'] ?? '-') ?></dd>
    <?php endif; ?>
  </dl>
  <a href="<?= BASE_URL ?>/actions/foto.php?id=<?= (int) $b['id_bukti'] ?>" target="_blank">
    <img class="foto-besar" src="<?= BASE_URL ?>/actions/foto.php?id=<?= (int) $b['id_bukti'] ?>" alt="Foto bukti">
  </a>

  <?php if ($b['status'] === 'menunggu'): ?>
    <form method="post" action="<?= BASE_URL ?>/actions/bukti.php" style="margin-top:16px">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="proses">
      <input type="hidden" name="id" value="<?= (int) $b['id_bukti'] ?>">
      <label for="catatan_bk">Catatan <small>(wajib diisi bila ditolak)</small></label>
      <textarea id="catatan_bk" name="catatan_bk" rows="2" maxlength="255"></textarea>
      <div class="form-aksi">
        <button class="btn btn-ok" type="submit" name="keputusan" value="setujui" onclick="return confirm('Setujui bukti ini? Poin siswa akan bertambah.')">Setujui</button>
        <button class="btn btn-danger" type="submit" name="keputusan" value="tolak" onclick="if (!document.getElementById('catatan_bk').value.trim()) { alert('Isi alasan penolakan.'); return false; } return confirm('Tolak bukti ini?')">Tolak</button>
        <a class="btn btn-abu" href="bukti.php">Kembali</a>
      </div>
    </form>
  <?php else: ?>
    <p><a class="btn btn-abu" href="bukti.php">Kembali</a></p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
