# Panduan Deployment Gratis (PHP + MySQL)

Pilih salah satu opsi hosting gratis yang mendukung PHP 8.1+ dan MySQL/MariaDB.

---

## Opsi A: InfinityFree (Cocok untuk PHP Native + MySQL)

1. Daftar akun di [infinityfree.com](https://www.infinityfree.com/) dan buat hosting account baru (subdomain gratis `*.epizy.com` / `*.rf.gd` / dll.).
2. Di **Control Panel (cPanel)** → buka **MySQL Databases**, lalu buat database baru (catat: *MySQL Hostname*, *Database Name*, *Username*, *Password*).
3. Klik **phpMyAdmin** pada database tersebut, tab **Import** → unggah `database/schema.sql` *(hapus baris `CREATE DATABASE ...` dan `USE ...;` di bagian paling atas jika phpMyAdmin menolak izin membuat DB baru)*.
4. Buka **File Manager** (atau FTP FileZilla), masuk ke folder `htdocs/`, lalu unggah seluruh **isi folder** `monitoring_surya_form/`.
5. Di dalam `htdocs/`, salin `config.example.php` menjadi `config.php` dan isi:
   ```php
   return [
       'db_host'    => 'sqlXXX.infinityfree.com',
       'db_port'    => '3306',
       'db_name'    => 'if0_XXXX_monitoring_surya',
       'db_user'    => 'if0_XXXX',
       'db_pass'    => 'PASSWORD_DARI_PANEL',
       'db_charset' => 'utf8mb4',
   ];
   ```
6. Periksa versi PHP di **Select PHP Version** (pilih **PHP 8.1** atau **8.2**).
7. Buka URL subdomain kamu di browser, uji login `admin / rahasia123`, tambah/ubah/hapus data, lalu buka di HP untuk memastikan tampilan responsif.
8. **Penting:** `config.php` berisi kredensial hosting dan **hanya boleh ada di server hosting**. Di komputer lokal (XAMPP) gunakan `config.php` dengan `localhost` / `root` / password kosong, karena database InfinityFree tidak bisa diakses dari luar server mereka.
9. Pastikan `config.php` **tidak ikut di-commit** ke GitHub (sudah diatur di `.gitignore`).

---

## Checklist Setelah Deploy

- [ ] URL publik aktif dan bisa dibuka tanpa error 500
- [ ] Kode di GitHub sama dengan kode yang berjalan di hosting
- [ ] Akun uji `admin` (`admin / rahasia123`) berfungsi + akun `user` biasa sudah didaftarkan untuk dosen
- [ ] Masukkan tautan deploy & nama hosting ke **Tabel Informasi Proyek** di `Laporan_PemWeb_Monitoring_Surya_v2.docx`
- [ ] Ambil tangkapan layar aplikasi saat sudah online (jika diminta dosen)
