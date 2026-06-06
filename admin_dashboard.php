<?php
include 'koneksi.php';

// Pastikan session sudah dimulai di koneksi.php, jika belum uncomment baris di bawah:
// session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') { 
    header("Location: login.php"); 
    exit; 
}

// 1. LOGIKA HAPUS MOBIL AMAN DAN BERSIH (FIXED)
if (isset($_GET['hapus'])) {
    $id_mobil = (int)$_GET['hapus'];
    
    // Hubungkan transaksi secara berurutan: hapus data anak (penyewaan) dulu baru data induk (mobil)
    $hapus_riwayat = mysqli_query($conn, "DELETE FROM penyewaan WHERE id_mobil = $id_mobil");
    
    if ($hapus_riwayat) {
        $q = "DELETE FROM mobil WHERE id_mobil = $id_mobil";
        if (mysqli_query($conn, $q)) {
            echo "<script>alert('Mobil dan seluruh log riwayatnya berhasil dihapus dari sistem!'); window.location='admin_dashboard.php';</script>";
            exit;
        } else {
            echo "<script>alert('Gagal menghapus data mobil dari garasi.'); window.location='admin_dashboard.php';</script>";
            exit;
        }
    } else {
        echo "<script>alert('Gagal membersihkan log transaksi lama.'); window.location='admin_dashboard.php';</script>";
        exit;
    }
}

// 2. LOGIKA TAMBAH MOBIL
if (isset($_POST['simpan'])) {
    $nama_mobil = mysqli_real_escape_string($conn, $_POST['nama_mobil']);
    $stok = (int)$_POST['stok'];
    $kondisi = mysqli_real_escape_string($conn, $_POST['kondisi']);
    $harga = (int)$_POST['harga'];
    
    $nama_gambar = $_FILES['gambar']['name'];
    $tmp_name = $_FILES['gambar']['tmp_name'];
    
    // Pastikan folder assets/img/ sudah ada di server
    if (!empty($nama_gambar)) {
        move_uploaded_file($tmp_name, "assets/img/" . $nama_gambar);
    } else {
        $nama_gambar = 'default.jpg'; // Cadangan jika gambar kosong
    }

    $insert = "INSERT INTO mobil (nama_mobil, jumlah, kondisi, harga_sewa, gambar) 
               VALUES ('$nama_mobil', $stok, '$kondisi', $harga, '$nama_gambar')";
    mysqli_query($conn, $insert);
    header("Location: admin_dashboard.php");
    exit;
}

// 3. LOGIKA PROSES PENGEMBALIAN - OTOMATIS MENGEMBALIKAN STOK DENGAN PAS
if (isset($_POST['proses_kembali'])) {
    $id_mobil_target = (int)$_POST['id_mobil'];
    $id_user_target  = (int)$_POST['id_user'];
    $total_denda     = (int)$_POST['total_denda'];
    $qty_sewa        = (int)$_POST['jumlah_sewa']; 
    $kondisi_kembali = mysqli_real_escape_string($conn, $_POST['kondisi_kembali']); // Menangkap data kondisi baru dari modal
    $tgl_kembali     = date('Y-m-d'); 

    // Update status sewa, denda, dan KONDISI BARANG untuk user dan mobil yang tepat
    $update_sewa = "UPDATE penyewaan SET 
                    tanggal_kembali_asli = '$tgl_kembali', 
                    total_denda = $total_denda, 
                    status_sewa = 'Dikembalikan',
                    kondisi_kembali = '$kondisi_kembali' 
                    WHERE id_user = $id_user_target 
                    AND id_mobil = $id_mobil_target 
                    AND status_sewa = 'Disewa' 
                    LIMIT 1";
    
    if (mysqli_query($conn, $update_sewa)) {
        // Otomatis mengembalikan jumlah stok ke tabel mobil sesuai unit yang disewa
        mysqli_query($conn, "UPDATE mobil SET jumlah = jumlah + $qty_sewa WHERE id_mobil = $id_mobil_target");
        echo "<script>alert('Berhasil menerima unit! Kondisi dicatat sebagai [$kondisi_kembali]. Stok armada otomatis kembali ke garasi.'); window.location='admin_dashboard.php';</script>";
        exit;
    }
}

// Ambil data mobil beserta statusnya
$mobil = mysqli_query($conn, "SELECT *, status_mobil(jumlah) AS status FROM mobil");

