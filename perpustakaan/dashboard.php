<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'];

function hitung_denda($tgl_jatuh_tempo, $tgl_kembali, $tarifPerHari = 1000) {
    $jatuh   = strtotime($tgl_jatuh_tempo);
    $kembali = strtotime($tgl_kembali);
    if ($kembali <= $jatuh) {
        return 0;
    }
    $selisihHari = floor(($kembali - $jatuh) / (60 * 60 * 24));
    return $selisihHari * $tarifPerHari;
}

$notif = '';
$lama_pinjam_hari = 7; // lama peminjaman default (hari)

// =========================
// AKSI KHUSUS ANGGOTA
// =========================
if ($role === 'user' && isset($_GET['aksi'])) {
    $id_user = (int)$user['id'];
    $aksi    = $_GET['aksi'];

    // 1. AJUKAN PEMINJAMAN
    if ($aksi === 'pinjam' && isset($_GET['id_buku'])) {
        $id_buku = (int) $_GET['id_buku'];

        $qbuku = mysqli_query($koneksi, "SELECT * FROM buku WHERE id = $id_buku LIMIT 1");
        if (!$qbuku || mysqli_num_rows($qbuku) === 0) {
            $notif = '<div class="alert alert-danger">Buku tidak ditemukan di sistem.</div>';
        } else {
            $buku = mysqli_fetch_assoc($qbuku);
            if ((int)$buku['stok'] <= 0) {
                $notif = '<div class="alert alert-danger">Stok buku <strong>'.htmlspecialchars($buku['judul']).'</strong> sedang habis.</div>';
            } else {
                // cek apakah user masih punya pinjaman aktif untuk buku yang sama
                $qcek = mysqli_query(
                    $koneksi,
                    "SELECT id FROM peminjaman 
                     WHERE id_user = $id_user 
                       AND id_buku = $id_buku 
                       AND status IN ('dipinjam','terlambat')
                     LIMIT 1"
                );
                if ($qcek && mysqli_num_rows($qcek) > 0) {
                    $notif = '<div class="alert alert-danger">
                                Anda masih memiliki peminjaman aktif untuk buku <strong>'.htmlspecialchars($buku['judul']).'</strong>.
                              </div>';
                } else {
                    $tgl_pinjam = date('Y-m-d');
                    $tgl_jt     = date('Y-m-d', strtotime("+$lama_pinjam_hari days"));

                    $sqlInsert = "INSERT INTO peminjaman (id_user, id_buku, tanggal_pinjam, tanggal_jatuh_tempo, status, denda)
                                  VALUES ($id_user, $id_buku, '$tgl_pinjam', '$tgl_jt', 'dipinjam', 0)";
                    if (mysqli_query($koneksi, $sqlInsert)) {
                        mysqli_query($koneksi, "UPDATE buku SET stok = stok - 1 WHERE id = $id_buku");
                        $notif = '<div class="alert alert-success">
                                    Peminjaman buku <strong>'.htmlspecialchars($buku['judul']).'</strong> berhasil dicatat.
                                    Jatuh tempo pada <strong>'.$tgl_jt.'</strong>.
                                  </div>';
                    } else {
                        $notif = '<div class="alert alert-danger">Gagal mencatat peminjaman buku.</div>';
                    }
                }
            }
        }
    }

    // 2. PENGEMBALIAN
    if ($aksi === 'kembali' && isset($_GET['id'])) {
        $id_peminjaman = (int) $_GET['id'];

        $q = mysqli_query(
            $koneksi,
            "SELECT * FROM peminjaman 
             WHERE id = $id_peminjaman 
               AND id_user = $id_user 
               AND status = 'dipinjam'
             LIMIT 1"
        );

        if ($q && mysqli_num_rows($q) === 1) {
            $pinjam = mysqli_fetch_assoc($q);

            $tanggal_kembali = date('Y-m-d');
            $denda           = hitung_denda($pinjam['tanggal_jatuh_tempo'], $tanggal_kembali, 1000);
            $status          = ($denda > 0) ? 'terlambat' : 'dikembalikan';

            $sqlUpdate = "UPDATE peminjaman SET 
                            tanggal_kembali = '$tanggal_kembali',
                            denda = $denda,
                            status = '$status'
                          WHERE id = $id_peminjaman";
            if (mysqli_query($koneksi, $sqlUpdate)) {
                mysqli_query($koneksi, "UPDATE buku SET stok = stok + 1 WHERE id = ".$pinjam['id_buku']);
                $notif = '<div class="alert alert-success">
                            Pengembalian berhasil dicatat. Denda: <strong>Rp '.number_format($denda, 0, ',', '.').'</strong>.
                          </div>';
            } else {
                $notif = '<div class="alert alert-danger">Gagal memproses pengembalian.</div>';
            }
        } else {
            $notif = '<div class="alert alert-danger">Data peminjaman tidak ditemukan atau sudah dikembalikan.</div>';
        }
    }
}

