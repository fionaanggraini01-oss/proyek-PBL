# Tumbuloka

Aplikasi kebun digital dengan PHP, MySQL, dan JavaScript. Jalankan lewat Laragon/Apache; jangan membuka `index.html` langsung karena browser perlu menghubungi API PHP.

## Menjalankan di Laragon

1. Salin folder project ke `C:\laragon\www\tumbuloka`.
2. Jalankan **Apache** dan **MySQL** dari Laragon.
3. Buka `http://localhost/phpmyadmin`, lalu import file `database.sql`.
4. Pastikan `api/config.php` cocok dengan Laragon. Default-nya `127.0.0.1`, database `tumbuloka`, user `root`, password kosong.
5. Buka Terminal Laragon, masuk ke folder project dengan `cd C:\laragon\www\tumbuloka`, lalu jalankan `php api/install.php` untuk membuat akun demo.
6. Buka `http://localhost/tumbuloka/`.

## Akun awal

- Pengguna: `user@tumbuloka.com` / `user123`
- Admin: `admin@tumbuloka.com` / `admin123`

Ganti kata sandi demo setelah instalasi. Kata sandi disimpan sebagai hash oleh PHP. Database berisi tabel `users`, `categories`, `plants`, `care_types`, dan `care_logs`. Data kebun tiap akun terpisah.

Jika koneksi gagal, periksa status MySQL, ekstensi PHP `pdo_mysql`, nama database, dan pengaturan di `api/config.php`. Project harus diakses melalui alamat `localhost` Laragon, bukan `file:///...`.
