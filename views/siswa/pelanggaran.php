<?php
$role_wajib='siswa'; $judul='Laporan Pelanggaran Saya'; $aktif='pelanggaran'; require __DIR__.'/../layout/header.php';
$q=$koneksi->prepare('SELECT s.id_siswa FROM siswa s WHERE s.id_user=?'); $q->bind_param('i',$_SESSION['id_user']); $q->execute(); $me=$q->get_result()->fetch_assoc();
if(!$me){ echo '<p>Data siswa belum tersedia. Hubungi Guru BK.</p>'; require __DIR__.'/../layout/footer.php'; exit; }
$q=$koneksi->prepare("SELECT l.id_laporan,l.foto,l.tanggal,l.keterangan,l.status,l.catatan_bk,dit.nama_siswa AS terlapor,j.nama_jenis,j.poin FROM laporan_pelanggaran l JOIN siswa dit ON dit.id_siswa=l.id_siswa JOIN jenis_poin j ON j.id_jenis=l.id_jenis WHERE l.id_pelapor=? AND l.sumber='laporan_siswa' ORDER BY l.created_at DESC");
$q->bind_param('i',$me['id_siswa']); $q->execute(); $data=$q->get_result();
?>
<div class="toolbar"><a class="btn" href="pelanggaran_form.php">+ Buat Laporan</a></div>
<p>Laporan yang kamu kirim hanya dapat diperiksa oleh Guru BK. Poin baru berubah jika laporan disetujui.</p>
<div class="tabel-wrap"><table><tr><th>Bukti</th><th>Tanggal</th><th>Siswa</th><th>Pelanggaran</th><th>Keterangan</th><th>Status</th><th>Catatan BK</th></tr>
<?php if(!$data->num_rows): ?><tr><td colspan="7" class="kosong">Belum ada laporan.</td></tr><?php endif; while($r=$data->fetch_assoc()): ?>
<tr><td><?php if(!empty($r['foto'])): ?><a href="<?= BASE_URL ?>/actions/foto_pelanggaran.php?id=<?= (int)$r['id_laporan'] ?>" target="_blank">Lihat foto</a><?php else: ?>-<?php endif; ?></td><td><?= e(date('d-m-Y',strtotime($r['tanggal']))) ?></td><td><?= e($r['terlapor']) ?></td><td><?= e($r['nama_jenis']) ?> (-<?= (int)$r['poin'] ?>)</td><td class="wrap"><?= e($r['keterangan']) ?></td><td><?= badge_status($r['status']) ?></td><td class="wrap"><?= e($r['catatan_bk']??'-') ?></td></tr>
<?php endwhile; ?></table></div>
<?php require __DIR__.'/../layout/footer.php'; ?>
