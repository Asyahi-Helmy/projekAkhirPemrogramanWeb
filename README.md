# Sistem Informasi Akademik (SIAKAD)

Aplikasi Sistem Informasi Akademik berbasis **PHP Native** dan **MySQL** yang dikembangkan untuk membantu pengelolaan data akademik berdasarkan tiga hak akses: Admin, Dosen, dan Mahasiswa.

## Teknologi

- PHP Native
- MySQL
- HTML, CSS, dan JavaScript
- Apache dan MySQL melalui Laragon
- PDO untuk koneksi database

## Fitur Aplikasi

### Admin
- Dashboard Admin.
- Mengelola akun pengguna dengan role Admin, Dosen, dan Mahasiswa.
- Mengelola data mata kuliah dan periode akademik.
- Mengatur dosen pengampu dan peserta mata kuliah.
- Mengelola informasi akademik.
- Meninjau dan memproses permintaan izin edit nilai.
- Meninjau dan memproses permintaan perubahan bobot penilaian.
- Melihat laporan akademik, termasuk rekap nilai dan kehadiran, serta mencetak atau mengekspor laporan ke CSV.
- Melihat Audit Log aktivitas penting pada sistem.

### Dosen
- Melihat dashboard dan mata kuliah yang diampu.
- Mengelola nilai mahasiswa dan komponen penilaian.
- Mengelola presensi pertemuan.
- Mengajukan izin untuk mengubah nilai yang sudah final.
- Mengajukan perubahan bobot penilaian kepada Admin.
- Melihat informasi akademik.
- Memperbarui nomor HP melalui halaman Profil.

### Mahasiswa
- Melihat dashboard dan mata kuliah yang diikuti.
- Melihat nilai.
- Melihat presensi.
- Melihat informasi akademik.
- Memperbarui nomor HP melalui halaman Profil.

## Persyaratan

Sebelum menjalankan aplikasi, siapkan:

- Windows dengan Laragon.
- PHP yang mendukung sintaks aplikasi dan ekstensi PDO MySQL.
- MySQL.
- Browser web.

## Instalasi Lokal

### 1. Siapkan source code

Ekstrak atau salin folder proyek ke direktori web Laragon:

```text
C:\laragon\www\SIAKAD_Final
```

### 2. Jalankan Laragon

Buka Laragon, kemudian jalankan layanan:

- Apache
- MySQL

### 3. Buat database

Buat database dengan nama:

```sql
CREATE DATABASE siakad_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Import file berikut untuk instalasi database baru:

```text
database/siakad.sql
```

**Penting:** `database/siakad.sql` berisi perintah `DROP TABLE`. Gunakan hanya untuk instalasi baru karena mengimpor ulang file tersebut pada database yang sudah berisi data dapat menghapus tabel dan data yang ada.

### 4. Konfigurasi environment

Di direktori utama proyek, salin file `env.example` menjadi `.env`.

Contoh melalui PowerShell, dari direktori proyek:

```powershell
Copy-Item env.example .env
```

Sesuaikan isi `.env` dengan konfigurasi MySQL lokal:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=siakad_db
DB_USER=root
DB_PASS=
```

Sesuaikan `DB_USER` dan `DB_PASS` jika konfigurasi MySQL lokal berbeda. Pada instalasi Laragon standar, akun MySQL biasanya menggunakan `root` dengan password kosong.

Aplikasi membaca konfigurasi database dari `.env` melalui `config/config.php` dan `config/database.php`. Tidak perlu menuliskan kredensial database langsung ke source code.

### 5. Jalankan migrasi bila diperlukan

Untuk instalasi baru, skema dasar sudah disediakan melalui `database/siakad.sql`.

Jika menggunakan database lama yang belum memiliki kolom identitas NIDN/NIM, jalankan:

```text
database/migration_v2_identity.sql
```

