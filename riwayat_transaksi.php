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

$per_page = 10;
$count_stmt = mysqli_prepare($koneksi, 'SELECT COUNT(*) FROM sales WHERE id_user = ?');
mysqli_stmt_bind_param($count_stmt, 'i', $cashier_id);
mysqli_stmt_execute($count_stmt);
mysqli_stmt_bind_result($count_stmt, $total_transactions);
mysqli_stmt_fetch($count_stmt);
mysqli_stmt_close($count_stmt);

$total_pages = max(1, (int) ceil($total_transactions / $per_page));
$page = max(1, min($total_pages, (int) ($_GET['page'] ?? 1)));
$offset = ($page - 1) * $per_page;

$history_stmt = mysqli_prepare(
    $koneksi,
    'SELECT id_sale, created_at, payment_method, total_amount, paid_amount, change_amount
     FROM sales
     WHERE id_user = ?
     ORDER BY created_at DESC, id_sale DESC
     LIMIT ? OFFSET ?'
);
mysqli_stmt_bind_param($history_stmt, 'iii', $cashier_id, $per_page, $offset);
mysqli_stmt_execute($history_stmt);
mysqli_stmt_bind_result(
    $history_stmt,
    $sale_id,
    $sale_date,
    $payment_method,
    $total_amount,
    $paid_amount,
    $change_amount
);
$transactions = [];
while (mysqli_stmt_fetch($history_stmt)) {
    $transactions[] = [
        'id' => $sale_id,
        'date' => $sale_date,
        'payment_method' => $payment_method,
        'total' => $total_amount,
        'paid' => $paid_amount,
        'change' => $change_amount,
    ];
}
mysqli_stmt_close($history_stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Riwayat Transaksi - POS Kantin</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; background-color: #f8f9fa; color: #333; }
        .navbar { background-color: #343a40; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar a { color: #ff4d4d; text-decoration: none; font-weight: bold; }
        .container { padding: 30px; max-width: 1000px; margin: auto; }
        .card { background: white; padding: 25px; margin-top: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border: 1px solid #ddd; }
        .back-link, .receipt-link { display: inline-block; color: white; background: #007bff; padding: 9px 13px; border-radius: 5px; text-decoration: none; font-weight: bold; }
        .back-link:hover, .receipt-link:hover { background: #0056b3; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; text-align: left; border: 1px solid #ddd; }
        th { background: #007bff; color: white; }
        .empty-state { padding: 20px; text-align: center; background: #e9ecef; border-radius: 5px; color: #555; }
        .pagination { display: flex; flex-wrap: wrap; gap: 6px; justify-content: center; margin-top: 20px; }
        .pagination a, .pagination span { padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; color: #007bff; text-decoration: none; }
        .pagination a:hover { background: #e9ecef; }
        .pagination .current { background: #007bff; border-color: #007bff; color: white; }
        .pagination .disabled { color: #999; }
        @media (max-width: 700px) {
            .navbar { padding: 15px; }
            .container { padding: 15px; }
            .card { padding: 18px; overflow-x: auto; }
            table { min-width: 700px; }
        }
    </style>
</head>
<body>

<div class="navbar">
    <span><b>Riwayat Transaksi</b> | Kasir: <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></span>
    <a href="logout.php">Logout</a>
</div>

<main class="container">
    <section class="card">
        <a href="dashboard_kasir.php" class="back-link">&laquo; Kembali ke Dashboard Kasir</a>
        <h2>History Transaksi</h2>
        <p>Menampilkan transaksi milik akun kasir ini. Maksimal 10 transaksi per halaman.</p>

        <?php if (!$transactions) : ?>
            <div class="empty-state">Belum ada transaksi yang tercatat.</div>
        <?php else : ?>
            <table>
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal</th>
                        <th>Metode</th>
                        <th>Total</th>
                        <th>Bayar</th>
                        <th>Kembalian</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $transaction) : ?>
                        <tr>
                            <td>#<?= (int) $transaction['id']; ?></td>
                            <td><?= htmlspecialchars($transaction['date'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?= strtoupper(htmlspecialchars($transaction['payment_method'], ENT_QUOTES, 'UTF-8')); ?></td>
                            <td>Rp <?= number_format((int) $transaction['total'], 0, ',', '.'); ?></td>
                            <td>Rp <?= number_format((int) $transaction['paid'], 0, ',', '.'); ?></td>
                            <td>Rp <?= number_format((int) $transaction['change'], 0, ',', '.'); ?></td>
                            <td><a href="transaksi_kasir.php?struk=<?= (int) $transaction['id']; ?>" class="receipt-link">Lihat Nota</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <nav class="pagination" aria-label="Navigasi riwayat transaksi">
                <?php if ($page > 1) : ?>
                    <a href="riwayat_transaksi.php?page=<?= $page - 1; ?>">&laquo; Sebelumnya</a>
                <?php else : ?>
                    <span class="disabled">&laquo; Sebelumnya</span>
                <?php endif; ?>

                <?php for ($page_number = 1; $page_number <= $total_pages; $page_number++) : ?>
                    <?php if ($page_number === $page) : ?>
                        <span class="current" aria-current="page"><?= $page_number; ?></span>
                    <?php else : ?>
                        <a href="riwayat_transaksi.php?page=<?= $page_number; ?>"><?= $page_number; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages) : ?>
                    <a href="riwayat_transaksi.php?page=<?= $page + 1; ?>">Berikutnya &raquo;</a>
                <?php else : ?>
                    <span class="disabled">Berikutnya &raquo;</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
</main>

</body>
</html>
