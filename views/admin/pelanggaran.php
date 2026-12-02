<?php
$judul='Pelanggaran Siswa'; $aktif='pelanggaran'; require __DIR__.'/../layout/header.php';
$jenis=$koneksi->query("SELECT id_jenis,nama_jenis,poin FROM jenis_poin WHERE kategori='pelanggaran' ORDER BY nama_jenis");
$siswa=$koneksi->query('SELECT id_siswa,nama_siswa,nis FROM siswa ORDER BY nama_siswa');
$status=in_array($_GET['status']??'',['menunggu','disetujui','ditolak'],true)?$_GET['status']:'';
$q=$koneksi->prepare("SELECT l.id_laporan,l.tanggal,l.keterangan,l.status,l.catatan_bk,l.sumber,l.foto,s.nama_siswa,k.nama_kelas,j.nama_jenis,j.poin,u.nama_lengkap AS pelapor FROM laporan_pelanggaran l JOIN siswa s ON s.id_siswa=l.id_siswa JOIN kelas k ON k.id_kelas=s.id_kelas JOIN jenis_poin j ON j.id_jenis=l.id_jenis LEFT JOIN siswa sp ON sp.id_siswa=l.id_pelapor LEFT JOIN users u ON u.id_user=sp.id_user WHERE (?='' OR l.status=?) ORDER BY (l.status='menunggu') DESC,l.created_at DESC");
$q->bind_param('ss',$status,$status); $q->execute(); $data=$q->get_result();
?>
<h3>Catat Pelanggaran Langsung</h3>
<p>Gunakan bagian ini jika Guru BK mencatat kejadian berdasarkan pemeriksaan langsung. Poin langsung dikurangi dan masuk ke riwayat siswa.</p>
<form class="form-card" method="post" action="<?= BASE_URL ?>/actions/pelanggaran.php">
 <?= csrf_field() ?><input type="hidden" name="aksi" value="catat_langsung">
 <label>Siswa</label><select name="id_siswa" required><option value="">- Pilih siswa -</option><?php while($s=$siswa->fetch_assoc()): ?><option value="<?= (int)$s['id_siswa'] ?>"><?= e($s['nama_siswa']) ?> (<?= e($s['nis']) ?>)</option><?php endwhile; ?></select>
 <label>Jenis pelanggaran</label><select name="id_jenis" required><option value="">- Pilih jenis -</option><?php while($j=$jenis->fetch_assoc()): ?><option value="<?= (int)$j['id_jenis'] ?>"><?= e($j['nama_jenis']) ?> (-<?= (int)$j['poin'] ?> poin)</option><?php endwhile; ?></select>
 <label>Tanggal kejadian</label><input type="date" name="tanggal" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
 <label>Keterangan</label><textarea name="keterangan" rows="3" maxlength="255" placeholder="Jelaskan kejadian secara singkat dan faktual" required></textarea>
 <button class="btn" type="submit" onclick="return confirm('Catat pelanggaran ini dan kurangi poin siswa?')">Simpan Catatan</button>
</form>
<h3>Daftar Laporan dan Riwayat Pelanggaran</h3>
<div class="toolbar"><form method="get"><select name="status"><option value="">Semua status</option><?php foreach(['menunggu','disetujui','ditolak'] as $st): ?><option value="<?= $st ?>" <?= $status===$st?'selected':'' ?>><?= ucfirst($st) ?></option><?php endforeach; ?></select><button class="btn" type="submit">Filter</button></form></div>
<div class="tabel-wrap"><table><tr><th>Bukti</th><th>Tanggal</th><th>Siswa Terlapor</th><th>Kelas</th><th>Jenis</th><th>Keterangan</th><th>Asal</th><th>Status</th><th>Proses</th></tr>
<?php if(!$data->num_rows): ?><tr><td colspan="9" class="kosong">Belum ada laporan pelanggaran.</td></tr><?php endif; while($r=$data->fetch_assoc()): ?>
<tr><td><?php if(!empty($r['foto'])): ?><a href="<?= BASE_URL ?>/actions/foto_pelanggaran.php?id=<?= (int)$r['id_laporan'] ?>" target="_blank">Lihat foto</a><?php else: ?>-<?php endif; ?></td><td><?= e(date('d-m-Y',strtotime($r['tanggal']))) ?></td><td><?= e($r['nama_siswa']) ?></td><td><?= e($r['nama_kelas']) ?></td><td><?= e($r['nama_jenis']) ?> (-<?= (int)$r['poin'] ?>)</td><td class="wrap"><?= e($r['keterangan']) ?></td><td><?= $r['sumber']==='laporan_siswa'?'Laporan siswa':'Guru BK' ?></td><td><?= badge_status($r['status']) ?></td><td><?php if($r['sumber']==='laporan_siswa' && $r['status']==='menunggu'): ?><form method="post" action="<?= BASE_URL ?>/actions/pelanggaran.php" class="inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="proses"><input type="hidden" name="id" value="<?= (int)$r['id_laporan'] ?>"><input type="hidden" name="keputusan" value="setujui"><button class="btn" onclick="return confirm('Setujui laporan dan kurangi poin siswa?')">Setujui</button></form><form method="post" action="<?= BASE_URL ?>/actions/pelanggaran.php" class="inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="proses"><input type="hidden" name="id" value="<?= (int)$r['id_laporan'] ?>"><input type="hidden" name="keputusan" value="tolak"><input type="text" name="catatan_bk" maxlength="255" placeholder="Alasan penolakan" required><button class="btn btn-danger" onclick="return confirm('Tolak laporan ini?')">Tolak</button></form><?php else: ?><?= e($r['catatan_bk']??'-') ?><?php endif; ?></td></tr>
<?php endwhile; ?></table></div>
<?php require __DIR__.'/../layout/footer.php'; ?>
