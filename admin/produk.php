<?php
session_start();
include '../config/database.php';

// 1. Cek Login Admin
if(!isset($_SESSION['admin'])){
    header("Location: index.php");
    exit;
}

// --- LOGIKA TAMBAH PRODUK ---
if(isset($_POST['simpan_produk'])){
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $cat_id = $_POST['category_id'];
    $unit = mysqli_real_escape_string($conn, $_POST['unit']);
    $price = $_POST['price'];
    $link = mysqli_real_escape_string($conn, $_POST['siplah_link']);

    $insert = mysqli_query($conn, "INSERT INTO products (category_id, name, unit, price, siplah_link) VALUES ('$cat_id', '$name', '$unit', '$price', '$link')");

    if($insert){
        echo "<script>alert('Produk Berhasil Ditambahkan!'); window.location='produk.php';</script>";
    } else {
        echo "<script>alert('Gagal menambah produk!');</script>";
    }
}

// --- LOGIKA HAPUS PRODUK ---
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM products WHERE id='$id'");
    echo "<script>alert('Produk berhasil dihapus!'); window.location='produk.php';</script>";
}

// --- KONFIGURASI PENCARIAN & PENGURUTAN (SORTING) ---

// 1. Ambil Keyword Pencarian
$keyword = isset($_GET['cari']) ? mysqli_real_escape_string($conn, $_GET['cari']) : "";

// 2. Ambil Parameter Sorting
$sort = isset($_GET['sort']) ? $_GET['sort'] : "newest";

// Tentukan Query ORDER BY berdasarkan pilihan user
switch ($sort) {
    case 'name_asc':
        $order_sql = "products.name ASC";
        break;
    case 'name_desc':
        $order_sql = "products.name DESC";
        break;
    case 'cat_asc':
        $order_sql = "categories.name ASC, products.name ASC";
        break;
    case 'cat_desc':
        $order_sql = "categories.name DESC, products.name ASC";
        break;
    case 'price_asc': // Bonus: Urutkan harga
        $order_sql = "products.price ASC";
        break;
    case 'price_desc':
        $order_sql = "products.price DESC";
        break;
    default: // Default: Terbaru (ID Terbesar)
        $order_sql = "products.id DESC";
        break;
}

// --- KONFIGURASI PAGINATION ---
$jumlahDataPerHalaman = 20; 
$halamanAktif = (isset($_GET['halaman'])) ? (int)$_GET['halaman'] : 1;
$awalData = ($jumlahDataPerHalaman * $halamanAktif) - $jumlahDataPerHalaman;

// Query Hitung Total Data (Untuk Pagination)
if(!empty($keyword)){
    $query_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE name LIKE '%$keyword%'");
} else {
    $query_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM products");
}
$data_total = mysqli_fetch_assoc($query_total);
$jumlahData = $data_total['total'];
$jumlahHalaman = ceil($jumlahData / $jumlahDataPerHalaman);

// --- QUERY UTAMA (GABUNGAN FILTER, SORT, LIMIT) ---
// Kita menyusun query secara dinamis
$query_main = "SELECT products.*, categories.name as cat_name 
               FROM products 
               JOIN categories ON products.category_id = categories.id ";

// Tambahkan WHERE jika ada pencarian
if(!empty($keyword)){
    $query_main .= "WHERE products.name LIKE '%$keyword%' ";
}

// Tambahkan ORDER BY dan LIMIT
$query_main .= "ORDER BY $order_sql LIMIT $awalData, $jumlahDataPerHalaman";

$result = mysqli_query($conn, $query_main);

