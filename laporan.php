<?php
include 'koneksi.php';
if ($_SESSION['role'] != 'admin') { header("Location: login.php"); exit; }

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date   = $_GET['end_date'] ?? date('Y-m-t');

$query = "SELECT p.*, u.nama, m.nama_mobil, m.harga_sewa 
          FROM penyewaan p 
          JOIN user u ON p.id_user=u.id_user 
          JOIN mobil m ON p.id_mobil=m.id_mobil
          WHERE p.tanggal_sewa BETWEEN '$start_date' AND '$end_date'";

$data = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pendapatan - WheelRent</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar-custom { background: linear-gradient(135deg, #212529, #343a40); color: white; }
        .card { border: none; border-radius: 12px; }
        .table-container { background: white; border-radius: 12px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
    </style>
</head>
<body>

    <nav class="navbar navbar-custom shadow-sm mb-4">
        <div class="container py-2">
            <span class="navbar-brand mb-0 h1 text-white">📊 WheelRent <span class="fw-light">Laporan</span></span>
            <div>
                <a href="admin_dashboard.php" class="btn btn-light btn-sm fw-semibold text-dark shadow-sm">⬅️ Kembali ke Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        
        <div class="card shadow-sm p-4 bg-white mb-4">
            <h5 class="fw-bold text-dark mb-3">🔍 Filter Periode Transaksi</h5>
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Dari Tanggal</label>
                    <input type="date" name="start_date" class="form-control" value="<?= $start_date; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Sampai Tanggal</label>
                    <input type="date" name="end_date" class="form-control" value="<?= $end_date; ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold py-2 shadow-sm">Filter Laporan</button>
                </div>
            </form>
        </div>

        <?php 
        $grand_denda = 0;
        $total_baris = mysqli_num_rows($data);
        
        // Simpan data ke array sementara agar query bisa di-looping tanpa merusak visual tabel di bawah
        $rows_data = [];
        if($total_baris > 0) {
            while($r = mysqli_fetch_assoc($data)) {
                $grand_denda += $r['total_denda'];
                $rows_data[] = $r;
            }
        }
        ?>

        <div class="row mb-4">
            <div class="col-md-6 col-lg-4">
                <div class="card bg-white shadow-sm p-3 d-flex flex-row align-items-center justify-content-between border-start border-danger border-4">
                    <div>
                        <h6 class="text-muted text-uppercase small mb-1 fw-bold">Total Denda Terkumpul</h6>
                        <h3 class="mb-0 fw-bold text-danger">Rp <?= number_format($grand_denda); ?></h3>
                    </div>
                    <div class="fs-2 text-danger">💰</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-4">
                <div class="card bg-white shadow-sm p-3 d-flex flex-row align-items-center justify-content-between border-start border-primary border-4">
                    <div>
                        <h6 class="text-muted text-uppercase small mb-1 fw-bold">Jumlah Transaksi Periode Ini</h6>
                        <h3 class="mb-0 fw-bold text-primary"><?= $total_baris; ?> <span class="fs-6 fw-normal text-muted">Data</span></h3>
                    </div>
                    <div class="fs-2 text-primary">📈</div>
                </div>
            </div>
        </div>

        <div class="table-container shadow-sm">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark mb-0">📋 Rincian Transaksi Penyewaan</h5>
                <span class="badge bg-light text-dark border px-3 py-2 small text-muted">Periode: <strong><?= date('d M Y', strtotime($start_date)); ?></strong> s/d <strong><?= date('d M Y', strtotime($end_date)); ?></strong></span>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark small text-uppercase">
                        <tr>
                            <th>Nama Pelanggan</th>
                            <th>Unit Armada</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Pengembalian</th>
                            <th>Denda</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($total_baris > 0): ?>
                            <?php foreach($rows_data as $row): ?>
                            <tr>
                                <td><strong><?= $row['nama']; ?></strong></td>
                                <td><span class="text-dark fw-semibold"><?= $row['nama_mobil']; ?></span> <span class="text-muted small">(<?= $row['jumlah_sewa']; ?> Unit)</span></td>
                                <td><span class="small text-muted"><?= $row['tanggal_sewa']; ?></span></td>
                                <td>
                                    <?php if($row['tanggal_kembali_asli']): ?>
                                        <span class="small fw-semibold text-dark"><?= $row['tanggal_kembali_asli']; ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small italic">⏳ Belum Dikembalikan</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="<?= $row['total_denda'] > 0 ? 'text-danger fw-bold' : 'text-success'; ?>">
                                        Rp <?= number_format($row['total_denda']); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill <?= $row['status_sewa']=='Disewa' ? 'bg-warning-subtle text-warning border border-warning-subtle' : 'bg-success-subtle text-success border border-success-subtle'; ?> px-3 py-1.5">
                                        <?= $row['status_sewa']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada transaksi pada periode tanggal ini.</td></tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr class="align-middle">
                            <td colspan="4" class="text-end fw-bold text-dark">Total Pendapatan Denda Terfilter:</td>
                            <td colspan="2" class="text-danger fs-5 fw-bold">Rp <?= number_format($grand_denda); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

    </div>

</body>
</html>