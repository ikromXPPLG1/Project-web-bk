<?php
// actions/bukti.php - siswa: kirim/hapus bukti | admin_bk: setujui/tolak bukti
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . HALAMAN_ROLE[$_SESSION['role']]);
}
csrf_cek();

$aksi = $_POST['aksi'] ?? '';
$id   = (int) ($_POST['id'] ?? 0);
$role = $_SESSION['role'];
$uid  = (int) $_SESSION['id_user'];

$daftar_siswa = BASE_URL . '/views/siswa/bukti.php';
$form_siswa   = BASE_URL . '/views/siswa/bukti_form.php';
$daftar_admin = BASE_URL . '/views/admin/bukti.php';
$detail_admin = BASE_URL . '/views/admin/bukti_detail.php?id=' . $id;

try {
    // ================= SISWA: kirim bukti =================
    if ($aksi === 'kirim' && $role === 'siswa') {
        $_SESSION['old'] = $_POST;
        $id_jenis   = (int) ($_POST['id_jenis'] ?? 0);
        $tanggal    = trim($_POST['tanggal'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');

        $g = $koneksi->prepare('SELECT id_siswa FROM siswa WHERE id_user = ?');
        $g->bind_param('i', $uid);
        $g->execute();
        $siswa = $g->get_result()->fetch_assoc();
        if (!$siswa) { flash_set('error', 'Data siswa untuk akun ini belum dibuat. Hubungi Guru BK.'); redirect($daftar_siswa); }
        $id_siswa = (int) $siswa['id_siswa'];

        $err = [];
        $c = $koneksi->prepare("SELECT 1 FROM jenis_poin WHERE id_jenis = ? AND kategori = 'prestasi'");
        $c->bind_param('i', $id_jenis);
        $c->execute();
        if (!$c->get_result()->fetch_row()) $err[] = 'Jenis prestasi tidak valid.';
        $d = DateTime::createFromFormat('Y-m-d', $tanggal);
        if (!$d || $d->format('Y-m-d') !== $tanggal || $tanggal > date('Y-m-d')) $err[] = 'Tanggal tidak valid (tidak boleh di masa depan).';
        if (mb_strlen($keterangan) < 5 || mb_strlen($keterangan) > 255) $err[] = 'Keterangan 5-255 karakter.';
        if ($err) { flash_set('error', implode(' ', $err)); redirect($form_siswa); }

        $foto = simpan_foto_bukti($_FILES['foto'] ?? []);   // RuntimeException bila foto bermasalah
        try {
            $stmt = $koneksi->prepare('INSERT INTO bukti_siswa (id_siswa, id_jenis, tanggal, keterangan, foto) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('iisss', $id_siswa, $id_jenis, $tanggal, $keterangan, $foto);
            $stmt->execute();
        } catch (mysqli_sql_exception $ex) {
            hapus_foto_bukti($foto);   // jangan tinggalkan file yatim
            throw $ex;
        }
        unset($_SESSION['old']);
        flash_set('sukses', 'Bukti berhasil dikirim. Menunggu konfirmasi Guru BK.');
        redirect($daftar_siswa);
    }

    // ================= SISWA: hapus bukti (hanya milik sendiri & masih menunggu) =================
    if ($aksi === 'hapus' && $role === 'siswa') {
        $g = $koneksi->prepare(
            "SELECT b.foto FROM bukti_siswa b INNER JOIN siswa s ON s.id_siswa = b.id_siswa
             WHERE b.id_bukti = ? AND s.id_user = ? AND b.status = 'menunggu'"
        );
        $g->bind_param('ii', $id, $uid);
        $g->execute();
        $b = $g->get_result()->fetch_assoc();
        if (!$b) { flash_set('error', 'Bukti tidak ditemukan atau sudah diproses Guru BK.'); redirect($daftar_siswa); }

        $stmt = $koneksi->prepare('DELETE FROM bukti_siswa WHERE id_bukti = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        hapus_foto_bukti($b['foto']);
        flash_set('sukses', 'Bukti berhasil dihapus.');
        redirect($daftar_siswa);
    }

    // ================= ADMIN BK: setujui / tolak =================
    if ($aksi === 'proses' && $role === 'admin_bk') {
        $keputusan = $_POST['keputusan'] ?? '';
        $catatan   = trim($_POST['catatan_bk'] ?? '');
        if (!in_array($keputusan, ['setujui', 'tolak'], true)) { flash_set('error', 'Keputusan tidak valid.'); redirect($detail_admin); }
        if ($keputusan === 'tolak' && $catatan === '')        { flash_set('error', 'Alasan penolakan wajib diisi.'); redirect($detail_admin); }
        if (mb_strlen($catatan) > 255)                         { flash_set('error', 'Catatan maksimal 255 karakter.'); redirect($detail_admin); }
        $catatan_db = $catatan === '' ? null : $catatan;

        $koneksi->begin_transaction();
        try {
            // kunci baris agar tidak diproses dua kali
            $g = $koneksi->prepare(
                'SELECT b.id_siswa, b.id_jenis, b.tanggal, b.keterangan, b.status, j.poin
                 FROM bukti_siswa b INNER JOIN jenis_poin j ON j.id_jenis = b.id_jenis
                 WHERE b.id_bukti = ? FOR UPDATE'
            );
            $g->bind_param('i', $id);
            $g->execute();
            $b = $g->get_result()->fetch_assoc();
            if (!$b)                          throw new RuntimeException('Bukti tidak ditemukan.');
            if ($b['status'] !== 'menunggu')  throw new RuntimeException('Bukti ini sudah diproses sebelumnya.');

            if ($keputusan === 'setujui') {
                $poin = (int) $b['poin'];
                $ket  = mb_substr('Prestasi (bukti siswa): ' . $b['keterangan'], 0, 255);
                $i = $koneksi->prepare('INSERT INTO catatan_poin (id_siswa, id_jenis, id_pencatat, tanggal, keterangan, poin_efek) VALUES (?, ?, ?, ?, ?, ?)');
                $i->bind_param('iiissi', $b['id_siswa'], $b['id_jenis'], $uid, $b['tanggal'], $ket, $poin);
                $i->execute();
                $id_catatan = $koneksi->insert_id;

                $u = $koneksi->prepare('UPDATE siswa SET total_poin = total_poin + ? WHERE id_siswa = ?');
                $u->bind_param('ii', $poin, $b['id_siswa']);
                $u->execute();

                $s = $koneksi->prepare("UPDATE bukti_siswa SET status='disetujui', catatan_bk=?, id_guru_bk=?, id_catatan=?, diproses_at=NOW() WHERE id_bukti=?");
                $s->bind_param('siii', $catatan_db, $uid, $id_catatan, $id);
            } else {
                $s = $koneksi->prepare("UPDATE bukti_siswa SET status='ditolak', catatan_bk=?, id_guru_bk=?, diproses_at=NOW() WHERE id_bukti=?");
                $s->bind_param('sii', $catatan_db, $uid, $id);
            }
            $s->execute();
            $koneksi->commit();
        } catch (Throwable $t) {
            $koneksi->rollback();
            throw $t;
        }
        flash_set('sukses', $keputusan === 'setujui' ? 'Bukti disetujui dan poin prestasi ditambahkan.' : 'Bukti ditolak.');
        redirect($daftar_admin);
    }

    // aksi tidak dikenal / role tidak berhak
    http_response_code(403);
    die('Aksi tidak diizinkan.');
} catch (mysqli_sql_exception $ex) {
    // HARUS di atas RuntimeException: mysqli_sql_exception adalah turunan RuntimeException
    error_log($ex->getMessage());
    flash_set('error', 'Terjadi kesalahan pada database. Pastikan update_bukti.sql sudah dijalankan.');
    redirect($role === 'admin_bk' ? $daftar_admin : $daftar_siswa);
} catch (RuntimeException $ex) {
    flash_set('error', $ex->getMessage());
    redirect($aksi === 'kirim' ? $form_siswa : ($aksi === 'proses' ? $daftar_admin : $daftar_siswa));
}
