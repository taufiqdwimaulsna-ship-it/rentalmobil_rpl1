<?php
include 'koneksi.php';

$sukses = $gagal = "";

if (isset($_POST['register'])) {
    $nama     = mysqli_real_escape_string($conn, $_POST['nama']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    $konfirmasi_password = $_POST['konfirmasi_password'];

    // 1. Validasi apakah password dan konfirmasi password cocok
    if ($password !== $konfirmasi_password) {
        $gagal = "Konfirmasi password tidak cocok!";
    } else {
        // 2. Cek apakah username sudah pernah terdaftar
        $cek_user = mysqli_query($conn, "SELECT * FROM user WHERE username = '$username'");
        if (mysqli_num_rows($cek_user) > 0) {
            $gagal = "Username sudah digunakan, silakan pilih username lain!";
        } else {
            // 3. Enkripsi password demi keamanan database
            $password_aman = password_hash($password, PASSWORD_DEFAULT);
            
            // 4. Masukkan data ke database dengan role otomatis 'penyewa'
            $query = "INSERT INTO user (nama, username, password, role) VALUES ('$nama', '$username', '$password_aman', 'penyewa')";
            
            if (mysqli_query($conn, $query)) {
                $sukses = "Pendaftaran berhasil! Silakan <a href='login.php' class='fw-bold text-decoration-none'>Login di sini</a>.";
            } else {
                $gagal = "Terjadi kesalahan saat mendaftar.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Baru - WheelRent</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { 
            background: linear-gradient(135deg, #1f2937, #111827); 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        .card-register {
            border: none;
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
        }
        .btn-register {
            background: linear-gradient(135deg, #10b981, #059669);
            border: none;
            font-weight: 600;
            padding: 10px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn-register:hover {
            background: linear-gradient(135deg, #059669, #047857);
            transform: translateY(-1px);
        }
        .form-control {
            border-radius: 8px;
            padding: 9px 12px;
            border: 1px solid #d1d5db;
        }
        .form-control:focus {
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
            border-color: #10b981;
        }
        .brand-icon {
            font-size: 2.3rem;
            margin-bottom: 5px;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center py-5">

<div class="container">
    <div class="card card-register mx-auto p-2" style="max-width: 460px;">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <div class="brand-icon">📝</div>
                <h4 class="fw-bold text-dark mb-1">Daftar Akun Penyewa</h4>
                <p class="text-muted small">Buat akun Anda untuk mulai menjelajahi katalog armada</p>
            </div>
            
            <?php if($sukses != ""): ?>
                <div class="alert alert-success d-flex align-items-center small py-2.5 border-0 shadow-sm mb-4" role="alert">
                    <div>🎉 <?= $sukses; ?></div>
                </div>
            <?php endif; ?>
            
            <?php if($gagal != ""): ?>
                <div class="alert alert-danger d-flex align-items-center small py-2.5 border-0 shadow-sm mb-4" role="alert">
                    <div>⚠️ <?= $gagal; ?></div>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" placeholder="Masukkan nama lengkap Anda" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Buat username unik baru" autocomplete="off" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Buat password minimal 6 karakter" required>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-semibold text-secondary">Konfirmasi Password</label>
                    <input type="password" name="konfirmasi_password" class="form-control" placeholder="Ulangi password Anda" required>
                </div>
                
                <button type="submit" name="register" class="btn btn-success btn-register w-100 text-white shadow-sm mb-3">Daftar Sekarang</button>
                
                <div class="text-center mt-3">
                    <span class="small text-muted">Sudah punya akun? <a href="login.php" class="text-success fw-semibold text-decoration-none">Login di sini</a></span>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>