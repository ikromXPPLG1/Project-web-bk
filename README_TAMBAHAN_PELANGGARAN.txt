PENAMBAHAN MODUL PELANGGARAN

1. Ekstrak folder bk-app dari ZIP ini ke C:\laragon\www\
   (boleh timpa file project lama; jangan hapus folder uploads yang sudah berisi file).
2. Buka Laragon dan nyalakan Apache serta MySQL.
3. Buka http://localhost/phpmyadmin
4. Pilih database db_bk_siswa.
5. Klik tab Import, pilih bk-app/database/update_pelanggaran.sql, lalu klik Go/Kirim.
   Jangan jalankan database.sql karena file itu membuat ulang tabel dan dapat menghapus data.
6. Buka http://localhost/bk-app/login.php

FITUR SISWA
- Menu Lapor Pelanggaran.
- Pilih siswa yang dilaporkan, jenis pelanggaran, tanggal, keterangan, dan foto opsional.
- Laporan masuk ke Guru BK dengan status menunggu. Poin belum berubah.
- Siswa dapat melihat status laporan yang ia kirim.

FITUR GURU BK
- Menu Pelanggaran.
- Dapat menyetujui atau menolak laporan siswa.
- Poin berkurang hanya setelah laporan disetujui.
- Dapat mencatat pelanggaran secara langsung jika kejadian diperiksa sendiri.
- Catatan masuk ke riwayat poin siswa.

Catatan: file PHP sudah diperiksa dengan php -l. Tetap uji alur di Laragon setelah mengimpor SQL.
