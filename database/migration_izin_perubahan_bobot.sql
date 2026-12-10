-- Jalankan satu kali pada database siakad_db melalui phpMyAdmin.
CREATE TABLE IF NOT EXISTS izin_perubahan_bobot (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pengampu_id BIGINT UNSIGNED NOT NULL,
    dosen_user_id BIGINT UNSIGNED NOT NULL,
    bobot_usulan JSON NOT NULL,
    alasan VARCHAR(500) NOT NULL,
    status ENUM('menunggu', 'disetujui', 'ditolak') NOT NULL DEFAULT 'menunggu',
    diproses_oleh BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    diproses_at DATETIME NULL,
    CONSTRAINT fk_izin_bobot_pengampu
        FOREIGN KEY (pengampu_id) REFERENCES pengampu_matakuliah(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_izin_bobot_dosen
        FOREIGN KEY (dosen_user_id) REFERENCES users(id),
    CONSTRAINT fk_izin_bobot_admin
        FOREIGN KEY (diproses_oleh) REFERENCES users(id)
) ENGINE=InnoDB;
