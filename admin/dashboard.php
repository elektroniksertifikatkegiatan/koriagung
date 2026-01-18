<?php
// SET ZONA WAKTU WITA
date_default_timezone_set('Asia/Makassar');

session_start();
include '../config/database.php';

// --- BAGIAN SISTEM PENGUNCI ---
if (file_exists('../config/license_check.php')) {
    include '../config/license_check.php';
} else {
    $is_locked_admin = false;
}

// 1. Cek Login Admin
if(!isset($_SESSION['admin'])){
    header("Location: index.php");
    exit;
}

// --- LOGIKA UPDATE PROFIL ADMIN ---
if(isset($_POST['update_profile'])){
    $new_user = mysqli_real_escape_string($conn, $_POST['new_username']);
    $new_pass = mysqli_real_escape_string($conn, $_POST['new_password']);
    
    // Hash password baru agar aman
    $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
    
    // Update database berdasarkan user yang sedang login
    $current_user = $_SESSION['admin'];
    $update = mysqli_query($conn, "UPDATE admin SET username='$new_user', password='$hashed_pass' WHERE username='$current_user'");
    
    if($update){
        $_SESSION['admin'] = $new_user; // Update sesi agar tidak logout
        echo "<script>alert('Profil Admin Berhasil Diperbarui!'); window.location='dashboard.php';</script>";
    } else {
        echo "<script>alert('Gagal memperbarui profil.');</script>";
    }
}

// --- LOGIKA DETEKSI KOLOM DATABASE ---
$cek_n = mysqli_query($conn, "SHOW COLUMNS FROM guests LIKE 'fullname'");
$col_name = (mysqli_num_rows($cek_n) > 0) ? 'fullname' : 'name';

$cek_t = mysqli_query($conn, "SHOW COLUMNS FROM guests LIKE 'visit_time'");
$col_time = (mysqli_num_rows($cek_t) > 0) ? 'visit_time' : 'created_at';

// --- LOGIKA HAPUS DATA ---
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    $hapus = mysqli_query($conn, "DELETE FROM guests WHERE id='$id'");
    if($hapus){
        echo "<script>alert('Data pengunjung berhasil dihapus!'); window.location='dashboard.php';</script>";
    }
}

// --- LOGIKA STATISTIK ---
$query_tamu = mysqli_query($conn, "SELECT COUNT(*) as total FROM guests");
$data_tamu = mysqli_fetch_assoc($query_tamu);
$total_tamu = $data_tamu['total'];

$query_trafik = mysqli_query($conn, "SELECT SUM(login_count) as total_trafik FROM guests");
$data_trafik = mysqli_fetch_assoc($query_trafik);
$total_trafik = $data_trafik['total_trafik'] ? $data_trafik['total_trafik'] : 0;

$query_produk = mysqli_query($conn, "SELECT COUNT(*) as total FROM products");
$data_produk = mysqli_fetch_assoc($query_produk);
$total_produk = $data_produk['total'];

// --- LOGIKA PENCARIAN & PENGURUTAN ---
$search = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$sort   = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

