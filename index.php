<?php
// --- SETTING ZONA WAKTU WITA (BALI) ---
// Ini baris kuncinya agar jam input tidak ngaco lagi
date_default_timezone_set('Asia/Makassar');

// --- PENGATURAN SYSTEM ---
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// 1. CEK KONEKSI
if (!file_exists('config/database.php')) { die("<h3>Error:</h3> File config database tidak ditemukan."); }
include 'config/database.php';
if (!$conn) { die("<h3>Error DB:</h3> Koneksi database gagal."); }

// 2. SISTEM PENGUNCI (LICENSE)
if (file_exists('config/license_check.php')) { @include 'config/license_check.php'; }

// --- FUNGSI BANTUAN ---
function cek_kolom($koneksi, $nama_tabel, $nama_kolom) {
    $q = mysqli_query($koneksi, "SHOW COLUMNS FROM $nama_tabel LIKE '$nama_kolom'");
    return ($q && mysqli_num_rows($q) > 0);
}

// 3. API AUTO-FILL (Pencarian Data via WA)
if (isset($_POST['check_phone'])) {
    $phone = mysqli_real_escape_string($conn, $_POST['check_phone']);
    if(cek_kolom($conn, 'guests', 'whatsapp')) {
        $query = mysqli_query($conn, "SELECT * FROM guests WHERE whatsapp = '$phone' ORDER BY id DESC LIMIT 1");
        if($query && mysqli_num_rows($query) > 0){
            $data = mysqli_fetch_assoc($query);
            $nama = isset($data['fullname']) ? $data['fullname'] : (isset($data['name']) ? $data['name'] : '');
            echo json_encode(['status' => 'found', 'name' => $nama, 'agency' => $data['agency'], 'address' => $data['address']]);
        } else {
            echo json_encode(['status' => 'not_found']);
        }
    } else { echo json_encode(['status' => 'no_col']); }
    exit;
}

