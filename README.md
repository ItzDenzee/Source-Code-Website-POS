# Source-Code-Website-POS

# 🛒 POS Kasir (Point of Sales & Inventory)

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
2. Buat folder baru di dalam direktori `htdocs` XAMPP (contoh: `C:\xampp\htdocs\pos-kasir\`).
3. Download atau *clone* seluruh file dari repository ini, lalu masukkan ke dalam folder `pos-kasir` tersebut.
4. Buat database baru di MySQL/phpMyAdmin dengan nama `pos_db`.
5. Import file database `transaksi_schema.sql` yang ada di dalam repository ini ke database `pos_db`.
6. Buka browser dan akses aplikasi melalui URL:
   `http://localhost/pos-kasir/login.php` (atau sesuaikan dengan port XAMPP kamu, misal `http://localhost:8080/pos-kasir/login.php`).

## 👨‍💻 Penyusun
* **Nama:** Zenedine Al asyi Rahman
* **Kelas:** XI PPLG 2
* **Sekolah:** SMKN 1 Depok
