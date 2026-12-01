<?php
include 'session_guard.php';
include 'koneksi.php';

if ($_SESSION['role'] != 'kasir') {
    http_response_code(403);
    exit('Akses dilarang! Halaman ini khusus Kasir.');
}

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    http_response_code(500);
    exit('Koneksi database tidak tersedia.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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

$checkout_error = '';

if (isset($_POST['checkout'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba kembali.');
    }

    $cart = json_decode($_POST['cart_data'] ?? '', true);
    $paid = filter_var($_POST['paid_amount'] ?? null, FILTER_VALIDATE_INT);
    $payment_method = $_POST['payment_method'] ?? '';
    $cart_items = [];

    if (!is_array($cart) || !$cart) {
        $checkout_error = 'Keranjang masih kosong.';
    } elseif (!in_array($payment_method, ['cash', 'qris'], true)) {
        $checkout_error = 'Pilih metode pembayaran yang valid.';
    } elseif ($paid === false || $paid < 0) {
        $checkout_error = 'Masukkan jumlah uang bayar yang valid.';
    } else {
        foreach ($cart as $item) {
            if (!is_array($item)
                || !isset($item['id'], $item['quantity'])
                || filter_var($item['id'], FILTER_VALIDATE_INT) === false
                || filter_var($item['quantity'], FILTER_VALIDATE_INT) === false
                || (int) $item['id'] < 1
                || (int) $item['quantity'] < 1
            ) {
                $checkout_error = 'Data keranjang tidak valid.';
                break;
            }

            $product_id = (int) $item['id'];
            if (isset($cart_items[$product_id])) {
                $checkout_error = 'Produk yang sama tidak boleh muncul lebih dari sekali di keranjang.';
                break;
            }
            $cart_items[$product_id] = (int) $item['quantity'];
        }
    }

    if ($checkout_error === '') {
        try {
            mysqli_begin_transaction($koneksi);

            $product_stmt = mysqli_prepare(
                $koneksi,
                'SELECT product_name, price, stock FROM products WHERE id_product = ? FOR UPDATE'
            );
            $product_items = [];
            $subtotal = 0;

            foreach ($cart_items as $product_id => $quantity) {
                mysqli_stmt_bind_param($product_stmt, 'i', $product_id);
                mysqli_stmt_execute($product_stmt);
                mysqli_stmt_bind_result($product_stmt, $product_name, $price, $stock);

                if (!mysqli_stmt_fetch($product_stmt)) {
                    throw new RuntimeException('Salah satu barang di keranjang tidak lagi tersedia.');
                }
                mysqli_stmt_free_result($product_stmt);

                if ($quantity > (int) $stock) {
                    throw new RuntimeException('Stok barang "' . $product_name . '" tidak mencukupi.');
                }

                $line_total = (int) $price * $quantity;
                $subtotal += $line_total;
                $product_items[] = [
                    'id' => $product_id,
                    'name' => $product_name,
                    'price' => (int) $price,
                    'quantity' => $quantity,
                    'line_total' => $line_total,
                ];
            }
            mysqli_stmt_close($product_stmt);

            $discount = 0;
            $total = $subtotal - $discount;
            if ($paid < $total) {
                throw new RuntimeException('Uang bayar kurang dari total belanja.');
            }
            $change = $paid - $total;

            $sale_stmt = mysqli_prepare(
                $koneksi,
                'INSERT INTO sales (id_user, subtotal, discount_amount, total_amount, payment_method, paid_amount, change_amount)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param($sale_stmt, 'iiiisii', $cashier_id, $subtotal, $discount, $total, $payment_method, $paid, $change);
            mysqli_stmt_execute($sale_stmt);
            $sale_id = mysqli_insert_id($koneksi);
            mysqli_stmt_close($sale_stmt);

            $item_stmt = mysqli_prepare(
                $koneksi,
                'INSERT INTO sale_items (id_sale, id_product, product_name, unit_price, quantity, line_total)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stock_stmt = mysqli_prepare(
                $koneksi,
                'UPDATE products SET stock = stock - ? WHERE id_product = ? AND stock >= ?'
            );

            foreach ($product_items as $item) {
                mysqli_stmt_bind_param(
                    $item_stmt,
                    'iisiii',
                    $sale_id,
                    $item['id'],
                    $item['name'],
                    $item['price'],
                    $item['quantity'],
                    $item['line_total']
                );
                mysqli_stmt_execute($item_stmt);

                mysqli_stmt_bind_param($stock_stmt, 'iii', $item['quantity'], $item['id'], $item['quantity']);
                mysqli_stmt_execute($stock_stmt);
                if (mysqli_stmt_affected_rows($stock_stmt) !== 1) {
                    throw new RuntimeException('Stok berubah saat transaksi diproses. Silakan coba kembali.');
                }
            }

            mysqli_stmt_close($item_stmt);
            mysqli_stmt_close($stock_stmt);
            mysqli_commit($koneksi);

            header('Location: transaksi_kasir.php?struk=' . $sale_id);
            exit();
        } catch (RuntimeException $error) {
            mysqli_rollback($koneksi);
            $checkout_error = $error->getMessage();
        } catch (mysqli_sql_exception $error) {
            mysqli_rollback($koneksi);
            error_log('Transaksi kasir gagal: ' . $error->getMessage());
            http_response_code(500);
            exit('Transaksi gagal diproses karena terjadi kesalahan database.');
        }
    }
}

$products_result = mysqli_query(
    $koneksi,
    'SELECT id_product, product_name, price, stock FROM products ORDER BY product_name ASC'
);
$products = [];
while ($product = mysqli_fetch_assoc($products_result)) {
    $products[] = $product;
}

$receipt = null;
$receipt_items = [];
if (isset($_GET['struk'])) {
    $receipt_id = filter_var($_GET['struk'], FILTER_VALIDATE_INT);
    if ($receipt_id === false || $receipt_id < 1) {
        http_response_code(400);
        exit('Nomor transaksi tidak valid.');
    }

    $receipt_stmt = mysqli_prepare(
        $koneksi,
        'SELECT id_sale, created_at, subtotal, discount_amount, total_amount, payment_method, paid_amount, change_amount
         FROM sales WHERE id_sale = ? AND id_user = ?'
    );
    mysqli_stmt_bind_param($receipt_stmt, 'ii', $receipt_id, $cashier_id);
    mysqli_stmt_execute($receipt_stmt);
    mysqli_stmt_bind_result(
        $receipt_stmt,
        $receipt_sale_id,
        $receipt_date,
        $receipt_subtotal,
        $receipt_discount,
        $receipt_total,
        $receipt_payment_method,
        $receipt_paid,
        $receipt_change
    );
    if (mysqli_stmt_fetch($receipt_stmt)) {
        $receipt = [
            'id' => $receipt_sale_id,
            'date' => $receipt_date,
            'subtotal' => $receipt_subtotal,
            'discount' => $receipt_discount,
            'total' => $receipt_total,
            'payment_method' => $receipt_payment_method,
            'paid' => $receipt_paid,
            'change' => $receipt_change,
        ];
    }
    mysqli_stmt_close($receipt_stmt);

    if (!$receipt) {
        http_response_code(404);
        exit('Struk transaksi tidak ditemukan.');
    }

    $receipt_items_stmt = mysqli_prepare(
        $koneksi,
        'SELECT product_name, unit_price, quantity, line_total FROM sale_items WHERE id_sale = ? ORDER BY id_sale_item ASC'
    );
    mysqli_stmt_bind_param($receipt_items_stmt, 'i', $receipt_id);
    mysqli_stmt_execute($receipt_items_stmt);
    mysqli_stmt_bind_result($receipt_items_stmt, $item_name, $item_price, $item_quantity, $item_total);
    while (mysqli_stmt_fetch($receipt_items_stmt)) {
        $receipt_items[] = [
            'name' => $item_name,
            'price' => $item_price,
            'quantity' => $item_quantity,
            'total' => $item_total,
        ];
    }
    mysqli_stmt_close($receipt_items_stmt);
}

function rupiah($amount)
{
    return 'Rp ' . number_format((int) $amount, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Kasir - POS Kantin</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; margin: 0; background-color: #f8f9fa; color: #333; }
        .navbar { background-color: #343a40; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar a { color: #ff4d4d; text-decoration: none; font-weight: bold; }
        .container { padding: 30px; max-width: 1000px; margin: auto; }
        .card { background: white; padding: 25px; margin-top: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border: 1px solid #ddd; }
        .dashboard-link { display: inline-block; margin: 20px 0 0; padding: 11px 15px; border-radius: 5px; background: #007bff; color: white; font-weight: bold; text-decoration: none; }
        .dashboard-link:hover { background: #0056b3; }
        .card h2, .card h3 { margin-top: 0; }
        .product-controls { display: grid; grid-template-columns: minmax(0, 1fr) 120px auto; gap: 12px; align-items: end; }
        label { display: block; font-weight: bold; }
        input, select { width: 100%; padding: 10px; margin-top: 7px; border: 1px solid #ced4da; border-radius: 4px; font: inherit; }
        button, .menu-btn { border: 0; border-radius: 5px; padding: 11px 15px; font: inherit; font-weight: bold; cursor: pointer; }
        .btn-primary { background: #007bff; color: white; }
        .btn-primary:hover { background: #0056b3; }
        .btn-success { background: #28a745; color: white; }
        .btn-success:hover { background: #218838; }
        .btn-danger { background: #dc3545; color: white; padding: 6px 10px; }
        .btn-danger:hover { background: #c82333; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; text-align: left; border: 1px solid #ddd; }
        th { background: #007bff; color: white; }
        .empty-cart { padding: 20px; color: #666; text-align: center; background: #f8f9fa; border-radius: 5px; }
        .checkout-summary { max-width: 420px; margin: 20px 0 0 auto; }
        .summary-row { display: flex; justify-content: space-between; padding: 8px 0; }
        .summary-total { border-top: 1px solid #ddd; font-size: 1.15rem; font-weight: bold; }
        .payment-field { margin-top: 12px; }
        .payment-hint { color: #666; font-size: 0.9rem; }
        .change-amount { color: #218838; font-weight: bold; }
        .error-message { padding: 12px 15px; border: 1px solid #f5c2c7; border-radius: 5px; background: #f8d7da; color: #842029; }
        .receipt-overlay { position: fixed; inset: 0; z-index: 20; display: flex; align-items: center; justify-content: center; padding: 20px; background: rgba(0,0,0,0.55); }
        .receipt-card { position: relative; width: 100%; max-width: 600px; max-height: calc(100vh - 40px); overflow-y: auto; background: white; padding: 25px; border: 1px solid #ddd; border-radius: 8px; box-shadow: 0 5px 25px rgba(0,0,0,0.25); }
        .receipt-header { text-align: center; border-bottom: 1px dashed #999; padding: 0 30px 15px; }
        .receipt-header h2 { margin: 0 0 8px; }
        .receipt-meta { color: #555; font-size: 0.9rem; }
        .receipt-card th { background: #f1f3f5; color: #333; }
        .receipt-close { position: absolute; top: 10px; right: 12px; color: #666; font-size: 26px; line-height: 1; text-decoration: none; }
        .receipt-close:hover { color: #222; }
        .receipt-actions { display: flex; gap: 10px; justify-content: center; margin-top: 20px; }
        .receipt-actions a { display: inline-block; background: #007bff; color: white; border-radius: 5px; padding: 11px 15px; font-weight: bold; text-decoration: none; }
        .receipt-actions a:hover { background: #0056b3; }
        .receipt-actions button { background: #28a745; color: white; }
        @media (max-width: 640px) {
            .navbar { padding: 15px; }
            .container { padding: 15px; }
            .card { padding: 18px; }
            .product-controls { grid-template-columns: 1fr 100px; }
            .product-controls button { grid-column: 1 / -1; }
            table { font-size: 0.9rem; }
            th, td { padding: 7px; }
        }
        @media print {
            body { background: white; }
            .navbar, .pos-content, .receipt-actions, .receipt-close { display: none !important; }
            .container, .receipt-overlay { position: static; display: block; max-width: none; padding: 0; background: white; }
            .receipt-card { max-height: none; overflow: visible; border: 0; box-shadow: none; margin: 0 auto; max-width: 80mm; padding: 0; }
        }
    </style>
</head>
<body>

<?php if (!$receipt) : ?>
    <div class="navbar">
        <span><b>Input Transaksi</b> | Kasir Aktif: <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></span>
        <a href="logout.php">Logout</a>
    </div>
<?php endif; ?>

<div class="container">
    <?php if (!$receipt) : ?>
    <a href="dashboard_kasir.php" class="dashboard-link">&laquo; Kembali ke Dashboard Kasir</a>
    <div class="pos-content">
        <?php if ($checkout_error !== '') : ?>
            <p class="error-message" role="alert"><?= htmlspecialchars($checkout_error, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <section class="card">
            <h3>Input Keranjang Belanja</h3>
            <?php if (!$products) : ?>
                <p class="empty-cart">Belum ada barang yang tersedia untuk dijual.</p>
            <?php else : ?>
                <div class="product-controls">
                    <label for="product-select">
                        Pilih Barang
                        <select id="product-select">
                            <?php foreach ($products as $product) : ?>
                                <option
                                    value="<?= (int) $product['id_product']; ?>"
                                    data-name="<?= htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-price="<?= (int) $product['price']; ?>"
                                    data-stock="<?= (int) $product['stock']; ?>"
                                    <?= (int) $product['stock'] < 1 ? 'disabled' : ''; ?>
                                >
                                    <?= htmlspecialchars($product['product_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    — <?= rupiah($product['price']); ?> (Stok: <?= (int) $product['stock']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label for="product-quantity">
                        Jumlah
                        <input type="number" id="product-quantity" min="1" value="1">
                    </label>
                    <button type="button" class="btn-primary" id="add-to-cart">Tambah ke Keranjang</button>
                </div>
                <p id="cart-message" class="payment-hint" aria-live="polite"></p>
            <?php endif; ?>

            <form method="POST" id="checkout-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="cart_data" id="cart-data">
                <h3>Keranjang</h3>
                <div id="cart-empty" class="empty-cart">Keranjang masih kosong.</div>
                <table id="cart-table" hidden>
                    <thead>
                        <tr>
                            <th>Nama Barang</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="cart-items"></tbody>
                </table>

                <div class="checkout-summary">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong id="subtotal">Rp 0</strong>
                    </div>
                    <div class="summary-row">
                        <span>Diskon</span>
                        <strong id="discount">Rp 0 (0%)</strong>
                    </div>
                    <div class="summary-row summary-total">
                        <span>Total</span>
                        <strong id="total">Rp 0</strong>
                    </div>
                    <label class="payment-field" for="payment-method">
                        Metode Pembayaran
                        <select id="payment-method" name="payment_method" required>
                            <option value="cash">Cash</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </label>
                    <p class="payment-hint">Pilihan metode hanya sebagai informasi. Nominal pembayaran tetap dimasukkan manual.</p>
                    <label class="payment-field" for="paid-amount">
                        Uang Bayar
                        <input type="number" id="paid-amount" name="paid_amount" min="0" step="1" placeholder="Masukkan uang bayar" required>
                    </label>
                    <div class="summary-row">
                        <span>Uang Kembalian</span>
                        <strong class="change-amount" id="change-amount">Rp 0</strong>
                    </div>
                    <p class="payment-hint" id="payment-hint">Diskon belum diterapkan.</p>
                    <button type="submit" class="btn-success" id="checkout-button" name="checkout" disabled>Proses Transaksi & Cetak Struk</button>
                </div>
            </form>
        </section>
    </div>
    <?php endif; ?>

    <?php if ($receipt) : ?>
        <div class="receipt-overlay" id="receipt-overlay">
        <section class="receipt-card" id="receipt" role="dialog" aria-modal="true" aria-labelledby="receipt-title">
            <a href="riwayat_transaksi.php" class="receipt-close" aria-label="Tutup struk">&times;</a>
            <div class="receipt-header">
                <h2 id="receipt-title">POS Kantin</h2>
                <div>Struk / Nota Transaksi</div>
                <div class="receipt-meta">
                    No. Transaksi: #<?= (int) $receipt['id']; ?><br>
                    Kasir: <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?><br>
                    Metode Pembayaran: <?= strtoupper(htmlspecialchars($receipt['payment_method'], ENT_QUOTES, 'UTF-8')); ?><br>
                    <?= htmlspecialchars($receipt['date'], ENT_QUOTES, 'UTF-8'); ?>
                </div>
            </div>
            <table>
                <thead>
                    <tr><th>Barang</th><th>Jumlah</th><th>Subtotal</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($receipt_items as $item) : ?>
                        <tr>
                            <td><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?><br><?= rupiah($item['price']); ?> / item</td>
                            <td><?= (int) $item['quantity']; ?></td>
                            <td><?= rupiah($item['total']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="checkout-summary">
                <div class="summary-row"><span>Subtotal</span><strong><?= rupiah($receipt['subtotal']); ?></strong></div>
                <div class="summary-row"><span>Diskon</span><strong><?= rupiah($receipt['discount']); ?></strong></div>
                <div class="summary-row summary-total"><span>Total</span><strong><?= rupiah($receipt['total']); ?></strong></div>
                <div class="summary-row"><span>Bayar</span><strong><?= rupiah($receipt['paid']); ?></strong></div>
                <div class="summary-row"><span>Kembalian</span><strong><?= rupiah($receipt['change']); ?></strong></div>
            </div>
            <p class="receipt-header">Terima kasih atas kunjungan Anda.</p>
            <div class="receipt-actions">
                <button type="button" onclick="window.print()">Cetak Struk</button>
                <a href="transaksi_kasir.php">Transaksi Baru</a>
            </div>
        </section>
        </div>
    <?php endif; ?>
</div>

<?php if (!$receipt) : ?>
<script>
    const products = new Map(
        Array.from(document.querySelectorAll('#product-select option')).map((option) => [
            option.value,
            {
                id: Number(option.value),
                name: option.dataset.name,
                price: Number(option.dataset.price),
                stock: Number(option.dataset.stock)
            }
        ])
    );
    const cart = new Map();
    const cartItems = document.getElementById('cart-items');
    const cartTable = document.getElementById('cart-table');
    const cartEmpty = document.getElementById('cart-empty');
    const paidAmount = document.getElementById('paid-amount');
    const checkoutButton = document.getElementById('checkout-button');
    const cartMessage = document.getElementById('cart-message');
    const rupiahFormatter = new Intl.NumberFormat('id-ID');

    function formatRupiah(amount) {
        return 'Rp ' + rupiahFormatter.format(amount);
    }

    function renderCart() {
        cartItems.replaceChildren();
        let subtotal = 0;

        cart.forEach((item, id) => {
            const lineTotal = item.price * item.quantity;
            subtotal += lineTotal;

            const row = document.createElement('tr');
            [item.name, formatRupiah(item.price), String(item.quantity), formatRupiah(lineTotal)].forEach((value) => {
                const cell = document.createElement('td');
                cell.textContent = value;
                row.appendChild(cell);
            });

            const actionCell = document.createElement('td');
            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'btn-danger';
            removeButton.textContent = 'Hapus';
            removeButton.addEventListener('click', () => {
                cart.delete(id);
                cartMessage.textContent = '';
                renderCart();
            });
            actionCell.appendChild(removeButton);
            row.appendChild(actionCell);
            cartItems.appendChild(row);
        });

        const total = subtotal;
        const paid = Number(paidAmount.value) || 0;
        document.getElementById('subtotal').textContent = formatRupiah(subtotal);
        document.getElementById('discount').textContent = formatRupiah(0) + ' (0%)';
        document.getElementById('total').textContent = formatRupiah(total);
        document.getElementById('change-amount').textContent = formatRupiah(Math.max(0, paid - total));
        document.getElementById('payment-hint').textContent = paid < total
            ? 'Uang bayar belum mencukupi.'
            : 'Diskon belum diterapkan.';

        cartEmpty.hidden = cart.size > 0;
        cartTable.hidden = cart.size === 0;
        checkoutButton.disabled = cart.size === 0 || paid < total;
    }

    const addToCartButton = document.getElementById('add-to-cart');
    if (addToCartButton) {
        addToCartButton.addEventListener('click', () => {
            const select = document.getElementById('product-select');
            const selected = products.get(select.value);
            const quantity = Number.parseInt(document.getElementById('product-quantity').value, 10);

            if (!selected || !Number.isInteger(quantity) || quantity < 1) {
                cartMessage.textContent = 'Pilih barang dan masukkan jumlah yang valid.';
                return;
            }

            const existing = cart.get(selected.id);
            const nextQuantity = (existing ? existing.quantity : 0) + quantity;
            if (nextQuantity > selected.stock) {
                cartMessage.textContent = 'Jumlah melebihi stok barang yang tersedia.';
                return;
            }

            cart.set(selected.id, { ...selected, quantity: nextQuantity });
            cartMessage.textContent = '';
            renderCart();
        });
    }

    paidAmount.addEventListener('input', renderCart);
    document.getElementById('checkout-form').addEventListener('submit', (event) => {
        if (cart.size === 0) {
            event.preventDefault();
            return;
        }
        document.getElementById('cart-data').value = JSON.stringify(
            Array.from(cart.values()).map(({ id, quantity }) => ({ id, quantity }))
        );
    });

    renderCart();
</script>
<?php endif; ?>

</body>
</html>
