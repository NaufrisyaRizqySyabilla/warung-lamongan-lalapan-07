<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare("
    SELECT * FROM transaksi
    WHERE id_transaksi = ?
");
$st->execute([$id]);
$t = $st->fetch();

if (!$t) {
    redirect('transaksi/riwayat.php');
}

$pageTitle = 'Transaksi Berhasil';
require __DIR__ . '/../includes/header.php';
?>

<!-- Kosongkan keranjang setelah transaksi berhasil -->
<script>
    localStorage.removeItem('lalapan07_cart');
</script>

<div class="form-card text-center mx-auto"
     style="max-width:520px; margin-top:50px">

    <div class="display-1 text-success">
        <i class="fa fa-circle-check"></i>
    </div>

    <h2 class="fw-bold text-success">Berhasil!</h2>

    <p>Transaksi berhasil disimpan.</p>

    <h4><?= e($t['kode_transaksi']) ?></h4>

    <div class="d-grid gap-2">

        <a class="btn-green"
           href="struk.php?id=<?= $id ?>"
           target="_blank">
            Cetak Nota
        </a>

        <a class="btn btn-soft" href="pemesanan.php">
            Buat Pesanan Baru
        </a>

        <a href="riwayat.php">
            Lihat Riwayat Transaksi
        </a>

    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
