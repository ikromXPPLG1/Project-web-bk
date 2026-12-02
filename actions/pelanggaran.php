<?php
// Siswa melaporkan kejadian; Guru BK memverifikasi atau mencatat pelanggaran langsung.
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . HALAMAN_ROLE[$_SESSION['role']]);
csrf_cek();

$aksi = $_POST['aksi'] ?? '';
$role = $_SESSION['role'];
$uid = (int) $_SESSION['id_user'];
$admin = BASE_URL . '/views/admin/pelanggaran.php';
$siswa_page = BASE_URL . '/views/siswa/pelanggaran.php';
$form_siswa = BASE_URL . '/views/siswa/pelanggaran_form.php';

try {
    // Siswa mengirim laporan tentang siswa lain. Poin belum berubah sampai diverifikasi.
    if ($aksi === 'lapor' && $role === 'siswa') {
        $target = (int)($_POST['id_siswa'] ?? 0);
        $jenis = (int)($_POST['id_jenis'] ?? 0);
        $tanggal = trim($_POST['tanggal'] ?? '');
        $ket = trim($_POST['keterangan'] ?? '');
        $q = $koneksi->prepare('SELECT id_siswa FROM siswa WHERE id_user=?');
        $q->bind_param('i', $uid); $q->execute();
        $pelapor = $q->get_result()->fetch_assoc();
        if (!$pelapor) throw new RuntimeException('Data akun siswa belum terhubung. Hubungi Guru BK.');
        if ($target < 1 || $target === (int)$pelapor['id_siswa']) throw new RuntimeException('Pilih siswa lain yang dilaporkan.');
        $q = $koneksi->prepare('SELECT 1 FROM siswa WHERE id_siswa=?');
        $q->bind_param('i', $target); $q->execute();
        if (!$q->get_result()->fetch_row()) throw new RuntimeException('Siswa yang dilaporkan tidak ditemukan.');
        $q = $koneksi->prepare("SELECT 1 FROM jenis_poin WHERE id_jenis=? AND kategori='pelanggaran'");
        $q->bind_param('i', $jenis); $q->execute();
        if (!$q->get_result()->fetch_row()) throw new RuntimeException('Jenis pelanggaran tidak valid.');
        $d = DateTime::createFromFormat('Y-m-d', $tanggal);
        if (!$d || $d->format('Y-m-d') !== $tanggal || $tanggal > date('Y-m-d')) throw new RuntimeException('Tanggal kejadian tidak valid.');
        if (mb_strlen($ket) < 5 || mb_strlen($ket) > 255) throw new RuntimeException('Keterangan harus 5–255 karakter.');
        $foto = null;
        if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) $foto = simpan_foto_bukti($_FILES['foto']);
        try {
            $ins = $koneksi->prepare("INSERT INTO laporan_pelanggaran (id_pelapor,id_siswa,id_jenis,tanggal,keterangan,foto,sumber) VALUES (?,?,?,?,?,?,'laporan_siswa')");
            $ins->bind_param('iiisss', $pelapor['id_siswa'], $target, $jenis, $tanggal, $ket, $foto); $ins->execute();
        } catch (Throwable $e) { if ($foto) hapus_foto_bukti($foto); throw $e; }
        flash_set('sukses', 'Laporan berhasil dikirim dan menunggu pemeriksaan Guru BK. Poin belum berubah.');
        redirect($siswa_page);
    }

    // Guru BK mencatat langsung kejadian yang sudah diperiksa.
    if ($aksi === 'catat_langsung' && $role === 'admin_bk') {
        $target = (int)($_POST['id_siswa'] ?? 0); $jenis = (int)($_POST['id_jenis'] ?? 0);
        $tanggal = trim($_POST['tanggal'] ?? ''); $ket = trim($_POST['keterangan'] ?? '');
        $q = $koneksi->prepare('SELECT 1 FROM siswa WHERE id_siswa=?'); $q->bind_param('i',$target); $q->execute();
        if (!$q->get_result()->fetch_row()) throw new RuntimeException('Pilih siswa yang valid.');
        $q = $koneksi->prepare("SELECT poin FROM jenis_poin WHERE id_jenis=? AND kategori='pelanggaran'"); $q->bind_param('i',$jenis); $q->execute();
        $j = $q->get_result()->fetch_assoc(); if (!$j) throw new RuntimeException('Jenis pelanggaran tidak valid.');
        $d = DateTime::createFromFormat('Y-m-d',$tanggal);
        if (!$d || $d->format('Y-m-d') !== $tanggal || $tanggal > date('Y-m-d')) throw new RuntimeException('Tanggal kejadian tidak valid.');
        if (mb_strlen($ket)<5 || mb_strlen($ket)>255) throw new RuntimeException('Keterangan harus 5–255 karakter.');
        $poin = -(int)$j['poin'];
        $koneksi->begin_transaction();
        try {
            $i=$koneksi->prepare('INSERT INTO catatan_poin (id_siswa,id_jenis,id_pencatat,tanggal,keterangan,poin_efek) VALUES (?,?,?,?,?,?)');
            $i->bind_param('iiissi',$target,$jenis,$uid,$tanggal,$ket,$poin); $i->execute(); $catatan=(int)$koneksi->insert_id;
            $u=$koneksi->prepare('UPDATE siswa SET total_poin=GREATEST(0,total_poin+?) WHERE id_siswa=?');
            $u->bind_param('ii',$poin,$target); $u->execute();
            $sp=cek_terbit_sp($koneksi,$target,$catatan);
            $l=$koneksi->prepare("INSERT INTO laporan_pelanggaran (id_pelapor,id_siswa,id_jenis,id_guru_bk,id_catatan,tanggal,keterangan,sumber,status,catatan_bk,diproses_at) VALUES (NULL,?,?,?,?,?,?,'catatan_guru','disetujui','Dicatat langsung oleh Guru BK',NOW())");
            $l->bind_param('iiiiss',$target,$jenis,$uid,$catatan,$tanggal,$ket); $l->execute();
            $koneksi->commit();
        } catch(Throwable $e) { $koneksi->rollback(); throw $e; }
        flash_set('sukses','Pelanggaran dicatat dan poin siswa sudah diperbarui.'.($sp?' Surat Peringatan '.$sp.' terbit otomatis.':'')); redirect($admin);
    }

    // Guru BK menyetujui atau menolak laporan siswa.
    if ($aksi === 'proses' && $role === 'admin_bk') {
        $id=(int)($_POST['id']??0); $keputusan=$_POST['keputusan']??''; $catatan=trim($_POST['catatan_bk']??'');
        if (!in_array($keputusan,['setujui','tolak'],true)) throw new RuntimeException('Keputusan tidak valid.');
        if ($keputusan==='tolak' && $catatan==='') throw new RuntimeException('Alasan penolakan wajib diisi.');
        if (mb_strlen($catatan)>255) throw new RuntimeException('Catatan maksimal 255 karakter.');
        $koneksi->begin_transaction();
        try {
            $q=$koneksi->prepare("SELECT l.*,j.poin FROM laporan_pelanggaran l JOIN jenis_poin j ON j.id_jenis=l.id_jenis WHERE l.id_laporan=? FOR UPDATE");
            $q->bind_param('i',$id); $q->execute(); $r=$q->get_result()->fetch_assoc();
            if (!$r || $r['sumber']!=='laporan_siswa') throw new RuntimeException('Laporan tidak ditemukan.');
            if ($r['status']!=='menunggu') throw new RuntimeException('Laporan sudah diproses.');
            $catatanDb=$catatan===''?null:$catatan; $idCatatan=null; $sp=null;
            if ($keputusan==='setujui') {
                $poin=-(int)$r['poin'];
                $i=$koneksi->prepare('INSERT INTO catatan_poin (id_siswa,id_jenis,id_pencatat,tanggal,keterangan,poin_efek) VALUES (?,?,?,?,?,?)');
                $i->bind_param('iiissi',$r['id_siswa'],$r['id_jenis'],$uid,$r['tanggal'],$r['keterangan'],$poin); $i->execute(); $idCatatan=(int)$koneksi->insert_id;
                $u=$koneksi->prepare('UPDATE siswa SET total_poin=GREATEST(0,total_poin+?) WHERE id_siswa=?'); $u->bind_param('ii',$poin,$r['id_siswa']); $u->execute(); $sp=cek_terbit_sp($koneksi,(int)$r['id_siswa'],$idCatatan);
                $up=$koneksi->prepare("UPDATE laporan_pelanggaran SET status='disetujui',id_guru_bk=?,id_catatan=?,catatan_bk=?,diproses_at=NOW() WHERE id_laporan=?");
                $up->bind_param('iisi',$uid,$idCatatan,$catatanDb,$id);
            } else {
                $up=$koneksi->prepare("UPDATE laporan_pelanggaran SET status='ditolak',id_guru_bk=?,catatan_bk=?,diproses_at=NOW() WHERE id_laporan=?");
                $up->bind_param('isi',$uid,$catatanDb,$id);
            }
            $up->execute(); $koneksi->commit();
        } catch(Throwable $e) { $koneksi->rollback(); throw $e; }
        flash_set('sukses',$keputusan==='setujui'?'Laporan disetujui dan poin pelanggaran dikurangi.'.($sp?' Surat Peringatan '.$sp.' terbit otomatis.':''):'Laporan ditolak.'); redirect($admin);
    }
    http_response_code(403); die('Aksi tidak diizinkan.');
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage()); flash_set('error','Terjadi kesalahan database.'); redirect($role==='admin_bk'?$admin:$siswa_page);
} catch (RuntimeException $e) { flash_set('error',$e->getMessage()); redirect($role==='admin_bk'?$admin:($aksi==='lapor'?$form_siswa:$siswa_page)); }
