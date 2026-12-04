
<?php

// memanggil koneksi database dan fungsi bantuan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// mengecek apakah pengguna sudah login
if (!empty($_SESSION['user'])) {

    // mengarahkan pengguna yang sudah login ke dashboard
    header('Location: ../dashboard.php');
    exit;
}

// menyiapkan pesan error dan data input
$error = '';
$nama = '';
$username = '';

// mengecek apakah form pendaftaran dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // mengambil data dari form
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // mengecek apakah semua kolom sudah diisi
    if ($nama === '' || $username === '' || $password === '') {

        $error = 'Semua kolom wajib diisi.';

    // mengecek panjang password minimal 6 karakter
    } elseif (strlen($password) < 6) {

        $error = 'Password minimal 6 karakter.';

    } else {

        // mengecek apakah username sudah digunakan
        $cek = $pdo->prepare(
            "SELECT id_user FROM users WHERE username = ? LIMIT 1"
        );

        // menjalankan pengecekan username
        $cek->execute([$username]);

        if ($cek->fetch()) {

            // menampilkan pesan jika username sudah terdaftar
            $error = 'Username sudah digunakan. Silakan gunakan username lain.';

        } else {

            // menyiapkan perintah untuk menambahkan akun baru
            $st = $pdo->prepare(
                "INSERT INTO users (nama, username, password)
                 VALUES (?, ?, ?)"
            );

            // menyimpan data akun dan password yang sudah di-hash
            $st->execute([
                $nama,
                $username,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            // mengarahkan pengguna ke halaman login setelah daftar berhasil
            header('Location: login.php?created=1');
            exit;
        }
    }
}

?>

<!doctype html>
<html lang="id">

<head>

    <!-- mengatur karakter dan tampilan halaman agar responsif -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- judul halaman pendaftaran -->
    <title>Daftar Akun | Warung Lamongan Lalapan 07</title>

    <!-- memanggil file css bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- memanggil file css utama website -->
    <link href="../assets/css/style.css" rel="stylesheet">

</head>

<!-- mengatur posisi form dan warna latar belakang -->
<body
    class="d-flex align-items-center justify-content-center min-vh-100"
    style="
        background: linear-gradient(
            135deg,
            #123524 0%,
            #24583b 50%,
            #75834b 100%
        );
        padding: 20px 0;
    "
>

    <!-- bagian utama form pendaftaran -->
    <div
        class="form-card col-11 col-md-5"
        style="max-width: 550px;"
    >

        <!-- menampilkan logo warung -->
        <img
            src="../assets/img/logo.png"
            width="110"
            class="d-block mx-auto"
            alt="Logo Warung Lamongan Lalapan 07"
        >

        <!-- menampilkan nama warung -->
        <h3 class="text-center fw-bold text-success">
            Warung Lamongan Lalapan 07
        </h3>

        <!-- menampilkan petunjuk pendaftaran -->
        <p class="text-center muted mb-4">
            Silakan buat akun untuk melanjutkan
        </p>

        <!-- menampilkan pesan error jika pendaftaran gagal -->
        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <!-- form untuk membuat akun baru -->
        <form method="post">

            <!-- input nama lengkap -->
            <label class="form-label">
                Nama Lengkap
            </label>

            <input
                type="text"
                class="form-control mb-3"
                name="nama"
                value="<?= e($nama) ?>"
                placeholder="Masukkan nama lengkap"
                required
                autocomplete="name"
            >

            <!-- input username -->
            <label class="form-label">
                Username
            </label>

            <input
                type="text"
                class="form-control mb-3"
                name="username"
                value="<?= e($username) ?>"
                placeholder="Buat username"
                required
                autocomplete="username"
            >

            <!-- input password -->
            <label class="form-label">
                Password
            </label>

            <input
                type="password"
                class="form-control mb-3"
                name="password"
                placeholder="Minimal 6 karakter"
                minlength="6"
                required
                autocomplete="new-password"
            >

            <!-- tombol untuk mengirim form pendaftaran -->
            <button
                type="submit"
                class="btn-green w-100"
            >
                Daftar Akun
            </button>

        </form>

        <!-- bagian menuju halaman login -->
        <div class="text-center mt-3">

            <span class="muted">
                Sudah punya akun?
            </span>

            <a
                href="login.php"
                class="text-success fw-bold text-decoration-none"
            >
                Login di sini
            </a>

        </div>

    </div>

</body>
</html>
