
<?php

// memanggil koneksi database dan fungsi bantuan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// mengecek apakah akun sudah pernah dibuat
$count = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

// pendaftaran hanya tersedia untuk akun pertama
if ($count > 0) {

    // mengarahkan pengguna ke halaman login jika akun sudah ada
    header('Location: login.php');
    exit;
}

// menyiapkan pesan error
$error = '';

// mengecek apakah form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // mengambil data dari form
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // mengecek kelengkapan data dan panjang password
    if ($nama === '' || $username === '' || strlen($password) < 6) {

        $error = 'Lengkapi semua data. Password minimal 6 karakter.';

    } else {

        // menyiapkan perintah untuk membuat akun pertama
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

        // mengarahkan pengguna ke halaman login setelah akun berhasil dibuat
        header('Location: login.php?created=1');
        exit;
    }
}

?>

<!doctype html>
<html lang="id">

<head>
    <!-- mengatur karakter dan tampilan halaman agar responsif -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- judul halaman pembuatan akun -->
    <title>Buat Akun | Warung Lamongan Lalapan 07</title>

    <!-- memanggil file css bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- memanggil file css utama website -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>

<!-- mengatur posisi form di tengah halaman -->
<body class="d-flex align-items-center justify-content-center min-vh-100">

    <!-- bagian utama form pembuatan akun -->
    <div class="form-card col-11 col-md-5">

        <!-- menampilkan logo warung -->
        <img
            src="../assets/img/logo.png"
            width="100"
            class="d-block mx-auto"
            alt="Logo Warung Lamongan Lalapan 07"
        >

        <!-- menampilkan judul halaman -->
        <h3 class="text-center fw-bold text-success">
            Buat Akun
        </h3>

        <!-- menampilkan informasi pendaftaran akun pertama -->
        <p class="text-center muted">
            Pendaftaran hanya tersedia untuk akun pertama.
        </p>

        <!-- menampilkan pesan error jika ada -->
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <!-- form untuk membuat akun pertama -->
        <form method="post">

            <!-- input nama pengguna -->
            <label class="form-label">Nama</label>
            <input
                type="text"
                class="form-control mb-3"
                name="nama"
                required
            >

            <!-- input username -->
            <label class="form-label">Username</label>
            <input
                type="text"
                class="form-control mb-3"
                name="username"
                required
            >

            <!-- input password dengan minimal 6 karakter -->
            <label class="form-label">
                Password (minimal 6 karakter)
            </label>

            <input
                type="password"
                class="form-control mb-3"
                name="password"
                required
                minlength="6"
            >

            <!-- tombol untuk membuat akun -->
            <button type="submit" class="btn-green w-100">
                Buat Akun
            </button>

        </form>

    </div>

</body>
</html>
