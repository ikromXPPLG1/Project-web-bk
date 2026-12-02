<?php
// views/layout/sp_tabel.php - daftar Surat Peringatan (dipakai admin, wali, siswa)
// Variabel dari halaman pemanggil: $sp_role = 'admin_bk' | 'wali_kelas' | 'siswa'
$dari   = tanggal_atau($_GET['dari'] ?? '', '1970-01-01');
$sampai = tanggal_atau($_GET['sampai'] ?? '', '2999-12-31');

$kondisi = 'sn.tanggal_terbit BETWEEN ? AND ?';
$tipe    = 'ss';
$param   = [$dari, $sampai];
if ($sp_role === 'wali_kelas') {
    $kondisi .= ' AND kl.id_wali_kelas = ?'; $tipe .= 'i'; $param[] = (int) $_SESSION['id_user'];
} elseif ($sp_role === 'siswa') {
    $kondisi .= ' AND s.id_user = ?'; $tipe .= 'i'; $param[] = (int) $_SESSION['id_user'];
}
$from = "FROM sanksi sn
         INNER JOIN siswa s ON s.id_siswa = sn.id_siswa
         INNER JOIN kelas kl ON kl.id_kelas = s.id_kelas
         WHERE $kondisi";

$st = $koneksi->prepare("SELECT COUNT(*) $from");
$st->bind_param($tipe, ...$param);
$st->execute();
$p = paginasi((int) $st->get_result()->fetch_row()[0], (int) ($_GET['hal'] ?? 1));

$st = $koneksi->prepare("SELECT sn.id_sanksi, sn.tingkat_sp, sn.total_poin, sn.tanggal_terbit, sn.keterangan, s.nama_siswa, s.nis, kl.nama_kelas $from ORDER BY sn.tanggal_terbit DESC, sn.id_sanksi DESC LIMIT ? OFFSET ?");
$st->bind_param($tipe . 'ii', ...array_merge($param, [$p['per'], $p['offset']]));
$st->execute();
$data = $st->get_result();
?>
<div class="toolbar">
  <form method="get">
    <label>Dari <input type="date" name="dari" value="<?= $dari === '1970-01-01' ? '' : e($dari) ?>"></label>
    <label>Sampai <input type="date" name="sampai" value="<?= $sampai === '2999-12-31' ? '' : e($sampai) ?>"></label>
    <button class="btn" type="submit">Filter</button>
  </form>
</div>
<div class="tabel-wrap">
  <table>
    <tr><th>Tanggal Terbit</th><th>Siswa</th><th>Tingkat</th><th>Poin Saat Terbit</th><th>Keterangan</th><th>Aksi</th></tr>
    <?php if ($data->num_rows === 0): ?>
      <tr><td colspan="6" class="kosong">Belum ada Surat Peringatan.</td></tr>
    <?php endif; while ($r = $data->fetch_assoc()): ?>
      <tr>
        <td><?= e(date('d-m-Y', strtotime($r['tanggal_terbit']))) ?></td>
        <td><?= e($r['nama_siswa']) ?><div class="muted"><?= e($r['nis']) ?> · <?= e($r['nama_kelas']) ?></div></td>
        <td><span class="badge badge-pelanggaran"><?= e($r['tingkat_sp']) ?></span></td>
        <td><?= (int) $r['total_poin'] ?></td>
        <td class="wrap"><?= e($r['keterangan'] ?? '-') ?></td>
        <td class="aksi"><a class="btn" target="_blank" href="<?= BASE_URL ?>/views/sp_cetak.php?id=<?= (int) $r['id_sanksi'] ?>">Cetak SP</a></td>
      </tr>
    <?php endwhile; ?>
  </table>
</div>
<?php tampil_paginasi($p, ['dari' => $_GET['dari'] ?? '', 'sampai' => $_GET['sampai'] ?? '']); ?>
