# SIA Mahasiswa USD — Prototype 

## Menjalankan dengan XAMPP
1. Jalankan **Apache** dan **MySQL** pada XAMPP.
2. Buka `http://localhost/phpmyadmin`.
3. Import file `database/sia_mahasiswa_usd.sql`.
4. Sesuaikan `config/database.php` bila username/password MySQL Anda berbeda. Default XAMPP: `root` tanpa password.
5. Buka `http://http://localhost/TUGAS-SIA_Mahasiswa_USD_215314010/TUGAS-SIA_Mahasiswa_USD_215314010/index.php`.

## Akun demo
- NIM: `215314010`
- Password: `satudharma123`

Akun demo dibuat untuk demonstrasi lokal. Ganti password dan data pribadi sebelum digunakan di lingkungan nyata.

## Fitur
- Login/logout dengan session PHP; tombol **Keluar** mengakhiri sesi dan kembali ke login.
- Dashboard, KRS, Jadwal Kuliah, Nilai, Tagihan, Kartu Mahasiswa.
- Data Diri dengan form edit, Pengaturan Akun untuk mengganti password, Bantuan/FAQ.
- Data demo disimpan di MySQL; halaman akademik mengambil data dari database.
- CSRF token pada form dan password disimpan dengan `password_hash`.
- Bootstrap 5, layout responsif, menu aktif, dan notifikasi.

## Catatan
Ini adalah prototipe akademik berdasarkan data screenshot SIA MAHASISWA, bukan sistem resmi Universitas Sanata Dharma. Data nilai/tagihan/jadwal adalah data demo yang dapat diedit di database.

