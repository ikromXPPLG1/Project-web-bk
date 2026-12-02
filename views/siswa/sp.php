<?php
// views/siswa/sp.php - Surat Peringatan milik siswa (dapat diperlihatkan ke orang tua)
$role_wajib = 'siswa'; $judul = 'Surat Peringatan Saya'; $aktif = 'sp'; $sp_role = 'siswa';
require __DIR__ . '/../layout/header.php';
require __DIR__ . '/../layout/sp_tabel.php';
require __DIR__ . '/../layout/footer.php';
