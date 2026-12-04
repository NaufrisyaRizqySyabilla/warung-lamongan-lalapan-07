
<?php

// memanggil koneksi database dan fungsi bantuan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// cek apakah pengguna sudah login
require_login();

// mengambil ID transaksi
$id = (int) ($_GET['id'] ?? 0);

// mengambil data transaksi dan nama pengelola
$st = $pdo->prepare("
    SELECT
        t.*,
        u.nama
    FROM transaksi t
    JOIN users u ON u.id_user = t.id_user
    WHERE id_transaksi = ?
");

$st->execute([$id]);

$t = $st->fetch();

// kembali ke riwayat jika transaksi tidak ditemukan
if (!$t) {
    redirect('transaksi/riwayat.php');
}

// mengambil detail menu transaksi
$d = $pdo->prepare("
    SELECT
        d.*,
        m.nama_menu
    FROM detail_transaksi d
    JOIN menu m ON m.id_menu = d.id_menu
    WHERE d.id_transaksi = ?
");

$d->execute([$id]);

$items = $d->fetchAll();

// mengatur judul halaman
$pageTitle = 'Detail Transaksi';

// memanggil bagian header
require __DIR__ . '/../includes/header.php';

?>

<!-- menampilkan judul halaman dan tombol kembali -->
<div class="page-heading">

    <h1>Detail Transaksi</h1>

    <a href="riwayat.php" class="btn btn-light">
        Kembali
    </a>

</div>

<!-- menampilkan informasi transaksi -->
<div class="panel">

    <div class="row mb-3">

        <div class="col-md-6">

            <b>Kode:</b>
            <?= e($t['kode_transaksi']) ?>
            <br>

            <b>Pengelola:</b>
            <?= e($t['nama']) ?>
            <br>

            <b>Tanggal:</b>
            <?= e($t['tanggal_transaksi']) ?>

        </div>

        <div class="col-md-6">

            <b>Jenis:</b>
            <?= e($t['jenis_pesanan']) ?>
            <br>

            <b>Meja/Pelanggan:</b>
            <?= e($t['nama_pelanggan'] ?: 'Meja ' . $t['nomor_meja']) ?>
            <br>

            <b>Metode:</b>
            <?= e($t['metode_pembayaran']) ?>

        </div>

    </div>

    <!-- menampilkan daftar menu yang dibeli -->
    <div class="table-responsive">

        <table class="table">

            <thead>
                <tr>
                    <th>Menu</th>
                    <th>Varian</th>
                    <th>Jumlah</th>
                    <th>Harga</th>
                    <th>Subtotal</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($items as $x): ?>

                    <tr>

                        <td>
                            <?= e($x['nama_menu']) ?>
                        </td>

                        <td>
                            <?= e($x['varian'] ?? '-') ?>
                        </td>

                        <td>
                            <?= $x['jumlah'] ?>
                        </td>

                        <td>
                            <?= rupiah($x['harga_satuan']) ?>
                        </td>

                        <td>
                            <?= rupiah($x['subtotal']) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    </div>

    <!-- menampilkan total harga transaksi -->
    <h4 class="text-end text-success fw-bold">
        Total: <?= rupiah($t['total_harga']) ?>
    </h4>

    <!-- menampilkan uang diterima dan kembalian -->
    <p class="text-end">
        Diterima: <?= rupiah($t['uang_diterima']) ?>
        |
        Kembalian: <?= rupiah($t['kembalian']) ?>
    </p>

    <!-- tombol untuk mencetak nota -->
    <a
        class="btn-green"
        href="struk.php?id=<?= $id ?>"
        target="_blank"
    >
        Cetak Nota
    </a>

</div>

<!-- memanggil bagian footer -->
<?php require __DIR__ . '/../includes/footer.php'; ?>
