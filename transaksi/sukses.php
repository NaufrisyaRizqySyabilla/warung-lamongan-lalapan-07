
<?php

// memanggil koneksi database dan fungsi bantuan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// cek apakah pengguna sudah login
require_login();

// mengambil ID transaksi
$id = (int)($_GET['id'] ?? 0);

// mengambil data transaksi berdasarkan ID
$st = $pdo->prepare("
    SELECT * FROM transaksi
    WHERE id_transaksi = ?
");
$st->execute([$id]);
$t = $st->fetch();

// kembali ke riwayat jika transaksi tidak ditemukan
if (!$t) {
    redirect('transaksi/riwayat.php');
}

// mengatur judul halaman
$pageTitle = 'Transaksi Berhasil';

// memanggil bagian header
require __DIR__ . '/../includes/header.php';
?>

<script>
    // mengosongkan keranjang setelah transaksi berhasil
    localStorage.removeItem('lalapan07_cart');

    // menghapus data jenis pesanan setelah transaksi berhasil
    localStorage.removeItem('lalapan07_order_info');
</script>

<!-- menampilkan informasi bahwa transaksi berhasil -->
<div class="form-card text-center mx-auto"
     style="max-width:520px; margin-top:50px">

    <div class="display-1 text-success">
        <i class="fa fa-circle-check"></i>
    </div>

    <h2 class="fw-bold text-success">Berhasil!</h2>

    <p>Transaksi berhasil disimpan.</p>

    <!-- menampilkan kode transaksi -->
    <h4><?= e($t['kode_transaksi']) ?></h4>

    <!-- menampilkan tombol setelah transaksi berhasil -->
    <div class="d-grid gap-2">

        <!-- tombol untuk mencetak nota -->
        <a class="btn-green"
           href="struk.php?id=<?= $id ?>"
           target="_blank">
            Cetak Nota
        </a>

        <!-- tombol untuk membuat pesanan baru -->
        <a class="btn btn-soft" href="pemesanan.php">
            Buat Pesanan Baru
        </a>

        <!-- tombol untuk melihat riwayat transaksi -->
        <a href="riwayat.php">
            Lihat Riwayat Transaksi
        </a>

    </div>
</div>

<!-- memanggil bagian footer -->
<?php require __DIR__ . '/../includes/footer.php'; ?>
