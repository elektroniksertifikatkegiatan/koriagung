<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../config/database.php';

echo "<h3>Mulai Proses Perbaikan Sistem...</h3><hr>";

// 1. BUAT FOLDER UPLOADS
$targetDir = "../uploads";
if (!file_exists($targetDir)) {
    if (mkdir($targetDir, 0755, true)) {
        echo "<p style='color:green'>[BERHASIL] Folder 'uploads' berhasil dibuat.</p>";
    } else {
        echo "<p style='color:red'>[GAGAL] Tidak bisa membuat folder 'uploads'. Buat manual di File Manager cPanel.</p>";
    }
} else {
    echo "<p style='color:blue'>[INFO] Folder 'uploads' sudah ada.</p>";
}

// 2. TAMBAH KOLOM KE DATABASE
function tambahKolom($conn, $table, $column, $definition) {
    $check = mysqli_query($conn, "SHOW COLUMNS FROM $table LIKE '$column'");
    if ($check && mysqli_num_rows($check) == 0) {
        $sql = "ALTER TABLE $table ADD COLUMN $column $definition";
        if (mysqli_query($conn, $sql)) {
            echo "<p style='color:green'>[BERHASIL] Kolom '$column' ditambahkan ke tabel $table.</p>";
        } else {
            echo "<p style='color:red'>[GAGAL] Error SQL: " . mysqli_error($conn) . "</p>";
        }
    } else {
        echo "<p style='color:blue'>[INFO] Kolom '$column' sudah ada di tabel $table.</p>";
    }
}

tambahKolom($conn, 'products', 'description', 'TEXT AFTER name');
tambahKolom($conn, 'products', 'price', 'DECIMAL(15,2) DEFAULT 0 AFTER description');
tambahKolom($conn, 'products', 'image', 'VARCHAR(255) DEFAULT NULL AFTER price');

echo "<hr><h3>Selesai!</h3>";
echo "<a href='produk.php'>Klik di sini untuk kembali ke Kelola Produk</a>";
?>