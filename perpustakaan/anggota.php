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


// Hanya admin / pengelola yang boleh akses halaman ini
if ($role !== 'admin' && $role !== 'pengelola') {
    header('Location: dashboard.php');
    exit;
}

$notif = "";

// =========================
// AKSI HAPUS ANGGOTA
// =========================
if (isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];

    // Opsional: cegah hapus admin utama
    if ($id_hapus === 1) {
        $notif = '<div class="alert alert-danger">
                    Akun admin utama tidak boleh dihapus.
                  </div>';
    } elseif ($id_hapus === (int)$user['id']) {
        $notif = '<div class="alert alert-danger">
                    Anda tidak dapat menghapus akun yang sedang digunakan untuk login.
                  </div>';
    } else {
        // Hapus dulu semua peminjaman yang dimiliki user ini,
        // agar constraint foreign key tidak error.
        mysqli_begin_transaction($koneksi);

        $ok1 = mysqli_query($koneksi, "DELETE FROM peminjaman WHERE id_user = $id_hapus");
        $ok2 = mysqli_query($koneksi, "DELETE FROM users WHERE id = $id_hapus");

        if ($ok1 && $ok2) {
            mysqli_commit($koneksi);
            $notif = '<div class="alert alert-success">
                        Data anggota beserta riwayat peminjamannya berhasil dihapus.
                      </div>';
        } else {
            mysqli_rollback($koneksi);
            $notif = '<div class="alert alert-danger">
                        Terjadi kesalahan saat menghapus data anggota. Silakan coba lagi.
                      </div>';
        }
    }
}

// =========================
// AMBIL DATA ANGGOTA
// =========================
$sql_anggota = "SELECT * FROM users WHERE role <> 'admin' ORDER BY role, nama_lengkap";
$res_anggota = mysqli_query($koneksi, $sql_anggota);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Anggota - Sistem Informasi Peminjaman Buku</title>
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
                Perpustakaan
            </div>
            <div class="sidebar-tagline">
                Kelola koleksi, anggota, dan peminjaman buku.
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php">
                    <i class="fa-solid fa-gauge-high"></i>
                    <span class="label">Dashboard</span>
                </a>
                <a href="buku.php">
                    <i class="fa-solid fa-book"></i>
                    <span class="label">Data Buku</span>
                </a>
                <a href="anggota.php" class="active">
                    <i class="fa-solid fa-users"></i>
                    <span class="label">Data Anggota</span>
                </a>
                <a href="peminjaman.php">
                    <i class="fa-solid fa-hand-holding-hand"></i>
                    <span class="label">Peminjaman</span>
                </a>
                <a href="laporan.php">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span class="label">Laporan</span>
                </a>
            </nav>
        </div>
    </aside>

    <main class="content">
        <h1>Data Anggota</h1>
        <p class="content-intro">
            Kelola akun anggota perpustakaan yang terdaftar di sistem, termasuk penambahan
            anggota baru dan pengelolaan hak akses.
        </p>

        <?php
        if (!empty($notif)) {
            echo $notif;
        }
        ?>

        <div class="card">
            <div class="card-header-between">
                <h2><i class="fa-solid fa-users"></i> Daftar Anggota</h2>
                <!-- Tombol Tambah Anggota -->
                <a href="register.php" class="btn btn-primary">
                    <i class="fa-solid fa-user-plus"></i> Tambah Anggota
                </a>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>No. Telp</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    $no = 1;
                    if ($res_anggota && mysqli_num_rows($res_anggota) > 0):
                        while ($row = mysqli_fetch_assoc($res_anggota)):
                    ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['no_telp']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo ($row['role'] === 'pengelola') ? 'warning' : 'success'; ?>">
                                    <?php echo htmlspecialchars($row['role']); ?>
                                </span>
                            </td>
                            <td>
                                <!-- Jika kamu punya halaman edit, arahkan ke sana -->
                                <!-- <a href="anggota_edit.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-secondary">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </a> -->

                                <a href="anggota.php?hapus=<?php echo $row['id']; ?>"
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirmDelete();">
                                    <i class="fa-solid fa-trash-can"></i> Hapus
                                </a>
                            </td>
                        </tr>
                    <?php
                        endwhile;
                    else:
                    ?>
                        <tr>
                            <td colspan="7" class="text-center">
                                Belum ada data anggota yang tersimpan.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<footer class="site-footer">
    <div>
        Sistem Informasi Peminjaman Buku Perpustakaan ·
        <span class="highlight">Modul Manajemen Anggota</span>
    </div>
    <div>
        Dibuat sebagai bagian dari tugas proyek akhir Mata Kuliah PWD oleh tim
        <span class="group-name">Webvolution</span>, untuk mensimulasikan pengelolaan anggota perpustakaan secara profesional.
    </div>
</footer>

<script src="assets/js/script.js"></script>
</body>
</html>
