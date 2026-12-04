<?php

// memanggil koneksi database dan fungsi bantuan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// mengecek apakah pengguna sudah login
require_login();

// memanggil fungsi untuk menyimpan data menu
require_once __DIR__ . '/form.php';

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

        // mengambil dan memvalidasi data menu dari form
        [$n, $k, $h, $s, $g] = save_menu($pdo);

        // menyiapkan query untuk menambahkan menu baru
        $st = $pdo->prepare("
            INSERT INTO menu (
                nama_menu,
                id_kategori,
                harga,
                status_menu,
                gambar_menu
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        // menjalankan query dengan data menu yang baru
        $st->execute([
            $n,
            $k,
            $h,
            $s,
            $g
        ]);

        // kembali ke halaman daftar menu setelah berhasil
        redirect('menu/index.php');

    } catch (Throwable $e) {

        // menyimpan pesan error jika proses tambah menu gagal
        $error = $e->getMessage();

    }

}

// menentukan judul halaman
$pageTitle = 'Tambah Menu';

// memanggil tampilan header
require __DIR__ . '/../includes/header.php';

?>

<!-- menampilkan judul halaman dan tombol kembali -->
<div class="page-heading">

    <h1>Tambah Menu</h1>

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

<!-- menampilkan form untuk menambahkan menu -->
<div class="form-card">

    <form method="post" enctype="multipart/form-data"> 

        <!-- input untuk mengisi nama menu -->
        <label class="form-label">
            Nama Menu
        </label>

        <input
            class="form-control mb-3"
            name="nama_menu"
            required
        >

        <!-- pilihan kategori menu -->
        <label class="form-label">
            Kategori
        </label>

        <select
            class="form-select mb-3"
            name="id_kategori"
            required
        >

            <option value="">
                Pilih kategori
            </option>

            <!-- menampilkan daftar kategori dari database -->
            <?php foreach ($cats as $c): ?>

                <option value="<?= $c['id_kategori'] ?>">
                    <?= e($c['nama_kategori']) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <!-- input untuk mengisi harga menu -->
        <label class="form-label">
            Harga (Rp)
        </label>

        <input
            type="number"
            min="1"
            class="form-control mb-3"
            name="harga"
            required
        >

        <!-- input untuk mengunggah foto menu -->
        <label class="form-label">
            Foto Menu
        </label>

        <input
            type="file"
            class="form-control mb-3"
            name="gambar"
            accept=".jpg,.jpeg,.png,.webp"
        >

        <!-- menampilkan informasi format dan batas ukuran foto -->
        <small class="muted">
            JPG/PNG/WebP, maksimal 3 MB. Foto bisa diganti kapan saja.
        </small>

        <!-- pilihan status ketersediaan menu -->
        <label class="form-label d-block mt-3">
            Status
        </label>

        <select
            class="form-select mb-3"
            name="status_menu"
        >

            <option>
                Tersedia
            </option>

            <option value="Tidak Tersedia">
                Habis
            </option>

        </select>

        <!-- tombol untuk menyimpan menu baru -->
        <button class="btn-green">
            Simpan Menu
        </button>

    </form>

</div>

<?php
// memanggil tampilan footer
require __DIR__ . '/../includes/footer.php';
?>