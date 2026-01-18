<?php
session_start();
include '../config/database.php';

// Jika sudah login, langsung lempar ke dashboard
if(isset($_SESSION['admin'])){
    header("Location: dashboard.php");
    exit;
}

// Logika Login
if(isset($_POST['login'])){
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = $_POST['password'];
    
    $query = mysqli_query($conn, "SELECT * FROM admin WHERE username='$user'");
    if(mysqli_num_rows($query) > 0){
        $data = mysqli_fetch_assoc($query);
        // Cek Password (disesuaikan jika pakai hash atau plain text)
        // Jika password di database belum di-hash, pakai: if($pass == $data['password']){
        if(password_verify($pass, $data['password'])){
            $_SESSION['admin'] = $user;
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Password yang Anda masukkan salah.";
        }
    } else {
        $error = "Username tidak ditemukan.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - PT Kori Agung Material</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #1B5E20 0%, #43A047 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 420px;
            overflow: hidden;
            border: none;
        }
        .login-header {
            background-color: #f8f9fa;
            padding: 40px 30px 20px;
            text-align: center;
            border-bottom: 1px solid #eee;
        }
        .logo-img {
            width: 80px; height: auto; margin-bottom: 15px;
            filter: drop-shadow(0 4px 4px rgba(0,0,0,0.1));
        }
        .company-title {
            color: #1B5E20; font-weight: 700; font-size: 1.1rem;
            text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px;
        }
        .login-body { padding: 30px; }
        .form-control {
            border-radius: 10px; padding: 12px 15px; border: 1px solid #ddd;
            background-color: #fcfcfc;
        }
        .form-control:focus {
            box-shadow: 0 0 0 3px rgba(27, 94, 32, 0.1); border-color: #1B5E20;
        }
        .btn-login {
            background: #1B5E20; border: none; border-radius: 10px; padding: 12px;
            font-weight: 600; letter-spacing: 0.5px; transition: all 0.3s;
        }
        .btn-login:hover {
            background: #2E7D32; transform: translateY(-2px);
        }
        .login-footer {
            text-align: center; padding: 20px; background-color: #f1f3f5; font-size: 0.85rem;
        }
        .nav-link-custom { text-decoration: none; color: #555; font-weight: 500; margin: 0 10px; }
        .nav-link-custom:hover { color: #1B5E20; text-decoration: underline; }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="login-header">
            <img src="https://pt-kori-agung.elinktech.id/logo.jpeg" alt="Logo" class="logo-img">
            <h4 class="company-title">PT KORI AGUNG MATERIAL</h4>
            <p class="text-muted small">Administrator Portal</p>
        </div>

        <div class="login-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger d-flex align-items-center mb-4 small" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <div><?= $error ?></div>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-bold text-secondary">USERNAME</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-person text-success"></i></span>
                        <input type="text" name="username" class="form-control border-start-0" placeholder="Username" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-bold text-secondary">PASSWORD</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-key text-success"></i></span>
                        <input type="password" name="password" class="form-control border-start-0" placeholder="Password" required>
                    </div>
                </div>
                <button type="submit" name="login" class="btn btn-primary btn-login w-100">
                    MASUK SISTEM <i class="bi bi-box-arrow-in-right ms-2"></i>
                </button>
            </form>
        </div>

        <div class="login-footer border-top">
            <a href="../index.php" class="nav-link-custom"><i class="bi bi-arrow-left"></i> Kembali ke Buku Tamu</a>
        </div>
    </div>

</body>
</html>