// =========================
// DATA UNTUK ADMIN & PENGELOLA
// =========================
$jumlah_buku     = 0;
$jumlah_anggota  = 0;
$sedang_dipinjam = 0;
$terlambat       = 0;

if ($role === 'admin' || $role === 'pengelola') {
    $jumlah_buku       = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM buku"))[0];
    $jumlah_anggota    = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM users WHERE role = 'user'"))[0];
    $sedang_dipinjam   = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE status = 'dipinjam'"))[0];
    $terlambat         = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(*) FROM peminjaman WHERE status = 'terlambat'"))[0];
}

// =========================
// DATA UNTUK USER (PEMINJAMAN SAYA)
// =========================
$pinjaman_saya = null;
$jml_pinjam_aktif = 0;
$jml_pinjam_riwayat = 0;

if ($role === 'user') {
    $id_user = (int) $user['id'];

    $sql_pinjaman_saya = "SELECT p.*, b.judul 
                          FROM peminjaman p
                          JOIN buku b ON p.id_buku = b.id
                          WHERE p.id_user = $id_user
                          ORDER BY p.tanggal_pinjam DESC";
    $pinjaman_saya = mysqli_query($koneksi, $sql_pinjaman_saya);

    $rowAktif = mysqli_fetch_row(mysqli_query(
        $koneksi,
        "SELECT COUNT(*) FROM peminjaman WHERE id_user = $id_user AND status = 'dipinjam'"
    ));
    $rowRiwayat = mysqli_fetch_row(mysqli_query(
        $koneksi,
        "SELECT COUNT(*) FROM peminjaman WHERE id_user = $id_user AND status IN ('dikembalikan','terlambat')"
    ));
    $jml_pinjam_aktif   = $rowAktif[0];
    $jml_pinjam_riwayat = $rowRiwayat[0];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Sistem Informasi Peminjaman Buku Perpustakaan</title>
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
            <div class="sidebar-tagline">
                Portal kendali peminjaman dan pengelolaan koleksi perpustakaan.
            </div>

            <nav class="sidebar-nav">
                <?php if ($role === 'admin' || $role === 'pengelola'): ?>
                    <a href="dashboard.php" class="active">
                        <i class="fa-solid fa-gauge-high"></i>
                        <span class="label">Dashboard</span>
                    </a>
                    <a href="buku.php">
                        <i class="fa-solid fa-book"></i>
                        <span class="label">Data Buku</span>
                    </a>
                    <a href="anggota.php">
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
                <?php else: ?>
                    <!-- NAVIGASI TAB UNTUK ANGGOTA -->
                    <a href="#" class="active" data-target="tab-dashboard">
                        <i class="fa-solid fa-gauge-high"></i>
                        <span class="label">Dashboard</span>
                    </a>
                    <a href="#" data-target="tab-cek">
                        <i class="fa-solid fa-magnifying-glass-book"></i>
                        <span class="label">Cek Ketersediaan</span>
                    </a>
                    <a href="#" data-target="tab-cek">
                        <i class="fa-solid fa-hand-holding"></i>
                        <span class="label">Pengajuan Peminjaman</span>
                    </a>
                    <a href="#" data-target="tab-monitor">
                        <i class="fa-solid fa-list-check"></i>
                        <span class="label">Monitoring Status</span>
                    </a>
                    <a href="#" data-target="tab-pengembalian">
                        <i class="fa-solid fa-arrow-rotate-left"></i>
                        <span class="label">Pengembalian & Denda</span>
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </aside>

    <main class="content">
        <?php if ($role === 'admin' || $role === 'pengelola'): ?>

            <!-- ================= DASHBOARD ADMIN / PENGELOLA ================= -->
            <h1>Dashboard <?php echo ucfirst($role); ?></h1>
<p class="content-intro">
    Selamat datang, <strong><?php echo htmlspecialchars($user['nama_lengkap']); ?></strong>.
</p>


            <div class="grid grid-4">
                <div class="card stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-book"></i></div>
                    <div class="stat-label">Jumlah Buku</div>
                    <div class="stat-value"><?php echo $jumlah_buku; ?></div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                    <div class="stat-label">Jumlah Anggota</div>
                    <div class="stat-value"><?php echo $jumlah_anggota; ?></div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-book-reader"></i></div>
                    <div class="stat-label">Sedang Dipinjam</div>
                    <div class="stat-value"><?php echo $sedang_dipinjam; ?></div>
                </div>
                <div class="card stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                    <div class="stat-label">Terlambat</div>
                    <div class="stat-value"><?php echo $terlambat; ?></div>
                </div>
            </div>

            <div class="card mt-20">
                <h2><i class="fa-solid fa-circle-info"></i> Panduan Navigasi Cepat</h2>
                <ul style="font-size: 13px; color: var(--text-muted); margin-left: 18px; margin-top: 6px; line-height: 1.5;">
                    <li><strong>Data Buku</strong> · Mengelola katalog dan stok koleksi perpustakaan.</li>
                    <li><strong>Data Anggota</strong> · Mengelola akun anggota, pengelola, dan admin utama.</li>
                    <li><strong>Peminjaman</strong> · Mencatat peminjaman dan proses pengembalian buku.</li>
                    <li><strong>Laporan</strong> · Melihat buku favorit, keterlambatan, dan statistik peminjaman.</li>
                </ul>
            </div>

        <?php else: ?>

            <!-- ================= DASHBOARD ANGGOTA (TAB-VIEW) ================= -->
            <h1>Dashboard Anggota</h1>
            <p class="content-intro">
                Halo, <strong><?php echo htmlspecialchars($user['nama_lengkap']); ?></strong>.  
                👋🏻
            </p>

            <?php
            if (!empty($notif)) {
                echo $notif;
            }
            ?>

            <!-- TAB: DASHBOARD / RINGKASAN -->
            <section id="tab-dashboard" class="tab-section tab-active">
                <div class="card">
                    <h2><i class="fa-solid fa-route"></i> Ringkasan Alur Peminjaman Buku</h2>
                    <ol style="font-size:13px; color:var(--text-muted); margin-left:20px; margin-top:6px; line-height:1.6;">
                        <li>Pergi ke menu <strong>Cek Ketersediaan</strong> untuk mengecek stok buku yang ingin Anda baca.</li>
                        <li>Jika buku tersedia, ajukan peminjaman melalui tombol <strong>Ajukan Peminjaman</strong>.</li>
                        <li>Pantau seluruh pinjaman aktif dan riwayat pada menu <strong>Monitoring Status</strong>.</li>
                        <li>Saat buku dikembalikan, catat di menu <strong>Pengembalian &amp; Denda</strong> agar sistem menghitung denda otomatis.</li>
                    </ol>
                </div>
            </section>

            <!-- TAB: CEK KETERSEDIAAN + PENGAJUAN -->
            <section id="tab-cek" class="tab-section">
                <div class="card" id="cek-ketersediaan">
                    <div class="card-header-between">
                        <h2><i class="fa-solid fa-magnifying-glass-book"></i> Cek Ketersediaan & Pengajuan Peminjaman</h2>
                    </div>
                    <p style="font-size:13px; color:var(--text-muted); margin-bottom:8px;">
                        Cari buku yang Anda butuhkan. Jika stok masih tersedia, Anda dapat langsung mengajukan peminjaman
                        dan sistem akan mencatat transaksi tersebut.
                    </p>

                    <form method="get" action="dashboard.php#cek-ketersediaan" class="form-inline mb-10">
                        <input type="text" name="q" placeholder="Cari judul / pengarang / kode buku..."
                               value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                        <button type="submit" class="btn btn-secondary">
                            <i class="fa-solid fa-magnifying-glass"></i> Cari
                        </button>
                    </form>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Judul</th>
                                <th>Pengarang</th>
                                <th>Tahun</th>
                                <th>Stok</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $whereBuku = '';
                            if (!empty($_GET['q'])) {
                                $keyword = mysqli_real_escape_string($koneksi, $_GET['q']);
                                $whereBuku = "WHERE kode_buku LIKE '%$keyword%' 
                                              OR judul LIKE '%$keyword%' 
                                              OR pengarang LIKE '%$keyword%'";
                            }
                            $sqlBuku = "SELECT * FROM buku $whereBuku ORDER BY judul ASC";
                            $resBuku = mysqli_query($koneksi, $sqlBuku);
                            if ($resBuku && mysqli_num_rows($resBuku) > 0):
                                while ($b = mysqli_fetch_assoc($resBuku)):
                                    $stok = (int)$b['stok'];
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($b['kode_buku']); ?></td>
                                    <td><?php echo htmlspecialchars($b['judul']); ?></td>
                                    <td><?php echo htmlspecialchars($b['pengarang']); ?></td>
                                    <td><?php echo htmlspecialchars($b['tahun_terbit']); ?></td>
                                    <td><?php echo $stok; ?></td>
                                    <td>
                                        <?php if ($stok > 0): ?>
                                            <span class="badge badge-success">Tersedia</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Stok Habis</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($stok > 0): ?>
                                            <a href="dashboard.php?aksi=pinjam&id_buku=<?php echo $b['id']; ?>#monitoring-status"
                                               class="btn btn-sm btn-primary"
                                               onclick="return confirm('Ajukan peminjaman untuk buku ini?');">
                                                <i class="fa-solid fa-hand-holding"></i> Ajukan Peminjaman
                                            </a>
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
                                    <td colspan="7" class="text-center">Belum ada data buku atau hasil pencarian kosong.</td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB: MONITORING STATUS -->
            <section id="tab-monitor" class="tab-section">
                <div class="card" id="monitoring-status">
                    <div class="card-header-between">
                        <h2><i class="fa-solid fa-list-check"></i> Monitoring Status Peminjaman</h2>
                    </div>
                    <p style="font-size:13px; color:var(--text-muted); margin-bottom:8px;">
                        Ringkasan cepat peminjaman yang sedang berjalan dan riwayat yang telah selesai.
                    </p>
                    <div class="grid grid-3">
                        <div class="card stat-card">
                            <div class="stat-icon"><i class="fa-solid fa-book-reader"></i></div>
                            <div class="stat-label">Sedang Dipinjam</div>
                            <div class="stat-value"><?php echo $jml_pinjam_aktif; ?></div>
                        </div>
                        <div class="card stat-card">
                            <div class="stat-icon"><i class="fa-solid fa-arrow-rotate-left"></i></div>
                            <div class="stat-label">Riwayat Pengembalian</div>
                            <div class="stat-value"><?php echo $jml_pinjam_riwayat; ?></div>
                        </div>
                        <div class="card stat-card">
                            <div class="stat-icon"><i class="fa-solid fa-clock"></i></div>
                            <div class="stat-label">Total Peminjaman</div>
                            <div class="stat-value"><?php echo $jml_pinjam_aktif + $jml_pinjam_riwayat; ?></div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB: PENGEMBALIAN & DENDA -->
            <section id="tab-pengembalian" class="tab-section">
                <div class="card" id="pengembalian-buku">
                    <div class="card-header-between">
                        <h2><i class="fa-solid fa-arrow-rotate-left"></i> Pengembalian & Pencatatan Denda</h2>
                    </div>
                    <p style="font-size:13px; color:var(--text-muted); margin-bottom:8px;">
                        Setelah buku Anda kembalikan ke perpustakaan, tekan tombol
                        <strong>Pengembalian</strong> pada baris buku yang masih berstatus
                        <strong>dipinjam</strong> untuk mencatat tanggal kembali dan menghitung denda otomatis.
                    </p>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                            <tr>
                                <th>No</th>
                                <th>Judul Buku</th>
                                <th>Tanggal Pinjam</th>
                                <th>Jatuh Tempo</th>
                                <th>Tanggal Kembali</th>
                                <th>Status</th>
                                <th>Denda</th>
                                <th>Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $no = 1;
                            if ($pinjaman_saya && mysqli_num_rows($pinjaman_saya) > 0):
                                while ($row = mysqli_fetch_assoc($pinjaman_saya)):
                            ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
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
                                            <a href="dashboard.php?aksi=kembali&id=<?php echo $row['id']; ?>#pengembalian-buku"
                                               class="btn btn-sm btn-primary"
                                               onclick="return confirm('Yakin ingin mencatat pengembalian buku ini?');">
                                                <i class="fa-solid fa-rotate-left"></i> Pengembalian
                                            </a>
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
                                    <td colspan="8" class="text-center">
                                        Belum ada riwayat peminjaman buku yang tercatat di sistem.
                                    </td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

        <?php endif; ?>
    </main>
</div>

<footer class="site-footer">
    <div>
        Sistem Informasi Peminjaman Buku Perpustakaan ·
        <span class="highlight">Dashboard Pengelolaan & Layanan Anggota</span>
    </div>
    <div>
        Aplikasi ini dikembangkan sebagai tugas proyek akhir Mata Kuliah PWD oleh tim
        <span class="group-name">Webvolution</span>, sebagai simulasi sistem perpustakaan modern yang siap diimplementasikan.
    </div>
</footer>

<script src="assets/js/script.js"></script>
</body>
</html>
