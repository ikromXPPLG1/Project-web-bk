<?php
// actions/konseling.php - pengajuan konseling (siswa) & persetujuan jadwal (Guru BK)
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . HALAMAN_ROLE[$_SESSION['role']]);
}
csrf_cek();

const JAM_BUKA  = '07:00';
const JAM_TUTUP = '15:00';

$aksi        = $_POST['aksi'] ?? '';
$role        = $_SESSION['role'];
$uid         = (int) $_SESSION['id_user'];
$hal_siswa   = BASE_URL . '/views/siswa/konseling.php';
$form_siswa  = BASE_URL . '/views/siswa/konseling_form.php';
$hal_admin   = BASE_URL . '/views/admin/konseling.php';

// Apakah slot (tanggal + jam) sudah dipakai konseling lain yang disetujui?
function slot_bentrok(mysqli $koneksi, string $tanggal, string $jam, int $kecuali_id = 0): bool
{
    $q = $koneksi->prepare("SELECT 1 FROM konseling WHERE tanggal = ? AND jam = ? AND status = 'disetujui' AND id_konseling <> ? LIMIT 1");
    $q->bind_param('ssi', $tanggal, $jam, $kecuali_id);
    $q->execute();
    return (bool) $q->get_result()->fetch_row();
}

try {
    // ---- Siswa mengajukan jadwal konseling ----
    if ($aksi === 'ajukan' && $role === 'siswa') {
        $tanggal = trim($_POST['tanggal'] ?? '');
        $jam     = trim($_POST['jam'] ?? '');
        $topik   = trim($_POST['topik'] ?? '');

        $q = $koneksi->prepare('SELECT id_siswa FROM siswa WHERE id_user = ?');
        $q->bind_param('i', $uid);
        $q->execute();
        $siswa = $q->get_result()->fetch_assoc();
        if (!$siswa) {
            throw new RuntimeException('Data akun siswa belum terhubung. Hubungi Guru BK.');
        }
        if (tanggal_atau($tanggal, '') === '' || $tanggal < date('Y-m-d')) {
            throw new RuntimeException('Tanggal konseling tidak valid atau sudah lewat.');
        }
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam) || $jam < JAM_BUKA || $jam > JAM_TUTUP) {
            throw new RuntimeException('Jam konseling harus antara ' . JAM_BUKA . ' dan ' . JAM_TUTUP . '.');
        }
        if (mb_strlen($topik) < 5 || mb_strlen($topik) > 150) {
            throw new RuntimeException('Topik harus 5–150 karakter.');
        }
        $q = $koneksi->prepare("SELECT 1 FROM konseling WHERE id_siswa = ? AND status = 'menunggu' LIMIT 1");
        $q->bind_param('i', $siswa['id_siswa']);
        $q->execute();
        if ($q->get_result()->fetch_row()) {
            throw new RuntimeException('Kamu masih punya pengajuan yang menunggu persetujuan.');
        }
        $jam_db = $jam . ':00';
        if (slot_bentrok($koneksi, $tanggal, $jam_db)) {
            throw new RuntimeException('Jadwal tersebut sudah terisi konseling lain. Pilih jam atau tanggal berbeda.');
        }
        $i = $koneksi->prepare('INSERT INTO konseling (id_siswa, id_pengaju, tanggal, jam, topik) VALUES (?, ?, ?, ?, ?)');
        $i->bind_param('iisss', $siswa['id_siswa'], $uid, $tanggal, $jam_db, $topik);
        $i->execute();
        flash_set('sukses', 'Pengajuan konseling terkirim dan menunggu persetujuan Guru BK.');
        redirect($hal_siswa);
    }

    // ---- Siswa membatalkan pengajuan yang masih menunggu ----
    if ($aksi === 'batal' && $role === 'siswa') {
        $id = (int) ($_POST['id'] ?? 0);
        $d = $koneksi->prepare("DELETE FROM konseling WHERE id_konseling = ? AND id_pengaju = ? AND status = 'menunggu'");
        $d->bind_param('ii', $id, $uid);
        $d->execute();
        if ($d->affected_rows === 0) {
            throw new RuntimeException('Pengajuan tidak ditemukan atau sudah diproses.');
        }
        flash_set('sukses', 'Pengajuan konseling dibatalkan.');
        redirect($hal_siswa);
    }

    // ---- Guru BK: setujui / tolak / selesaikan ----
    if ($aksi === 'proses' && $role === 'admin_bk') {
        $id         = (int) ($_POST['id'] ?? 0);
        $keputusan  = $_POST['keputusan'] ?? '';
        $catatan    = trim($_POST['catatan_bk'] ?? '');
        if (!in_array($keputusan, ['setujui', 'tolak', 'selesai'], true)) {
            throw new RuntimeException('Keputusan tidak valid.');
        }
        if ($keputusan === 'tolak' && $catatan === '') {
            throw new RuntimeException('Alasan penolakan wajib diisi.');
        }
        if (mb_strlen($catatan) > 255) {
            throw new RuntimeException('Catatan maksimal 255 karakter.');
        }
        $catatan_db = $catatan === '' ? null : $catatan;

        $koneksi->begin_transaction();
        try {
            $q = $koneksi->prepare('SELECT tanggal, jam, status FROM konseling WHERE id_konseling = ? FOR UPDATE');
            $q->bind_param('i', $id);
            $q->execute();
            $k = $q->get_result()->fetch_assoc();
            if (!$k) {
                throw new RuntimeException('Data konseling tidak ditemukan.');
            }
            if ($keputusan === 'selesai') {
                if ($k['status'] !== 'disetujui') {
                    throw new RuntimeException('Hanya konseling yang disetujui yang dapat diselesaikan.');
                }
                $baru = 'selesai';
            } else {
                if ($k['status'] !== 'menunggu') {
                    throw new RuntimeException('Pengajuan sudah diproses.');
                }
                if ($keputusan === 'setujui' && slot_bentrok($koneksi, $k['tanggal'], $k['jam'], $id)) {
                    throw new RuntimeException('Jadwal bentrok dengan konseling lain yang sudah disetujui.');
                }
                $baru = $keputusan === 'setujui' ? 'disetujui' : 'ditolak';
            }
            $u = $koneksi->prepare('UPDATE konseling SET status = ?, id_guru_bk = ?, catatan_bk = COALESCE(?, catatan_bk) WHERE id_konseling = ?');
            $u->bind_param('sisi', $baru, $uid, $catatan_db, $id);
            $u->execute();
            $koneksi->commit();
        } catch (Throwable $e) {
            $koneksi->rollback();
            throw $e;
        }
        flash_set('sukses', 'Status konseling diperbarui menjadi ' . $baru . '.');
        redirect($hal_admin);
    }

    http_response_code(403);
    die('Aksi tidak diizinkan.');
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    flash_set('error', 'Terjadi kesalahan pada database. Coba lagi.');
    redirect($role === 'admin_bk' ? $hal_admin : $hal_siswa);
} catch (RuntimeException $e) {
    flash_set('error', $e->getMessage());
    if ($role === 'admin_bk') {
        redirect($hal_admin);
    }
    redirect($aksi === 'ajukan' ? $form_siswa : $hal_siswa);
}
