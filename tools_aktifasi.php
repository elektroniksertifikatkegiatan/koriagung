<?php
// --- FILE: tools_aktifasi.php (RAHASIA PROGRAMMER) ---

if (isset($_POST['aktifkan'])) {
    $file_path = 'config/license.php';
    $today = date('Y-m-d');
    
    // Reset Tanggal ke Hari Ini dan Set Mode FULL
    $content = "<?php\n";
    $content .= "\$license_date = '$today'; // Diperbarui pada $today\n";
    $content .= "\$license_mode = 'FULL';\n";
    $content .= "?>";
    
    if (file_put_contents($file_path, $content)) {
        $msg = "SUKSES! Aplikasi telah diaktifkan FULL VERSION mulai $today.";
        $status = "success";
    } else {
        $msg = "GAGAL! Cek izin folder config.";
        $status = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tools Aktivasi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark d-flex align-items-center justify-content-center" style="height: 100vh;">
    <div class="card shadow" style="width: 400px;">
        <div class="card-header bg-primary text-white fw-bold">PROGRAMMER TOOLS</div>
        <div class="card-body text-center">
            <?php if(isset($msg)): ?>
                <div class="alert alert-<?= $status ?>"><?= $msg ?></div>
                <a href="landing.php" class="btn btn-sm btn-outline-primary mb-3">Cek Landing Page</a>
            <?php endif; ?>
            <h5 class="card-title">Aktifkan / Perpanjang Aplikasi</h5>
            <p class="card-text small text-muted">Klik setelah pembayaran diterima. Sistem akan aktif 1 tahun.</p>
            <form method="POST">
                <button type="submit" name="aktifkan" class="btn btn-primary w-100 fw-bold">AKTIFKAN SEKARANG</button>
            </form>
        </div>
    </div>
</body>
</html>