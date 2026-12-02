<?php
// views/admin/konseling.php - Guru BK memproses pengajuan konseling (modal persetujuan)
$judul = 'Pengajuan Konseling'; $aktif = 'konseling';
require __DIR__ . '/../layout/header.php';

$q      = trim($_GET['q'] ?? '');
$like   = '%' . $q . '%';
$status = in_array($_GET['status'] ?? '', ['menunggu', 'disetujui', 'ditolak', 'selesai'], true) ? $_GET['status'] : '';
$from   = "FROM konseling k
           INNER JOIN siswa s ON s.id_siswa = k.id_siswa
           INNER JOIN kelas kl ON kl.id_kelas = s.id_kelas
           WHERE (s.nama_siswa LIKE ? OR s.nis LIKE ?) AND (? = '' OR k.status = ?)";

$st = $koneksi->prepare("SELECT COUNT(*) $from");
$st->bind_param('ssss', $like, $like, $status, $status);
$st->execute();
$p = paginasi((int) $st->get_result()->fetch_row()[0], (int) ($_GET['hal'] ?? 1));

$st = $koneksi->prepare(
    "SELECT k.id_konseling, k.tanggal, k.jam, k.topik, k.status, k.catatan_bk, s.nama_siswa, s.nis, kl.nama_kelas
     $from ORDER BY FIELD(k.status,'menunggu','disetujui','ditolak','selesai'), k.tanggal, k.jam LIMIT ? OFFSET ?"
);
$st->bind_param('ssssii', $like, $like, $status, $status, $p['per'], $p['offset']);
$st->execute();
$data = $st->get_result();
?>
<div class="toolbar">
  <form method="get">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama / NIS...">
    <select name="status">
      <option value="">Semua status</option>
      <?php foreach (['menunggu', 'disetujui', 'ditolak', 'selesai'] as $s): ?>
        <option value="<?= $s ?>" <?= $s === $status ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Cari</button>
  </form>
</div>
<div class="tabel-wrap">
  <table>
    <tr><th>Jadwal</th><th>Siswa</th><th>Topik</th><th>Status</th><th>Catatan</th><th>Aksi</th></tr>
    <?php if ($data->num_rows === 0): ?>
      <tr><td colspan="6" class="kosong">Tidak ada data konseling.</td></tr>
    <?php endif; while ($r = $data->fetch_assoc()): ?>
      <tr>
        <td><?= e(date('d-m-Y', strtotime($r['tanggal']))) ?><div class="muted"><?= e(substr($r['jam'], 0, 5)) ?></div></td>
        <td><?= e($r['nama_siswa']) ?><div class="muted"><?= e($r['nis']) ?> · <?= e($r['nama_kelas']) ?></div></td>
        <td class="wrap"><?= e($r['topik']) ?></td>
        <td><?= badge_status($r['status']) ?></td>
        <td class="wrap"><?= e($r['catatan_bk'] ?? '-') ?></td>
        <td class="aksi">
          <?php if ($r['status'] === 'menunggu'): ?>
            <button type="button" class="btn btn-ok" data-modal-open="modalProses" data-id="<?= (int) $r['id_konseling'] ?>" data-keputusan="setujui" data-judul="Setujui jadwal <?= e($r['nama_siswa']) ?>">Setujui</button>
            <button type="button" class="btn btn-danger" data-modal-open="modalProses" data-id="<?= (int) $r['id_konseling'] ?>" data-keputusan="tolak" data-judul="Tolak pengajuan <?= e($r['nama_siswa']) ?>">Tolak</button>
          <?php elseif ($r['status'] === 'disetujui'): ?>
            <button type="button" class="btn" data-modal-open="modalProses" data-id="<?= (int) $r['id_konseling'] ?>" data-keputusan="selesai" data-judul="Tandai selesai: <?= e($r['nama_siswa']) ?>">Selesai</button>
          <?php else: ?>-<?php endif; ?>
        </td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php tampil_paginasi($p, ['q' => $q, 'status' => $status]); ?>

<dialog id="modalProses" class="modal">
  <form method="post" action="<?= BASE_URL ?>/actions/konseling.php">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="proses">
    <input type="hidden" name="id" value="">
    <input type="hidden" name="keputusan" value="">
    <h3 class="modal-judul">Proses konseling</h3>
    <label for="catatan_bk">Catatan untuk siswa <small class="muted" data-catatan-info>(opsional)</small></label>
    <textarea id="catatan_bk" name="catatan_bk" rows="3" maxlength="255"></textarea>
    <div class="form-aksi"><button class="btn" type="submit">Simpan</button><button class="btn btn-abu" type="button" data-modal-tutup>Batal</button></div>
  </form>
</dialog>
<?php require __DIR__ . '/../layout/footer.php'; ?>
