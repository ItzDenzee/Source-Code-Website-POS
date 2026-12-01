<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php?pesan=akses_ditolak");
    exit();
}
?>