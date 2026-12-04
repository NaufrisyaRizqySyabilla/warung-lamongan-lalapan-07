
<?php

// memanggil koneksi database dan fungsi bantuan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// cek apakah pengguna sudah login
require_login();

// menyiapkan pesan error
$error = '';

// mengecek apakah form dikirim menggunakan method post
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // mengambil dan menghapus spasi di awal dan akhir nama kategori
    $n = trim($_POST['nama_kategori'] ?? '');

    // mengecek apakah nama kategori tidak kosong
    if ($n !== '') {
        try {

            // menyiapkan perintah untuk menambahkan kategori
            $st = $pdo->prepare(
                "INSERT INTO kategori(nama_kategori) VALUES(?)"
            );

            // menyimpan nama kategori ke database
            $st->execute([$n]);

        } catch (Throwable $e) {

            // menampilkan pesan jika kategori gagal disimpan
            $error = 'Kategori sudah ada atau tidak dapat disimpan.';
        }
    }
}

// menghapus kategori
if (isset($_GET['hapus'])) {

    try {

        // menyiapkan perintah untuk menghapus kategori berdasarkan id
        $st = $pdo->prepare(
            "DELETE FROM kategori WHERE id_kategori = ?"
        );

        // menjalankan perintah hapus kategori
        $st->execute([(int) $_GET['hapus']]);

    } catch (Throwable $e) {

        // menampilkan pesan jika kategori masih digunakan oleh menu
        $error = 'Kategori masih digunakan oleh menu.';
    }
}

// mengambil daftar kategori dan menghitung jumlah menu
$rows = $pdo->query("
    SELECT
        k.*,
        COUNT(m.id_menu) jumlah
    FROM kategori k
    LEFT JOIN menu m ON m.id_kategori = k.id_kategori
    GROUP BY k.id_kategori
    ORDER BY k.nama_kategori
")->fetchAll();

// judul halaman
$pageTitle = 'Kategori';

// memanggil bagian header
require __DIR__ . '/../includes/header.php';

?>

<!-- judul halaman kategori -->
<div class="page-heading">
    <h1>Kategori Menu</h1>
</div>

<!-- menampilkan pesan error jika ada -->
<?php if ($error): ?>

    <div class="alert alert-warning">
        <?= e($error) ?>
    </div>

<?php endif; ?>

<div class="row g-3">

    <!-- form untuk menambahkan kategori -->
    <div class="col-md-5">

        <div class="form-card">

            <h5 class="fw-bold">
                Tambah Kategori
            </h5>

            <form method="post">

                <!-- input nama kategori -->
                <input
                    class="form-control mb-3"
                    name="nama_kategori"
                    placeholder="Nama kategori"
                    required
                >

                <!-- tombol menyimpan kategori -->
                <button class="btn-green">
                    Simpan
                </button>

            </form>

        </div>

    </div>

    <!-- menampilkan daftar kategori -->
    <div class="col-md-7">

        <div class="panel">

            <div class="table-responsive">

                <table class="table">

                    <!-- judul kolom tabel -->
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th>Jumlah Menu</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>

                        <!-- mengulang data setiap kategori -->
                        <?php foreach ($rows as $r): ?>

                            <tr>

                                <!-- menampilkan nama kategori -->
                                <td>
                                    <?= e($r['nama_kategori']) ?>
                                </td>

                                <!-- menampilkan jumlah menu dalam kategori -->
                                <td>
                                    <?= $r['jumlah'] ?>
                                </td>

                                <!-- tombol untuk menghapus kategori -->
                                <td>
                                    <a
                                        class="btn btn-sm btn-outline-danger"
                                        href="?hapus=<?= $r['id_kategori'] ?>"
                                        data-confirm="Hapus kategori ini?"
                                    >
                                        Hapus
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<?php
// memanggil bagian footer
require __DIR__ . '/../includes/footer.php';
?>
