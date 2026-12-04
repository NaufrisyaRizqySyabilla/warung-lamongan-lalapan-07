<?php

// memanggil koneksi database dan fungsi bantuan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// mengecek apakah pengguna sudah login
require_login();

// memanggil fungsi untuk menyimpan data menu
require_once __DIR__ . '/form.php';

// mengambil id menu dari url
$id = (int) ($_GET['id'] ?? 0);

// mengambil data menu berdasarkan id
$st = $pdo->prepare(
    "SELECT * FROM menu WHERE id_menu = ?"
);

$st->execute([$id]);
$m = $st->fetch();

// kembali ke halaman menu jika data tidak ditemukan
if (!$m) {
    redirect('menu/index.php');
}

// mengambil daftar kategori dari database
$cats = $pdo->query("
    SELECT *
    FROM kategori
    ORDER BY nama_kategori
")->fetchAll();

// menyiapkan variabel untuk pesan error
$error = '';

// memeriksa apakah form dikirim menggunakan metode post
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        // menyimpan data menu yang sudah diedit
        [$n, $k, $h, $s, $g] = save_menu($pdo, $m);

        // menyiapkan query untuk memperbarui data menu
        $up = $pdo->prepare("
            UPDATE menu
            SET
                nama_menu = ?,
                id_kategori = ?,
                harga = ?,
                status_menu = ?,
                gambar_menu = ?
            WHERE id_menu = ?
        ");

        // menjalankan query dengan data menu yang baru
        $up->execute([
            $n,
            $k,
            $h,
            $s,
            $g,
            $id
        ]);

        // kembali ke halaman daftar menu setelah berhasil
        redirect('menu/index.php');

    } catch (Throwable $e) {

        // menyimpan pesan error jika proses edit gagal
        $error = $e->getMessage();

    }
}

// menentukan judul halaman
$pageTitle = 'Edit Menu';

// memanggil tampilan header
require __DIR__ . '/../includes/header.php';

?>

<!-- menampilkan judul halaman dan tombol kembali -->
<div class="page-heading">

    <h1>Edit Menu</h1>

    <a href="index.php" class="btn btn-light">
        Kembali
    </a>

</div>

<!-- menampilkan pesan error jika terjadi kesalahan -->
<?php if ($error): ?>

    <div class="alert alert-danger">
        <?= e($error) ?>
    </div>

<?php endif; ?>

<!-- menampilkan form untuk mengedit menu -->
<div class="form-card">

    <form method="post" enctype="multipart/form-data">

        <!-- input untuk mengubah nama menu -->
        <label class="form-label">
            Nama Menu
        </label>

        <input
            class="form-control mb-3"
            name="nama_menu"
            value="<?= e($m['nama_menu']) ?>"
            required
        >

        <!-- pilihan kategori menu -->
        <label class="form-label">
            Kategori
        </label>

        <select
            class="form-select mb-3"
            name="id_kategori"
        >

            <!-- menampilkan semua kategori dari database -->
            <?php foreach ($cats as $c): ?>

                <option
                    value="<?= $c['id_kategori'] ?>"
                    <?= $m['id_kategori'] == $c['id_kategori'] ? 'selected' : '' ?>
                >
                    <?= e($c['nama_kategori']) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <!-- input untuk mengubah harga menu -->
        <label class="form-label">
            Harga
        </label>

        <input
            type="number"
            class="form-control mb-3"
            name="harga"
            value="<?= e($m['harga']) ?>"
            required
        >

        <!-- menampilkan foto menu yang sedang digunakan -->
        <label class="form-label">
            Foto Saat Ini
        </label>

        <img
            class="image-preview mb-2"
            src="../<?= e($m['gambar_menu'] ?: 'assets/img/logo.png') ?>"
        >

        <!-- input untuk mengunggah foto menu baru -->
        <input
            type="file"
            class="form-control mb-3"
            name="gambar"
            accept=".jpg,.jpeg,.png,.webp"
        >

        <!-- pilihan status ketersediaan menu -->
        <label class="form-label">
            Status
        </label>

        <select
            class="form-select mb-3"
            name="status_menu"
        >

            <!-- memilih status tersedia -->
            <option
                value="Tersedia"
                <?= $m['status_menu'] === 'Tersedia' ? 'selected' : '' ?>
            >
                Tersedia
            </option>

            <!-- memilih status tidak tersedia atau habis -->
            <option
                value="Tidak Tersedia"
                <?= $m['status_menu'] !== 'Tersedia' ? 'selected' : '' ?>
            >
                Habis
            </option>

        </select>

        <!-- tombol untuk menyimpan perubahan menu -->
        <button class="btn-green">
            Simpan Perubahan
        </button>

    </form>

</div>

<?php
// memanggil tampilan footer
require __DIR__ . '/../includes/footer.php';
?>