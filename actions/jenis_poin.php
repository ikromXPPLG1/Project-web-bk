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

// actions/jenis_poin.php - simpan & hapus master pelanggaran/prestasi
$daftar = BASE_URL . '/views/admin/jenis_poin.php';
$form   = BASE_URL . '/views/admin/jenis_poin_form.php' . ($id ? '?id=' . $id : '');

try {
    if ($aksi === 'simpan') {
        $_SESSION['old'] = $_POST;
        $nama     = trim($_POST['nama_jenis'] ?? '');
        $kategori = $_POST['kategori'] ?? '';
        $poin     = filter_var($_POST['poin'] ?? '', FILTER_VALIDATE_INT);

        $err = [];
        if ($nama === '' || mb_strlen($nama) > 100)               $err[] = 'Nama jenis wajib diisi (maks 100 karakter).';
        if (!in_array($kategori, ['pelanggaran', 'prestasi'], true)) $err[] = 'Kategori tidak valid.';
        if ($poin === false || $poin < 1 || $poin > 100)          $err[] = 'Poin harus berupa angka 1-100.';
        if ($err) { flash_set('error', implode(' ', $err)); redirect($form); }

        if ($id === 0) {
            $stmt = $koneksi->prepare('INSERT INTO jenis_poin (nama_jenis, kategori, poin) VALUES (?, ?, ?)');
            $stmt->bind_param('ssi', $nama, $kategori, $poin);
        } else {
            $stmt = $koneksi->prepare('UPDATE jenis_poin SET nama_jenis=?, kategori=?, poin=? WHERE id_jenis=?');
            $stmt->bind_param('ssii', $nama, $kategori, $poin, $id);
        }
        $stmt->execute();
        unset($_SESSION['old']);
        flash_set('sukses', $id === 0 ? 'Jenis poin berhasil ditambahkan.' : 'Jenis poin berhasil diperbarui.');
        redirect($daftar);
    }

    if ($aksi === 'hapus') {
        $stmt = $koneksi->prepare('DELETE FROM jenis_poin WHERE id_jenis = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        flash_set('sukses', 'Jenis poin berhasil dihapus.');
        redirect($daftar);
    }
} catch (mysqli_sql_exception $ex) {
    flash_set('error', pesan_error_db($ex, 'Data duplikat.', 'Jenis poin tidak dapat dihapus karena sudah dipakai pada catatan siswa.'));
    redirect($aksi === 'simpan' ? $form : $daftar);
}
redirect($daftar);
