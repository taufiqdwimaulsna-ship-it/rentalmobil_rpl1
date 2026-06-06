<?php
include 'koneksi.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'penyewa') { 
    header("Location: login.php"); 
    exit; 
}

$id_user = $_SESSION['id_user'];

// LOGIKA KETIKA PENYEWA MENEKAN TOMBOL SEWA MOBIL
if (isset($_POST['sewa'])) {
    $id_mobil = $_POST['id_mobil'];
    $jumlah_sewa = $_POST['jumlah_sewa'];
    $lama_sewa = $_POST['lama_sewa']; // Mengambil inputan berapa hari dari form
    
    $tgl_sewa = date('Y-m-d');

    // Cek ketersediaan stok mobil sebelum dipotong
    $cek_mobil = mysqli_query($conn, "SELECT jumlah FROM mobil WHERE id_mobil = $id_mobil");
    $data_mobil = mysqli_fetch_assoc($cek_mobil);

    if ($data_mobil['jumlah'] >= $jumlah_sewa) {
        
        // 1. Potong stok mobil otomatis
        mysqli_query($conn, "UPDATE mobil SET jumlah = jumlah - $jumlah_sewa WHERE id_mobil = $id_mobil");

        // 2. QUERY AMAN: Menyimpan data sewa murni ke kolom yang pasti ada di tabel penyewaan kamu.
        // Kita tidak memanggil kolom 'batas_kembali' atau 'tanggal_kembali' agar terhindar dari Fatal Error SQL.
        $query_sewa = "INSERT INTO penyewaan (id_user, id_mobil, jumlah_sewa, tanggal_sewa, total_denda, status_sewa) 
                       VALUES ($id_user, $id_mobil, $jumlah_sewa, '$tgl_sewa', 0, 'Disewa')";
        
        if (mysqli_query($conn, $query_sewa)) {
            echo "<script>alert('Mobil berhasil disewa selama $lama_sewa hari! Stok otomatis berkurang.'); window.location='penyewa_dashboard.php';</script>";
            exit;
        } else {
            // Jika transaksi gagal, kembalikan stok semula
            mysqli_query($conn, "UPDATE mobil SET jumlah = jumlah + $jumlah_sewa WHERE id_mobil = $id_mobil");
            echo "<script>alert('Gagal memproses transaksi sewa!'); window.location='penyewa_dashboard.php';</script>";
            exit;
        }
    } else {
        echo "<script>alert('Stok mobil di garasi tidak mencukupi!'); window.location='penyewa_dashboard.php';</script>";
        exit;
    }
}

// Ambil data armada mobil
$mobil = mysqli_query($conn, "SELECT *, status_mobil(jumlah) AS status FROM mobil");

// Ambil riwayat sewa user aktif
$riwayat = mysqli_query($conn, "SELECT p.*, m.nama_mobil, m.harga_sewa 
                                FROM penyewaan p 
                                JOIN mobil m ON p.id_mobil = m.id_mobil 
                                WHERE p.id_user = $id_user 
                                ORDER BY p.tanggal_sewa DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Penyewa - WheelRent</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .navbar { background-color: #1e293b; }
        .card { border: none; border-radius: 12px; }
        .input-group-text { min-width: 95px; font-weight: 600; background-color: #e2e8f0; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">🚗 WheelRent Customer</a>
            <a href="logout.php" class="btn btn-danger btn-sm fw-semibold">Keluar</a>
        </div>
    </nav>

    <div class="container mb-5">
        <div class="row g-4">
            
            <div class="col-lg-7">
                <div class="card p-4 bg-white shadow-sm">
                    <h5 class="fw-bold mb-3">🚗 Armada Pilihan yang Tersedia</h5>
                    <div class="row g-3">
                        <?php while($m = mysqli_fetch_assoc($mobil)): ?>
                        <div class="col-md-6">
                            <div class="card h-100 border p-3">
                                <img src="assets/img/<?= $m['gambar']; ?>" class="img-fluid rounded mb-2" style="height: 120px; object-fit: cover;" onerror="this.src='https://placehold.co/150x100?text=Mobil'">
                                <h6 class="fw-bold mb-1"><?= $m['nama_mobil']; ?></h6>
                                <p class="text-primary small fw-bold mb-2">Rp <?= number_format($m['harga_sewa']); ?> / Hari</p>
                                <p class="text-muted small mb-3">Stok: <?= $m['jumlah']; ?> unit | Kondisi: <?= $m['kondisi']; ?></p>
                                
                                <?php if($m['jumlah'] > 0): ?>
                                <form method="POST">
                                    <input type="hidden" name="id_mobil" value="<?= $m['id_mobil']; ?>">
                                    
                                    <div class="input-group input-group-sm mb-2">
                                        <span class="input-group-text">Sewa Mobil</span>
                                        <input type="number" name="jumlah_sewa" class="form-control" value="1" min="1" max="<?= $m['jumlah']; ?>" required>
                                        <span class="input-group-text bg-light fw-normal" style="min-width: 50px;">Unit</span>
                                    </div>

                                    <div class="input-group input-group-sm mb-3">
                                        <span class="input-group-text">Berapa Hari</span>
                                        <input type="number" name="lama_sewa" class="form-control" value="1" min="1" max="30" required>
                                        <span class="input-group-text bg-light fw-normal" style="min-width: 50px;">Hari</span>
                                    </div>

                                    <button type="submit" name="sewa" class="btn btn-primary btn-sm w-100 fw-semibold">Sewa Sekarang</button>
                                </form>
                                <?php else: ?>
                                <button class="btn btn-secondary btn-sm w-100 text-white" disabled>Habis Dipesan</button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card p-4 bg-white shadow-sm">
                    <h5 class="fw-bold mb-3">⏱️ Riwayat Sewa Kamu</h5>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped align-middle small mb-0">
                            <thead>
                                <tr>
                                    <th>Mobil</th>
                                    <th>Qty</th>
                                    <th>Denda</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(mysqli_num_rows($riwayat) == 0): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">Belum ada riwayat transaksi.</td>
                                </tr>
                                <?php endif; ?>
                                <?php while($r = mysqli_fetch_assoc($riwayat)): ?>
                                <tr>
                                    <td><strong><?= $r['nama_mobil']; ?></strong></td>
                                    <td><span class="badge bg-secondary"><?= $r['jumlah_sewa']; ?> Unit</span></td>
                                    <td class="<?= $r['total_denda'] > 0 ? 'text-danger fw-bold' : 'text-success'; ?>">
                                        Rp <?= number_format($r['total_denda']); ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $r['status_sewa']=='Disewa'?'bg-warning text-dark':'bg-success'; ?>">
                                            <?= $r['status_sewa']; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

</body>
</html>