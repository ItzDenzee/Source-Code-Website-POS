<?php
include 'session_guard.php';
include 'koneksi.php';

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    http_response_code(500);
    exit('Koneksi database tidak tersedia.');
}

$items_per_page = 10;
$page = max(1, (int) ($_POST['page'] ?? $_GET['page'] ?? 1));

// Proses Tambah Barang
if (isset($_POST['tambah'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_barang']);
    $harga = mysqli_real_escape_string($koneksi, $_POST['harga']);
    $stok = mysqli_real_escape_string($koneksi, $_POST['stok']);

    if (!mysqli_query($koneksi, "INSERT INTO products (product_name, price, stock) VALUES ('$nama', '$harga', '$stok')")) {
        http_response_code(500);
        exit('Gagal menambahkan barang: ' . mysqli_error($koneksi));
    }
    header("Location: barang.php?page=$page");
    exit();
}

// Proses Edit Barang
if (isset($_POST['update'])) {
    $id = (int) $_POST['id_product'];
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_barang']);
    $harga = mysqli_real_escape_string($koneksi, $_POST['harga']);
    $stok = mysqli_real_escape_string($koneksi, $_POST['stok']);

    if (!mysqli_query($koneksi, "UPDATE products SET product_name = '$nama', price = '$harga', stock = '$stok' WHERE id_product = $id")) {
        http_response_code(500);
        exit('Gagal memperbarui barang: ' . mysqli_error($koneksi));
    }

    header("Location: barang.php?page=$page");
    exit();
}

// Proses Hapus Barang
if (isset($_POST['hapus'])) {
    $id = (int) $_POST['id_product'];
    if (!mysqli_query($koneksi, "DELETE FROM products WHERE id_product = $id")) {
        http_response_code(500);
        exit('Gagal menghapus barang: ' . mysqli_error($koneksi));
    }
    header("Location: barang.php?page=$page");
    exit();
}

// Ambil data barang yang akan diedit
$edit_barang = null;
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $edit_result = mysqli_query($koneksi, "SELECT * FROM products WHERE id_product = $id");
    if (!$edit_result) {
        http_response_code(500);
        exit('Gagal mengambil data barang: ' . mysqli_error($koneksi));
    }
    $edit_barang = mysqli_fetch_assoc($edit_result);
}
$tambah_barang = isset($_GET['tambah']) && !$edit_barang;

// Hitung halaman dan ambil maksimal 10 barang pada halaman aktif
$count_result = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM products");
if (!$count_result) {
    http_response_code(500);
    exit('Gagal menghitung jumlah barang: ' . mysqli_error($koneksi));
}
$total_barang = (int) mysqli_fetch_assoc($count_result)['total'];
$total_halaman = max(1, (int) ceil($total_barang / $items_per_page));
$page = min($page, $total_halaman);
$offset = ($page - 1) * $items_per_page;

$result = mysqli_query($koneksi, "SELECT * FROM products ORDER BY id_product ASC LIMIT $items_per_page OFFSET $offset");
if (!$result) {
    http_response_code(500);
    exit('Gagal mengambil daftar barang: ' . mysqli_error($koneksi));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Master Data Barang - POS Kantin</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f8f9fa; }
        .container { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #007bff; color: white; }
        .btn-del { color: white; background: #dc3545; padding: 5px 10px; text-decoration: none; border-radius: 3px; }
        .btn-del:hover { background: #c82333; }
        .btn-edit, .btn-dashboard { color: white; background: #007bff; padding: 8px 15px; text-decoration: none; border-radius: 3px; display: inline-block; }
        .btn-edit { padding: 5px 10px; }
        .btn-edit:hover, .btn-dashboard:hover { background: #0056b3; }
        .btn-add { color: white; background: #28a745; padding: 8px 15px; text-decoration: none; border-radius: 3px; display: inline-block; }
        .btn-add:hover { background: #218838; }
        input { padding: 8px; margin-right: 10px; }
        button { padding: 8px 15px; background: #28a745; color: white; border: none; border-radius: 3px; cursor: pointer; }
        .modal-overlay { position: fixed; inset: 0; z-index: 10; display: flex; align-items: center; justify-content: center; padding: 20px; background: rgba(0,0,0,0.5); }
        .modal { width: 100%; max-width: 450px; padding: 25px; background: white; border-radius: 8px; box-shadow: 0 5px 20px rgba(0,0,0,0.25); }
        .modal-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
        .modal-header h3 { margin: 0; }
        .modal-close { color: #666; font-size: 24px; line-height: 1; text-decoration: none; }
        .modal-field { display: block; margin-bottom: 15px; }
        .modal-field input { box-sizing: border-box; width: 100%; margin: 6px 0 0; }
        .modal-actions { display: flex; gap: 10px; align-items: center; margin-top: 20px; }
        .modal-cancel { color: #555; text-decoration: none; }
        .modal button { background: #28a745; }
        .modal-overlay[hidden] { display: none; }
        .delete-modal p { line-height: 1.5; }
        .delete-modal .modal-actions { justify-content: flex-end; }
        .delete-modal .modal-close { padding: 0 6px; background: transparent; color: #666; }
        .delete-modal .modal-cancel { padding: 8px 15px; background: #e9ecef; color: #333; }
        .delete-modal .modal-cancel:hover { background: #d6d8db; }
        .delete-modal .btn-confirm-delete { background: #dc3545; }
        .delete-modal .btn-confirm-delete:hover { background: #c82333; }
        .pagination { display: flex; flex-wrap: wrap; gap: 6px; justify-content: center; margin-top: 20px; }
        .pagination a, .pagination span { padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; color: #007bff; text-decoration: none; }
        .pagination a:hover { background: #e9ecef; }
        .pagination .current { background: #007bff; border-color: #007bff; color: white; }
        .pagination .disabled { color: #999; }
    </style>
</head>
<body>

<div class="container">
    <h2>Manajemen Master Data Barang</h2>
    <a href="dashboard_owner.php" class="btn-dashboard">&laquo; Kembali ke Dashboard Owner</a>
    <hr>
    <p><a href="barang.php?tambah=1&amp;page=<?= $page; ?>" class="btn-add">+ Tambah Barang Baru</a></p>

    <!-- Tabel Daftar Barang -->
    <h3>Daftar Stok Barang</h3>
    <table>
        <tr>
            <th>No</th>
            <th>Nama Barang</th>
            <th>Harga</th>
            <th>Stok</th>
            <th>Aksi</th>
        </tr>
        <?php $no = $offset + 1; while ($row = mysqli_fetch_assoc($result)) : ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= htmlspecialchars($row['product_name']); ?></td>
            <td>Rp <?= number_format($row['price'], 0, ',', '.'); ?></td>
            <td><?= $row['stock']; ?></td>
            <td>
                <a href="barang.php?edit=<?= (int) $row['id_product']; ?>&amp;page=<?= $page; ?>" class="btn-edit">Edit</a>
                <button type="button" class="btn-del" data-id="<?= (int) $row['id_product']; ?>" data-name="<?= htmlspecialchars($row['product_name'], ENT_QUOTES, 'UTF-8'); ?>">Hapus</button>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    <nav class="pagination" aria-label="Navigasi halaman barang">
        <?php if ($page > 1) : ?>
            <a href="barang.php?page=<?= $page - 1; ?>">&laquo; Sebelumnya</a>
        <?php else : ?>
            <span class="disabled">&laquo; Sebelumnya</span>
        <?php endif; ?>

        <?php for ($nomor_halaman = 1; $nomor_halaman <= $total_halaman; $nomor_halaman++) : ?>
            <?php if ($nomor_halaman === $page) : ?>
                <span class="current" aria-current="page"><?= $nomor_halaman; ?></span>
            <?php else : ?>
                <a href="barang.php?page=<?= $nomor_halaman; ?>"><?= $nomor_halaman; ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $total_halaman) : ?>
            <a href="barang.php?page=<?= $page + 1; ?>">Berikutnya &raquo;</a>
        <?php else : ?>
            <span class="disabled">Berikutnya &raquo;</span>
        <?php endif; ?>
    </nav>
</div>

<div class="modal-overlay" id="delete-modal" hidden>
    <section class="modal delete-modal" role="dialog" aria-modal="true" aria-labelledby="delete-title" aria-describedby="delete-message">
        <div class="modal-header">
            <h3 id="delete-title">Konfirmasi Hapus</h3>
            <button type="button" class="modal-close" id="close-delete-modal" aria-label="Tutup">&times;</button>
        </div>
        <p id="delete-message">Yakin ingin menghapus barang <strong id="delete-product-name"></strong>? Tindakan ini tidak dapat dibatalkan.</p>
        <form method="POST" action="">
            <input type="hidden" name="page" value="<?= $page; ?>">
            <input type="hidden" name="id_product" id="delete-product-id">
            <div class="modal-actions">
                <button type="button" class="modal-cancel" id="cancel-delete">Batal</button>
                <button type="submit" name="hapus" class="btn-confirm-delete">Ya, Hapus</button>
            </div>
        </form>
    </section>
</div>

<?php if ($tambah_barang) : ?>
<div class="modal-overlay">
    <section class="modal" role="dialog" aria-modal="true" aria-labelledby="add-title">
        <div class="modal-header">
            <h3 id="add-title">Tambah Barang Baru</h3>
            <a href="barang.php?page=<?= $page; ?>" class="modal-close" aria-label="Tutup">&times;</a>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="page" value="<?= $page; ?>">
            <label class="modal-field">
                Nama Barang
                <input type="text" name="nama_barang" placeholder="Nama Barang" required>
            </label>
            <label class="modal-field">
                Harga (Rp)
                <input type="number" name="harga" placeholder="Harga (Rp)" required>
            </label>
            <label class="modal-field">
                Stok
                <input type="number" name="stok" placeholder="Stok" required>
            </label>
            <div class="modal-actions">
                <button type="submit" name="tambah">Simpan Barang</button>
                <a href="barang.php?page=<?= $page; ?>" class="modal-cancel">Batal</a>
            </div>
        </form>
    </section>
</div>
<?php endif; ?>

<?php if ($edit_barang) : ?>
<div class="modal-overlay">
    <section class="modal" role="dialog" aria-modal="true" aria-labelledby="edit-title">
        <div class="modal-header">
            <h3 id="edit-title">Edit Barang</h3>
            <a href="barang.php?page=<?= $page; ?>" class="modal-close" aria-label="Tutup">&times;</a>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="page" value="<?= $page; ?>">
            <input type="hidden" name="id_product" value="<?= (int) $edit_barang['id_product']; ?>">
            <label class="modal-field">
                Nama Barang
                <input type="text" name="nama_barang" value="<?= htmlspecialchars($edit_barang['product_name']); ?>" required>
            </label>
            <label class="modal-field">
                Harga (Rp)
                <input type="number" name="harga" value="<?= htmlspecialchars($edit_barang['price']); ?>" required>
            </label>
            <label class="modal-field">
                Stok
                <input type="number" name="stok" value="<?= htmlspecialchars($edit_barang['stock']); ?>" required>
            </label>
            <div class="modal-actions">
                <button type="submit" name="update">Update Barang</button>
                <a href="barang.php?page=<?= $page; ?>" class="modal-cancel">Batal</a>
            </div>
        </form>
    </section>
</div>
<?php endif; ?>

<script>
    const deleteModal = document.getElementById('delete-modal');
    const deleteProductName = document.getElementById('delete-product-name');
    const deleteProductId = document.getElementById('delete-product-id');
    let deleteTrigger = null;

    document.querySelectorAll('.btn-del').forEach((button) => {
        button.addEventListener('click', () => {
            deleteTrigger = button;
            deleteProductName.textContent = button.dataset.name;
            deleteProductId.value = button.dataset.id;
            deleteModal.hidden = false;
            document.getElementById('cancel-delete').focus();
        });
    });

    function closeDeleteModal() {
        deleteModal.hidden = true;
        if (deleteTrigger) {
            deleteTrigger.focus();
        }
    }

    document.getElementById('close-delete-modal').addEventListener('click', closeDeleteModal);
    document.getElementById('cancel-delete').addEventListener('click', closeDeleteModal);
    deleteModal.addEventListener('click', (event) => {
        if (event.target === deleteModal) {
            closeDeleteModal();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !deleteModal.hidden) {
            closeDeleteModal();
        }
    });
</script>

</body>
</html>