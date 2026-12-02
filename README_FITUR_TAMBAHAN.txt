SISTEM INFORMASI BK - FITUR TAMBAHAN

Tampilan diperbarui dengan layout responsif, kartu ringkasan, form dan tabel yang lebih rapi.

FITUR RIWAYAT POIN:
- Siswa: menu Riwayat Poin menampilkan perubahan poin milik sendiri (prestasi dan pelanggaran yang sudah disahkan).
- Guru BK: menu Riwayat Poin Seluruh Siswa, bisa mencari nama/NIS dan memfilter kategori.
- Wali Kelas: menu Riwayat Poin hanya menampilkan siswa dari kelas binaannya.

Tidak ada perubahan struktur database untuk fitur riwayat; menggunakan tabel catatan_poin yang sudah ada.

CARA MEMASANG:
1. Backup folder bk-app lama.
2. Ekstrak ZIP ini, lalu ganti folder bk-app lama dengan folder bk-app dari ZIP.
3. Database yang sudah dipakai tetap gunakan. Jangan import database.sql ulang.
4. Jika modul pelanggaran belum dipasang, import database/update_pelanggaran.sql satu kali melalui phpMyAdmin.
5. Buka Laragon dan refresh browser (Ctrl+F5).
