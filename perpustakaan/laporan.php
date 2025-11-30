<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];      // ← tambahkan
$role = $user['role'];          // ← tambahkan

// ...kode berikutnya (query, logic, dst)


// Minimal pengelola & admin untuk lihat semua laporan
if ($user['role'] === 'user') {
    die('Akses ditolak. Hanya admin/pengelola yang dapat melihat laporan.');
}

// Buku favorit
$sql_favorit = "SELECT b.judul, b.pengarang, COUNT(p.id) AS total_pinjam
                FROM peminjaman p
                JOIN buku b ON p.id_buku = b.id
                GROUP BY p.id_buku
                ORDER BY total_pinjam DESC
                LIMIT 10";
$favorit = mysqli_query($koneksi, $sql_favorit);

// Keterlambatan
$sql_terlambat = "SELECT p.*, b.judul, u.nama_lengkap,
                  DATEDIFF(p.tanggal_kembali, p.tanggal_jatuh_tempo) AS hari_terlambat
                  FROM peminjaman p
                  JOIN buku b ON p.id_buku = b.id
                  JOIN users u ON p.id_user = u.id
                  WHERE p.status = 'terlambat'";
$terlambat = mysqli_query($koneksi, $sql_terlambat);

// Status peminjaman
$status = [
    'dipinjam'    => 0,
    'dikembalikan'=> 0,
    'terlambat'   => 0,
];
$sql_status = "SELECT status, COUNT(*) AS total FROM peminjaman GROUP BY status";
$res_status = mysqli_query($koneksi, $sql_status);
if ($res_status) {
    while ($row = mysqli_fetch_assoc($res_status)) {
        $status[$row['status']] = $row['total'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Peminjaman - Sistem Informasi Peminjaman Buku</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-left">
        <!-- Logo + judul PERPUSTAKAAN DIGITAL yang jadi tombol -->
        <button type="button" class="brand-toggle" id="sidebarBrandToggle">
            <div class="brand-logo-circle"></div>
            <div class="brand-text">
                <div class="brand-label">PERPUSTAKAAN DIGITAL</div>
                <div class="brand-title">Sistem Informasi Peminjaman Buku</div>
            </div>
        </button>
    </div>

    <div class="topbar-right">
        <span class="topbar-user-name">
            <i class="fa-solid fa-circle-user"></i>
            <?php echo htmlspecialchars($user['nama_lengkap']); ?>
        </span>
        <span class="topbar-role-pill">
            <i class="fa-solid fa-shield-halved"></i> <?php echo $role; ?>
        </span>
        <a href="logout.php" class="btn btn-sm btn-outline">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
    </div>
</header>



<div class="layout">
    <aside class="sidebar">
        <div class="sidebar-brand">Perpustakaan</div>
        <nav class="sidebar-nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="buku.php">Data Buku</a>
            <a href="anggota.php">Data Anggota</a>
            <a href="peminjaman.php">Peminjaman</a>
            <a href="laporan.php" class="active">Laporan</a>
        </nav>
    </aside>

    <main class="content">
        <h1>Laporan Peminjaman</h1>

        <!-- Ringkasan Status -->
        <div class="grid grid-3">
            <div class="card stat-card">
                <div class="stat-label">Sedang Dipinjam</div>
                <div class="stat-value"><?php echo $status['dipinjam']; ?></div>
            </div>
            <div class="card stat-card">
                <div class="stat-label">Dikembalikan</div>
                <div class="stat-value"><?php echo $status['dikembalikan']; ?></div>
            </div>
            <div class="card stat-card">
                <div class="stat-label">Terlambat</div>
                <div class="stat-value"><?php echo $status['terlambat']; ?></div>
            </div>
        </div>

        <!-- Buku Favorit -->
        <div class="card mt-20">
            <h2>Buku Favorit (Paling Sering Dipinjam)</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul</th>
                        <th>Pengarang</th>
                        <th>Total Dipinjam</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    $no = 1;
                    if ($favorit && mysqli_num_rows($favorit) > 0):
                        while ($row = mysqli_fetch_assoc($favorit)):
                    ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($row['judul']); ?></td>
                            <td><?php echo htmlspecialchars($row['pengarang']); ?></td>
                            <td><?php echo $row['total_pinjam']; ?></td>
                        </tr>
                    <?php
                        endwhile;
                    else:
                    ?>
                        <tr>
                            <td colspan="4" class="text-center">Belum ada data peminjaman.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Keterlambatan -->
        <div class="card mt-20">
            <h2>Laporan Keterlambatan</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                    <tr>
                        <th>No</th>
                        <th>Anggota</th>
                        <th>Buku</th>
                        <th>Tgl Pinjam</th>
                        <th>Jatuh Tempo</th>
                        <th>Tgl Kembali</th>
                        <th>Hari Terlambat</th>
                        <th>Denda</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    $no = 1;
                    if ($terlambat && mysqli_num_rows($terlambat) > 0):
                        while ($row = mysqli_fetch_assoc($terlambat)):
                    ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                            <td><?php echo htmlspecialchars($row['judul']); ?></td>
                            <td><?php echo $row['tanggal_pinjam']; ?></td>
                            <td><?php echo $row['tanggal_jatuh_tempo']; ?></td>
                            <td><?php echo $row['tanggal_kembali']; ?></td>
                            <td><?php echo $row['hari_terlambat']; ?> hari</td>
                            <td>Rp <?php echo number_format($row['denda'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php
                        endwhile;
                    else:
                    ?>
                        <tr>
                            <td colspan="8" class="text-center">Belum ada data keterlambatan.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<script src="assets/js/script.js"></script>
</body>
</html>
