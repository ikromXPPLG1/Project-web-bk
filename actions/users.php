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

// actions/users.php - simpan & hapus akun Guru BK / Wali Kelas
$daftar   = BASE_URL . '/views/admin/users.php';
$form     = BASE_URL . '/views/admin/users_form.php' . ($id ? '?id=' . $id : '');
$role_ok  = ['admin_bk', 'wali_kelas'];

try {
    if ($aksi === 'simpan') {
        $_SESSION['old'] = $_POST;
        $username = trim($_POST['username'] ?? '');
        $nama     = trim($_POST['nama_lengkap'] ?? '');
        $role     = $_POST['role'] ?? '';
        $password = $_POST['password'] ?? '';

        $err = [];
        if (!preg_match('/^[A-Za-z0-9_.]{4,50}$/', $username)) $err[] = 'Username 4-50 karakter (huruf, angka, _ atau .).';
        if ($nama === '' || mb_strlen($nama) > 100)            $err[] = 'Nama lengkap wajib diisi (maks 100 karakter).';
        if (!in_array($role, $role_ok, true))                   $err[] = 'Role tidak valid.';
        if (($id === 0 || $password !== '') && strlen($password) < 6) $err[] = 'Password minimal 6 karakter.';
        if ($id === (int) $_SESSION["id_user"] && $role !== 'admin_bk')     $err[] = 'Anda tidak dapat mengubah role akun sendiri.';
        if ($err) { flash_set('error', implode(' ', $err)); redirect($form); }

        if ($id === 0) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare('INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $username, $hash, $nama, $role);
        } elseif ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare("UPDATE users SET username=?, password=?, nama_lengkap=?, role=? WHERE id_user=? AND role IN ('admin_bk','wali_kelas')");
            $stmt->bind_param('ssssi', $username, $hash, $nama, $role, $id);
        } else {
            $stmt = $koneksi->prepare("UPDATE users SET username=?, nama_lengkap=?, role=? WHERE id_user=? AND role IN ('admin_bk','wali_kelas')");
            $stmt->bind_param('sssi', $username, $nama, $role, $id);
        }
        $stmt->execute();
        unset($_SESSION['old']);
        flash_set('sukses', $id === 0 ? 'Pengguna berhasil ditambahkan.' : 'Pengguna berhasil diperbarui.');
        redirect($daftar);
    }

    if ($aksi === 'hapus') {
        if ($id === (int) $_SESSION["id_user"]) { flash_set('error', 'Anda tidak dapat menghapus akun sendiri.'); redirect($daftar); }
        $stmt = $koneksi->prepare("DELETE FROM users WHERE id_user = ? AND role IN ('admin_bk','wali_kelas')");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        flash_set('sukses', 'Pengguna berhasil dihapus.');
        redirect($daftar);
    }
} catch (mysqli_sql_exception $ex) {
    flash_set('error', pesan_error_db($ex, 'Username sudah digunakan.', 'Pengguna tidak dapat dihapus karena masih tercatat pada data lain (mis. catatan poin).'));
    redirect($aksi === 'simpan' ? $form : $daftar);
}
redirect($daftar);
