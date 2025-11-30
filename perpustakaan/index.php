<?php
session_start();
require_once 'config/koneksi.php';

// kalau sudah login, langsung lempar ke dashboard
if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}

$error_message = '';

// proses ketika form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error_message = 'Username dan password wajib diisi.';
    } else {
        // ambil user berdasarkan username
        $stmt = mysqli_prepare($koneksi, "SELECT * FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if (!$user) {
            $error_message = 'Username atau password salah.';
        } else {
            $stored = $user['password'];

            // dukung 2 kemungkinan:
            // 1) password disimpan plaintext
            // 2) password sudah di-hash dengan password_hash
            $isValid =
                password_verify($password, $stored) // jika hash
                || $password === $stored;           // jika plaintext

            if ($isValid) {
                // simpan data penting di session
                $_SESSION['user'] = [
                    'id'           => $user['id'],
                    'username'     => $user['username'],
                    'nama_lengkap' => $user['nama_lengkap'],
                    'role'         => $user['role'],
                ];

                header('Location: dashboard.php');
                exit;
            } else {
                $error_message = 'Username atau password salah.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login – Sistem Informasi Peminjaman Buku</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13Z1jk2QYx04eMC1A=="
          crossorigin="anonymous" referrerpolicy="no-referrer"/>
</head>
<body class="auth-body">
<div class="auth-shell">

    <main class="auth-main">
        <div class="auth-grid">
            <!-- KIRI: HERO -->
            <section class="auth-hero">
                <div class="auth-hero-card">
                    <div class="hero-badge">
                        <span class="hero-pill-dot"></span>
                        <span>Perpustakaan Digital</span>
                    </div>

                    <h1 class="hero-title">
                        Portal Cerdas Peminjaman &amp;<br>
                        Pengembalian Buku Perpustakaan
                    </h1>

                    <div class="hero-tags">
                        <div class="hero-tag">
                            <i class="fa-solid fa-layer-group"></i>
                            <span>Data buku terpusat</span>
                        </div>
                        <div class="hero-tag">
                            <i class="fa-solid fa-user-shield"></i>
                            <span>Admin · Pengelola · Anggota</span>
                        </div>
                        <div class="hero-tag">
                            <i class="fa-solid fa-mobile-screen-button"></i>
                            <span>Responsive &amp; mobile-friendly</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- KANAN: FORM LOGIN -->
            <section class="auth-panel">
                <div class="auth-card">
                    <h2 class="auth-card-title">Masuk ke Sistem</h2>
                    <p class="auth-card-subtitle">
                        Gunakan akun yang terdaftar untuk mengelola peminjaman
                        dan pengembalian buku di perpustakaan Anda.
                    </p>

                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger">
                            <?php echo htmlspecialchars($error_message); ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" class="auth-form">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <div class="input-with-icon">
                                <i class="fa-solid fa-user"></i>
                                <input type="text" id="username" name="username"
                                       placeholder="Masukkan username"
                                       required autocomplete="username">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="password">Password</label>
                            <div class="input-with-icon">
                                <i class="fa-solid fa-lock"></i>
                                <input type="password" id="password" name="password"
                                       placeholder="Masukkan password"
                                       required autocomplete="current-password">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            Masuk
                        </button>

                        <p class="auth-register-text">
                            Belum memiliki akun anggota?
                            <a href="register.php">Daftar sebagai anggota perpustakaan</a>
                        </p>
                    </form>
                </div>
            </section>
        </div>
    </main>

    <footer class="auth-footer">
        <div class="auth-footer-pill">
            <span>Sistem Informasi Peminjaman Buku Perpustakaan</span>
            <span class="dot"></span>
            <span>Platform manajemen koleksi &amp; peminjaman</span>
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
