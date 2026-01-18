<?php
// --- SETUP ---
error_reporting(E_ALL);
ini_set('display_errors', 0);
session_start();

// --- KONEKSI DATABASE ---
if (!file_exists('config/database.php')) { die("Error: File config tidak ditemukan."); }
include 'config/database.php';
if (!$conn) { die("Error: Gagal koneksi database."); }

// --- CEK LISENSI / LOCK SYSTEM (BARU) ---
if (file_exists('config/license_check.php')) {
    include 'config/license_check.php';
} else {
    // Fallback jika file belum dibuat agar tidak error fatal
    $is_locked_landing = false; 
}

// --- CEK LOGIN TAMU ---
if (!isset($_SESSION['guest_name']) || empty($_SESSION['guest_name'])) {
    header("Location: index.php");
    exit;
}

$cats_menu = mysqli_query($conn, "SELECT * FROM categories ORDER BY id ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog - PT Kori Agung Material</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* GLOBAL STYLES (Sama seperti sebelumnya) */
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; color: #333; }
        .navbar { background-color: #1B5E20; box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .navbar-brand img { height: 40px; background: #fff; padding: 2px; border-radius: 4px; }
        .hero-section { background: linear-gradient(rgba(0, 0, 0, 0.8), rgba(0, 0, 0, 0.8)), url('https://source.unsplash.com/1600x900/?warehouse,logistic'); background-size: cover; background-position: center; color: white; padding: 100px 0 80px; text-align: center; margin-top: 56px; }
        .hero-logo { height: 100px; background: white; padding: 5px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 0 20px rgba(255,255,255,0.2); }
        .hero-line { width: 80px; height: 5px; background: #F9A825; margin: 25px auto; border-radius: 3px; }
        .folder-nav-container { background: rgba(255, 255, 255, 0.98); border-bottom: 1px solid #ddd; padding: 20px 0; margin-bottom: 30px; }
        .folder-scroll { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
        .folder-btn { white-space: nowrap; padding: 10px 20px; border-radius: 8px; border: 1px solid #1B5E20; color: #1B5E20; text-decoration: none; font-weight: 500; transition: all 0.3s; font-size: 0.85rem; background: white; cursor: pointer; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .folder-btn:hover, .folder-btn.active { background-color: #1B5E20; color: white; box-shadow: 0 4px 10px rgba(27, 94, 32, 0.3); transform: translateY(-2px); }
        .mobile-cat-dropdown .btn { background-color: #1B5E20; color: white; border: none; font-weight: 600; box-shadow: 0 4px 10px rgba(27, 94, 32, 0.3); }
        .mobile-cat-dropdown .dropdown-menu { border: 1px solid #eee; box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-radius: 10px; padding: 10px; max-height: 400px; overflow-y: auto; }
        .mobile-cat-dropdown .dropdown-item { padding: 12px 15px; border-bottom: 1px solid #f1f1f1; color: #333; font-weight: 500; font-size: 0.95rem; }
        .mobile-cat-dropdown .dropdown-item:active { background-color: #1B5E20; color: white; }
        .cat-header { border-left: 5px solid #F9A825; padding-left: 15px; margin: 30px 0 25px; }
        .cat-title { font-weight: 700; color: #1B5E20; text-transform: uppercase; margin: 0; font-size: 1.5rem; }
        .product-card { background: #fff; border-radius: 15px; border: 1px solid #eee; transition: all 0.3s; height: 100%; display: flex; flex-direction: column; justify-content: space-between; overflow: hidden; position: relative; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.08); border-color: #43A047; }
        .card-visual { background: #f1f8e9; height: 100px; display: flex; align-items: center; justify-content: center; font-size: 3rem; color: #a5d6a7; transition: 0.3s; }
        .product-card:hover .card-visual { background: #e8f5e9; color: #1B5E20; }
        .card-body { padding: 20px; flex-grow: 1; }
        .prod-cat-badge { font-size: 0.65rem; text-transform: uppercase; letter-spacing: 1px; color: #888; display: block; margin-bottom: 5px; }
        .prod-title { font-weight: 700; font-size: 1.1rem; color: #333; margin-bottom: 10px; line-height: 1.4; }
        .prod-price { color: #1B5E20; font-weight: 800; font-size: 1.25rem; }
        .prod-unit { font-size: 0.85rem; color: #666; font-weight: 400; }
        .card-footer-custom { padding: 15px 20px; background: white; border-top: 1px dashed #eee; }
        .btn-siplah { width: 100%; background-color: #fff; color: #1B5E20; border: 2px solid #1B5E20; font-weight: 600; padding: 8px; border-radius: 8px; transition: 0.3s; text-decoration: none; display: block; text-align: center; }
        .btn-siplah:hover { background-color: #1B5E20; color: white; }
        .search-wrapper { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); margin-top: 20px; margin-bottom: 30px; }
        .search-input { border-radius: 50px; padding: 12px 25px; border: 1px solid #ccc; font-size: 1rem; }
        .search-input:focus { border-color: #1B5E20; box-shadow: 0 0 0 0.2rem rgba(27, 94, 32, 0.25); }
        .hidden-mobile-item { display: none !important; }
        @media (max-width: 576px) {
            .hero-section { padding: 60px 0 40px; }
            .hero-logo { height: 70px; margin-bottom: 15px; }
            .hero-section h1 { font-size: 1.8rem; }
            .hero-section p { font-size: 1rem; }
            .product-card { border-radius: 10px; }
            .card-visual { height: 80px; font-size: 2rem; } 
            .card-body { padding: 12px; }
            .prod-cat-badge { font-size: 0.6rem; margin-bottom: 2px; }
            .prod-title { font-size: 0.9rem; margin-bottom: 5px; min-height: 40px; line-height: 1.2; }
            .prod-price { font-size: 1rem; }
            .prod-unit { font-size: 0.7rem; }
            .card-footer-custom { padding: 10px; }
            .btn-siplah { font-size: 0.75rem; padding: 5px; }
            .row.g-3 { --bs-gutter-x: 0.5rem; --bs-gutter-y: 0.5rem; }
        }
        footer { background: #212529; color: #aaa; padding: 50px 0; margin-top: 80px; }
    </style>
</head>
<body>

    <?php if(isset($is_locked_landing) && $is_locked_landing === true): ?>
        <div style="position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.95); z-index:9999; display:flex; align-items:center; justify-content:center; text-align:center; color:white;">
            <div style="max-width:500px; padding:30px;">
                <i class="bi bi-lock-fill" style="font-size: 4rem; color:#dc3545;"></i>
                <h2 class="fw-bold mt-3 text-uppercase text-danger">Akses Ditutup Sementara</h2>
                <p class="lead mb-4">Mohon maaf, sistem sedang dalam proses pemeliharaan administrasi.</p>
                <div class="p-3 bg-dark rounded border border-secondary mb-4">
                    <p class="mb-2 small text-light">Apakah Anda Administrator?</p>
                    <a href="admin/index.php" class="btn btn-primary fw-bold w-100 py-2">
                        <i class="bi bi-person-badge-fill me-2"></i> LOGIN ADMIN UNTUK UPGRADE
                    </a>
                </div>
            </div>
        </div>
    <?php exit; endif; ?>
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <img src="https://pt-kori-agung.elinktech.id/logo.jpeg" alt="Logo" class="me-2">
                <span class="fw-bold d-none d-sm-block">PT KORI AGUNG MATERIAL</span>
            </a>
            <div class="ms-auto text-white d-flex align-items-center">
                <div class="me-3 text-end d-none d-sm-block">
                    <small style="opacity:0.8; font-size:0.75rem;">Login Tamu:</small><br>
                    <span class="fw-bold text-warning"><?= htmlspecialchars($_SESSION['guest_name']); ?></span>
                </div>
                <a href="index.php" class="btn btn-outline-light btn-sm rounded-pill px-3">Keluar</a>
            </div>
        </div>
    </nav>

    <header class="hero-section">
        <div class="container">
            <img src="https://pt-kori-agung.elinktech.id/logo.jpeg" alt="Logo Besar" class="hero-logo">
            <h1 class="display-4 fw-bold text-uppercase">Katalog Digital</h1>
            <div class="hero-line"></div>
            <p class="lead fs-5">Lengkap • Berkualitas • Terpercaya</p>
        </div>
    </header>

    <section class="py-5 bg-white">
        <div class="container text-center">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <h6 class="text-success fw-bold text-uppercase ls-2 mb-3">Tentang Kami</h6>
                    <h2 class="fw-bold mb-4">PT KORI AGUNG MATERIAL</h2>
                    <p class="text-secondary lead">
                        Mitra penyediaan barang dan jasa meliputi <b>Kebun, ATK, Makanan, Obat-obatan, Alat Banten, Bangunan, & Kebersihan</b>. 
                        Kami berkomitmen memberikan produk berkualitas untuk sekolah dan instansi.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="search-wrapper">
                    <label class="fw-bold mb-2 text-success"><i class="bi bi-search me-1"></i> Cari Barang</label>
                    <div class="input-group">
                        <input type="text" id="searchInput" class="form-control search-input" placeholder="Ketik nama barang yang dicari... (Contoh: Kertas, Semen, Obat)">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section id="katalog" class="py-2" style="background-color: #f4f6f9; min-height: 600px;">
        
        <div class="container d-lg-none mb-4 sticky-top" style="top: 70px; z-index: 900;">
            <div class="mobile-cat-dropdown dropdown">
                <button class="btn btn-success w-100 py-3 d-flex justify-content-between align-items-center dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
                    <span id="mobile-btn-text"><i class="bi bi-grid-fill me-2"></i> Pilih Kategori Produk</span>
                </button>
                <ul class="dropdown-menu w-100" aria-labelledby="dropdownMenuButton">
                    <li><a class="dropdown-item active" href="javascript:void(0)" onclick="filterCat('all', this, true)">Semua Produk</a></li>
                    <?php mysqli_data_seek($cats_menu, 0); while($c = mysqli_fetch_assoc($cats_menu)): ?>
                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="filterCat('<?= $c['id'] ?>', this, true)"><?= $c['name'] ?></a></li>
                    <?php endwhile; ?>
                </ul>
            </div>
        </div>

        <div class="folder-nav-container d-none d-lg-block sticky-top" style="top: 60px; z-index: 800;">
            <div class="container">
                <div class="folder-scroll">
                    <a href="javascript:void(0)" class="folder-btn active" onclick="filterCat('all', this, false)">Semua Produk</a>
                    <?php mysqli_data_seek($cats_menu, 0); while($c = mysqli_fetch_assoc($cats_menu)): ?>
                        <a href="javascript:void(0)" class="folder-btn" onclick="filterCat('<?= $c['id'] ?>', this, false)"><?= $c['name'] ?></a>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>

        <div class="container pb-5" id="product-list-container">
            <?php
            $cats_content = mysqli_query($conn, "SELECT * FROM categories ORDER BY id ASC");
            while($cat = mysqli_fetch_assoc($cats_content)):
                $cat_id = $cat['id'];
                $cat_name = $cat['name'];
                $visual_icon = "bi-box-seam"; 
                if(stripos($cat_name, 'KEBUN') !== false) $visual_icon = "bi-tree";
                elseif(stripos($cat_name, 'TULIS') !== false) $visual_icon = "bi-pen";
                elseif(stripos($cat_name, 'MAKANAN') !== false) $visual_icon = "bi-cup-straw";
                elseif(stripos($cat_name, 'OBAT') !== false) $visual_icon = "bi-capsule";
                elseif(stripos($cat_name, 'BANTEN') !== false) $visual_icon = "bi-flower1"; 
                elseif(stripos($cat_name, 'BANGUNAN') !== false) $visual_icon = "bi-tools";
                elseif(stripos($cat_name, 'KEBERSIHAN') !== false) $visual_icon = "bi-stars";

                $query_prod = "SELECT * FROM products WHERE category_id = '$cat_id' ORDER BY name ASC";
                $result_prod = mysqli_query($conn, $query_prod);
                if(mysqli_num_rows($result_prod) > 0):
            ?>
                <div class="cat-section" id="cat-<?= $cat_id ?>" style="display: block;">
                    <div class="cat-header">
                        <h3 class="cat-title"><i class="bi <?= $visual_icon ?> me-2 text-warning"></i> <?= $cat_name ?></h3>
                    </div>
                    <div class="row g-3">
                        <?php while($p = mysqli_fetch_assoc($result_prod)): ?>
                        <div class="col-6 col-md-4 col-lg-3 product-item">
                            <div class="product-card h-100">
                                <div class="card-visual"><i class="bi <?= $visual_icon ?>"></i></div>
                                <div class="card-body">
                                    <span class="prod-cat-badge"><?= $cat_name ?></span>
                                    <h5 class="prod-title"><?= $p['name'] ?></h5>
                                    <div><span class="prod-price">Rp <?= number_format($p['price'], 0, ',', '.') ?></span><span class="prod-unit"> / <?= $p['unit'] ?></span></div>
                                </div>
                                <div class="card-footer-custom">
                                    <a href="<?= $p['siplah_link'] ?>" target="_blank" class="btn btn-siplah"><i class="bi bi-cart-check me-2"></i> <span class="d-none d-sm-inline">Beli di </span>SIPLAH</a>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            <?php endif; endwhile; ?>
            <div id="no-data" class="text-center py-5 d-none">
                <i class="bi bi-search display-1 text-muted opacity-25"></i>
                <h4 class="text-muted mt-3">Produk tidak ditemukan.</h4>
                <p class="text-muted">Silakan cek kategori lain atau ganti kata kunci.</p>
            </div>
        </div>
    </section>

    <footer class="text-center">
        <div class="container">
            <img src="https://pt-kori-agung.elinktech.id/logo.jpeg" alt="Logo" height="50" class="mb-3 rounded bg-white p-1">
            <h5 class="fw-bold text-white mb-1">PT KORI AGUNG MATERIAL</h5>
            <p class="text-white-50 small mb-4">Lengkap • Berkualitas • Terpercaya</p>
            <hr style="border-color: #444; width: 50px; margin: 20px auto;">
            <p class="mb-0 small text-secondary">&copy; 2026 Hak Cipta Dilindungi.</p>
        </div>
    </footer>

    <div class="modal fade" id="tutorialModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold"><i class="bi bi-play-circle me-2"></i> Tutorial & Panduan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0 bg-black">
                    <div class="ratio ratio-16x9">
                        <video id="videoPlayer" controls autoplay muted playsinline>
                            <source src="https://pt-kori-agung.elinktech.id/tutorial.mp4" type="video/mp4">
                        </video>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <small class="text-muted fst-italic">Tonton video ini untuk panduan penggunaan.</small>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup Video</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let mobileScrollHandler = null; 
        function isMobileScreen() { return window.innerWidth <= 576; }

        document.addEventListener('DOMContentLoaded', function() {
            // Video Popup (Sekali Sesi)
            if (!sessionStorage.getItem('videoSeen')) { 
                var myModal = new bootstrap.Modal(document.getElementById('tutorialModal'));
                myModal.show();
                sessionStorage.setItem('videoSeen', 'true');
            }
            var videoElement = document.getElementById('videoPlayer');
            document.getElementById('tutorialModal').addEventListener('hidden.bs.modal', function () {
                videoElement.pause(); videoElement.currentTime = 0;
            });
        });

        function filterCat(id, btnElement, fromMobileMenu) {
            if(fromMobileMenu) {
                let text = btnElement.innerText;
                document.getElementById('mobile-btn-text').innerHTML = '<i class="bi bi-grid-fill me-2"></i> ' + text;
                document.querySelectorAll('.mobile-cat-dropdown .dropdown-item').forEach(el => el.classList.remove('active'));
                btnElement.classList.add('active');
            } else {
                document.querySelectorAll('.folder-btn').forEach(btn => btn.classList.remove('active'));
                btnElement.classList.add('active');
            }
            document.getElementById('searchInput').value = '';
            if (mobileScrollHandler) { window.removeEventListener('scroll', mobileScrollHandler); mobileScrollHandler = null; }
            let allSections = document.querySelectorAll('.cat-section');
            let noData = document.getElementById('no-data');
            let found = false;
            allSections.forEach(sec => {
                let items = sec.querySelectorAll('.product-item');
                items.forEach(item => { item.style.display = 'block'; item.classList.remove('hidden-mobile-item'); });
                if (id === 'all') { sec.style.display = 'block'; found = true; } else {
                    if (sec.id === 'cat-' + id) {
                        sec.style.display = 'block'; found = true;
                        if (isMobileScreen()) {
                            let visibleCount = 4; 
                            items.forEach((item, index) => { if (index >= visibleCount) item.classList.add('hidden-mobile-item'); });
                            mobileScrollHandler = function() {
                                if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight - 150) {
                                    let hiddenItems = sec.querySelectorAll('.product-item.hidden-mobile-item');
                                    if (hiddenItems.length > 0) { for (let i = 0; i < 4; i++) { if (hiddenItems[i]) hiddenItems[i].classList.remove('hidden-mobile-item'); } }
                                }
                            };
                            window.addEventListener('scroll', mobileScrollHandler);
                        }
                    } else { sec.style.display = 'none'; }
                }
            });
            if(found) noData.classList.add('d-none'); else noData.classList.remove('d-none');
        }

        document.getElementById('searchInput').addEventListener('keyup', function() {
            let filter = this.value.toLowerCase();
            let products = document.querySelectorAll('.product-item');
            let sections = document.querySelectorAll('.cat-section');
            let totalVisible = 0;
            if (mobileScrollHandler) { window.removeEventListener('scroll', mobileScrollHandler); mobileScrollHandler = null; }
            if(filter.length > 0) document.querySelectorAll('.folder-btn').forEach(btn => btn.classList.remove('active'));
            products.forEach(function(item) {
                item.classList.remove('hidden-mobile-item');
                let text = item.innerText.toLowerCase();
                if (text.includes(filter)) { item.style.display = 'block'; totalVisible++; } else { item.style.display = 'none'; }
            });
            sections.forEach(function(sec) {
                let visibleItems = 0;
                sec.querySelectorAll('.product-item').forEach(p => { if(p.style.display !== 'none') visibleItems++; });
                if(filter === "") { sec.style.display = 'block'; return; }
                if(visibleItems > 0) sec.style.display = 'block'; else sec.style.display = 'none';
            });
            let noData = document.getElementById('no-data');
            if(totalVisible === 0 && filter !== "") noData.classList.remove('d-none'); else noData.classList.add('d-none');
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>