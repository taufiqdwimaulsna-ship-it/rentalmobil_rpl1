<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "rentalmobil_rpl1";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Jalankan session di setiap file yang memanggil koneksi
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>