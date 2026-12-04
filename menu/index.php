<?php

// memanggil koneksi database dan fungsi bantuan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// mengecek apakah pengguna sudah login
require_login();

// menentukan judul halaman
$pageTitle = 'Pengelolaan Menu';

// mengambil kata kunci pencarian dari url
$q = trim($_GET['q'] ?? '');

// menyiapkan query untuk mengambil data menu dan kategorinya
$sql = "
    SELECT
        m.*,
        k.nama_kategori
    FROM menu m
    JOIN kategori k ON k.id_kategori = m.id_kategori
";

// menyiapkan array untuk menampung parameter pencarian
$params = [];

// memeriksa apakah ada kata kunci pencarian
if ($q !== '') {

    // menambahkan kondisi pencarian berdasarkan nama menu atau kategori
    $sql .= "
        WHERE
            m.nama_menu LIKE ?
            OR k.nama_kategori LIKE ?
    ";

    // mengisi parameter pencarian
    $params = [
        "%$q%",
        "%$q%"
    ];

}

// mengurutkan data berdasarkan kategori dan nama menu
$sql .= "
    ORDER BY
        k.nama_kategori,
        m.nama_menu
";

// menyiapkan dan menjalankan query
$st = $pdo->prepare($sql);
$st->execute($params);

// mengambil semua hasil query
$rows = $st->fetchAll();

// memanggil tampilan header
require __DIR__ . '/../includes/header.php';

?>

<!-- menampilkan judul halaman dan tombol tambah menu -->
<div class="page-heading">

    <div>
        <h1>Pengelolaan Menu</h1>

        <div class="muted">
            Tambah, ubah, dan kelola ketersediaan menu.
        </div>
    </div>

    <!-- tombol untuk membuka halaman tambah menu -->
    <a class="btn-green" href="tambah.php">
        <i class="fa fa-plus"></i>
        Tambah Menu
    </a>

</div>

<!-- form untuk mencari menu -->
<form class="row g-2 mb-3">

    <div class="col">
        <input
            class="form-control"
            name="q"
            value="<?= e($q) ?>"
            placeholder="Cari nama menu atau kategori..."
        >
    </div>

    <!-- tombol untuk menjalankan pencarian -->
    <div class="col-auto">
        <button class="btn-green">
            Cari
        </button>
    </div>

</form>

<!-- menampilkan daftar menu dalam bentuk tabel -->
<div class="panel">

    <div class="table-responsive">

        <table class="table align-middle">

            <!-- judul setiap kolom tabel -->
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <!-- menampilkan setiap data menu -->
                <?php foreach ($rows as $m): ?>

                    <tr>

                        <!-- menampilkan foto menu -->
                        <td>
                            <img
                                src="../<?= e($m['gambar_menu'] ?: 'assets/img/logo.png') ?>"
                                width="65"
                                height="55"
                                style="object-fit:cover;border-radius:8px"
                            >
                        </td>

                        <!-- menampilkan nama menu -->
                        <td class="fw-bold">
                            <?= e($m['nama_menu']) ?>
                        </td>

                        <!-- menampilkan nama kategori -->
                        <td>
                            <?= e($m['nama_kategori']) ?>
                        </td>

                        <!-- menampilkan harga dalam format rupiah -->
                        <td>
                            <?= rupiah($m['harga']) ?>
                        </td>

                        <!-- menampilkan status ketersediaan menu -->
                        <td>
                            <span class="status-pill <?= $m['status_menu'] === 'Tersedia' ? '' : 'status-off' ?>">
                                <?= e($m['status_menu'] === 'Tersedia' ? 'Tersedia' : 'Habis') ?>
                            </span>
                        </td>

                        <!-- menampilkan tombol edit dan hapus -->
                        <td>

                            <!-- tombol untuk mengedit data menu -->
                            <a
                                class="btn btn-sm btn-soft"
                                href="edit.php?id=<?= $m['id_menu'] ?>"
                            >
                                Edit
                            </a>

                            <!-- tombol untuk menghapus menu -->
                            <a
                                class="btn btn-sm btn-outline-danger"
                                data-confirm="Hapus menu ini? Menu yang sudah pernah masuk transaksi tidak dapat dihapus."
                                href="hapus.php?id=<?= $m['id_menu'] ?>"
                            >
                                Hapus
                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <!-- menampilkan pesan jika tidak ada menu yang ditemukan -->
                <?php if (!$rows): ?>

                    <tr>
                        <td colspan="6" class="text-center">
                            Menu tidak ditemukan.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php
// memanggil tampilan footer
require __DIR__ . '/../includes/footer.php';
?>