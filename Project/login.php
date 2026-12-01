<?php
session_start();
include 'koneksi.php';

if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'owner') {
        header("Location: dashboard_owner.php");
        exit();
    } else if ($_SESSION['role'] == 'kasir') {
        header("Location: dashboard_kasir.php");
        exit();
    }
}

$error = "";
if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($GLOBALS['koneksi'], $_POST['username']);
    $password = mysqli_real_escape_string($GLOBALS['koneksi'], $_POST['password']);

    $query = mysqli_query($GLOBALS['koneksi'], "SELECT * FROM users WHERE username='$username' AND password='$password'");
    if (mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
        $_SESSION['username'] = $data['username'];
        $_SESSION['role']     = $data['role'];

        if ($data['role'] == 'owner') {
            header("Location: dashboard_owner.php");
            exit();
        } else if ($data['role'] == 'kasir') {
            header("Location: dashboard_kasir.php");
            exit();
        }
    } else {
        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - Sistem POS Kantin</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f6f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); width: 300px; }
        .login-box h2 { margin-top: 0; text-align: center; color: #333; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; color: #666; }
        .form-group input { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        .btn { width: 100%; padding: 10px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .btn:hover { background-color: #0056b3; }
        .error { color: red; font-size: 14px; text-align: center; margin-bottom: 15px; }
    </style>
</head>
<body>

<div class="login-box">
    <h2>Login POS Kantin</h2>
    
    <?php if (isset($_GET['pesan']) && $_GET['pesan'] == 'akses_ditolak'): ?>
        <p class="error">Akses ditolak! Silakan login terlebih dahulu.</p>
    <?php endif; ?>

    <?php if ($error != ""): ?>
        <p class="error"><?= $error; ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" required placeholder="Masukkan username">
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required placeholder="Masukkan password">
        </div>
        <button type="submit" name="login" class="btn">Login</button>
    </form>
</div>

</body>
</html>