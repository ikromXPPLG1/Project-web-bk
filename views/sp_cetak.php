<?php
// views/sp_cetak.php - surat peringatan siap cetak (Ctrl+P / tombol Cetak)
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

$id = (int) ($_GET['id'] ?? 0);
$st = $koneksi->prepare(
    'SELECT sn.id_sanksi, sn.tingkat_sp, sn.total_poin, sn.tanggal_terbit, sn.keterangan,
            s.id_siswa, s.id_user, s.nis, s.nama_siswa, s.nama_ortu,
            kl.nama_kelas, kl.tahun_ajaran, kl.id_wali_kelas, w.nama_lengkap AS wali
     FROM sanksi sn
     INNER JOIN siswa s ON s.id_siswa = sn.id_siswa
     INNER JOIN kelas kl ON kl.id_kelas = s.id_kelas
     LEFT JOIN users w ON w.id_user = kl.id_wali_kelas
     WHERE sn.id_sanksi = ?'
);
$st->bind_param('i', $id);
$st->execute();
$sp = $st->get_result()->fetch_assoc();

// Hak akses: Guru BK semua; wali hanya kelasnya; siswa hanya miliknya sendiri
$uid  = (int) $_SESSION['id_user'];
$role = $_SESSION['role'];
$boleh = $sp && (
    $role === 'admin_bk'
    || ($role === 'wali_kelas' && (int) $sp['id_wali_kelas'] === $uid)
    || ($role === 'siswa' && (int) $sp['id_user'] === $uid)
);
if (!$boleh) {
    http_response_code(403);
    die('Surat tidak ditemukan atau Anda tidak berhak mengakses.');
}

// Daftar pelanggaran siswa sampai tanggal SP terbit (JOIN catatan_poin + jenis_poin)
$st = $koneksi->prepare(
    "SELECT c.tanggal, j.nama_jenis, c.poin_efek
     FROM catatan_poin c INNER JOIN jenis_poin j ON j.id_jenis = c.id_jenis
     WHERE c.id_siswa = ? AND j.kategori = 'pelanggaran' AND c.tanggal <= ?
     ORDER BY c.tanggal"
);
$st->bind_param('is', $sp['id_siswa'], $sp['tanggal_terbit']);
$st->execute();
$pelanggaran = $st->get_result();

$n = (int) substr($sp['tingkat_sp'], 2);
$romawi = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
$nomor = sprintf('%03d/BK/%s/%s/%s', $sp['id_sanksi'], $sp['tingkat_sp'], $romawi[(int) date('n', strtotime($sp['tanggal_terbit']))], date('Y', strtotime($sp['tanggal_terbit'])));
$isi = [
    1 => 'Surat Peringatan I ini diberikan sebagai teguran tertulis pertama. Siswa diminta memperbaiki sikap dan mematuhi tata tertib sekolah.',
    2 => 'Surat Peringatan II ini diberikan karena pelanggaran terus berlanjut. Orang tua/wali diminta hadir ke sekolah untuk pembinaan bersama Guru BK.',
    3 => 'Surat Peringatan III ini merupakan peringatan terakhir. Orang tua/wali wajib hadir menemui Guru BK dan Wali Kelas, dan sekolah dapat menetapkan tindakan lanjutan sesuai tata tertib.',
][$n];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Surat Peringatan <?= e($sp['tingkat_sp']) ?> - <?= e($sp['nama_siswa']) ?></title>
  <style>
    body{font-family:"Times New Roman",serif;color:#000;background:#eef1f6;margin:0}
    .kertas{background:#fff;max-width:780px;margin:20px auto;padding:40px 48px;box-shadow:0 2px 12px rgba(0,0,0,.12)}
    .kop{text-align:center;border-bottom:3px double #000;padding-bottom:10px;margin-bottom:18px}
    .kop h1{margin:0;font-size:20px;text-transform:uppercase}.kop p{margin:2px 0;font-size:13px}
    .judul{text-align:center;margin:14px 0 4px;font-size:17px;font-weight:bold;text-decoration:underline;text-transform:uppercase}
    .nomor{text-align:center;margin:0 0 18px;font-size:14px}
    p,td,li{font-size:14px;line-height:1.55}
    table.identitas td{padding:1px 8px 1px 0;vertical-align:top}
    table.daftar{border-collapse:collapse;width:100%;margin:8px 0 14px}
    table.daftar th,table.daftar td{border:1px solid #000;padding:5px 8px;text-align:left;font-size:13px}
    .ttd{display:flex;justify-content:space-between;margin-top:36px;text-align:center;font-size:14px}
    .ttd div{width:44%}.ttd .garis{margin-top:64px;font-weight:bold;text-decoration:underline}
    .bar{text-align:center;padding:10px}.bar button{padding:8px 18px;font-size:14px;cursor:pointer}
    @media print{body{background:#fff}.kertas{box-shadow:none;margin:0;max-width:none;padding:0}.bar{display:none}}
  </style>
</head>
<body>
  <div class="bar"><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
  <div class="kertas">
    <div class="kop"><h1><?= e(NAMA_SEKOLAH) ?></h1><p><?= e(ALAMAT_SEKOLAH) ?></p><p>Bimbingan Konseling (BK)</p></div>
    <div class="judul">Surat Peringatan <?= $n ?></div>
    <p class="nomor">Nomor: <?= e($nomor) ?></p>
    <p>Kepada Yth. Orang Tua/Wali dari:</p>
    <table class="identitas">
      <tr><td>Nama</td><td>: <?= e($sp['nama_siswa']) ?></td></tr>
      <tr><td>NIS</td><td>: <?= e($sp['nis']) ?></td></tr>
      <tr><td>Kelas</td><td>: <?= e($sp['nama_kelas']) ?> (<?= e($sp['tahun_ajaran']) ?>)</td></tr>
      <tr><td>Orang tua/wali</td><td>: <?= e($sp['nama_ortu'] ?? '-') ?></td></tr>
    </table>
    <p>Berdasarkan catatan Bimbingan Konseling, total poin kedisiplinan siswa tersebut saat ini <b><?= (int) $sp['total_poin'] ?></b> dari 100 poin awal, sehingga mencapai batas <b><?= e($sp['tingkat_sp']) ?></b>. Pelanggaran yang tercatat:</p>
    <table class="daftar">
      <tr><th>No</th><th>Tanggal</th><th>Pelanggaran</th><th>Poin</th></tr>
      <?php $no = 0; if ($pelanggaran->num_rows === 0): ?>
        <tr><td colspan="4">Tidak ada data pelanggaran.</td></tr>
      <?php endif; while ($r = $pelanggaran->fetch_assoc()): ?>
        <tr><td><?= ++$no ?></td><td><?= e(tgl_id($r['tanggal'])) ?></td><td><?= e($r['nama_jenis']) ?></td><td><?= (int) $r['poin_efek'] ?></td></tr>
      <?php endwhile; ?>
    </table>
    <p><?= e($isi) ?></p>
    <p>Demikian surat ini disampaikan untuk dapat diperhatikan dan ditindaklanjuti.</p>
    <div class="ttd">
      <div>Mengetahui,<br>Wali Kelas<div class="garis"><?= e($sp['wali'] ?? '(...........................)') ?></div></div>
      <div><?= e(tgl_id($sp['tanggal_terbit'])) ?><br>Guru BK<div class="garis">(...........................)</div></div>
    </div>
  </div>
</body>
</html>
