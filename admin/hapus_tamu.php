<?php
session_start();
include '../config/database.php';

// 1. Cek Login
if(!isset($_SESSION['admin'])){
    header("Location: index.php");
    exit;
}

// 2. Proses Hapus
if(isset($_GET['id'])){
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Hapus data berdasarkan ID
    $query = "DELETE FROM guests WHERE id = '$id'";
    $run = mysqli_query($conn, $query);

    if($run){
        // Jika berhasil, kembali ke dashboard
        header("Location: dashboard.php");
    } else {
        echo "<script>alert('Gagal menghapus data: " . mysqli_error($conn) . "'); window.location='dashboard.php';</script>";
    }
} else {
    header("Location: dashboard.php");
}
?>