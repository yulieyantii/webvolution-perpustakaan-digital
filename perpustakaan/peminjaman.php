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


// Hanya admin & pengelola yang boleh mengelola peminjaman
if ($user['role'] === 'user') {
    die('Akses ditolak. Hanya admin/pengelola yang dapat mengelola peminjaman.');
}

$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : 'list';

function hitung_denda($tgl_jatuh_tempo, $tgl_kembali, $tarifPerHari = 1000) {
    $jatuh = strtotime($tgl_jatuh_tempo);
    $kembali = strtotime($tgl_kembali);
    if ($kembali <= $jatuh) {
        return 0;
    }
    $selisihHari = floor(($kembali - $jatuh) / (60 * 60 * 24));
    return $selisihHari * $tarifPerHari;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Peminjaman - Sistem Informasi Peminjaman Buku</title>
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
            <a href="peminjaman.php" class="active">Peminjaman</a>
            <a href="laporan.php">Laporan</a>
        </nav>
    </aside>

    <main class="content">
        <h1>Peminjaman & Pengembalian</h1>

        <?php if ($aksi === 'tambah'): ?>

            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $id_user          = (int) $_POST['id_user'];
                $id_buku          = (int) $_POST['id_buku'];
                $tanggal_pinjam   = mysqli_real_escape_string($koneksi, $_POST['tanggal_pinjam']);
                $tanggal_jatuh    = mysqli_real_escape_string($koneksi, $_POST['tanggal_jatuh_tempo']);

                // cek stok
                $cekBuku = mysqli_query($koneksi, "SELECT stok FROM buku WHERE id = $id_buku");
                $buku    = mysqli_fetch_assoc($cekBuku);
                if (!$buku || $buku['stok'] <= 0) {
                    echo '<div class="alert alert-danger">Stok buku kosong.</div>';
                } else {
                    // simpan peminjaman
                    $sql = "INSERT INTO peminjaman (id_user, id_buku, tanggal_pinjam, tanggal_jatuh_tempo, status)
                            VALUES ($id_user, $id_buku, '$tanggal_pinjam', '$tanggal_jatuh', 'dipinjam')";
                    if (mysqli_query($koneksi, $sql)) {
                        // kurangi stok
                        mysqli_query($koneksi, "UPDATE buku SET stok = stok - 1 WHERE id = $id_buku");
                        echo '<div class="alert alert-success">Peminjaman berhasil disimpan.</div>';
                    } else {
                        echo '<div class="alert alert-danger">Gagal menyimpan peminjaman.</div>';
                    }
                }
            }

            $anggota = mysqli_query($koneksi, "SELECT id, nama_lengkap FROM users WHERE role = 'user' ORDER BY nama_lengkap ASC");
            $buku    = mysqli_query($koneksi, "SELECT id, judul, stok FROM buku ORDER BY judul ASC");
            ?>

            <div class="card">
                <h2>Tambah Peminjaman</h2>
                <form method="post">
                    <div class="form-group">
                        <label>Anggota (Peminjam)</label>
                        <select name="id_user" required>
                            <option value="">-- Pilih Anggota --</option>
                            <?php while ($a = mysqli_fetch_assoc($anggota)): ?>
                                <option value="<?php echo $a['id']; ?>">
                                    <?php echo htmlspecialchars($a['nama_lengkap']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Buku</label>
                        <select name="id_buku" required>
                            <option value="">-- Pilih Buku --</option>
                            <?php while ($b = mysqli_fetch_assoc($buku)): ?>
                                <option value="<?php echo $b['id']; ?>">
                                    <?php echo htmlspecialchars($b['judul']); ?> (Stok: <?php echo $b['stok']; ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Pinjam</label>
                        <input type="date" name="tanggal_pinjam" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Jatuh Tempo</label>
                        <input type="date" name="tanggal_jatuh_tempo" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="peminjaman.php" class="btn btn-secondary">Kembali</a>
                </form>
            </div>

        <?php elseif ($aksi === 'kembali' && isset($_GET['id'])): ?>

            <?php
            $id = (int) $_GET['id'];
            $q  = mysqli_query($koneksi, "SELECT p.*, b.judul, u.nama_lengkap
                                          FROM peminjaman p
                                          JOIN buku b ON p.id_buku = b.id
                                          JOIN users u ON p.id_user = u.id
                                          WHERE p.id = $id");
            if (!$q || mysqli_num_rows($q) === 0) {
                echo '<div class="alert alert-danger">Data peminjaman tidak ditemukan.</div>';
            } else {
                $pinjam = mysqli_fetch_assoc($q);

                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $tanggal_kembali = mysqli_real_escape_string($koneksi, $_POST['tanggal_kembali']);
                    $denda = hitung_denda($pinjam['tanggal_jatuh_tempo'], $tanggal_kembali, 1000);
                    $status = ($denda > 0) ? 'terlambat' : 'dikembalikan';

                    $sql = "UPDATE peminjaman SET 
                                tanggal_kembali = '$tanggal_kembali',
                                denda = $denda,
                                status = '$status'
                            WHERE id = $id";
                    if (mysqli_query($koneksi, $sql)) {
                        // kembalikan stok
                        mysqli_query($koneksi, "UPDATE buku SET stok = stok + 1 WHERE id = ".$pinjam['id_buku']);
                        echo '<div class="alert alert-success">Pengembalian berhasil disimpan. Denda: Rp '.number_format($denda, 0, ',', '.').'</div>';
                        // refresh data
                        $q  = mysqli_query($koneksi, "SELECT p.*, b.judul, u.nama_lengkap
                                            FROM peminjaman p
                                            JOIN buku b ON p.id_buku = b.id
                                            JOIN users u ON p.id_user = u.id
                                            WHERE p.id = $id");
                        $pinjam = mysqli_fetch_assoc($q);
                    } else {
                        echo '<div class="alert alert-danger">Gagal menyimpan pengembalian.</div>';
                    }
                }
            ?>
            <div class="card">
                <h2>Proses Pengembalian</h2>
                <p><strong>Anggota:</strong> <?php echo htmlspecialchars($pinjam['nama_lengkap']); ?></p>
                <p><strong>Buku:</strong> <?php echo htmlspecialchars($pinjam['judul']); ?></p>
                <p><strong>Tanggal Pinjam:</strong> <?php echo $pinjam['tanggal_pinjam']; ?>, 
                   <strong>Jatuh Tempo:</strong> <?php echo $pinjam['tanggal_jatuh_tempo']; ?></p>

                <form method="post">
                    <div class="form-group">
                        <label>Tanggal Kembali</label>
                        <input type="date" name="tanggal_kembali" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan Pengembalian</button>
                    <a href="peminjaman.php" class="btn btn-secondary">Kembali</a>
                </form>
            </div>
            <?php } ?>

        <?php else: ?>

            <!-- LIST PEMINJAMAN -->
            <div class="card">
                <div class="card-header-between">
                    <h2>Daftar Peminjaman</h2>
                    <a href="peminjaman.php?aksi=tambah" class="btn btn-primary">+ Tambah Peminjaman</a>
                </div>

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
                            <th>Status</th>
                            <th>Denda</th>
                            <th>Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $no = 1;
                        $sql = "SELECT p.*, b.judul, u.nama_lengkap
                                FROM peminjaman p
                                JOIN buku b ON p.id_buku = b.id
                                JOIN users u ON p.id_user = u.id
                                ORDER BY p.tanggal_pinjam DESC";
                        $res = mysqli_query($koneksi, $sql);
                        if ($res && mysqli_num_rows($res) > 0):
                            while ($row = mysqli_fetch_assoc($res)):
                        ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                                <td><?php echo htmlspecialchars($row['judul']); ?></td>
                                <td><?php echo $row['tanggal_pinjam']; ?></td>
                                <td><?php echo $row['tanggal_jatuh_tempo']; ?></td>
                                <td><?php echo $row['tanggal_kembali']; ?></td>
                                <td>
                                    <span class="badge badge-<?php 
                                        if ($row['status'] === 'dipinjam') echo 'warning';
                                        elseif ($row['status'] === 'terlambat') echo 'danger';
                                        else echo 'success';
                                    ?>">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </td>
                                <td>Rp <?php echo number_format($row['denda'], 0, ',', '.'); ?></td>
                                <td>
                                    <?php if ($row['status'] === 'dipinjam'): ?>
                                        <a href="peminjaman.php?aksi=kembali&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary">Pengembalian</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="9" class="text-center">Belum ada data peminjaman.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php endif; ?>
    </main>
</div>

<script src="assets/js/script.js"></script>
</body>
</html>
