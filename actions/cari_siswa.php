<?php
// actions/cari_siswa.php - endpoint AJAX live search siswa (hanya Guru BK), balasan JSON
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'admin_bk') {
    http_response_code(403);
    echo json_encode(['error' => 'Akses ditolak']);
    exit;
}

const BATAS_LIVE = 10;
$q        = trim($_GET['q'] ?? '');
$id_kelas = (int) ($_GET['kelas'] ?? 0);
$like     = '%' . $q . '%';
$where    = '(s.nama_siswa LIKE ? OR s.nis LIKE ?) AND (? = 0 OR s.id_kelas = ?)';

$st = $koneksi->prepare("SELECT COUNT(*) FROM siswa s WHERE $where");
$st->bind_param('ssii', $like, $like, $id_kelas, $id_kelas);
$st->execute();
$total = (int) $st->get_result()->fetch_row()[0];

$batas = BATAS_LIVE;
$st = $koneksi->prepare(
    "SELECT s.id_siswa, s.nis, s.nama_siswa, s.jenis_kelamin, s.total_poin, k.nama_kelas, u.username
     FROM siswa s
     INNER JOIN kelas k ON k.id_kelas = s.id_kelas
     INNER JOIN users u ON u.id_user = s.id_user
     WHERE $where ORDER BY k.nama_kelas, s.nama_siswa LIMIT ?"
);
$st->bind_param('ssiii', $like, $like, $id_kelas, $id_kelas, $batas);
$st->execute();
$hasil = $st->get_result();

$html = '';
$no = 0;
while ($r = $hasil->fetch_assoc()) {
    $html .= '<tr><td>' . ++$no . '</td><td>' . e($r['nis']) . '</td><td>' . e($r['nama_siswa']) . '</td><td>'
        . e($r['jenis_kelamin']) . '</td><td>' . e($r['nama_kelas']) . '</td><td>' . e($r['username']) . '</td><td>'
        . (int) $r['total_poin'] . '</td><td class="aksi"><a class="btn btn-edit" href="siswa_form.php?id=' . (int) $r['id_siswa'] . '">Edit</a> '
        . tombol_hapus('siswa', (int) $r['id_siswa'], 'Hapus siswa ini beserta akun dan riwayat poinnya?') . '</td></tr>';
}
if ($html === '') {
    $html = '<tr><td colspan="8" class="kosong">Data tidak ditemukan.</td></tr>';
}
echo json_encode(['html' => $html, 'total' => $total, 'tampil' => $no], JSON_UNESCAPED_UNICODE);
