# Perancangan Sistem — SI Layanan BK & Pelanggaran Siswa

## 1. Analisis kebutuhan (SRS sederhana)

**Masalah:** pencatatan poin pelanggaran, prestasi, dan jadwal konseling masih manual; data fisik sering hilang; orang tua dan wali kelas lambat mendapat informasi.

**Aktor:** Guru BK (admin), Wali Kelas, Siswa/Orang Tua.

| Kode | Kebutuhan fungsional | Role |
|---|---|---|
| F1 | Login/logout multi-role dengan session | Semua |
| F2 | Kelola master data pengguna, kelas, siswa, jenis poin (CRUD + pagination + pencarian) | Guru BK |
| F3 | Kirim & verifikasi bukti prestasi (upload foto) | Siswa, Guru BK |
| F4 | Lapor pelanggaran oleh siswa, verifikasi atau catat langsung oleh Guru BK | Siswa, Guru BK |
| F5 | Poin otomatis berkurang/bertambah + riwayat poin | Sistem |
| F6 | Surat Peringatan (SP1–SP3) terbit otomatis berdasarkan ambang poin | Sistem |
| F7 | Pengajuan jadwal konseling + approval (setujui/tolak/selesai) | Siswa, Guru BK |
| F8 | Pantau kelas binaan (status, riwayat, konseling, SP) | Wali Kelas |
| F9 | Laporan rekap poin berfilter periode & kelas, cetak/PDF | Guru BK, Wali |
| F10 | Cetak Surat Peringatan | Guru BK, Wali, Siswa (miliknya) |

Kebutuhan non-fungsional: responsif (desktop & mobile), password ter-hash, halaman internal tidak bisa diakses langsung tanpa login/role yang sesuai.

## 2. ERD

```mermaid
erDiagram
    users ||--o{ kelas : "wali kelas"
    users ||--|| siswa : "akun siswa"
    kelas ||--o{ siswa : "berisi"
    siswa ||--o{ catatan_poin : "memiliki"
    jenis_poin ||--o{ catatan_poin : "jenis"
    users ||--o{ catatan_poin : "pencatat"
    siswa ||--o{ bukti_siswa : "mengirim"
    jenis_poin ||--o{ bukti_siswa : "jenis"
    siswa ||--o{ laporan_pelanggaran : "terlapor"
    jenis_poin ||--o{ laporan_pelanggaran : "jenis"
    siswa ||--o{ sanksi : "menerima"
    catatan_poin ||--o{ sanksi : "pemicu"
    siswa ||--o{ konseling : "mengajukan"
    users ||--o{ konseling : "guru BK"
    pengaturan_sp { enum tingkat_sp PK }
    users { int id_user PK
            string username UK
            string password
            enum role }
    kelas { int id_kelas PK
            string nama_kelas
            int id_wali_kelas FK }
    siswa { int id_siswa PK
            int id_user FK
            int id_kelas FK
            string nis UK
            int total_poin }
    jenis_poin { int id_jenis PK
                 enum kategori
                 int poin }
    catatan_poin { int id_catatan PK
                   int id_siswa FK
                   int id_jenis FK
                   int poin_efek }
    sanksi { int id_sanksi PK
             int id_siswa FK
             enum tingkat_sp }
    konseling { int id_konseling PK
                int id_siswa FK
                date tanggal
                enum status }
```

## 3. Kamus data (ringkas)

| Tabel | Fungsi | Kolom kunci |
|---|---|---|
| users | Akun semua role | `id_user` PK, `username` UNIQUE, `password` (bcrypt), `role` |
| kelas | Master kelas | `id_kelas` PK, `id_wali_kelas` FK→users |
| siswa | Profil siswa & poin | `id_siswa` PK, `id_user` FK, `id_kelas` FK, `nis` UNIQUE, `total_poin` (default 100) |
| jenis_poin | Master pelanggaran/prestasi | `kategori`, `poin` (>0) |
| catatan_poin | Transaksi perubahan poin (riwayat) | `id_siswa`, `id_jenis`, `id_pencatat` FK, `poin_efek` (+/−) |
| bukti_siswa | Bukti prestasi + status verifikasi | `foto`, `status` (menunggu/disetujui/ditolak) |
| laporan_pelanggaran | Laporan siswa / catatan langsung BK | `sumber`, `status`, `id_catatan` |
| pengaturan_sp | Ambang poin tiap tingkat SP | `tingkat_sp` UNIQUE, `batas_poin` |
| sanksi | Riwayat SP yang terbit | `tingkat_sp`, `total_poin`, `tanggal_terbit` |
| konseling | Pengajuan & jadwal konseling | `tanggal`, `jam`, `status` (menunggu/disetujui/ditolak/selesai) |

## 4. Flowchart

**Login & guard session**
```mermaid
flowchart TD
    A[Buka halaman] --> B{Session login ada?}
    B -- Tidak --> C[Redirect login.php]
    B -- Ya --> D{Role sesuai halaman?}
    D -- Tidak --> E[Redirect ke dashboard role sendiri]
    D -- Ya --> F[Tampilkan halaman]
    C --> G[Input username & password]
    G --> H{Terisi? JS cek}
    H -- Tidak --> G
    H -- Ya --> I{password_verify benar?}
    I -- Tidak --> J[Pesan: Username atau password salah] --> G
    I -- Ya --> K[session_regenerate_id + simpan session] --> L[Dashboard sesuai role]
```

**Pelanggaran → poin → SP otomatis**
```mermaid
flowchart TD
    A[Siswa lapor pelanggaran] --> B[Status menunggu, poin belum berubah]
    B --> C{Guru BK periksa}
    C -- Tolak + alasan --> D[Status ditolak]
    C -- Setujui --> E[Transaksi: catat riwayat + kurangi poin]
    F[Guru BK catat langsung] --> E
    E --> G{Poin <= batas SP dan tingkat belum terbit?}
    G -- Ya --> H[Insert sanksi SP otomatis]
    G -- Tidak --> I[Selesai]
    H --> I
```

**Konseling**
```mermaid
flowchart TD
    A[Siswa ajukan: tanggal, jam, topik] --> B{Valid? tanggal >= hari ini, jam 07-15, tidak ada pengajuan menunggu, slot tidak bentrok}
    B -- Tidak --> C[Pesan error]
    B -- Ya --> D[Status menunggu]
    D --> E{Guru BK}
    E -- Tolak + alasan --> F[ditolak]
    E -- Setujui, cek bentrok --> G[disetujui] --> H[Tandai selesai]
```

## 5. Wireframe UI (low-fidelity)

```
Login                    Dashboard (semua role)          Tabel + filter
+----------------+       +--------------------------+    +------------------------------+
| Sistem BK      |       | Topbar: nama (role) Logout|   | [cari...][kelas v][Cari][+]  |
| [username    ] |       | Menu: Dashboard | ...     |   | No | NIS | Nama | ... | Aksi   |
| [password    ] |       | [kartu][kartu][kartu]     |   | ...                          |
| [   Login   ]  |       | [tombol aksi cepat]       |   | « 1 2 3 »                    |
+----------------+       +--------------------------+    +------------------------------+
```
Layout responsif: menu menjadi scroll horizontal dan kartu 2 kolom pada layar ≤ 650px.
