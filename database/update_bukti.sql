-- update_bukti.sql | Jalankan SEKALI di phpMyAdmin (pilih db_bk_siswa -> tab SQL)
-- Menambah tabel bukti_siswa TANPA menghapus data yang sudah ada.
USE db_bk_siswa;

CREATE TABLE IF NOT EXISTS bukti_siswa (
  id_bukti    INT(11)      NOT NULL AUTO_INCREMENT,
  id_siswa    INT(11)      NOT NULL,
  id_jenis    INT(11)      NOT NULL,
  tanggal     DATE         NOT NULL,
  keterangan  VARCHAR(255) NOT NULL,
  foto        VARCHAR(100) NOT NULL,
  status      ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  catatan_bk  VARCHAR(255) DEFAULT NULL,
  id_guru_bk  INT(11)      DEFAULT NULL,
  id_catatan  INT(11)      DEFAULT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diproses_at DATETIME     DEFAULT NULL,
  PRIMARY KEY (id_bukti),
  KEY idx_bukti_status (status),
  CONSTRAINT fk_bukti_siswa FOREIGN KEY (id_siswa)
    REFERENCES siswa (id_siswa) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_bukti_jenis FOREIGN KEY (id_jenis)
    REFERENCES jenis_poin (id_jenis) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_bukti_guru FOREIGN KEY (id_guru_bk)
    REFERENCES users (id_user) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_bukti_catatan FOREIGN KEY (id_catatan)
    REFERENCES catatan_poin (id_catatan) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;
