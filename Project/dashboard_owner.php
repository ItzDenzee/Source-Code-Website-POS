<?php
include 'session_guard.php';
include 'koneksi.php';

// Pastikan hanya role owner yang bisa akses
if ($_SESSION['role'] != 'owner') {
    echo "Akses dilarang! Halaman ini khusus Owner.";
    exit();
}

// Mengambil jumlah total produk untuk ringkasan di dashboard
$query_produk = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM products");
$data_produk = mysqli_fetch_assoc($query_produk);
$total_produk = $data_produk['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Owner - POS Kantin</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background-color: #f8f9fa; }
        .navbar { background-color: #343a40; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar a { color: #ff4d4d; text-decoration: none; font-weight: bold; }
        .container { padding: 30px; max-width: 1000px; margin: auto; }
        .card { background: white; padding: 25px; margin-top: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border: 1px solid #ddd; }
        .menu-grid { display: flex; gap: 15px; margin-top: 20px; }
        .menu-btn { flex: 1; background: #007bff; color: white; padding: 15px; text-align: center; text-decoration: none; border-radius: 5px; font-weight: bold; }
        .menu-btn:hover { background: #0056b3; }
        .stats { background: #e9ecef; padding: 15px; border-radius: 5px; margin-top: 15px; font-weight: bold; color: #333; }
    </style>
</head>
<body>

<div class="navbar">
    <span><b>Dashboard Owner/Manager</b> | Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
    <a href="logout.php">Logout</a>
</div>

<div class="container">
    <div class="card">
        <h2>Selamat Datang di Halaman Owner</h2>
        <p>Di halaman ini Owner dapat mengelola:</p>
        <ul>
            <li>Master Data Barang & Kategori</li>
            <li>Manajemen User (Owner & Kasir)</li>
            <li>Laporan & Grafik Penjualan Bulanan</li>
        </ul>
        
        <div class="stats">
            📊 Total Produk Terdaftar di Sistem: <?= $total_produk; ?> Barang
        </div>

        <div class="menu-grid">
            <a href="barang.php" class="menu-btn">📦 Kelola Master Data Barang</a>
            <a href="#" class="menu-btn" onclick="alert('Fitur Laporan segera hadir!')">📈 Lihat Laporan Penjualan</a>
        </div>
    </div>
</div>

</body>
</html>