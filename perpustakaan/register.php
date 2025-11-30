<?php
session_start();
require_once 'config/koneksi.php';

$error_message   = '';
$success_message = '';

// untuk repopulate form jika gagal
$nama_lengkap = '';
$username     = '';
$email        = '';
$no_telp      = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username     = trim($_POST['username'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $no_telp      = trim($_POST['no_telp'] ?? '');
    $password     = trim($_POST['password'] ?? '');
    $role         = 'user'; // default anggota

    // ---------- VALIDASI DASAR ----------
    if ($nama_lengkap === '' || $username === '' || $email === '' || $no_telp === '' || $password === '') {
        $error_message = 'Semua field wajib diisi.';
    } elseif (strlen($password) < 6) {
        $error_message = 'Password minimal 6 karakter.';
    } else {
        // cek username / email sudah dipakai atau belum
        $u = mysqli_real_escape_string($koneksi, $username);
        $e = mysqli_real_escape_string($koneksi, $email);

        $cek = mysqli_query(
            $koneksi,
            "SELECT id FROM users WHERE username = '$u' OR email = '$e' LIMIT 1"
        );

        if ($cek && mysqli_num_rows($cek) > 0) {
            $error_message = 'Username atau email sudah terdaftar. Silakan gunakan yang lain.';
        } else {
            // simpan ke database
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO users (username, password, role, nama_lengkap, email, no_telp)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, "ssssss", $username, $hash, $role, $nama_lengkap, $email, $no_telp);

            if (mysqli_stmt_execute($stmt)) {
                $success_message = 'Registrasi berhasil. Silakan login menggunakan akun Anda.';
                // kosongkan field form
                $nama_lengkap = $username = $email = $no_telp = '';
            } else {
                $error_message = 'Terjadi kesalahan saat menyimpan data. Silakan coba beberapa saat lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Registrasi Anggota – Sistem Informasi Peminjaman Buku</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13Z1jk2QYx04eMC1A=="
          crossorigin="anonymous" referrerpolicy="no-referrer"/>
</head>
<body class="auth-body">
<div class="auth-shell">

    <main class="register-main">
        <section class="register-hero">
            <!-- KIRI: TEKS HERO -->
            <div class="register-copy">
                <div class="register-tag">Keanggotaan Perpustakaan · Registrasi Anggota Baru</div>
                <h1 class="register-title">
                    Bangun kebiasaan membaca yang berkelanjutan bersama
                    perpustakaan digital kampus Anda.
                </h1>
                <p class="register-subtitle">
                    Dengan menjadi anggota, Anda dapat meminjam buku, memantau status peminjaman,
                    dan mengakses riwayat bacaan kapan saja. Satu akun untuk pengalaman perpustakaan
                    yang lebih rapi dan terdokumentasi.
                </p>

                <div class="register-pills">
                    <span><i class="fa-solid fa-id-card-clip"></i> Role Anggota</span>
                    <span><i class="fa-solid fa-hand-holding"></i> Akses Peminjaman Buku</span>
                    <span><i class="fa-solid fa-shield-check"></i> Identitas Terverifikasi</span>
                    <span><i class="fa-solid fa-database"></i> Data Tersimpan Aman</span>
                </div>
            </div>

            <!-- KANAN: FORM REGISTRASI -->
            <div class="register-card">
                <h2 class="register-card-title">Daftar sebagai Anggota Perpustakaan</h2>
                <p class="register-card-subtitle">
                    Isi data di bawah ini dengan benar. Akun yang disetujui dapat digunakan untuk login,
                    meminjam buku, dan memantau riwayat peminjaman.
                </p>

                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="auth-form">
                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap</label>
                        <div class="input-with-icon">
                            <i class="fa-solid fa-user-pen"></i>
                            <input type="text" id="nama_lengkap" name="nama_lengkap"
                                   placeholder="Tuliskan nama lengkap Anda"
                                   value="<?php echo htmlspecialchars($nama_lengkap); ?>"
                                   required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <div class="input-with-icon">
                            <i class="fa-solid fa-user"></i>
                            <input type="text" id="username" name="username"
                                   placeholder="Username untuk login"
                                   value="<?php echo htmlspecialchars($username); ?>"
                                   required autocomplete="username">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <div class="input-with-icon">
                            <i class="fa-solid fa-envelope"></i>
                            <input type="email" id="email" name="email"
                                   placeholder="Email aktif yang dapat dihubungi"
                                   value="<?php echo htmlspecialchars($email); ?>"
                                   required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="no_telp">No. Telepon</label>
                        <div class="input-with-icon">
                            <i class="fa-solid fa-phone"></i>
                            <input type="text" id="no_telp" name="no_telp"
                                   placeholder="Nomor telepon / WhatsApp"
                                   value="<?php echo htmlspecialchars($no_telp); ?>"
                                   required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-with-icon">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="password" name="password"
                                   placeholder="Minimal 6 karakter"
                                   required autocomplete="new-password">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        Buat Akun Anggota
                    </button>

                    <p class="auth-register-text">
                        Sudah memiliki akun? <a href="index.php">Masuk ke sistem</a>
                    </p>
                </form>
            </div>
        </section>
    </main>

    <footer class="auth-footer">
        <div class="auth-footer-pill">
            <span>Sistem Informasi Peminjaman Buku Perpustakaan</span>
            <span class="dot"></span>
            <span>Registrasi Anggota Digital</span>
        </div>
        <div class="auth-footer-pill">
            <span>Dikembangkan untuk tugas proyek akhir Mata Kuliah PWD</span>
            <span class="dot"></span>
            <span>Tim <strong>Webvolution</strong></span>
        </div>
    </footer>
</div>

<script src="assets/js/script.js"></script>
</body>
</html>
