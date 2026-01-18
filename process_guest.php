<?php
// --- BAGIAN 1: KONFIGURASI DAN TIMEZONE ---
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// FIX: Paksa zona waktu ke Asia/Makassar (WITA) agar jam sesuai
date_default_timezone_set('Asia/Makassar'); 

// Ambil waktu sekarang dalam format database (Tahun-Bulan-Tanggal Jam:Menit:Detik)
$waktu_sekarang = date('Y-m-d H:i:s');

// --- BAGIAN 2: KONEKSI DATABASE ---
if (!file_exists('config/database.php')) {
    die("<h3>Error Fatal:</h3> File <b>config/database.php</b> tidak ditemukan.");
}

include 'config/database.php';

if (!isset($conn) || !$conn) {
    die("<h3>Koneksi Database Gagal:</h3> " . mysqli_connect_error());
}

// --- BAGIAN 3: AMBIL DATA DARI FORM ---
$wa     = isset($_POST['whatsapp']) ? mysqli_real_escape_string($conn, $_POST['whatsapp']) : '';
$name   = isset($_POST['fullname']) ? mysqli_real_escape_string($conn, $_POST['fullname']) : '';
$agency = isset($_POST['agency'])   ? mysqli_real_escape_string($conn, $_POST['agency'])   : '';
$addr   = isset($_POST['address'])  ? mysqli_real_escape_string($conn, $_POST['address'])  : '';

// Validasi sederhana
if (empty($wa) || empty($name)) {
    die("<h3>Data Tidak Lengkap!</h3> Mohon kembali dan isi formulir dengan benar. <a href='index.php'>Kembali</a>");
}

// --- BAGIAN 4: PROSES DATA (CEK & SIMPAN) ---

// Cek apakah user sudah ada
$query_check = "SELECT * FROM guests WHERE whatsapp = '$wa'";
$check = mysqli_query($conn, $query_check);

if (!$check) {
    die("<h3>Error Query Database:</h3> " . mysqli_error($conn));
}

if (mysqli_num_rows($check) > 0) {
    // A. JIKA SUDAH ADA (Login Ulang)
    $data_tamu = mysqli_fetch_assoc($check);
    $_SESSION['guest_name'] = $data_tamu['fullname'];
    
    // UPDATE: 
    // 1. visit_time diisi dengan $waktu_sekarang (WITA), BUKAN NOW()
    // 2. visit_count ditambah 1
    $query_update = "UPDATE guests SET 
                        agency='$agency', 
                        address='$addr', 
                        visit_time='$waktu_sekarang', 
                        visit_count = visit_count + 1 
                     WHERE whatsapp='$wa'";
                     
    $update = mysqli_query($conn, $query_update);
    
} else {
    // B. JIKA TAMU BARU (Register)
    // INSERT: 
    // 1. visit_time disertakan secara manual dengan $waktu_sekarang
    // 2. visit_count di-set ke 1
    $query_insert = "INSERT INTO guests (whatsapp, fullname, agency, address, visit_count, visit_time) 
                     VALUES ('$wa', '$name', '$agency', '$addr', 1, '$waktu_sekarang')";
                     
    $insert = mysqli_query($conn, $query_insert);

    if (!$insert) {
        die("<h3>Gagal Menyimpan Data:</h3> " . mysqli_error($conn));
    }

    $_SESSION['guest_name'] = $name;
}

// --- BAGIAN 5: REDIRECT SUKSES ---
header("Location: landing.php");
exit; 
?>