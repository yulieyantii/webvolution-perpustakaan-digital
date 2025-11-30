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

if ($user['role'] === 'user') {
    die('Akses ditolak. Hanya admin/pengelola yang dapat mengelola data buku.');
}

$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : 'list';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Buku - Luxury Library Information System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13Z1jk2QYx04eMC1A=="
          crossorigin="anonymous" referrerpolicy="no-referrer"/>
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
        <div class="sidebar-inner">
            <div class="sidebar-brand">
                <i class="fa-solid fa-building-columns"></i>
                Luxury Library
            </div>
            <div class="sidebar-tagline">Kelola katalog koleksi buku.</div>
            <nav class="sidebar-nav">
                <a href="dashboard.php">
                    <i class="fa-solid fa-gauge-high"></i><span class="label">Dashboard</span>
                </a>
                <a href="buku.php" class="active">
                    <i class="fa-solid fa-book"></i><span class="label">Data Buku</span>
                </a>
                <a href="anggota.php">
                    <i class="fa-solid fa-users"></i><span class="label">Data Anggota</span>
                </a>
                <a href="peminjaman.php">
                    <i class="fa-solid fa-hand-holding-hand"></i><span class="label">Peminjaman</span>
                </a>
                <a href="laporan.php">
                    <i class="fa-solid fa-chart-pie"></i><span class="label">Laporan</span>
                </a>
            </nav>
        </div>
    </aside>

    <main class="content">
        <h1>Data Buku</h1>
        <p class="content-intro">
            Modul ini digunakan untuk menambah, mengubah, dan menghapus data koleksi buku perpustakaan.
        </p>

        <?php if ($aksi === 'tambah'): ?>

            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $kode_buku   = mysqli_real_escape_string($koneksi, trim($_POST['kode_buku']));
                $judul       = mysqli_real_escape_string($koneksi, trim($_POST['judul']));
                $pengarang   = mysqli_real_escape_string($koneksi, trim($_POST['pengarang']));
                $penerbit    = mysqli_real_escape_string($koneksi, trim($_POST['penerbit']));
                $tahun_terbit= (int) $_POST['tahun_terbit'];
                $stok        = (int) $_POST['stok'];

                $sql = "INSERT INTO buku (kode_buku, judul, pengarang, penerbit, tahun_terbit, stok)
                        VALUES ('$kode_buku', '$judul', '$pengarang', '$penerbit', '$tahun_terbit', '$stok')";
                if (mysqli_query($koneksi, $sql)) {
                    echo '<div class="alert alert-success">Data buku berhasil disimpan.</div>';
                } else {
                    echo '<div class="alert alert-danger">Gagal menyimpan data buku.</div>';
                }
            }
            ?>

            <div class="card">
                <h2><i class="fa-solid fa-square-plus"></i> Tambah Buku</h2>
                <form method="post">
                    <div class="form-group">
                        <label>Kode Buku</label>
                        <input type="text" name="kode_buku" required>
                    </div>
                    <div class="form-group">
                        <label>Judul</label>
                        <input type="text" name="judul" required>
                    </div>
                    <div class="form-group">
                        <label>Pengarang</label>
                        <input type="text" name="pengarang" required>
                    </div>
                    <div class="form-group">
                        <label>Penerbit</label>
                        <input type="text" name="penerbit">
                    </div>
                    <div class="form-group">
                        <label>Tahun Terbit</label>
                        <input type="number" name="tahun_terbit" min="1900" max="2100">
                    </div>
                    <div class="form-group">
                        <label>Stok</label>
                        <input type="number" name="stok" min="0" value="0" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Simpan</button>
                    <a href="buku.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
                </form>
            </div>

        <?php elseif ($aksi === 'edit' && isset($_GET['id'])): ?>

            <?php
            $id = (int) $_GET['id'];
            $q  = mysqli_query($koneksi, "SELECT * FROM buku WHERE id = $id");
            if (!$q || mysqli_num_rows($q) === 0) {
                echo '<div class="alert alert-danger">Data buku tidak ditemukan.</div>';
            } else {
                $buku = mysqli_fetch_assoc($q);

                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $kode_buku   = mysqli_real_escape_string($koneksi, trim($_POST['kode_buku']));
                    $judul       = mysqli_real_escape_string($koneksi, trim($_POST['judul']));
                    $pengarang   = mysqli_real_escape_string($koneksi, trim($_POST['pengarang']));
                    $penerbit    = mysqli_real_escape_string($koneksi, trim($_POST['penerbit']));
                    $tahun_terbit= (int) $_POST['tahun_terbit'];
                    $stok        = (int) $_POST['stok'];

                    $sql = "UPDATE buku SET 
                                kode_buku = '$kode_buku',
                                judul = '$judul',
                                pengarang = '$pengarang',
                                penerbit = '$penerbit',
                                tahun_terbit = '$tahun_terbit',
                                stok = '$stok'
                            WHERE id = $id";
                    if (mysqli_query($koneksi, $sql)) {
                        echo '<div class="alert alert-success">Data buku berhasil diupdate.</div>';
                        $q   = mysqli_query($koneksi, "SELECT * FROM buku WHERE id = $id");
                        $buku = mysqli_fetch_assoc($q);
                    } else {
                        echo '<div class="alert alert-danger">Gagal mengupdate data buku.</div>';
                    }
                }
            ?>
            <div class="card">
                <h2><i class="fa-solid fa-pen-to-square"></i> Edit Buku</h2>
                <form method="post">
                    <div class="form-group">
                        <label>Kode Buku</label>
                        <input type="text" name="kode_buku" value="<?php echo htmlspecialchars($buku['kode_buku']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Judul</label>
                        <input type="text" name="judul" value="<?php echo htmlspecialchars($buku['judul']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Pengarang</label>
                        <input type="text" name="pengarang" value="<?php echo htmlspecialchars($buku['pengarang']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Penerbit</label>
                        <input type="text" name="penerbit" value="<?php echo htmlspecialchars($buku['penerbit']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Tahun Terbit</label>
                        <input type="number" name="tahun_terbit" min="1900" max="2100" value="<?php echo htmlspecialchars($buku['tahun_terbit']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Stok</label>
                        <input type="number" name="stok" min="0" value="<?php echo htmlspecialchars($buku['stok']); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Update</button>
                    <a href="buku.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
                </form>
            </div>
            <?php } ?>

        <?php elseif ($aksi === 'hapus' && isset($_GET['id'])): ?>

            <?php
            $id = (int) $_GET['id'];
            mysqli_query($koneksi, "DELETE FROM buku WHERE id = $id");
            header('Location: buku.php');
            exit;
            ?>

        <?php else: ?>

            <div class="card">
                <div class="card-header-between">
                    <h2><i class="fa-solid fa-book"></i> Daftar Buku</h2>
                    <a href="buku.php?aksi=tambah" class="btn btn-primary">
                        <i class="fa-solid fa-square-plus"></i> Tambah Buku
                    </a>
                </div>
                <form method="get" class="form-inline mb-10">
                    <input type="hidden" name="aksi" value="list">
                    <input type="text" name="q" placeholder="Cari judul / pengarang..."
                           value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                    <button type="submit" class="btn btn-secondary">
                        <i class="fa-solid fa-magnifying-glass"></i> Cari
                    </button>
                </form>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Judul</th>
                            <th>Pengarang</th>
                            <th>Penerbit</th>
                            <th>Tahun</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $no = 1;
                        $where = '';
                        if (!empty($_GET['q'])) {
                            $q = mysqli_real_escape_string($koneksi, $_GET['q']);
                            $where = "WHERE judul LIKE '%$q%' OR pengarang LIKE '%$q%'";
                        }
                        $sql = "SELECT * FROM buku $where ORDER BY judul ASC";
                        $res = mysqli_query($koneksi, $sql);
                        if ($res && mysqli_num_rows($res) > 0):
                            while ($row = mysqli_fetch_assoc($res)):
                        ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo htmlspecialchars($row['kode_buku']); ?></td>
                                <td><?php echo htmlspecialchars($row['judul']); ?></td>
                                <td><?php echo htmlspecialchars($row['pengarang']); ?></td>
                                <td><?php echo htmlspecialchars($row['penerbit']); ?></td>
                                <td><?php echo htmlspecialchars($row['tahun_terbit']); ?></td>
                                <td><?php echo htmlspecialchars($row['stok']); ?></td>
                                <td>
                                    <a href="buku.php?aksi=edit&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-secondary">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </a>
                                    <a href="buku.php?aksi=hapus&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger"
                                       onclick="return confirmDelete();">
                                        <i class="fa-solid fa-trash"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="8" class="text-center">Tidak ada data buku.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php endif; ?>
    </main>
</div>

<footer class="site-footer">
    <div>
        Modul Data Buku · <span class="highlight">Luxury Library</span>
    </div>
    <div>
        Sistem ini disusun sebagai bagian dari Proyek Akhir PWD Kelompok
        <span class="group-name">Webvolution</span>.
    </div>
</footer>
<script src="assets/js/script.js"></script>
</body>
</html>