Untuk menambahkan tabel yang dibutuhkan pada alur persetujuan perubahan bobot, jalankan satu kali:

```text
database/migration_izin_perubahan_bobot.sql
```

Jalankan migrasi hanya jika perubahan tersebut memang belum diterapkan pada database. Jangan menjalankan migrasi berulang kali tanpa memeriksa struktur database terlebih dahulu.

### 6. Buat akun Admin pertama

Buka alamat berikut melalui browser:

```text
http://localhost/SIAKAD_Final/public/setup.php
```

Gunakan halaman tersebut untuk membuat akun Admin pertama. Setelah akun berhasil dibuat, **hapus `public/setup.php` dari server** agar halaman setup tidak dapat digunakan kembali.

### 7. Buka aplikasi

Akses halaman login:

```text
http://localhost/SIAKAD_Final/public/login.php
```

Setelah login, pengguna masuk ke halaman pemilihan modul dan diarahkan ke dashboard sesuai role.

## Alur Konfigurasi Akademik

Setelah Admin berhasil login, lakukan konfigurasi awal secara berurutan:

1. Buat akun Dosen dan Mahasiswa melalui menu Pengguna.
2. Lengkapi identitas Dosen dengan NIDN dan Mahasiswa dengan NIM.
3. Tambahkan data mata kuliah.
4. Tambahkan periode akademik.
5. Tetapkan Dosen Pengampu untuk mata kuliah pada periode terkait.
6. Daftarkan Mahasiswa sebagai peserta pada penugasan mata kuliah.

Halaman Dosen Pengampu membutuhkan data mata kuliah, Dosen dengan NIDN, dan periode akademik. Halaman Peserta Mata Kuliah membutuhkan penugasan Dosen Pengampu serta Mahasiswa dengan NIM. Karena itu, data yang belum tersedia pada halaman tersebut dapat disebabkan oleh prasyarat konfigurasi yang belum dilengkapi.

## Aturan Pengelolaan Nilai

- Dosen mengelola nilai mahasiswa pada mata kuliah yang diampu.
- Nilai yang sudah final dan terkunci tidak dapat diedit langsung oleh Dosen.
- Dosen harus mengajukan izin edit nilai kepada Admin.
- Setelah disetujui Admin, nilai dapat dibuka kembali untuk diperbarui dan difinalisasi ulang.
- Perubahan bobot penilaian juga harus diajukan Dosen dan disetujui Admin.
- Persetujuan perubahan bobot menghitung ulang nilai yang masih berstatus draft. Nilai final tidak berubah otomatis.

## Struktur Direktori

```text
SIAKAD_Final/
├── config/
│   ├── config.php
│   └── database.php
├── database/
│   ├── siakad.sql
│   ├── migration_v2_identity.sql
│   └── migration_izin_perubahan_bobot.sql
├── includes/
│   ├── footer.php
│   ├── functions.php
│   └── header.php
├── public/
│   ├── admin/
│   ├── dosen/
│   ├── mahasiswa/
│   ├── assets/
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── modul.php
│   ├── profile.php
│   └── setup.php
├── .env                 # konfigurasi lokal, jangan diunggah
├── env.example          # contoh konfigurasi
└── .gitignore
```

## Keamanan dan Catatan Pengembangan

- Jangan mengunggah file `.env` ke repository publik karena berisi konfigurasi lokal dan kredensial database.
- File `env.example` hanya berisi contoh konfigurasi tanpa password pribadi.
- Pastikan `.env` tercantum dalam `.gitignore`.
- Hapus `public/setup.php` setelah Admin pertama berhasil dibuat.
- Jangan mengimpor ulang `database/siakad.sql` pada database yang sudah berisi data.
- Jika tampilan lama masih tersimpan di browser setelah pembaruan, lakukan hard refresh dengan `Ctrl + Shift + R`.

## Repository

Tambahkan tautan repository GitHub proyek pada bagian ini setelah repository dipublikasikan.

