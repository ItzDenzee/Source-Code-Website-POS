# Source-Code-Website-POS

# 🛒 POS Kasir

Aplikasi web berbasis **PHP Native** dan **MySQL** yang dikembangkan untuk mengelola manajemen inventaris barang (Master Data) dan transaksi kasir kantin sekolah secara digital. Proyek ini dibuat sebagai bagian dari pemenuhan tugas *Capstone Project Pemrograman Web*.

## 🚀 Fitur Utama
1. **Autentikasi Multi-Role & Session Guard:** Pembatasan hak akses halaman berdasarkan sesi login pengguna (Owner dan Kasir).
2. **Manajemen Master Data (CRUD 1):** Pengelolaan data produk/barang (Create, Read, Update, Delete) yang dilengkapi fitur **Pagination**.
3. **Modul Transaksi Kasir (CRUD 2):** Pencatatan transaksi penjualan dan perhitungan total belanja secara otomatis.
4. **Keamanan & Validasi:** Dilengkapi validasi form dan pengamanan string query database untuk mencegah error SQL injection.

## 🛠️ Stack Teknologi
* **Frontend:** HTML5, CSS3, JavaScript Native
* **Backend:** PHP Native (MySQLi)
* **Database:** MySQL / MariaDB (phpMyAdmin)
* **Server Lokal:** XAMPP (Apache & PHP 8.x)

## ⚙️ Cara Instalasi & Menjalankan Proyek
1. Pastikan **XAMPP** (Apache & MySQL) sudah terinstal dan aktif di komputer kamu.
2. Clone atau download repository ini, lalu letakkan folder project ke dalam direktori `htdocs` XAMPP.
3. Buat database baru di MySQL/phpMyAdmin dengan nama `pos_db`.
4. Import file database `transaksi_schema.sql` yang ada di dalam repository ini ke database `pos_db`.
5. Buka browser dan akses aplikasi melalui URL lokal sesuai folder project kamu (misal: `http://localhost:8080/nama_folder_project/`).

## 👨‍💻 Penyusun
* **Nama:** Zenedine Al asyi Rahman
* **Kelas:** XI PPLG 2
* **Sekolah:** SMKN 1 Depok
