<?php
// views/siswa/konseling.php - daftar pengajuan konseling milik siswa
$role_wajib = 'siswa'; $judul = 'Konseling Saya'; $aktif = 'konseling';
require __DIR__ . '/../layout/header.php';

$q = $koneksi->prepare('SELECT id_siswa FROM siswa WHERE id_user = ?');
$q->bind_param('i', $_SESSION['id_user']);
$q->execute();
$id_siswa = (int) ($q->get_result()->fetch_assoc()['id_siswa'] ?? 0);

$q = $koneksi->prepare('SELECT COUNT(*) FROM konseling WHERE id_siswa = ?');
$q->bind_param('i', $id_siswa);
$q->execute();
$p = paginasi((int) $q->get_result()->fetch_row()[0], (int) ($_GET['hal'] ?? 1));

$q = $koneksi->prepare(
    'SELECT k.id_konseling, k.tanggal, k.jam, k.topik, k.status, k.catatan_bk, g.nama_lengkap AS guru
     FROM konseling k LEFT JOIN users g ON g.id_user = k.id_guru_bk
     WHERE k.id_siswa = ? ORDER BY k.tanggal DESC, k.jam DESC LIMIT ? OFFSET ?'
);
$q->bind_param('iii', $id_siswa, $p['per'], $p['offset']);
$q->execute();
$data = $q->get_result();
?>
<div class="toolbar"><span></span><a class="btn" href="konseling_form.php">+ Ajukan Konseling</a></div>
<div class="tabel-wrap">
  <table>
    <tr><th>Tanggal</th><th>Jam</th><th>Topik</th><th>Status</th><th>Catatan Guru BK</th><th>Aksi</th></tr>
    <?php if ($data->num_rows === 0): ?>
      <tr><td colspan="6" class="kosong">Belum ada pengajuan konseling.</td></tr>
    <?php endif; while ($r = $data->fetch_assoc()): ?>
      <tr>
        <td><?= e(date('d-m-Y', strtotime($r['tanggal']))) ?></td>
        <td><?= e(substr($r['jam'], 0, 5)) ?></td>
        <td class="wrap"><?= e($r['topik']) ?></td>
        <td><?= badge_status($r['status']) ?></td>
        <td class="wrap"><?= e($r['catatan_bk'] ?? '-') ?></td>
        <td class="aksi">
          <?php if ($r['status'] === 'menunggu'): ?>
            <form class="inline" method="post" action="<?= BASE_URL ?>/actions/konseling.php" onsubmit="return confirm('Batalkan pengajuan ini?')">
              <?= csrf_field() ?><input type="hidden" name="aksi" value="batal"><input type="hidden" name="id" value="<?= (int) $r['id_konseling'] ?>">
              <button type="submit" class="btn btn-danger">Batalkan</button>
            </form>
          <?php else: ?>-<?php endif; ?>
        </td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php tampil_paginasi($p); require __DIR__ . '/../layout/footer.php'; ?>
