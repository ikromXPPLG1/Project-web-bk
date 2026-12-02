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

// actions/siswa.php - simpan & hapus siswa (akun users + data siswa dalam satu transaksi)
$daftar = BASE_URL . '/views/admin/siswa.php';
$form   = BASE_URL . '/views/admin/siswa_form.php' . ($id ? '?id=' . $id : '');

try {
    if ($aksi === 'simpan') {
        $_SESSION['old'] = $_POST;
        $nis      = trim($_POST['nis'] ?? '');
        $nama     = trim($_POST['nama_siswa'] ?? '');
        $jk       = $_POST['jenis_kelamin'] ?? '';
        $id_kelas = (int) ($_POST['id_kelas'] ?? 0);
        $ortu     = trim($_POST['nama_ortu'] ?? '');
        $hp       = trim($_POST['no_hp_ortu'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $err = [];
        if (!preg_match('/^[A-Za-z0-9]{4,20}$/', $nis))        $err[] = 'NIS 4-20 karakter (huruf/angka).';
        if ($nama === '' || mb_strlen($nama) > 100)            $err[] = 'Nama siswa wajib diisi (maks 100 karakter).';
        if (!in_array($jk, ['L', 'P'], true))                  $err[] = 'Jenis kelamin tidak valid.';
        if (mb_strlen($ortu) > 100)                            $err[] = 'Nama orang tua maks 100 karakter.';
        if ($hp !== '' && !preg_match('/^\+?[0-9]{8,14}$/', $hp)) $err[] = 'No. HP orang tua tidak valid.';
        if ($id === 0) {
            if (!preg_match('/^[A-Za-z0-9_.]{4,50}$/', $username)) $err[] = 'Username 4-50 karakter (huruf, angka, _ atau .).';
            if (strlen($password) < 6)                            $err[] = 'Password minimal 6 karakter.';
        } elseif ($password !== '' && strlen($password) < 6) {
            $err[] = 'Password baru minimal 6 karakter.';
        }
        $cek = $koneksi->prepare('SELECT 1 FROM kelas WHERE id_kelas = ?');
        $cek->bind_param('i', $id_kelas);
        $cek->execute();
        if (!$cek->get_result()->fetch_row()) $err[] = 'Kelas tidak valid.';
        if ($err) { flash_set('error', implode(' ', $err)); redirect($form); }

        $ortu_db = $ortu === '' ? null : $ortu;
        $hp_db   = $hp === '' ? null : $hp;

        $koneksi->begin_transaction();
        try {
            if ($id === 0) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $u = $koneksi->prepare("INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, 'siswa')");
                $u->bind_param('sss', $username, $hash, $nama);
                $u->execute();
                $id_user = $koneksi->insert_id;

                $s = $koneksi->prepare('INSERT INTO siswa (id_user, id_kelas, nis, nama_siswa, jenis_kelamin, nama_ortu, no_hp_ortu) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $s->bind_param('iisssss', $id_user, $id_kelas, $nis, $nama, $jk, $ortu_db, $hp_db);
                $s->execute();
            } else {
                $g = $koneksi->prepare('SELECT id_user FROM siswa WHERE id_siswa = ?');
                $g->bind_param('i', $id);
                $g->execute();
                $baris = $g->get_result()->fetch_assoc();
                if (!$baris) throw new RuntimeException('Siswa tidak ditemukan.');

                $s = $koneksi->prepare('UPDATE siswa SET id_kelas=?, nis=?, nama_siswa=?, jenis_kelamin=?, nama_ortu=?, no_hp_ortu=? WHERE id_siswa=?');
                $s->bind_param('isssssi', $id_kelas, $nis, $nama, $jk, $ortu_db, $hp_db, $id);
                $s->execute();

                if ($password !== '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $u = $koneksi->prepare('UPDATE users SET nama_lengkap=?, password=? WHERE id_user=?');
                    $u->bind_param('ssi', $nama, $hash, $baris['id_user']);
                } else {
                    $u = $koneksi->prepare('UPDATE users SET nama_lengkap=? WHERE id_user=?');
                    $u->bind_param('si', $nama, $baris['id_user']);
                }
                $u->execute();
            }
            $koneksi->commit();
        } catch (Throwable $t) {
            $koneksi->rollback();
            throw $t;
        }
        unset($_SESSION['old']);
        flash_set('sukses', $id === 0 ? 'Siswa berhasil ditambahkan.' : 'Data siswa berhasil diperbarui.');
        redirect($daftar);
    }

    if ($aksi === 'hapus') {
        // Catat nama file foto bukti dulu (barisnya ikut terhapus lewat CASCADE)
        $foto_list = [];
        try {
            $f = $koneksi->prepare('SELECT foto FROM bukti_siswa WHERE id_siswa = ?');
            $f->bind_param('i', $id);
            $f->execute();
            foreach ($f->get_result() as $row) $foto_list[] = $row['foto'];
        } catch (mysqli_sql_exception $ignore) { /* tabel bukti_siswa belum ada */ }

        // Hapus akun users -> baris siswa & catatan_poinnya ikut terhapus (ON DELETE CASCADE)
        $stmt = $koneksi->prepare("DELETE u FROM users u INNER JOIN siswa s ON s.id_user = u.id_user WHERE s.id_siswa = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        foreach ($foto_list as $nama_foto) hapus_foto_bukti($nama_foto);
        flash_set('sukses', 'Siswa berhasil dihapus.');
        redirect($daftar);
    }
} catch (mysqli_sql_exception $ex) {
    flash_set('error', pesan_error_db($ex, 'NIS atau username sudah digunakan.', 'Siswa tidak dapat dihapus karena masih dipakai data lain.'));
    redirect($aksi === 'simpan' ? $form : $daftar);
} catch (RuntimeException $ex) {
    flash_set('error', $ex->getMessage());
    redirect($daftar);
}
redirect($daftar);
