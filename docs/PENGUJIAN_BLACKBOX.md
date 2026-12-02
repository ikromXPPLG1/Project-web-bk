# Pengujian Blackbox — SI Layanan BK & Pelanggaran Siswa

Metode: **Blackbox testing** (menguji dari sisi pengguna tanpa melihat kode).
Lingkungan: Laragon (Apache + MySQL), browser Chrome. Database di-*reset* dengan import `database/database.sql` sebelum pengujian.

**Akun uji:** `gurubk/gurubk123` (Guru BK) · `walikelas1/wali123` (Wali) · `siswa001..003/siswa123` (Siswa)

## Apa itu pengujian Blackbox?

Blackbox testing adalah cara menguji aplikasi **dari sisi pengguna**, tanpa melihat kode di dalamnya. Aplikasi dianggap "kotak hitam": kita hanya memberi **input**, lalu mengecek apakah **output**-nya sesuai harapan.

**Kegunaannya:** memastikan setiap fitur benar-benar bekerja seperti yang dirancang, menemukan bug sebelum dipakai pengguna sungguhan, dan memastikan input salah atau akses tidak sah ditolak dengan benar (misalnya password salah atau membuka halaman admin tanpa login).

## Cara memakai lembar ini

1. **Siapkan data bersih.** Import `database/database.sql` di phpMyAdmin, lalu buka `http://localhost/bk-app/login.php` (atau `http://bk-app.test/login.php` bila memakai virtual host Laragon). Pada skenario, alamat seperti `/views/admin/dashboard.php` berarti ditambahkan di belakang alamat dasar aplikasi itu.
2. **Kerjakan berurutan**, satu skenario per baris. Lakukan persis seperti kolom *Skenario & Input Aksi Uji*.
3. **Bandingkan** apa yang terjadi di layar dengan kolom *Hasil yang Diharapkan*.
4. **Beri status:**
   - **Pass** kalau hasilnya sama dengan harapan.
   - **Fail** kalau berbeda (error, data tidak berubah, atau pesan tidak muncul).
5. **Catat bug** di bagian *Catatan* bawah: nomor skenario, apa yang terjadi, dan apa yang seharusnya.
6. **Perbaiki dan uji ulang** skenario yang Fail sampai Pass, lalu isi *Ringkasan hasil*.
7. **Ambil tangkapan layar** tiap skenario penting sebagai bukti untuk laporan akhir.

Tips: skenario Session Security (membuka URL tanpa login) paling mudah diuji di jendela *Incognito*. Skenario dengan beberapa akun (konseling bentrok) uji dengan dua browser berbeda atau satu Incognito.

> Kolom **Status Uji** diisi setelah skenario dijalankan: centang **Pass** bila hasil sesuai harapan, **Fail** bila tidak (catat bug di kolom Catatan bawah tabel).

