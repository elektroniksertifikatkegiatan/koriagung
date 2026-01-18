<?php
session_start();
include '../config/database.php';

// 1. Cek Login
if(!isset($_SESSION['admin'])){
    header("Location: index.php");
    exit;
}

$currentUser = $_SESSION['admin'];
$pesan = "";
$tipe_pesan = "";

// 2. Ambil Data Admin Saat Ini dari Database
$query = mysqli_query($conn, "SELECT * FROM admin WHERE username = '$currentUser'");
$data = mysqli_fetch_assoc($query);

// Jika data tidak ditemukan (kasus langka), kembalikan ke login
if(!$data){
    header("Location: logout.php");
    exit;
}

// 3. PROSES FORM JIKA DISUBMIT
if(isset($_POST['update_profil'])){
    $username_baru = mysqli_real_escape_string($conn, $_POST['username']);
    $pass_lama     = mysqli_real_escape_string($conn, $_POST['pass_lama']);
    $pass_baru     = mysqli_real_escape_string($conn, $_POST['pass_baru']);
    $konfirmasi_pass = mysqli_real_escape_string($conn, $_POST['konfirmasi_pass']);

    // Validasi 1: Cek Password Lama
    if(password_verify($pass_lama, $data['password'])){
        
        // Siapkan Query Update
        // Cek apakah user ingin ganti password juga?
        if(!empty($pass_baru)){
            // Jika password baru diisi, validasi konfirmasi
            if($pass_baru == $konfirmasi_pass){
                // Hash password baru
                $password_hash = password_hash($pass_baru, PASSWORD_DEFAULT);
                $query_update = "UPDATE admin SET username='$username_baru', password='$password_hash' WHERE id='{$data['id']}'";
                $update_password = true;
            } else {
                $pesan = "Konfirmasi password baru tidak cocok!";
                $tipe_pesan = "danger";
                $error = true;
            }
        } else {
            // Jika password baru kosong, hanya update username
            $query_update = "UPDATE admin SET username='$username_baru' WHERE id='{$data['id']}'";
            $update_password = false;
        }

        if(!isset($error)){
            $run_update = mysqli_query($conn, $query_update);
            
            if($run_update){
                $pesan = "Profil berhasil diperbarui!";
                $tipe_pesan = "success";
                
                // Update Session jika username berubah
                $_SESSION['admin'] = $username_baru;
                $currentUser = $username_baru; // Update variabel tampilan
                
                // Refresh data
                $query = mysqli_query($conn, "SELECT * FROM admin WHERE username = '$currentUser'");
                $data = mysqli_fetch_assoc($query);
            } else {
                $pesan = "Gagal mengupdate data: " . mysqli_error($conn);
                $tipe_pesan = "danger";
            }
        }

    } else {
        $pesan = "Password lama yang Anda masukkan salah!";
        $tipe_pesan = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Admin - PT Kori Agung</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark px-3 shadow-sm">
        <a class="navbar-brand fw-bold" href="dashboard.php">Admin Panel</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav align-items-center">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link text-white">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a href="profil.php" class="nav-link text-warning fw-bold mx-2">
                        <i class="bi bi-person-circle"></i> Profil (<?= $_SESSION['admin'] ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a href="logout.php" class="btn btn-danger btn-sm ms-2">Logout <i class="bi bi-box-arrow-right"></i></a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                
                <?php if(!empty($pesan)): ?>
                <div class="alert alert-<?= $tipe_pesan ?> alert-dismissible fade show" role="alert">
                    <?= $pesan ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <div class="card shadow border-0">
                    <div class="card-header bg-primary text-white py-3">
                        <h5 class="mb-0"><i class="bi bi-gear-fill"></i> Pengaturan Profil Admin</h5>
                    </div>
                    <div class="card-body p-4">
                        <form action="" method="POST">
                            
                            <div class="mb-3">
                                <label for="username" class="form-label fw-bold">Username</label>
                                <input type="text" class="form-control" id="username" name="username" value="<?= $data['username'] ?>" required>
                                <div class="form-text">Username digunakan untuk login.</div>
                            </div>

                            <hr class="my-4">

                            <h6 class="text-muted mb-3"><i class="bi bi-lock"></i> Ganti Password (Opsional)</h6>
                            <p class="small text-muted">Kosongkan bagian ini jika tidak ingin mengganti password.</p>

                            <div class="mb-3">
                                <label for="pass_baru" class="form-label">Password Baru</label>
                                <input type="password" class="form-control" id="pass_baru" name="pass_baru">
                            </div>

                            <div class="mb-3">
                                <label for="konfirmasi_pass" class="form-label">Konfirmasi Password Baru</label>
                                <input type="password" class="form-control" id="konfirmasi_pass" name="konfirmasi_pass">
                            </div>

                            <hr class="my-4">

                            <div class="alert alert-warning d-flex align-items-center" role="alert">
                                <i class="bi bi-exclamation-triangle-fill flex-shrink-0 me-2"></i>
                                <div>
                                    Masukkan <b>Password Lama</b> Anda untuk menyimpan perubahan.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="pass_lama" class="form-label fw-bold">Password Lama <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="pass_lama" name="pass_lama" required placeholder="Wajib diisi...">
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="dashboard.php" class="btn btn-secondary me-md-2">Batal</a>
                                <button type="submit" name="update_profil" class="btn btn-primary px-4">Simpan Perubahan</button>
                            </div>

                        </form>
                    </div>
                </div>

            </div>
        </div>
        
        <footer class="mt-5 mb-3 text-center text-muted small">
            &copy; 2026 Admin Panel PT Kori Agung Material
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>