$sql_base = "SELECT * FROM guests";
if(!empty($search)){
    $sql_base .= " WHERE $col_name LIKE '%$search%' OR agency LIKE '%$search%'";
}
switch ($sort) {
    case 'oldest': $sql_base .= " ORDER BY $col_time ASC"; break;
    case 'name_asc': $sql_base .= " ORDER BY $col_name ASC"; break;
    case 'agency_asc': $sql_base .= " ORDER BY agency ASC"; break;
    default: $sql_base .= " ORDER BY $col_time DESC"; break;
}
$query_list = mysqli_query($conn, $sql_base);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - PT Kori Agung</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        .table-dark th { background-color: #212529 !important; color: white; vertical-align: middle; }
        .btn-action { margin: 0 2px; }
    </style>
</head>
<body class="bg-light">

    <?php if(isset($is_locked_admin) && $is_locked_admin === true): ?>
        <div style="position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.96); z-index:9999; display:flex; align-items:center; justify-content:center;">
            <div class="card shadow-lg border-0" style="width:90%; max-width:480px; border-radius:15px; overflow:hidden;">
                <div class="card-header bg-danger text-white text-center py-4">
                    <i class="bi bi-shield-lock-fill" style="font-size: 3rem;"></i>
                    <h4 class="mt-2 fw-bold">AKSES TERKUNCI</h4>
                </div>
                <div class="card-body text-center p-4">
                    <h5 class="fw-bold text-dark text-uppercase"><?= isset($lock_title) ? $lock_title : 'Tagihan Aplikasi' ?></h5>
                    <p class="text-muted"><?= isset($lock_desc) ? $lock_desc : 'Masa aktif trial atau langganan Anda telah habis.' ?></p>
                    <div class="alert alert-warning fw-bold fs-3 text-dark border-warning my-4">
                        <?= isset($bill_amount) ? $bill_amount : 'Rp 660.000' ?>
                    </div>
                    <p class="small mb-3 text-muted">Silakan lakukan pembayaran untuk membuka akses kembali.</p>
                    <div class="d-grid">
                        <a href="https://wa.me/6281936513573?text=Halo%2C%20saya%20ingin%20konfirmasi%20pembayaran%20untuk%20Aplikasi%20Buku%20Tamu%20PT%20Kori%20Agung." target="_blank" class="btn btn-success btn-lg fw-bold py-3">
                            <i class="bi bi-whatsapp me-2"></i> HUBUNGI ADMIN
                        </a>
                    </div>
                </div>
                <div class="card-footer bg-light text-center small text-muted py-3">
                    ID Sistem: KORI-<?= date('Ymd'); ?>
                </div>
            </div>
        </div>
    <?php exit; endif; ?>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark px-3 shadow-sm">
        <a class="navbar-brand fw-bold" href="#">Admin Panel</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav align-items-center">
                <li class="nav-item me-3">
                    <span class="nav-link text-white">Halo, <b><?= $_SESSION['admin'] ?></b></span>
                </li>
                <li class="nav-item">
                    <button type="button" class="btn btn-outline-light btn-sm me-2" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                        <i class="bi bi-person-gear"></i> Edit Profil
                    </button>
                </li>
                <li class="nav-item">
                    <a href="logout.php" class="btn btn-danger btn-sm">Logout <i class="bi bi-box-arrow-right"></i></a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="container mt-4">
        <h2 class="mb-4 text-secondary">Dashboard Overview</h2>

        <div class="row mb-4">
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="card text-white bg-primary shadow h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div><h6 class="card-title text-uppercase small mb-1 fw-bold">TOTAL TAMU</h6><h2 class="fw-bold mb-0"><?= $total_tamu ?></h2></div>
                        <i class="bi bi-people-fill" style="font-size: 2.5rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="card text-dark bg-warning shadow h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div><h6 class="card-title text-uppercase small mb-1 fw-bold">TOTAL KUNJUNGAN</h6><h2 class="fw-bold mb-0"><?= $total_trafik ?></h2></div>
                        <i class="bi bi-graph-up-arrow" style="font-size: 2.5rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="card text-white bg-success shadow h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div><h6 class="card-title text-uppercase small mb-1 fw-bold">TOTAL PRODUK</h6><h2 class="fw-bold mb-0"><?= $total_produk ?></h2></div>
                        <i class="bi bi-box-seam-fill" style="font-size: 2.5rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 mb-3">
                <div class="card bg-white shadow h-100 border-0">
                    <div class="card-body text-center d-flex flex-column justify-content-center p-2">
                        <small class="text-muted mb-2 fw-bold">KELOLA DATA</small>
                        <a href="produk.php" class="btn btn-outline-primary w-100 rounded-pill"><i class="bi bi-gear-fill me-1"></i> Edit Produk</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-3">
            <div class="card-body py-3">
                <form method="GET" class="row g-2 align-items-center">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" name="q" class="form-control" placeholder="Cari Nama atau Instansi..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-sort-down"></i></span>
                            <select name="sort" class="form-select" onchange="this.form.submit()">
                                <option value="newest" <?= ($sort == 'newest') ? 'selected' : '' ?>>Waktu: Terbaru</option>
                                <option value="oldest" <?= ($sort == 'oldest') ? 'selected' : '' ?>>Waktu: Terlama</option>
                                <option value="name_asc" <?= ($sort == 'name_asc') ? 'selected' : '' ?>>Nama: A - Z</option>
                                <option value="agency_asc" <?= ($sort == 'agency_asc') ? 'selected' : '' ?>>Instansi: A - Z</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <a href="dashboard.php" class="btn btn-secondary w-100"><i class="bi bi-arrow-clockwise"></i> Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-table"></i> Data Pengunjung</h5>
                <span class="badge bg-primary rounded-pill"><?= mysqli_num_rows($query_list) ?> Data</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Tanggal & Jam</th>
                                <th>Nama Lengkap</th>
                                <th>Instansi</th>
                                <th>No. WhatsApp</th>
                                <th>Alamat</th>
                                <th class="text-center">Jml Masuk</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if($query_list && mysqli_num_rows($query_list) > 0){
                                $no = 1;
                                while($row = mysqli_fetch_assoc($query_list)){
                                    $tgl = isset($row[$col_time]) ? date('d M Y, H:i', strtotime($row[$col_time])) : '-';
                                    $nama = isset($row[$col_name]) ? $row[$col_name] : '-';
                                    $count = isset($row['login_count']) ? $row['login_count'] : 1;
                                    
                                    $wa_link = "#"; $wa_display = "-";
                                    if(!empty($row['whatsapp'])){
                                        $wa_clean = preg_replace('/[^0-9]/', '', $row['whatsapp']);
                                        if(substr($wa_clean, 0, 1) == '0') $wa_clean = '62' . substr($wa_clean, 1);
                                        $wa_link = "https://wa.me/" . $wa_clean;
                                        $wa_display = $row['whatsapp'];
                                    }
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= $tgl ?></td>
                                <td class="fw-bold"><?= $nama ?></td>
                                <td><span class="badge bg-info text-dark"><?= $row['agency'] ?></span></td>
                                <td>
                                    <?php if($wa_link != "#"): ?>
                                        <a href="<?= $wa_link ?>" target="_blank" class="text-success fw-bold text-decoration-none"><i class="bi bi-whatsapp"></i> <?= $wa_display ?></a>
                                    <?php else: ?> <span class="text-muted">-</span> <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= $row['address'] ?></td>
                                <td class="text-center"><span class="badge bg-dark rounded-pill px-3"><?= $count ?> Kali</span></td>
                                <td class="text-center">
                                    <a href="?delete=<?= $row['id']; ?>" class="btn btn-sm btn-danger text-white" onclick="return confirm('Yakin ingin menghapus data tamu ini?');" title="Hapus Data"><i class="bi bi-trash-fill"></i></a>
                                </td>
                            </tr>
                            <?php 
                                }
                            } else {
                                echo "<tr><td colspan='8' class='text-center py-4 text-muted'>Data tidak ditemukan.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <footer class="mt-5 mb-3 text-center text-muted small">
            &copy; 2026 Admin Panel PT Kori Agung Material
        </footer>
    </div>

    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="editProfileLabel"><i class="bi bi-person-gear"></i> Edit Profil Admin</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Username Baru</label>
                            <input type="text" name="new_username" class="form-control" value="<?= $_SESSION['admin'] ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password Baru</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Masukkan Password Baru" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="update_profile" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>