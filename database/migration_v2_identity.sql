-- Jalankan pada database siakad_db yang sudah ada.
-- Kolom NIDN dan NIM telah tersedia pada skema awal, tetapi sebelumnya boleh kosong.
-- Migration ini membersihkan string kosong menjadi NULL agar akun lama dapat dilengkapi melalui menu Pengguna.
USE siakad_db;

UPDATE dosen
SET
    nidn = NULL
WHERE
    TRIM(COALESCE(nidn, '')) = '';

UPDATE mahasiswa
SET
    nim = NULL
WHERE
    TRIM(COALESCE(nim, '')) = '';

-- Tidak mengubah atau menghapus akun yang sudah ada.