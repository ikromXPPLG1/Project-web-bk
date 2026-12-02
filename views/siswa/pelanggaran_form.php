<?php
$role_wajib='siswa'; $judul='Laporkan Pelanggaran'; $aktif='pelanggaran';
require __DIR__.'/../layout/header.php';
$meQ=$koneksi->prepare('SELECT id_siswa FROM siswa WHERE id_user=?'); $meQ->bind_param('i',$_SESSION['id_user']); $meQ->execute(); $meId=(int)($meQ->get_result()->fetch_assoc()['id_siswa']??0);
$siswa=$koneksi->prepare('SELECT id_siswa,nama_siswa,nis FROM siswa WHERE id_siswa<>? ORDER BY nama_siswa'); $siswa->bind_param('i',$meId); $siswa->execute(); $siswa=$siswa->get_result();
$jenis=$koneksi->query("SELECT id_jenis,nama_jenis,poin FROM jenis_poin WHERE kategori='pelanggaran' ORDER BY nama_jenis");
?>
<p>Laporkan kejadian yang kamu lihat. Laporan akan diperiksa Guru BK. Poin siswa yang dilaporkan tidak langsung berubah sebelum diverifikasi.</p>
<form class="form-card" method="post" enctype="multipart/form-data" action="<?= BASE_URL ?>/actions/pelanggaran.php">
 <?= csrf_field() ?><input type="hidden" name="aksi" value="lapor">
 <label for="id_siswa">Siswa yang dilaporkan</label>
 <select id="id_siswa" name="id_siswa" required><option value="">- Pilih siswa -</option><?php while($s=$siswa->fetch_assoc()): ?><option value="<?= (int)$s['id_siswa'] ?>"><?= e($s['nama_siswa']) ?> (NIS <?= e($s['nis']) ?>)</option><?php endwhile; ?></select>
 <label for="id_jenis">Jenis pelanggaran</label>
 <select id="id_jenis" name="id_jenis" required><option value="">- Pilih pelanggaran -</option><?php while($j=$jenis->fetch_assoc()): ?><option value="<?= (int)$j['id_jenis'] ?>"><?= e($j['nama_jenis']) ?> (-<?= (int)$j['poin'] ?> poin jika disetujui)</option><?php endwhile; ?></select>
 <label for="tanggal">Tanggal kejadian</label><input type="date" id="tanggal" name="tanggal" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
 <label for="keterangan">Keterangan kejadian</label><textarea id="keterangan" name="keterangan" rows="4" maxlength="255" placeholder="Contoh: Saya melihat kejadian merokok di area belakang kantin sekitar jam istirahat." required></textarea>
 <label for="foto">Foto bukti (opsional, JPG/PNG/WEBP maks. 2 MB)</label><input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
 <div class="form-aksi"><button class="btn" type="submit">Kirim Laporan</button><a class="btn btn-abu" href="pelanggaran.php">Batal</a></div>
</form>
<?php require __DIR__.'/../layout/footer.php'; ?>
