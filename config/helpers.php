<?php
// config/helpers.php - fungsi bantu: escape, flash, CSRF, pagination
const PER_HALAMAN = 5;

function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// ---- Flash message & old input ----
function flash_set(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function flash_tampil(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    echo '<div class="alert alert-' . e($f['tipe']) . '">' . e($f['pesan']) . '</div>';
}

function old(string $kunci, $default = '')
{
    return $_SESSION['old'][$kunci] ?? $default;
}

// ---- CSRF ----
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_cek(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(403);
        die('Permintaan tidak valid (token CSRF salah).');
    }
}

// ---- Pagination ----
function paginasi(int $total, int $halaman, int $per = PER_HALAMAN): array
{
    $total_halaman = max(1, (int) ceil($total / $per));
    $halaman       = min(max(1, $halaman), $total_halaman);
    return [
        'total'         => $total,
        'halaman'       => $halaman,
        'per'           => $per,
        'total_halaman' => $total_halaman,
        'offset'        => ($halaman - 1) * $per,
    ];
}

function tampil_paginasi(array $p, array $query = []): void
{
    if ($p['total'] === 0) {
        return;
    }
    $awal  = $p['offset'] + 1;
    $akhir = min($p['offset'] + $p['per'], $p['total']);
    echo '<div class="paginasi-wrap"><small>Menampilkan ' . $awal . '-' . $akhir . ' dari ' . $p['total'] . ' data</small>';
    if ($p['total_halaman'] > 1) {
        echo '<nav class="paginasi">';
        $link = function (int $h, string $label, bool $aktif = false) use ($query) {
            $qs = e(http_build_query(array_merge($query, ['hal' => $h])));
            return $aktif ? '<span class="aktif">' . $label . '</span>' : '<a href="?' . $qs . '">' . $label . '</a>';
        };
        if ($p['halaman'] > 1) {
            echo $link($p['halaman'] - 1, '&laquo;');
        }
        for ($i = 1; $i <= $p['total_halaman']; $i++) {
            echo $link($i, (string) $i, $i === $p['halaman']);
        }
        if ($p['halaman'] < $p['total_halaman']) {
            echo $link($p['halaman'] + 1, '&raquo;');
        }
        echo '</nav>';
    }
    echo '</div>';
}

// ---- Tombol hapus (form POST + konfirmasi) ----
function tombol_hapus(string $modul, int $id, string $pesan = 'Yakin menghapus data ini?'): string
{
    return '<form class="inline" method="post" action="' . BASE_URL . '/actions/' . e($modul) . '.php"'
        . ' onsubmit="return confirm(\'' . e($pesan) . '\')">'
        . csrf_field()
        . '<input type="hidden" name="aksi" value="hapus">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<button type="submit" class="btn btn-danger">Hapus</button></form>';
}

// Terjemahkan error MySQL menjadi pesan yang ramah
function pesan_error_db(mysqli_sql_exception $ex, string $duplikat, string $dipakai): string
{
    error_log($ex->getMessage());
    if ((int) $ex->getCode() === 1062) {
        return $duplikat;
    }
    if (in_array((int) $ex->getCode(), [1451, 1452], true)) {
        return $dipakai;
    }
    return 'Terjadi kesalahan pada database. Coba lagi.';
}

// ---- Upload foto bukti ----
const FOTO_MAKS_BYTE = 2097152; // 2 MB
const FOTO_TIPE      = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

function dir_bukti(): string
{
    return __DIR__ . '/../uploads/bukti';
}

// Validasi & simpan foto. Mengembalikan nama file acak; melempar RuntimeException bila gagal.
function simpan_foto_bukti(array $f): string
{
    if (!isset($f['error']) || is_array($f['error'])) {
        throw new RuntimeException('Upload tidak valid.');
    }
    switch ($f['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            throw new RuntimeException('Foto bukti wajib dipilih.');
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            throw new RuntimeException('Ukuran foto maksimal 2 MB.');
        default:
            throw new RuntimeException('Upload gagal. Coba lagi.');
    }
    if ($f['size'] > FOTO_MAKS_BYTE) {
        throw new RuntimeException('Ukuran foto maksimal 2 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(FOTO_TIPE[$mime]) || @getimagesize($f['tmp_name']) === false) {
        throw new RuntimeException('Format foto harus JPG, PNG, atau WEBP.');
    }
    if (!is_dir(dir_bukti())) {
        mkdir(dir_bukti(), 0755, true);
    }
    $nama = bin2hex(random_bytes(16)) . '.' . FOTO_TIPE[$mime];
    if (!move_uploaded_file($f['tmp_name'], dir_bukti() . '/' . $nama)) {
        throw new RuntimeException('Gagal menyimpan foto.');
    }
    return $nama;
}

function hapus_foto_bukti(?string $nama): void
{
    if ($nama !== null && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nama)) {
        @unlink(dir_bukti() . '/' . $nama);
    }
}

function badge_status(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}

// ---- Identitas sekolah (dipakai pada kop surat & laporan) ----
const NAMA_SEKOLAH   = 'SMK Negeri 1 Contoh';
const ALAMAT_SEKOLAH = 'Jl. Pendidikan No. 1, Kota Contoh';

// ---- Tanggal ----
// Kembalikan $t bila format Y-m-d valid, selain itu kembalikan $default
function tanggal_atau(string $t, string $default): string
{
    $d = DateTime::createFromFormat('Y-m-d', $t);
    return ($d && $d->format('Y-m-d') === $t) ? $t : $default;
}

function tgl_id(string $tanggal): string
{
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($tanggal);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

// ---- Surat Peringatan (SP) otomatis ----
// Dipanggil setelah total_poin siswa berubah (di dalam transaksi). Menerbitkan SP
// bila poin <= batas tingkat SP dan tingkat itu belum pernah diterbitkan untuk siswa tsb.
// Mengembalikan tingkat SP yang baru terbit ('SP1'/'SP2'/'SP3') atau null.
function cek_terbit_sp(mysqli $koneksi, int $id_siswa, ?int $id_catatan): ?string
{
    $q = $koneksi->prepare('SELECT total_poin FROM siswa WHERE id_siswa = ?');
    $q->bind_param('i', $id_siswa);
    $q->execute();
    $row = $q->get_result()->fetch_assoc();
    if (!$row) {
        return null;
    }
    $total = (int) $row['total_poin'];

    // batas_poin terkecil = SP paling berat (SP3), diperiksa lebih dulu
    $batas = $koneksi->query('SELECT tingkat_sp, batas_poin FROM pengaturan_sp ORDER BY batas_poin ASC');
    foreach ($batas as $b) {
        if ($total > (int) $b['batas_poin']) {
            continue;
        }
        $tingkat = $b['tingkat_sp'];
        $c = $koneksi->prepare('SELECT 1 FROM sanksi WHERE id_siswa = ? AND tingkat_sp = ? LIMIT 1');
        $c->bind_param('is', $id_siswa, $tingkat);
        $c->execute();
        if ($c->get_result()->fetch_row()) {
            return null; // tingkat ini sudah pernah terbit
        }
        $ket = 'Poin turun menjadi ' . $total . ' (batas ' . $tingkat . ': ' . (int) $b['batas_poin'] . ')';
        $i = $koneksi->prepare('INSERT INTO sanksi (id_siswa, id_catatan, tingkat_sp, total_poin, tanggal_terbit, keterangan) VALUES (?, ?, ?, ?, CURDATE(), ?)');
        $i->bind_param('iisis', $id_siswa, $id_catatan, $tingkat, $total, $ket);
        $i->execute();
        return $tingkat;
    }
    return null;
}