// Ambil data log transaksi aman tanpa menggunakan id_penyewaan yang memicu error
$log = mysqli_query($conn, "SELECT p.*, u.nama, m.nama_mobil 
                            FROM penyewaan p 
                            JOIN user u ON p.id_user = u.id_user 
                            JOIN mobil m ON p.id_mobil = m.id_mobil 
                            ORDER BY p.tanggal_sewa DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - WheelRent</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .navbar-dark { background-color: #1e293b; }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">⚙️ WheelRent Admin</a>
            <div class="d-flex gap-2">
                <a href="laporan.php" class="btn btn-light btn-sm fw-semibold">📊 Laporan Pendapatan</a>
                <a href="logout.php" class="btn btn-danger btn-sm fw-semibold">Keluar</a>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        <div class="row g-4">
            
            <div class="col-lg-4">
                <div class="card p-4 bg-white shadow-sm">
                    <h5 class="fw-bold mb-3">➕ Tambah Armada</h5>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Mobil</label>
                            <input type="text" name="nama_mobil" class="form-control" required placeholder="Contoh: Civic">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Stok Unit</label>
                                <input type="number" name="stok" class="form-control" value="1" min="0" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Kondisi</label>
                                <input type="text" name="kondisi" class="form-control" value="Baik" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Harga Sewa / Hari</label>
                            <input type="number" name="harga" class="form-control" required placeholder="Rp">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Foto Kendaraan</label>
                            <input type="file" name="gambar" class="form-control" required>
                        </div>
                        <button type="submit" name="simpan" class="btn btn-primary w-100 fw-semibold">Simpan ke Garasi</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-8">
                
                <div class="card p-4 bg-white shadow-sm mb-4">
                    <h5 class="fw-bold mb-3">📋 Daftar Mobil Tersedia</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-dark small text-uppercase">
                                <tr>
                                    <th>Visual</th>
                                    <th>Nama</th>
                                    <th>Stok</th>
                                    <th>Status</th>
                                    <th>Harga</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($m = mysqli_fetch_assoc($mobil)): ?>
                                <tr>
                                    <td>
                                        <img src="assets/img/<?= htmlspecialchars($m['gambar']); ?>" class="rounded" style="width: 60px; height: 40px; object-fit: cover;" alt="Mobil" onerror="this.src='https://placehold.co/60x40?text=Mobil'">
                                    </td>
                                    <td><strong><?= htmlspecialchars($m['nama_mobil']); ?></strong></td>
                                    <td><span class="badge bg-light text-dark border"><?= $m['jumlah']; ?> unit</span></td>
                                    <td><span class="badge <?= $m['status']=='Tersedia'?'bg-success':'bg-danger'; ?>"><?= htmlspecialchars($m['status']); ?></span></td>
                                    <td class="text-primary fw-bold">Rp <?= number_format($m['harga_sewa']); ?></td>
                                    <td>
                                        <a href="admin_dashboard.php?hapus=<?= $m['id_mobil']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Hapus mobil beserta riwayatnya?')">Hapus</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card p-4 bg-white shadow-sm">
                    <h5 class="fw-bold mb-3">🔄 Live Log Transaksi Penyewaan</h5>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle small mb-0">
                            <thead class="table-dark text-uppercase small">
                                <tr>
                                    <th>Pelanggan</th>
                                    <th>Kendaraan</th>
                                    <th>Qty</th>
                                    <th>Tgl Pinjam</th>
                                    <th>Denda</th>
                                    <th>Kondisi</th>
                                    <th>Status</th>
                                    <th class="text-center">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while($l = mysqli_fetch_assoc($log)): 
                                ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($l['nama']); ?></strong></td>
                                    <td><?= htmlspecialchars($l['nama_mobil']); ?></td>
                                    <td><span class="badge bg-secondary text-white"><?= $l['jumlah_sewa']; ?> Unit</span></td>
                                    <td><?= $l['tanggal_sewa']; ?></td>
                                    <td class="fw-bold <?= $l['total_denda'] > 0 ? 'text-danger' : 'text-success'; ?>">
                                        Rp <?= number_format($l['total_denda']); ?>
                                    </td>
                                    
                                    <td>
                                        <?php if($l['status_sewa'] == 'Dikembalikan'): ?>
                                            <span class="badge <?= ($l['kondisi_kembali'] ?? 'Baik') == 'Baik' ? 'bg-success' : 'bg-danger'; ?>">
                                                <?= htmlspecialchars($l['kondisi_kembali'] ?? 'Baik'); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                    
                                    <td>
                                        <span class="badge <?= $l['status_sewa']=='Disewa'?'bg-warning text-dark':'bg-success'; ?>">
                                            <?= htmlspecialchars($l['status_sewa']); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if($l['status_sewa'] == 'Disewa'): ?>
                                            <button type="button" class="btn btn-success btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalKembali<?= $no; ?>">
                                                💰 Terima Unit
                                            </button>

                                            <div class="modal fade" id="modalKembali<?= $no; ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-success text-white">
                                                            <h5 class="modal-title fw-bold">Pengembalian Unit</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-close="modal"></button>
                                                        </div>
                                                        <form method="POST">
                                                            <input type="hidden" name="id_mobil" value="<?= $l['id_mobil']; ?>">
                                                            <input type="hidden" name="id_user" value="<?= $l['id_user']; ?>">
                                                            <input type="hidden" name="jumlah_sewa" value="<?= $l['jumlah_sewa']; ?>">
                                                            
                                                            <div class="modal-body text-start text-dark">
                                                                <p class="mb-2">Pelanggan: <strong><?= htmlspecialchars($l['nama']); ?></strong></p>
                                                                <p class="mb-2">Unit Mobil: <strong><?= htmlspecialchars($l['nama_mobil']); ?></strong></p>
                                                                <p class="mb-3">Jumlah Sewa: <strong><?= $l['jumlah_sewa']; ?> Unit</strong></p>
                                                                <hr>
                                                                
                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-bold text-secondary">Masukkan Nominal Denda (Rp)</label>
                                                                    <input type="number" name="total_denda" class="form-control form-control-lg text-danger fw-bold" value="0" min="0" required>
                                                                </div>

                                                                <div class="mb-3">
                                                                    <label class="form-label small fw-bold text-secondary">Kondisi Kendaraan Saat Kembali</label>
                                                                    <select name="kondisi_kembali" class="form-select form-select-lg fw-semibold" required>
                                                                        <option value="Baik" class="text-success">🟢 Baik (Siap Sewa Kembali)</option>
                                                                        <option value="Rusak" class="text-danger">🔴 Rusak (Butuh Perbaikan)</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer bg-light">
                                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-close="modal">Batal</button>
                                                                <button type="submit" name="proses_kembali" class="btn btn-success btn-sm fw-semibold">Simpan & Selesai</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-light text-muted border" disabled>✓ Selesai</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php 
                                $no++;
                                endwhile; 
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>