| No | Modul / Fitur | Skenario & Input Aksi Uji | Hasil yang Diharapkan | Status Uji |
|---|---|---|---|---|
| 1 | Autentikasi | Login Guru BK dengan `gurubk` / `gurubk123` | Masuk ke Dashboard Admin / Guru BK | [ ] Pass &nbsp; [ ] Fail |
| 2 | Autentikasi | Login dengan password salah | Sistem menolak dan menampilkan alert "Username atau password salah." | [ ] Pass &nbsp; [ ] Fail |
| 3 | Autentikasi | Login dengan `walikelas1` dan `siswa001` (password benar) | Masing-masing diarahkan ke dashboard Wali Kelas / Siswa | [ ] Pass &nbsp; [ ] Fail |
| 4 | Autentikasi | Klik Logout, lalu tekan tombol Back browser | Kembali ke login ("Anda telah logout"); halaman internal tidak bisa dibuka lagi | [ ] Pass &nbsp; [ ] Fail |
| 5 | Validasi Client (JS) | Klik Login dengan username/password kosong | JS menahan submit, alert muncul, fokus ke kolom kosong | [ ] Pass &nbsp; [ ] Fail |
| 6 | Validasi Client (JS) | Klik Simpan pada Tambah Siswa tanpa mengisi NIS/Nama | JS menahan submit, alert nama kolom, fokus ke kolom kosong | [ ] Pass &nbsp; [ ] Fail |
| 7 | Validasi Client (JS) | Isi kolom wajib hanya dengan spasi | Dianggap kosong, submit ditahan | [ ] Pass &nbsp; [ ] Fail |
| 8 | Validasi Client (JS) | Ketik di textarea Keterangan/Topik | Penghitung karakter (x/255 atau x/150) ikut berubah | [ ] Pass &nbsp; [ ] Fail |
| 9 | Session Security | Buka `/views/admin/dashboard.php` tanpa login | Diblokir dan redirect ke `login.php` | [ ] Pass &nbsp; [ ] Fail |
| 10 | Session Security | Login sebagai `siswa001`, buka `/views/admin/siswa.php` | Diblokir, dikembalikan ke dashboard siswa | [ ] Pass &nbsp; [ ] Fail |
| 11 | Session Security | Login sebagai `siswa001`, buka `/views/sp_cetak.php?id=1` (SP milik siswa lain) | Ditolak (403) | [ ] Pass &nbsp; [ ] Fail |
| 12 | Session Security | Buka `/actions/cari_siswa.php?q=a` tanpa login | Ditolak (403, JSON error) | [ ] Pass &nbsp; [ ] Fail |
| 13 | Session Security | Kirim form POST tanpa token CSRF (hapus input `csrf` lewat DevTools) | Ditolak: "token CSRF salah" (403) | [ ] Pass &nbsp; [ ] Fail |
| 14 | Master Data | Guru BK tambah siswa dengan data lengkap & valid | Data tersimpan, muncul di daftar, pesan sukses | [ ] Pass &nbsp; [ ] Fail |
| 15 | Master Data | Tambah siswa dengan NIS yang sudah ada | Ditolak: "NIS atau username sudah digunakan." | [ ] Pass &nbsp; [ ] Fail |
| 16 | Master Data | Edit data siswa lalu simpan | Perubahan tampil di daftar | [ ] Pass &nbsp; [ ] Fail |
| 17 | Master Data | Hapus kelas yang masih punya siswa | Ditolak: "Kelas tidak dapat dihapus karena masih memiliki siswa." | [ ] Pass &nbsp; [ ] Fail |
| 18 | Master Data | Hapus jenis poin yang sudah dipakai catatan siswa | Ditolak: "...sudah dipakai pada catatan siswa." | [ ] Pass &nbsp; [ ] Fail |
| 19 | Master Data | Hapus akun yang sedang dipakai login | Ditolak: "Anda tidak dapat menghapus akun sendiri." | [ ] Pass &nbsp; [ ] Fail |
| 20 | Master Data | Buka daftar siswa dengan data > 5 baris, klik halaman 2 | Pagination bekerja, data halaman 2 tampil | [ ] Pass &nbsp; [ ] Fail |
| 21 | Live Search (AJAX) | Menu Siswa, ketik `fauzi` di kolom cari tanpa menekan tombol | Tabel terfilter otomatis tanpa reload halaman; hapus teks = tabel kembali semula | [ ] Pass &nbsp; [ ] Fail |
| 22 | Logic Bisnis (Pelanggaran) | Siswa lapor pelanggaran siswa lain (valid) | Laporan berstatus *menunggu*, poin siswa terlapor belum berubah | [ ] Pass &nbsp; [ ] Fail |
| 23 | Logic Bisnis (Pelanggaran) | Siswa lapor dengan tanggal besok | Ditolak: "Tanggal kejadian tidak valid." | [ ] Pass &nbsp; [ ] Fail |
| 24 | Logic Bisnis (Pelanggaran) | Guru BK menyetujui laporan | Poin terlapor berkurang sesuai jenis, riwayat poin bertambah, status *disetujui* | [ ] Pass &nbsp; [ ] Fail |
| 25 | Logic Bisnis (Pelanggaran) | Guru BK menolak laporan tanpa alasan | Ditolak: "Alasan penolakan wajib diisi." | [ ] Pass &nbsp; [ ] Fail |
| 26 | Logic Bisnis (Pelanggaran) | Proses laporan yang sudah diproses (kirim ulang request) | Ditolak: "Laporan sudah diproses." | [ ] Pass &nbsp; [ ] Fail |
| 27 | Logic Bisnis (Poin) | Catat langsung pelanggaran melebihi sisa poin (mis. poin 5, pelanggaran 30) | Poin berhenti di 0, tidak negatif | [ ] Pass &nbsp; [ ] Fail |
| 28 | Logic Bisnis (Prestasi) | Siswa kirim bukti prestasi berupa file `.pdf`/`.txt` | Ditolak: "Format foto harus JPG, PNG, atau WEBP." | [ ] Pass &nbsp; [ ] Fail |
| 29 | Logic Bisnis (Prestasi) | Siswa kirim foto > 2 MB | Ditolak: "Ukuran foto maksimal 2 MB." | [ ] Pass &nbsp; [ ] Fail |
| 30 | Logic Bisnis (Prestasi) | Guru BK menyetujui bukti prestasi | Poin siswa bertambah sesuai jenis prestasi, tercatat di riwayat | [ ] Pass &nbsp; [ ] Fail |
| 31 | SP Otomatis | Catat langsung pelanggaran *Berkelahi* (−30) untuk `siswa001` (poin 90 → 60) | SP1 terbit otomatis, muncul di menu Surat Peringatan | [ ] Pass &nbsp; [ ] Fail |
| 32 | SP Otomatis | Turunkan poin siswa yang sama sampai ≤ 50 | SP2 terbit; SP1 tidak diterbitkan ulang | [ ] Pass &nbsp; [ ] Fail |
| 33 | SP Otomatis | Tambah pelanggaran lagi saat tingkat SP-nya sudah pernah terbit | Tidak ada SP ganda untuk tingkat yang sama | [ ] Pass &nbsp; [ ] Fail |
| 34 | Konseling | Siswa ajukan konseling (tanggal ≥ hari ini, jam 10:00, topik valid) | Tersimpan dengan status *menunggu*; badge di menu Guru BK bertambah | [ ] Pass &nbsp; [ ] Fail |
| 35 | Konseling | Siswa ajukan dengan tanggal kemarin | Ditolak: "Tanggal konseling tidak valid atau sudah lewat." | [ ] Pass &nbsp; [ ] Fail |
| 36 | Konseling | Siswa ajukan jam 18:00 | Ditolak: "Jam konseling harus antara 07:00 dan 15:00." | [ ] Pass &nbsp; [ ] Fail |
| 37 | Konseling | Siswa ajukan lagi saat masih ada pengajuan *menunggu* | Ditolak: "Kamu masih punya pengajuan yang menunggu persetujuan." | [ ] Pass &nbsp; [ ] Fail |
| 38 | Konseling | Siswa A disetujui pada tgl X jam 10:00; Siswa B ajukan tgl & jam sama | Ditolak: jadwal sudah terisi konseling lain | [ ] Pass &nbsp; [ ] Fail |
| 39 | Konseling | Guru BK klik Tolak di modal tanpa mengisi alasan | JS menahan submit, fokus ke kolom alasan | [ ] Pass &nbsp; [ ] Fail |
| 40 | Konseling | Guru BK Setujui → Selesai | Status berubah *disetujui* lalu *selesai*; siswa dan wali melihat status terbaru | [ ] Pass &nbsp; [ ] Fail |
| 41 | Konseling | Siswa Batalkan pengajuan yang masih menunggu | Pengajuan terhapus dari daftar | [ ] Pass &nbsp; [ ] Fail |
| 42 | Wali Kelas | Login `walikelas1`, buka Riwayat Poin / Konseling / SP / Laporan | Hanya data siswa kelas binaan yang tampil; tidak ada tombol ubah data | [ ] Pass &nbsp; [ ] Fail |
| 43 | Laporan | Guru BK buka Laporan, atur Dari–Sampai dan Kelas, klik Tampilkan | Rekap per siswa (pelanggaran, prestasi, SP, poin) sesuai periode & kelas | [ ] Pass &nbsp; [ ] Fail |
| 44 | Laporan | Isi Dari lebih besar dari Sampai | Rentang otomatis ditukar, tidak error | [ ] Pass &nbsp; [ ] Fail |
| 45 | Laporan | Klik Cetak / Simpan PDF | Pratinjau cetak tanpa menu/tombol, dengan kop sekolah dan periode | [ ] Pass &nbsp; [ ] Fail |
| 46 | Laporan | Klik Cetak SP pada daftar Surat Peringatan | Surat SP terbuka dengan nomor, identitas, daftar pelanggaran, dan tanda tangan | [ ] Pass &nbsp; [ ] Fail |

## Ringkasan hasil

| Total skenario | Pass | Fail |
|---|---|---|
| 46 | ... | ... |

## Catatan / bug yang ditemukan

- ...

Penguji: ........................ &nbsp;&nbsp; Tanggal: ........................
