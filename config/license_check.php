<?php
// --- FILE: config/license_check.php ---
// Logika Pengecekan Hari dan Penguncian
include 'license.php'; 

$today = date('Y-m-d');
$install_date = new DateTime($license_date);
$current_date = new DateTime($today);
$interval = $install_date->diff($current_date);
$days_passed = $interval->days;

// Default Status: Tidak Terkunci
$is_locked_landing = false;
$is_locked_admin = false;
$lock_title = "";
$lock_desc = "";
$bill_amount = "";
$wa_message = "";

// --- SKEMA 1: TRIAL 10 HARI (Bayar 660rb) ---
if ($license_mode == 'TRIAL' && $days_passed >= 10) {
    // 1. Kunci Landing Page (Arahkan ke Admin)
    $is_locked_landing = true; 
    
    // 2. Kunci Dashboard Admin (Suruh Bayar)
    $is_locked_admin = true;
    
    // Pesan Tagihan
    $lock_title  = "AKTIVASI SISTEM DIPERLUKAN";
    $lock_desc   = "Masa uji coba 10 hari telah berakhir. Mohon lakukan pembayaran Aktivasi Sistem.";
    $bill_amount = "Rp 660.000";
    $wa_message  = "Halo, saya ingin melakukan pembayaran Aktivasi Sistem sebesar Rp 660.000 untuk Aplikasi Katalog Digital.";
}

// --- SKEMA 2: TAHUNAN (Bayar 200rb) ---
// Jika sudah FULL (lunas awal), cek apakah sudah 365 hari
if ($license_mode == 'FULL' && $days_passed >= 365) {
    // 1. Kunci Landing Page (Opsional, di sini kita kunci juga biar admin sadar)
    $is_locked_landing = true; 

    // 2. Kunci Dashboard Admin (Suruh Perpanjang)
    $is_locked_admin = true;
    
    // Pesan Tagihan
    $lock_title  = "PERPANJANGAN TAHUNAN";
    $lock_desc   = "Masa lisensi tahunan telah habis. Lakukan perpanjangan Rp 200.000/tahun.";
    $bill_amount = "Rp 200.000";
    $wa_message  = "Halo, saya ingin melakukan pembayaran Perpanjangan Tahunan sebesar Rp 200.000.";
}

// Nomor WhatsApp Tujuan
$wa_num1 = "6281936513573";
$wa_num2 = "6281236685065";
?>