# Monitoring Surya — Tugas Akhir Pemrograman Web

Sistem monitoring panel surya berbasis web (**PHP 8.1+ & MySQL/MariaDB**) dengan fitur **CRUD lengkap**, **autentikasi & otorisasi berbasis role (`admin` / `user`)**, filter & ringkasan daya otomatis, preferensi ambang daya berbasis cookie, keamanan (PDO Prepared Statements, CSRF, `password_hash`, `htmlspecialchars`, `session_regenerate_id`), dan **antarmuka responsif**.

> **Mata Kuliah:** Pemrograman Web — S1 Teknik Elektro, Fakultas Teknik, Universitas Tidar  
> **Dosen Pengampu:** Imam Adi Nata, M.Kom.  
> **Disusun oleh:** Ashif Alfaruq (NIM 2340501135)  
> **Repository:** https://github.com/shiluq/monitoring-surya

---

## Fitur Utama

- **Tampil & Filter Data (`Read`)**: daftar panel surya dari MySQL lengkap dengan kalkulasi daya otomatis ($P = V \times I$), badge status (`OPTIMAL`, `NORMAL`, `RENDAH`, `PERLU CEK`), pencarian lokasi, filter status & ambang daya minimal, serta 6 kartu ringkasan daya.
- **Tambah Data (`Create`)** — *khusus admin*: formulir POST tervalidasi sisi server, pengecekan duplikat ID di MySQL, sticky form, dan pola Post/Redirect/Get (PRG).
- **Ubah Data (`Update`)** — *khusus admin*: memperbarui lokasi, tegangan, arus, jam operasi, dan item pemeriksaan panel di database.
- **Hapus Data (`Delete`)** — *khusus admin*: penghapusan aman lewat metode **POST + token CSRF** dengan dialog konfirmasi.
- **Autentikasi & Role (`Login / Register / Logout`)**: kata sandi di-hash (`password_hash` / `password_verify`), `session_regenerate_id(true)`, dan registrasi publik untuk akun pengguna biasa (`role = 'user'`).
- **Preferensi Cookie**: pengaturan ambang daya bawaan disimpan di cookie peramban selama 30 hari (dengan tombol reset).
- **Desain Responsif**: tabel dibungkus `.table-wrap` (`overflow-x: auto`) agar rapi di layar ponsel (`390 px`) maupun desktop.

---

## Struktur Folder

```text
9/
├── .gitignore
├── README.md
├── PANDUAN_DEPLOY.md                 # panduan deploy gratis (InfinityFree / Railway)
├── database/
│   └── schema.sql                    # struktur 3 tabel + 12 data awal + akun admin
├── monitoring_surya_form/            # aplikasi utama (PHP + MySQL)
│   ├── config.example.php            # contoh konfigurasi (salin ke config.php)
│   ├── db.php                        # koneksi PDO + penanganan error
│   ├── lib.php                       # CRUD, auth, CSRF, validasi, logika daya, layout
│   ├── index.php                     # tampil, filter, ringkasan, tombol aksi admin
│   ├── tambah.php                    # tambah data (admin)
│   ├── edit.php                      # ubah data (admin)
│   ├── hapus.php                     # hapus data POST+CSRF (admin)
│   ├── login.php                     # login berbasis tabel users
│   ├── register.php                  # daftar akun pengguna biasa (role: user)
│   ├── logout.php                    # logout POST+CSRF
│   ├── pengaturan.php                # cookie ambang daya 30 hari
│   ├── style.css                     # CSS responsif tanpa CDN
│   └── README.md
└── arsip_pertemuan10/                # berkas referensi modul logika Pertemuan 10
    ├── monitoring_surya.php
    ├── uji1.png, uji2.png
    ├── PWEB10_KelXX_MonitoringPanelSurya.pdf
    └── Presentasi Monitoring Panel Surya.pptx
```

---

## Akun Uji

| Peran | Username | Password | Hak Akses |
|---|---|---|---|
| Admin | `admin` | `rahasia123` | Lihat, filter, tambah, ubah, hapus data |
| Pengguna biasa | *(buat via halaman `register.php`)* | *(sesuai pendaftaran)* | Lihat, filter, atur preferensi cookie |

> **Catatan keamanan:** Kredensial database lokal disimpan di `monitoring_surya_form/config.php` yang sudah diabaikan oleh `.gitignore`. Jangan pernah men-commit password database asli ke GitHub.

---

## Cara Instalasi Lokal (XAMPP)

1. Pastikan **Apache** dan **MySQL** di XAMPP aktif (PHP **8.1** atau lebih baru).
2. Salin folder `monitoring_surya_form` ke `C:\xampp\htdocs\monitoring_surya_form`.
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), klik tab **Import**, lalu pilih berkas `database/schema.sql` dan klik **Go/Import**.
4. Salin `monitoring_surya_form/config.example.php` menjadi `monitoring_surya_form/config.php` (bila password `root` XAMPP kosong, isi default sudah langsung cocok).
5. Buka di browser:
   ```text
   http://localhost/monitoring_surya_form/index.php
   ```
6. Login menggunakan akun admin: `admin` / `rahasia123`.

---

## Tangkapan Layar

Tambahkan tangkapan layar aplikasi terbaru setelah dijalankan di XAMPP pada folder `docs/screenshots/` (mis. `beranda.png`, `tambah.png`, `edit.png`, `mobile.png`) lalu tautkan di bagian ini:

- `docs/screenshots/beranda.png` — Halaman daftar data & kartu ringkasan
- `docs/screenshots/tambah.png` — Halaman tambah data
- `docs/screenshots/edit.png` — Halaman ubah data
- `docs/screenshots/mobile.png` — Tampilan responsif layar ponsel (390 px)

---

## Deployment

Langkah lengkap deploy ke hosting gratis berbasis PHP + MySQL (InfinityFree atau Railway) tersedia di [`PANDUAN_DEPLOY.md`](PANDUAN_DEPLOY.md).

---

## Troubleshooting

| Gejala | Penyebab | Solusi |
|---|---|---|
| Halaman "Koneksi Database Gagal" (HTTP 500) di localhost | `config.php` masih berisi kredensial hosting (mis. `sqlXXX.infinityfree.com`). Database hosting **tidak bisa diakses dari komputer lokal**. | Untuk lokal pakai `localhost` / `root` / password kosong / `monitoring_surya` (isi default `config.example.php`). Kredensial hosting hanya dipakai di server hosting. |
| phpMyAdmin: `#1046 No database selected` saat import | `schema.sql` versi lama tidak membuat database. | Gunakan `schema.sql` versi terbaru (sudah ada `CREATE DATABASE` + `USE`). |
| Import di hosting ditolak (`CREATE DATABASE` access denied) | Hosting gratis tidak mengizinkan membuat DB lewat SQL. | Hapus 2 baris `CREATE DATABASE ...` dan `USE ...` di awal `schema.sql`, pilih DB dari panel, lalu import. |
| Login admin gagal | Tabel `users` kosong / schema belum diimpor. | Import ulang `schema.sql` (akun `admin` / `rahasia123`). |
