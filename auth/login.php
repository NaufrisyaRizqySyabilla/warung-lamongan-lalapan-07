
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

// menyiapkan pesan error
$error = '';

// mengecek apakah form login dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // mengambil username dan password dari form
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';

    // mencari akun berdasarkan username
    $st = $pdo->prepare(
        "SELECT * FROM users WHERE username = ? LIMIT 1"
    );

    // menjalankan pencarian akun
    $st->execute([$u]);
    $row = $st->fetch();

    // mengecek akun dan mencocokkan password
    if ($row && password_verify($p, $row['password'])) {

        // membuat ulang session id setelah login
        session_regenerate_id(true);

        // menyimpan data pengguna ke dalam session
        $_SESSION['user'] = [
            'id_user' => $row['id_user'],
            'nama' => $row['nama'],
            'username' => $row['username']
        ];

        // mengarahkan pengguna ke dashboard setelah login berhasil
        header('Location: ../dashboard.php');
        exit;

    } else {

        // menampilkan pesan jika username atau password salah
        $error = 'Username atau password salah.';

    }
}
?>

<!doctype html>
<html lang="id">

<head>

    <!-- mengatur karakter dan tampilan halaman agar responsif -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- judul halaman login -->
    <title>Login | Warung Lamongan Lalapan 07</title>

    <!-- memanggil file css bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- memanggil file css utama website -->
    <link href="../assets/css/style.css" rel="stylesheet">

</head>

<!-- mengatur posisi form login dan warna latar belakang -->
<body
    class="d-flex align-items-center justify-content-center min-vh-100"
    style="
        background: linear-gradient(
            135deg,
            #123524 0%,
            #24583b 50%,
            #75834b 100%
        );
    "
>

    <!-- bagian utama form login -->
    <div class="form-card col-11 col-md-4">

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

        <!-- menampilkan petunjuk login -->
        <p class="text-center muted">
            Silakan masuk untuk melanjutkan
        </p>

        <!-- menampilkan pesan error jika login gagal -->
        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <!-- form untuk memasukkan username dan password -->
        <form method="post">

            <!-- input username -->
            <label class="form-label">
                Username
            </label>

            <input
                class="form-control mb-3"
                name="username"
                required
                autocomplete="username"
            >

            <!-- input password -->
            <label class="form-label">
                Password
            </label>

            <input
                class="form-control mb-3"
                type="password"
                name="password"
                required
                autocomplete="current-password"
            >

            <!-- tombol untuk mengirim form login -->
            <button
                type="submit"
                class="btn-green w-100"
            >
                Masuk
            </button>

        </form>

        <!-- bagian menuju halaman pendaftaran akun -->
        <div class="text-center mt-3">

            <span class="muted">
                Belum punya akun?
            </span>

            <a
                href="register.php"
                class="text-success fw-bold text-decoration-none"
            >
                Daftar di sini
            </a>

        </div>

    </div>

</body>
</html>
