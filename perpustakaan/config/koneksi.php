<?php
$host = 'localhost';
$user = 'root';        // sesuaikan
$pass = '';            // sesuaikan
$db   = 'db_perpustakaan';

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die('Koneksi database gagal: ' . mysqli_connect_error());
}
?>