// Ambil Data Kategori untuk Dropdown Tambah Produk
$data_kategori = mysqli_query($conn, "SELECT * FROM categories");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="dashboard.php"><i class="bi bi-arrow-left-circle me-2"></i> KEMBALI KE DASHBOARD</a>
        </div>
    </nav>

    <div class="container">
        <div class="card shadow border-0 mb-5">
            <div class="card-header bg-white py-3">
                <div class="row align-items-center g-2">
                    <div class="col-lg-3 col-md-12">
                        <h5 class="m-0 fw-bold text-success"><i class="bi bi-box-seam me-2"></i> Daftar Produk</h5>
                    </div>
                    
                    <div class="col-lg-2 col-md-4">
                        <button type="button" class="btn btn-primary w-100 fw-bold btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
                            <i class="bi bi-plus-circle"></i> Tambah Baru
                        </button>
                    </div>

                    <div class="col-lg-3 col-md-4">
                        <div class="input-group input-group-sm">
                            <label class="input-group-text bg-light"><i class="bi bi-sort-down"></i></label>
                            <select class="form-select" onchange="location = this.value;">
                                <option value="?sort=newest&cari=<?= $keyword ?>" <?= ($sort == 'newest') ? 'selected' : '' ?>>Terbaru (Default)</option>
                                <option value="?sort=name_asc&cari=<?= $keyword ?>" <?= ($sort == 'name_asc') ? 'selected' : '' ?>>Nama (A-Z)</option>
                                <option value="?sort=name_desc&cari=<?= $keyword ?>" <?= ($sort == 'name_desc') ? 'selected' : '' ?>>Nama (Z-A)</option>
                                <option value="?sort=cat_asc&cari=<?= $keyword ?>" <?= ($sort == 'cat_asc') ? 'selected' : '' ?>>Kategori (A-Z)</option>
                                <option value="?sort=cat_desc&cari=<?= $keyword ?>" <?= ($sort == 'cat_desc') ? 'selected' : '' ?>>Kategori (Z-A)</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-4">
                        <form action="" method="GET" class="d-flex">
                            <input type="hidden" name="sort" value="<?= $sort ?>">
                            <div class="input-group input-group-sm">
                                <input type="text" name="cari" class="form-control" placeholder="Cari produk..." value="<?= htmlspecialchars($keyword) ?>">
                                <button class="btn btn-success" type="submit"><i class="bi bi-search"></i></button>
                                <?php if(!empty($keyword)): ?>
                                    <a href="produk.php?sort=<?= $sort ?>" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead class="table-success">
                            <tr>
                                <th class="text-center">No</th>
                                <th>Nama Produk</th>
                                <th>Kategori</th>
                                <th>Satuan</th>
                                <th>Harga</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = $awalData + 1;
                            if(mysqli_num_rows($result) > 0):
                                while($row = mysqli_fetch_assoc($result)): 
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++; ?></td>
                                <td class="fw-bold"><?= $row['name']; ?></td>
                                <td><span class="badge bg-light text-dark border"><?= $row['cat_name']; ?></span></td>
                                <td><?= $row['unit']; ?></td>
                                <td class="text-success fw-bold">Rp <?= number_format($row['price'], 0, ',', '.'); ?></td>
                                <td class="text-center">
                                    <a href="<?= $row['siplah_link']; ?>" target="_blank" class="btn btn-sm btn-info text-white"><i class="bi bi-link-45deg"></i></a>
                                    <a href="?delete=<?= $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus produk ini?');"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                            <?php 
                                endwhile; 
                            else:
                            ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">Produk tidak ditemukan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-footer bg-white py-3">
                <nav>
                    <ul class="pagination justify-content-center mb-0">
                        <?php if($halamanAktif > 1): ?>
                            <li class="page-item">
                                <a class="page-link text-success" href="?halaman=<?= $halamanAktif - 1; ?>&cari=<?= $keyword ?>&sort=<?= $sort ?>">Prev</a>
                            </li>
                        <?php endif; ?>

                        <?php 
                        $start = ($halamanAktif > 2) ? $halamanAktif - 2 : 1;
                        $end = ($halamanAktif < ($jumlahHalaman - 2)) ? $halamanAktif + 2 : $jumlahHalaman;
                        
                        if($start > 1) echo '<li class="page-item"><span class="page-link">...</span></li>';
                        
                        for($i = $start; $i <= $end; $i++): 
                        ?>
                            <li class="page-item <?= ($i == $halamanAktif) ? 'active' : ''; ?>">
                                <a class="page-link <?= ($i == $halamanAktif) ? 'bg-success border-success' : 'text-success'; ?>" 
                                   href="?halaman=<?= $i; ?>&cari=<?= $keyword ?>&sort=<?= $sort ?>">
                                   <?= $i; ?>
                                </a>
                            </li>
                        <?php endfor; 
                        
                        if($end < $jumlahHalaman) echo '<li class="page-item"><span class="page-link">...</span></li>';
                        ?>

                        <?php if($halamanAktif < $jumlahHalaman): ?>
                            <li class="page-item">
                                <a class="page-link text-success" href="?halaman=<?= $halamanAktif + 1; ?>&cari=<?= $keyword ?>&sort=<?= $sort ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle"></i> Tambah Produk Baru</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Barang</label>
                            <input type="text" name="name" class="form-control" required placeholder="Contoh: Kertas HVS A4">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Kategori</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php 
                                mysqli_data_seek($data_kategori, 0);
                                while($cat = mysqli_fetch_assoc($data_kategori)): 
                                ?>
                                    <option value="<?= $cat['id']; ?>"><?= $cat['name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label fw-bold">Satuan</label>
                                <input type="text" name="unit" class="form-control" required placeholder="Contoh: Rim, Pcs">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label fw-bold">Harga (Rp)</label>
                                <input type="number" name="price" class="form-control" required placeholder="Tanpa titik">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Link SIPLAH</label>
                            <input type="text" name="siplah_link" class="form-control" placeholder="https://...">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan_produk" class="btn btn-primary">Simpan Produk</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>