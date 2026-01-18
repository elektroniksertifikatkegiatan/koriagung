<?php
$host = "localhost";
$user = "aioaomjk_elinktech";     // Ganti sesuai user database cPanel
$pass = "VBY.lN.nntH~qHoT";         // Ganti sesuai password database cPanel
$db   = "aioaomjk_db_kori_agung"; // Ganti sesuai nama database

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>