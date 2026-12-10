# SIAKAD - PHP Native + MySQL (Laragon)

## Menjalankan aplikasi
1. Ekstrak folder `SIAKAD_Final` ke `C:\laragon\www\SIAKAD_Final`.
2. Jalankan Apache dan MySQL melalui Laragon.
3. Import `database/siakad.sql` untuk instalasi baru. Untuk database yang sudah berisi data, jangan import ulang file tersebut karena skema awal berisi DROP TABLE. Jalankan `database/migration_v2_identity.sql` bila diperlukan. Untuk pembaruan alur persetujuan perubahan bobot, jalankan `database/migration_izin_perubahan_bobot.sql` satu kali.
4. Sesuaikan koneksi pada `config/database.php`.
5. Buka `http://localhost/SIAKAD_Final/public/setup.php` untuk membuat Admin pertama. Hapus file `setup.php` setelah Admin berhasil dibuat.
6. Buka `http://localhost/SIAKAD_Final/public/login.php`.

## Identitas dan role
- Admin: nama, email, password.
- Dosen: nama, email, NIDN, password.
- Mahasiswa: nama, email, NIM, password.
- Satu akun memiliki satu role.
- Akun dosen/mahasiswa lama dapat dilengkapi NIDN/NIM melalui kolom identitas di halaman Pengguna.

## Alur setelah login
Login -> Pemilihan Modul -> SIM Akademik -> Dashboard sesuai role.

## Alur konfigurasi akademik
1. Buat akun dosen dan mahasiswa di menu Pengguna, lengkap dengan NIDN/NIM.
2. Buat mata kuliah.
3. Buat periode akademik.
4. Tetapkan dosen pengampu untuk mata kuliah dan periode.
5. Daftarkan peserta ke penugasan mata kuliah.

## Catatan
Aplikasi ini berjalan melalui Apache Laragon, Gunakan PHP Native + MySQL.

## Pembaruan tampilan
- Login, pemilihan modul, dan halaman Admin/Dosen/Mahasiswa menggunakan satu sistem visual glassmorphism.
- Sidebar menandai menu yang sedang dibuka dan layout menyesuaikan ukuran layar.
- Halaman Dosen Pengampu dan Peserta Mata Kuliah menampilkan daftar prasyarat yang harus dilengkapi, bukan hanya ikon atau pesan kosong.
- Jika tampilan lama masih tersimpan di browser, lakukan hard refresh dengan `Ctrl + Shift + R`.

## Catatan konfigurasi
Halaman Dosen Pengampu membutuhkan mata kuliah, akun dosen yang memiliki NIDN, dan periode akademik. Halaman Peserta Mata Kuliah membutuhkan penugasan dosen pengampu serta akun mahasiswa yang memiliki NIM. Data kosong pada halaman tersebut bukan error tampilan, melainkan prasyarat akademik yang belum dibuat.


## Fitur profil dan izin edit nilai

- Semua role dapat membuka halaman **Profil** melalui tombol Profil di header/sidebar.
- Dosen dapat mengajukan izin edit hanya untuk nilai yang sudah final dan terkunci. Alasan wajib diisi minimal 10 karakter.
- Dashboard Admin menampilkan jumlah permintaan izin yang masih menunggu.
- Admin dapat menyetujui atau menolak permintaan dari menu **Izin Edit Nilai**. Persetujuan mengubah status nilai menjadi `dibuka`, sehingga dosen dapat memperbarui nilai dan memfinalisasikannya kembali.
- Nilai yang sudah final tidak dapat diedit langsung oleh dosen.

Tabel `izin_edit_nilai` sudah tersedia pada skema awal. Fitur pengajuan perubahan bobot membutuhkan tabel tambahan yang dibuat oleh `database/migration_izin_perubahan_bobot.sql`. Jangan import ulang `database/siakad.sql` pada database yang sudah berisi data.


## Pembaruan fitur
- Informasi Akademik mendukung tambah, edit, hapus, serta status draft/terbit/arsip.
- Dosen Pengampu mendukung tambah, edit penugasan, dan penghapusan jika belum memiliki peserta.
- Peserta Mata Kuliah mendukung pendaftaran, pemindahan, dan pembatalan pendaftaran tanpa menghapus riwayat nilai/presensi.
- Dosen mengajukan perubahan bobot kepada Admin. Bobot aktif hanya berubah setelah disetujui.
- Persetujuan bobot menghitung ulang nilai yang masih berstatus draft. Nilai final tidak berubah otomatis.
- Profil Dosen dan Mahasiswa dapat memperbarui nomor HP. Password hanya dapat direset oleh Admin melalui menu Pengguna.
- Presensi yang sudah tersimpan dimuat kembali ketika dosen membuka sesi yang sama.
- Kode pada halaman yang direvisi menggunakan struktur multiline/vertikal.

## Penyempurnaan Fitur Pemrograman Web

Pembaruan ini melengkapi persyaratan fitur dasar aplikasi:

- CRUD mata kuliah: tambah, tampilkan, edit, dan hapus. Penghapusan ditolak jika mata kuliah sudah dipakai pada penugasan dosen.
- CRUD periode akademik: tambah, tampilkan, edit, dan hapus. Penghapusan ditolak jika periode sudah dipakai pada penugasan dosen. Periode aktif dibatasi satu.
- Pencarian data pada daftar mata kuliah, periode akademik, dan peserta mata kuliah.
- Laporan akademik Admin berisi rekap nilai akhir dan kehadiran per mahasiswa dan mata kuliah, dengan filter periode/pencarian, cetak, dan ekspor CSV.

Menu **Laporan Akademik** tersedia pada sidebar Admin. Tidak ada tabel baru atau migrasi database tambahan untuk fitur ini.
