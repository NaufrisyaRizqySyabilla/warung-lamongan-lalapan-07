
<?php

// memanggil koneksi database dan fungsi bantuan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// cek apakah pengguna sudah login
require_login();

// mengatur judul halaman
$pageTitle = 'Riwayat Transaksi';

// mengambil kata kunci pencarian
$q = trim($_GET['q'] ?? '');

// pencarian berdasarkan kode, pengelola, pelanggan, atau tanggal
$st = $pdo->prepare("
    SELECT t.*, u.nama
    FROM transaksi t
    JOIN users u ON u.id_user = t.id_user
    WHERE
        t.kode_transaksi LIKE ?
        OR u.nama LIKE ?
        OR COALESCE(t.nama_pelanggan, '') LIKE ?
        OR DATE_FORMAT(t.tanggal_transaksi, '%Y-%m-%d') LIKE ?
    ORDER BY t.id_transaksi DESC
");

// menambahkan tanda persen agar pencarian lebih fleksibel
$like = "%$q%";

// menjalankan pencarian berdasarkan kata kunci
$st->execute([
    $like,
    $like,
    $like,
    $like
]);

// mengambil semua data transaksi yang ditemukan
$rows = $st->fetchAll();

// memanggil bagian header
require __DIR__ . '/../includes/header.php';

?>

<!-- menampilkan judul halaman dan tombol buat pesanan -->
<div class="page-heading">
    <div>
        <h1>Riwayat Transaksi</h1>
        <div class="muted">
            Daftar transaksi yang sudah berhasil dibayar.
        </div>
    </div>

    <a class="btn-green" href="pemesanan.php">
        Buat Pesanan
    </a>
</div>

<!-- form untuk mencari transaksi -->
<form class="row g-2 mb-3">

    <div class="col">
        <input
            class="form-control"
            name="q"
            value="<?= e($q) ?>"
            placeholder="Cari kode, pengelola, pelanggan, atau tanggal"
        >
    </div>

    <div class="col-auto">
        <button class="btn-green">
            Cari
        </button>
    </div>

</form>

<!-- menampilkan tabel riwayat transaksi -->
<div class="panel">
    <div class="table-responsive">

        <table class="table">

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Kode</th>
                    <th>Pengelola</th>
                    <th>Pelanggan/Meja</th>
                    <th>Jenis</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <!-- menampilkan setiap data transaksi -->
                <?php foreach ($rows as $i => $r): ?>

                    <tr>
                        <td><?= $i + 1 ?></td>

                        <td>
                            <?= e($r['kode_transaksi']) ?>
                        </td>

                        <td>
                            <?= e($r['nama']) ?>
                        </td>

                        <td>
                            <?= e($r['nama_pelanggan'] ?: 'Meja ' . $r['nomor_meja']) ?>
                        </td>

                        <td>
                            <?= e($r['jenis_pesanan']) ?>
                        </td>

                        <td>
                            <?= rupiah($r['total_harga']) ?>
                        </td>

                        <td>
                            <?= e($r['metode_pembayaran']) ?>
                        </td>

                        <td>
                            <?= e($r['tanggal_transaksi']) ?>
                        </td>

                        <td>
                            <!-- tombol untuk melihat detail transaksi -->
                            <a
                                class="btn btn-sm btn-soft"
                                href="detail.php?id=<?= $r['id_transaksi'] ?>"
                            >
                                Detail
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <!-- menampilkan pesan jika transaksi tidak ditemukan -->
                <?php if (!$rows): ?>

                    <tr>
                        <td colspan="9" class="text-center">
                            Belum ada transaksi.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>
</div>

<!-- memanggil bagian footer -->
<?php require __DIR__ . '/../includes/footer.php'; ?>
