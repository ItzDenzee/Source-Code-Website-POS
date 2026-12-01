<?php
include 'session_guard.php';
include 'koneksi.php';

if ($_SESSION['role'] != 'kasir') {
    http_response_code(403);
    exit('Akses dilarang! Halaman ini khusus Kasir.');
}

$username = $_SESSION['username'];
$user_stmt = mysqli_prepare($koneksi, "SELECT id_user FROM users WHERE username = ? AND role = 'kasir'");
mysqli_stmt_bind_param($user_stmt, 's', $username);
mysqli_stmt_execute($user_stmt);
mysqli_stmt_bind_result($user_stmt, $cashier_id);
if (!mysqli_stmt_fetch($user_stmt)) {
    http_response_code(403);
    exit('Akun kasir tidak ditemukan.');
}
mysqli_stmt_close($user_stmt);

$stats_stmt = mysqli_prepare(
    $koneksi,
    'SELECT COUNT(*), COALESCE(SUM(total_amount), 0)
     FROM sales
     WHERE id_user = ? AND DATE(created_at) = CURDATE()'
);
mysqli_stmt_bind_param($stats_stmt, 'i', $cashier_id);
mysqli_stmt_execute($stats_stmt);
mysqli_stmt_bind_result($stats_stmt, $today_transactions, $today_sales);
mysqli_stmt_fetch($stats_stmt);
mysqli_stmt_close($stats_stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Kasir - POS Kantin</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background-color: #f8f9fa; color: #333; }
        .navbar { background-color: #343a40; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar a { color: #ff4d4d; text-decoration: none; font-weight: bold; }
        .container { padding: 30px; max-width: 1000px; margin: auto; }
        .card { background: white; padding: 25px; margin-top: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border: 1px solid #ddd; }
        .stats-grid { display: flex; gap: 15px; margin-top: 20px; }
        .stats { flex: 1; background: #e9ecef; padding: 15px; border-radius: 5px; font-weight: bold; color: #333; }
        .menu-grid { display: flex; gap: 15px; margin-top: 20px; }
        .menu-btn { flex: 1; background: #007bff; color: white; padding: 15px; text-align: center; text-decoration: none; border-radius: 5px; font-weight: bold; }
        .menu-btn:hover { background: #0056b3; }
        @media (max-width: 640px) {
            .navbar { padding: 15px; }
            .container { padding: 15px; }
            .card { padding: 20px; }
            .stats-grid, .menu-grid { flex-direction: column; }
        }
    </style>
</head>
<body>

<div class="navbar">
    <span><b>Dashboard Kasir (POS)</b> | Halo, <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></span>
    <a href="logout.php">Logout</a>
</div>

<main class="container">
    <section class="card">
        <h2>Selamat Datang di Halaman Kasir</h2>
        <p>Silakan pilih aktivitas yang ingin dilakukan:</p>

        <div class="stats-grid">
            <div class="stats">Transaksi Hari Ini: <?= (int) $today_transactions; ?></div>
            <div class="stats">Total Penjualan Hari Ini: Rp <?= number_format((int) $today_sales, 0, ',', '.'); ?></div>
        </div>

        <div class="menu-grid">
            <a href="transaksi_kasir.php" class="menu-btn">🛒 Input Transaksi</a>
            <a href="riwayat_transaksi.php" class="menu-btn">📋 Riwayat / History Transaksi</a>
        </div>
    </section>
</main>

</body>
</html>
