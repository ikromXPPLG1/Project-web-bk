# Sistem Informasi Layanan Bimbingan Konseling (BK) & Pelanggaran Siswa

Capstone Project PAS — Pemrograman Web, XI PPLG 1 (Opsi A).
Stack: HTML5, CSS3, JavaScript native (AJAX `fetch`), PHP native (mysqli), MySQL/MariaDB.

## Fitur per role

| Role | Fitur |
|---|---|
| **Guru BK (admin_bk)** | CRUD pengguna, kelas, siswa, jenis poin · verifikasi bukti prestasi & laporan pelanggaran · catat pelanggaran langsung · approval jadwal konseling (modal) · SP otomatis & cetak SP · laporan rekap poin berfilter tanggal/kelas (cetak/PDF) · live search siswa (AJAX) |
| **Wali Kelas** | Pantau status bukti, riwayat poin, konseling, SP, dan laporan **kelas binaan saja** |
| **Siswa / Orang Tua** | Kirim bukti prestasi, lapor pelanggaran, ajukan/batalkan konseling, lihat riwayat poin & SP (cetak) |

Logika poin: poin awal 100. Pelanggaran disetujui → poin berkurang, prestasi disetujui → poin bertambah (tidak pernah di bawah 0).
SP terbit otomatis saat poin ≤ batas (`pengaturan_sp`: SP1 ≤ 75, SP2 ≤ 50, SP3 ≤ 25), satu kali per tingkat per siswa.

## Cara menjalankan (Laragon / XAMPP)

1. Salin folder project ke `C:\laragon\www\bk-app` (boleh dibuka lewat `http://localhost/bk-app` atau `http://bk-app.test`; `BASE_URL` terdeteksi otomatis).
2. Nyalakan Apache & MySQL.
3. Buka phpMyAdmin → tab **Import** → pilih `database/database.sql` → Go. (Satu file saja, sudah lengkap dengan data sampel.)
4. Buka `http://localhost/bk-app/login.php`.

Koneksi DB ada di `config/koneksi.php` (default: user `root`, tanpa password, DB `db_bk_siswa`).
Nama sekolah pada kop surat/laporan diubah di `config/helpers.php` (`NAMA_SEKOLAH`, `ALAMAT_SEKOLAH`).

## Akun uji

| Username | Password | Role |
|---|---|---|
| gurubk | gurubk123 | Guru BK |
| walikelas1 | wali123 | Wali Kelas |
| siswa001 / siswa002 / siswa003 | siswa123 | Siswa |

## Struktur folder

```
bk-app/
├── actions/   # proses POST/AJAX (login, CRUD, pelanggaran, bukti, konseling, cari_siswa)
├── assets/    # css/style.css, js/app.js (validasi, modal, live search, cetak)
├── config/    # koneksi.php, auth.php (session guard), helpers.php (CSRF, paginasi, SP otomatis)
├── database/  # database.sql (skema + data sampel)
├── docs/      # PERANCANGAN.md (SRS, ERD, flowchart, wireframe), PENGUJIAN_BLACKBOX.md
├── uploads/   # foto bukti (diblokir eksekusi script lewat .htaccess)
├── views/     # admin/, wali/, siswa/, layout/, sp_cetak.php
└── login.php
```

## Keamanan yang diterapkan
`password_hash`/`password_verify`, `session_regenerate_id`, guard session + role di semua halaman internal,
prepared statement, `htmlspecialchars` pada semua output, token CSRF di setiap form POST,
validasi upload (MIME asli, maks 2 MB, nama acak), dan validasi input di server serta di client (JavaScript).

## Dokumentasi
- [Perancangan sistem](docs/PERANCANGAN.md) — SRS sederhana, ERD, kamus data, flowchart, wireframe
- [Pengujian Blackbox](docs/PENGUJIAN_BLACKBOX.md)
