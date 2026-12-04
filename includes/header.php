
<?php

// memanggil file fungsi bantuan
require_once __DIR__ . '/functions.php';

// mengecek apakah pengguna sudah login
require_login();

// menentukan judul halaman
$pageTitle = $pageTitle ?? 'Warung Lamongan Lalapan 07';

?>

<!doctype html>
<html lang="id">

<head>
    <!-- mengatur karakter dan tampilan halaman agar responsif -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- menampilkan judul halaman pada browser -->
    <title><?= e($pageTitle) ?> | Warung Lamongan Lalapan 07</title>

    <!-- memanggil file css bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- memanggil font awesome untuk ikon -->
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
        rel="stylesheet"
    >

    <!-- memanggil css sweetalert2 untuk notifikasi -->
    <link
        href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css"
        rel="stylesheet"
    >

    <!-- memanggil file css utama website -->
    <link
        href="<?= base_url('assets/css/style.css') ?>"
        rel="stylesheet"
    >
</head>

<body>

    <div class="app-shell">

        <!-- bagian sidebar atau menu samping -->
        <aside class="sidebar" id="sidebar">

            <!-- menampilkan logo dan nama warung -->
            <div class="brand">
                <img
                    src="<?= base_url('assets/img/logo.png') ?>"
                    alt="Logo"
                >

                <div>
                    Warung Lamongan<br>
                    Lalapan 07
                </div>
            </div>

            <!-- daftar menu navigasi -->
            <nav>

                <!-- menuju halaman dashboard -->
                <a href="<?= base_url('dashboard.php') ?>">
                    <i class="fa-solid fa-house"></i>
                    Dashboard
                </a>

                <!-- menuju halaman pemesanan -->
                <a href="<?= base_url('transaksi/pemesanan.php') ?>">
                    <i class="fa-solid fa-utensils"></i>
                    Pemesanan
                </a>

                <!-- menuju halaman pengelolaan menu -->
                <a href="<?= base_url('menu/index.php') ?>">
                    <i class="fa-solid fa-list"></i>
                    Pengelolaan Menu
                </a>

                <!-- menuju halaman kategori -->
                <a href="<?= base_url('kategori/index.php') ?>">
                    <i class="fa-solid fa-layer-group"></i>
                    Kategori
                </a>

                <!-- menuju halaman riwayat transaksi -->
                <a href="<?= base_url('transaksi/riwayat.php') ?>">
                    <i class="fa-solid fa-receipt"></i>
                    Riwayat Transaksi
                </a>

            </nav>

            <!-- bagian tombol keluar -->
            <div class="sidebar-bottom">

                <a href="<?= base_url('auth/logout.php') ?>">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Keluar
                </a>

            </div>

        </aside>

        <!-- bagian konten utama -->
        <main class="main-area">

            <!-- bagian header atas halaman -->
            <header class="topbar">

                <!-- tombol untuk membuka sidebar pada tampilan mobile -->
                <button class="btn btn-light d-lg-none" id="menuToggle">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <!-- menampilkan logo, nama, dan slogan warung -->
                <div class="top-brand">

                    <img
                        src="<?= base_url('assets/img/logo.png') ?>"
                        alt="Logo"
                    >

                    <div>
                        <strong>Warung Lamongan Lalapan 07</strong>
                        <small>Nikmat, Lezat, dan Bikin Kenyang!</small>
                    </div>

                </div>

                <!-- menampilkan nama pengguna yang sedang login -->
                <div class="user-chip">
                    <i class="fa-solid fa-user-circle"></i>

                    <span>
                        <?= e(current_user()['nama'] ?? 'Pengelola') ?>
                    </span>
                </div>

            </header>

            <!-- tempat menampilkan isi setiap halaman -->
            <div class="content">
