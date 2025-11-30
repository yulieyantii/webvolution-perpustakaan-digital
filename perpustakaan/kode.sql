-- Buat database
CREATE DATABASE IF NOT EXISTS db_perpustakaan
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_perpustakaan;

-- Tabel users (anggota, pengelola, admin)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  email VARCHAR(100),
  alamat TEXT,
  no_telp VARCHAR(20),
  role ENUM('admin','pengelola','user') DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel buku
CREATE TABLE buku (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode_buku VARCHAR(20) NOT NULL,
  judul VARCHAR(150) NOT NULL,
  pengarang VARCHAR(100) NOT NULL,
  penerbit VARCHAR(100),
  tahun_terbit YEAR,
  stok INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel peminjaman
CREATE TABLE peminjaman (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_user INT NOT NULL,   -- peminjam (user role 'user')
  id_buku INT NOT NULL,
  tanggal_pinjam DATE NOT NULL,
  tanggal_jatuh_tempo DATE NOT NULL,
  tanggal_kembali DATE DEFAULT NULL,
  status ENUM('dipinjam','dikembalikan','terlambat') DEFAULT 'dipinjam',
  denda INT DEFAULT 0,
  FOREIGN KEY (id_user) REFERENCES users(id),
  FOREIGN KEY (id_buku) REFERENCES buku(id)
);




INSERT INTO users (
  nama_lengkap, username, password, email, role
) VALUES (
  'Administrator Utama',
  'admin',
  MD5('admin123'),
  'admin@perpustakaan.local',
  'admin'
);




INSERT INTO buku (kode_buku, judul, pengarang, penerbit, tahun_terbit, stok) VALUES
('BK001', 'Belajar PHP Dasar', 'Andi Setiawan', 'Informatika', 2020, 5),
('BK002', 'Basis Data MySQL', 'Budi Raharjo', 'Informatika', 2019, 3),
('BK003', 'Algoritma & Pemrograman', 'Rina Lestari', 'Erlangga', 2021, 4);
