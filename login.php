<?php
include 'koneksi.php';

$error = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $query = "SELECT * FROM user WHERE username='$username'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        
        // Mendukung password_hash (hasil register baru) maupun plain text biasa (untuk akun dummy)
        if (password_verify($password, $row['password']) || $password === $row['password']) {
            $_SESSION['id_user']  = $row['id_user'];
            $_SESSION['nama']     = $row['nama'];
            $_SESSION['role']     = $row['role'];

            if ($row['role'] == 'admin') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: penyewa_dashboard.php");
            }
            exit;
        }
    }
    $error = "Username atau Password salah!";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - WheelRent</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { 
            background: linear-gradient(135deg, #1f2937, #111827); 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            height: 100vh;
        }
        .card-login {
            border: none;
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            border: none;
            font-weight: 600;
            padding: 10px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            transform: translateY(-1px);
        }
        .form-control {
            border-radius: 8px;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
        }
        .form-control:focus {
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
            border-color: #2563eb;
        }
        .brand-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center">

<div class="container">
    <div class="card card-login mx-auto p-2" style="max-width: 420px;">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <div class="brand-icon">🚗</div>
                <h4 class="fw-bold text-dark mb-1">WheelRent</h4>
                <p class="text-muted small">Silakan masuk untuk mengelola atau menyewa armada</p>
            </div>
            
            <?php if($error != ""): ?>
                <div class="alert alert-danger d-flex align-items-center small py-2.5 border-0 shadow-sm mb-4" role="alert">
                    <div>⚠️ <?= $error; ?></div>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Masukkan username Anda" autocomplete="off" required>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-semibold text-secondary">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Masukkan password Anda" required>
                </div>
                
                <button type="submit" name="login" class="btn btn-primary btn-login w-100 text-white shadow-sm mb-3">Masuk Sekarang</button>
                
                <div class="text-center mt-3">
                    <span class="small text-muted">Belum punya akun? <a href="register.php" class="text-primary fw-semibold text-decoration-none">Daftar Akun Baru</a></span>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>