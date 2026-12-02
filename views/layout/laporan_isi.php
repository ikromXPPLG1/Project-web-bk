<?php
// views/layout/laporan_isi.php - rekap poin per siswa dengan filter periode (dipakai admin & wali)
// Variabel dari halaman pemanggil: $lap_wali (bool) -> batasi ke kelas binaan wali login
$dari   = tanggal_atau($_GET['dari'] ?? '', date('Y-01-01'));
$sampai = tanggal_atau($_GET['sampai'] ?? '', date('Y-m-d'));
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}
$id_kelas = (int) ($_GET['kelas'] ?? 0);
$uid      = (int) $_SESSION['id_user'];

// Daftar kelas untuk dropdown
if ($lap_wali) {
    $k = $koneksi->prepare('SELECT id_kelas, nama_kelas FROM kelas WHERE id_wali_kelas = ? ORDER BY nama_kelas');
    $k->bind_param('i', $uid);
    $k->execute();
    $daftar_kelas = $k->get_result();
} else {
    $daftar_kelas = $koneksi->query('SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas');
}

$sql = "SELECT s.nis, s.nama_siswa, kl.nama_kelas, s.total_poin,
               COUNT(c.id_catatan) AS jml_catatan,
               COALESCE(SUM(CASE WHEN c.poin_efek < 0 THEN -c.poin_efek END), 0) AS tot_pelanggaran,
               COALESCE(SUM(CASE WHEN c.poin_efek > 0 THEN c.poin_efek END), 0) AS tot_prestasi,
               (SELECT COUNT(*) FROM sanksi sn WHERE sn.id_siswa = s.id_siswa AND sn.tanggal_terbit BETWEEN ? AND ?) AS jml_sp
        FROM siswa s
        INNER JOIN kelas kl ON kl.id_kelas = s.id_kelas
        LEFT JOIN catatan_poin c ON c.id_siswa = s.id_siswa AND c.tanggal BETWEEN ? AND ?
        WHERE (? = 0 OR s.id_kelas = ?)";
$tipe  = 'ssssii';
$param = [$dari, $sampai, $dari, $sampai, $id_kelas, $id_kelas];
if ($lap_wali) {
    $sql .= ' AND kl.id_wali_kelas = ?'; $tipe .= 'i'; $param[] = $uid;
}
$sql .= ' GROUP BY s.id_siswa, s.nis, s.nama_siswa, kl.nama_kelas, s.total_poin ORDER BY kl.nama_kelas, s.nama_siswa';
$st = $koneksi->prepare($sql);
$st->bind_param($tipe, ...$param);
$st->execute();
$rekap = $st->get_result()->fetch_all(MYSQLI_ASSOC);

$sum_pel = array_sum(array_column($rekap, 'tot_pelanggaran'));
$sum_pres = array_sum(array_column($rekap, 'tot_prestasi'));
$sum_sp = array_sum(array_column($rekap, 'jml_sp'));
?>
<div class="toolbar no-cetak">
  <form method="get">
    <label>Dari <input type="date" name="dari" value="<?= e($dari) ?>" required></label>
    <label>Sampai <input type="date" name="sampai" value="<?= e($sampai) ?>" required></label>
    <select name="kelas">
      <option value="0">Semua kelas</option>
      <?php while ($kl = $daftar_kelas->fetch_assoc()): ?>
        <option value="<?= (int) $kl['id_kelas'] ?>" <?= (int) $kl['id_kelas'] === $id_kelas ? 'selected' : '' ?>><?= e($kl['nama_kelas']) ?></option>
      <?php endwhile; ?>
    </select>
    <button class="btn" type="submit">Tampilkan</button>
  </form>
  <button type="button" class="btn btn-ok" data-cetak>Cetak / Simpan PDF</button>
</div>

<div class="kop-cetak">
  <strong><?= e(NAMA_SEKOLAH) ?></strong><br><?= e(ALAMAT_SEKOLAH) ?><br>
  <b>Rekap Poin Kedisiplinan Siswa</b> · Periode <?= e(tgl_id($dari)) ?> s.d. <?= e(tgl_id($sampai)) ?>
</div>

<div class="kartu-grid">
  <div class="kartu"><b><?= count($rekap) ?></b>Siswa</div>
  <div class="kartu"><b><?= (int) $sum_pel ?></b>Poin Pelanggaran</div>
  <div class="kartu"><b><?= (int) $sum_pres ?></b>Poin Prestasi</div>
  <div class="kartu"><b><?= (int) $sum_sp ?></b>SP Terbit</div>
</div>

<div class="tabel-wrap">
  <table>
    <tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th>Kelas</th><th>Jml Catatan</th><th>Pelanggaran</th><th>Prestasi</th><th>SP</th><th>Poin Saat Ini</th></tr>
    <?php if (!$rekap): ?>
      <tr><td colspan="9" class="kosong">Tidak ada data pada periode ini.</td></tr>
    <?php endif; foreach ($rekap as $i => $r): ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($r['nis']) ?></td>
        <td><?= e($r['nama_siswa']) ?></td>
        <td><?= e($r['nama_kelas']) ?></td>
        <td><?= (int) $r['jml_catatan'] ?></td>
        <td class="riwayat-negatif">-<?= (int) $r['tot_pelanggaran'] ?></td>
        <td class="riwayat-positif">+<?= (int) $r['tot_prestasi'] ?></td>
        <td><?= (int) $r['jml_sp'] ?></td>
        <td><b><?= (int) $r['total_poin'] ?></b></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
<p class="kop-cetak">Dicetak pada <?= e(tgl_id(date('Y-m-d'))) ?> oleh <?= e($_SESSION['nama_lengkap']) ?>.</p>
