<?php
$role_wajib='siswa'; $judul='Riwayat Poin Saya'; $aktif='riwayat'; require __DIR__.'/../layout/header.php';
$q=$koneksi->prepare('SELECT id_siswa,nama_siswa,total_poin FROM siswa WHERE id_user=?'); $q->bind_param('i',$_SESSION['id_user']); $q->execute(); $me=$q->get_result()->fetch_assoc();
if(!$me){ echo '<div class="hero-panel">Data siswa belum terhubung. Silakan hubungi Guru BK.</div>'; require __DIR__.'/../layout/footer.php'; exit; }
$jenis=$_GET['jenis']??''; if(!in_array($jenis,['pelanggaran','prestasi'],true)) $jenis='';
$from="FROM catatan_poin c JOIN jenis_poin j ON j.id_jenis=c.id_jenis LEFT JOIN users u ON u.id_user=c.id_pencatat WHERE c.id_siswa=? AND (?='' OR j.kategori=?)";
$count=$koneksi->prepare("SELECT COUNT(*) $from"); $count->bind_param('iss',$me['id_siswa'],$jenis,$jenis); $count->execute();
$p=paginasi((int)$count->get_result()->fetch_row()[0],(int)($_GET['hal']??1),10);
$stmt=$koneksi->prepare("SELECT c.tanggal,c.keterangan,c.poin_efek,c.created_at,j.nama_jenis,j.kategori,u.nama_lengkap $from ORDER BY c.tanggal DESC,c.id_catatan DESC LIMIT ? OFFSET ?");
$stmt->bind_param('issii',$me['id_siswa'],$jenis,$jenis,$p['per'],$p['offset']); $stmt->execute(); $data=$stmt->get_result();
?>
<div class="hero-panel"><strong>Perkembangan poin kamu</strong><p>Total poin saat ini: <b><?= (int)$me['total_poin'] ?></b>. Semua perubahan poin yang sudah disahkan Guru BK tercatat di halaman ini.</p></div>
<div class="filter-bar"><form method="get" style="display:flex;gap:8px;flex-wrap:wrap"><select name="jenis"><option value="">Semua riwayat</option><option value="prestasi" <?= $jenis==='prestasi'?'selected':'' ?>>Prestasi</option><option value="pelanggaran" <?= $jenis==='pelanggaran'?'selected':'' ?>>Pelanggaran</option></select><button class="btn" type="submit">Terapkan</button></form><a class="btn btn-abu" href="pelanggaran.php">Laporan saya</a><a class="btn" href="bukti.php">Bukti prestasi</a></div>
<div class="tabel-wrap"><table><tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th>Dicatat oleh</th><th>Perubahan poin</th></tr>
<?php if(!$data->num_rows): ?><tr><td colspan="5" class="kosong">Belum ada riwayat poin yang disahkan.</td></tr><?php endif; while($r=$data->fetch_assoc()): ?><tr><td><?= e(date('d-m-Y',strtotime($r['tanggal']))) ?></td><td><span class="badge <?= $r['kategori']==='prestasi'?'badge-prestasi':'badge-pelanggaran' ?>"><?= e(ucfirst($r['kategori'])) ?> · <?= e($r['nama_jenis']) ?></span></td><td class="wrap"><?= e($r['keterangan']??'-') ?></td><td><?= e($r['nama_lengkap']??'Guru BK') ?></td><td class="<?= (int)$r['poin_efek']>=0?'riwayat-positif':'riwayat-negatif' ?>"><?= (int)$r['poin_efek']>0?'+':'' ?><?= (int)$r['poin_efek'] ?></td></tr><?php endwhile; ?></table></div>
<?php tampil_paginasi($p,['jenis'=>$jenis]); require __DIR__.'/../layout/footer.php'; ?>
