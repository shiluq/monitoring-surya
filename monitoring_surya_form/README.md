# Aplikasi Monitoring Panel Surya (PHP + MySQL)

Aplikasi utama tugas akhir Pemrograman Web.

## Langkah Cepat (XAMPP)
1. Start **Apache** dan **MySQL** di XAMPP (PHP >= 8.1).
2. Import `../database/schema.sql` melalui phpMyAdmin (`http://localhost/phpmyadmin`).
3. Salin `config.example.php` menjadi `config.php` (sesuaikan kredensial DB bila perlu).
4. Buka `http://localhost/monitoring_surya_form/index.php`.
5. Login admin: `admin` / `rahasia123` (atau daftar akun `user` baru di `register.php`).

## Daftar Berkas
| Berkas | Fungsi |
|---|---|
| `config.example.php` | Template konfigurasi database (aman di-commit) |
| `db.php` | Koneksi PDO singleton + pesan error aman |
| `lib.php` | Sesi, CSRF, auth/role, fungsi CRUD PDO, logika panel surya, validasi, layout |
| `index.php` | Daftar data, filter GET, kartu ringkasan, tombol aksi admin |
| `tambah.php` | Form Create (admin only), PRG, sticky form |
| `edit.php` | Form Update (admin only), PRG, sticky form |
| `hapus.php` | Endpoint Delete POST+CSRF (admin only) |
| `login.php` / `logout.php` | Login DB + `password_verify` & Logout POST+CSRF |
| `register.php` | Registrasi akun `role='user'` |
| `pengaturan.php` | Preferensi ambang daya (cookie 30 hari + reset) |
| `style.css` | CSS modern dan responsif (`.table-wrap` scroll horizontal di HP) |