// 4. PROSES LOGIN (Logika Anti-Duplikat)
if (isset($_POST['login_guest'])) {
    $name    = mysqli_real_escape_string($conn, $_POST['name']);
    $agency  = mysqli_real_escape_string($conn, $_POST['agency']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $wa      = isset($_POST['whatsapp']) ? mysqli_real_escape_string($conn, $_POST['whatsapp']) : '';

    if(!empty($name) && !empty($agency)) {
        
        $col_name = cek_kolom($conn, 'guests', 'fullname') ? 'fullname' : 'name';
        $col_time = cek_kolom($conn, 'guests', 'visit_time') ? 'visit_time' : 'created_at';
        $has_cnt  = cek_kolom($conn, 'guests', 'login_count');
        $has_wa   = cek_kolom($conn, 'guests', 'whatsapp');

        $id_found = 0;

        // A. Cek Nomor WA (Prioritas)
        if(!empty($wa) && $has_wa) {
            $q_wa = mysqli_query($conn, "SELECT id FROM guests WHERE whatsapp='$wa' LIMIT 1");
            if($q_wa && mysqli_num_rows($q_wa) > 0) {
                $d_wa = mysqli_fetch_assoc($q_wa);
                $id_found = $d_wa['id'];
            }
        }

        // B. Cek Nama & Instansi (Alternatif)
        if($id_found == 0) {
            $q_nm = mysqli_query($conn, "SELECT id FROM guests WHERE $col_name='$name' AND agency='$agency' LIMIT 1");
            if($q_nm && mysqli_num_rows($q_nm) > 0) {
                $d_nm = mysqli_fetch_assoc($q_nm);
                $id_found = $d_nm['id'];
            }
        }

        // --- EKSEKUSI ---
        if ($id_found > 0) {
            // UPDATE (Tamu Lama) - Jam Update mengikuti WITA (NOW())
            $sql = "UPDATE guests SET $col_name='$name', agency='$agency', $col_time = NOW(), address = '$address'";
            if($has_cnt) $sql .= ", login_count = login_count + 1";
            if($has_wa)  $sql .= ", whatsapp = '$wa'";
            $sql .= " WHERE id='$id_found'";
            if(!mysqli_query($conn, $sql)) { die("Gagal Update: " . mysqli_error($conn)); }
        } else {
            // INSERT (Tamu Baru) - Jam Insert mengikuti WITA (NOW())
            $cols = "$col_name, agency, address, $col_time";
            $vals = "'$name', '$agency', '$address', NOW()";
            if($has_cnt) { $cols .= ", login_count"; $vals .= ", 1"; }
            if($has_wa)  { $cols .= ", whatsapp";    $vals .= ", '$wa'"; }
            $sql = "INSERT INTO guests ($cols) VALUES ($vals)";
            if(!mysqli_query($conn, $sql)) { die("Gagal Insert: " . mysqli_error($conn)); }
        }

        $_SESSION['guest_name'] = $name;
        echo "<script>window.location='landing.php';</script>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Tamu - PT Kori Agung Material</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

    <style>
        body { 
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #1B5E20 0%, #43A047 100%);
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center; margin: 0;
            padding: 20px 0;
        }
        .login-card {
            background: white; padding: 40px; border-radius: 15px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.2); width: 100%; max-width: 450px; margin: 20px;
        }
        
        /* --- CSS LOGO (VERSI FIX HP) --- */
        .login-logo { 
            width: 100%;           /* Lebar fleksibel */
            max-width: 120px;      /* Maksimal lebar agar tidak raksasa */
            height: auto;          /* Tinggi otomatis (agar bulat utuh) */
            object-fit: contain;   
            margin-bottom: 20px; 
            display: block;        
            margin-left: auto; 
            margin-right: auto;
        }

        .form-control { border-radius: 10px; padding: 12px; border: 1px solid #ddd; }
        .btn-success { background-color: #1B5E20; border: none; border-radius: 10px; padding: 12px; font-weight: bold; width: 100%; }
        .btn-success:hover { background-color: #2E7D32; }
        .admin-link { text-decoration: none; color: #6c757d; font-size: 0.85rem; margin-top: 15px; display: inline-block; transition: 0.3s; }
        .admin-link:hover { color: #1B5E20; font-weight: bold; }

        @media (max-width: 576px) {
            .login-card { padding: 30px 20px; margin: 15px; }
            .login-logo { max-width: 100px; } /* Sedikit lebih kecil di HP */
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="text-center">
            <img src="https://pt-kori-agung.elinktech.id/logo.jpeg" alt="Logo" class="login-logo">
            <h4 class="fw-bold text-success mb-1">Buku Tamu Digital</h4>
            <p class="text-muted small mb-4">Silakan isi data diri Anda untuk masuk</p>
        </div>
        
        <form method="POST" id="guestForm">
            <div class="mb-3">
                <label class="form-label fw-bold small text-secondary">No. WhatsApp / HP</label>
                <input type="number" id="wa_input" name="whatsapp" class="form-control" placeholder="Contoh: 081..." required>
                <div id="wa_status" class="form-text text-success" style="display:none; font-size: 0.8rem;">
                    <i class="bi bi-check-circle-fill"></i> Data ditemukan! Formulir terisi otomatis.
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold small text-secondary">Nama Lengkap</label>
                <input type="text" id="name_input" name="name" class="form-control" placeholder="Masukkan Nama Anda" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold small text-secondary">Asal Instansi / Sekolah</label>
                <input type="text" id="agency_input" name="agency" class="form-control" placeholder="Contoh: SDN 1 Singaraja" required>
            </div>
            
            <div class="mb-4">
                <label class="form-label fw-bold small text-secondary">Alamat</label>
                <textarea name="address" id="address_input" class="form-control" rows="2" placeholder="Alamat Singkat" required></textarea>
            </div>
            
            <button type="submit" name="login_guest" class="btn btn-success">
                MASUK KE KATALOG
            </button>
        </form>
        
        <div class="text-center mt-4 border-top pt-3">
            <a href="admin/index.php" class="admin-link">
                <i class="bi bi-shield-lock"></i> Login Administrator
            </a>
            <div class="mt-2 text-muted small" style="font-size: 0.7rem;">&copy; 2026 PT Kori Agung Material</div>
        </div>
    </div>

    <script>
        const waInput = document.getElementById('wa_input');
        const nameInput = document.getElementById('name_input');
        const agencyInput = document.getElementById('agency_input');
        const addressInput = document.getElementById('address_input');
        const statusMsg = document.getElementById('wa_status');

        waInput.addEventListener('keyup', function() {
            let phone = this.value;
            if(phone.length > 4) {
                let formData = new FormData();
                formData.append('check_phone', phone);
                fetch('index.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if(data.status === 'found') {
                        nameInput.value = data.name;
                        agencyInput.value = data.agency;
                        addressInput.value = data.address;
                        statusMsg.style.display = 'block';
                        nameInput.style.borderColor = '#198754';
                    } else {
                        statusMsg.style.display = 'none';
                        nameInput.style.borderColor = '#ddd';
                    }
                })
                .catch(err => console.log('Silent Err:', err));
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>