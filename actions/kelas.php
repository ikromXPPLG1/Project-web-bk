<?php
require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/helpers.php";
wajib_role(["admin_bk"]);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirect(BASE_URL . "/views/admin/dashboard.php");
}
csrf_cek();
$aksi = $_POST["aksi"] ?? "";
$id   = (int) ($_POST["id"] ?? 0);

// actions/kelas.php - simpan & hapus data kelas
$daftar = BASE_URL . '/views/admin/kelas.php';
$form   = BASE_URL . '/views/admin/kelas_form.php' . ($id ? '?id=' . $id : '');

try {
    if ($aksi === 'simpan') {
        $_SESSION['old'] = $_POST;
        $nama  = trim($_POST['nama_kelas'] ?? '');
        $tahun = trim($_POST['tahun_ajaran'] ?? '');
        $wali  = (int) ($_POST['id_wali_kelas'] ?? 0);
        $id_wali = $wali > 0 ? $wali : null;

        $err = [];
        if ($nama === '' || mb_strlen($nama) > 30) $err[] = 'Nama kelas wajib diisi (maks 30 karakter).';
        if (!preg_match('/^(\d{4})\/(\d{4})$/', $tahun, $m) || (int) $m[2] !== (int) $m[1] + 1) {
            $err[] = 'Tahun ajaran harus berformat 2026/2027.';
        }
        if ($id_wali !== null) {
            $cek = $koneksi->prepare("SELECT 1 FROM users WHERE id_user = ? AND role = 'wali_kelas'");
            $cek->bind_param('i', $id_wali);
            $cek->execute();
            if (!$cek->get_result()->fetch_row()) $err[] = 'Wali kelas tidak valid.';
        }
        if ($err) { flash_set('error', implode(' ', $err)); redirect($form); }

        if ($id === 0) {
            $stmt = $koneksi->prepare('INSERT INTO kelas (nama_kelas, tahun_ajaran, id_wali_kelas) VALUES (?, ?, ?)');
            $stmt->bind_param('ssi', $nama, $tahun, $id_wali);
        } else {
            $stmt = $koneksi->prepare('UPDATE kelas SET nama_kelas=?, tahun_ajaran=?, id_wali_kelas=? WHERE id_kelas=?');
            $stmt->bind_param('ssii', $nama, $tahun, $id_wali, $id);
        }
        $stmt->execute();
        unset($_SESSION['old']);
        flash_set('sukses', $id === 0 ? 'Kelas berhasil ditambahkan.' : 'Kelas berhasil diperbarui.');
        redirect($daftar);
    }

    if ($aksi === 'hapus') {
        $stmt = $koneksi->prepare('DELETE FROM kelas WHERE id_kelas = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        flash_set('sukses', 'Kelas berhasil dihapus.');
        redirect($daftar);
    }
} catch (mysqli_sql_exception $ex) {
    flash_set('error', pesan_error_db($ex, 'Data kelas duplikat.', 'Kelas tidak dapat dihapus karena masih memiliki siswa.'));
    redirect($aksi === 'simpan' ? $form : $daftar);
}
redirect($daftar);
