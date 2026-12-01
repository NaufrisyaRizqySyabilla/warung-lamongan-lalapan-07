<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

// memastikan halaman diakses melalui POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('transaksi/pemesanan.php');
}

// mengambil data keranjang
$cart = json_decode($_POST['cart_json'] ?? '[]', true);

if (!is_array($cart) || !count($cart)) {
    redirect('transaksi/pemesanan.php');
}

// menyiapkan data pesanan
$items = [];
$total = 0;

foreach ($cart as $x) {

    $id = (int)($x['id'] ?? 0);
    $qty = (int)($x['qty'] ?? 0);

    if ($id < 1 || $qty < 1) {
        continue;
    }

    // mengambil menu yang masih tersedia
    $st = $pdo->prepare("
        SELECT * FROM menu
        WHERE id_menu = ? AND status_menu = 'Tersedia'
    ");

    $st->execute([$id]);
    $m = $st->fetch();

    if (!$m) {
        continue;
    }

    $variant = $x['variant'] ?? null;

    // memeriksa varian ayam
    if (
        is_chicken($m['nama_menu']) &&
        !in_array($variant, ['Dada', 'Paha'], true)
    ) {
        redirect('transaksi/pemesanan.php');
    }

    $items[] = [
        'menu' => $m,
        'qty' => $qty,
        'variant' => $variant
    ];

    $total += (float)$m['harga'] * $qty;
}

if (!$items || $total <= 0) {
    redirect('transaksi/pemesanan.php');
}

// mengambil jenis pesanan
$jenis = $_POST['jenis_pesanan'] ?? 'Makan di Tempat';

if (!in_array($jenis, ['Makan di Tempat', 'Bungkus'], true)) {
    redirect('transaksi/pemesanan.php');
}

// mengambil data meja atau pelanggan
$meja = $jenis === 'Makan di Tempat'
    ? trim($_POST['nomor_meja'] ?? '')
    : null;

$nama = $jenis === 'Bungkus'
    ? trim($_POST['nama_pelanggan'] ?? '')
    : null;

if (
    ($jenis === 'Makan di Tempat' && !$meja) ||
    ($jenis === 'Bungkus' && !$nama)
) {
    redirect('transaksi/pemesanan.php');
}

$error = '';

// PROSES PEMBAYARAN
if (isset($_POST['proses'])) {

    $metode = $_POST['metode_pembayaran'] ?? '';

    $terima = $metode === 'Tunai'
    ? (int) str_replace('.', '', $_POST['uang_diterima'] ?? '0')
    : $total;

    if (!in_array($metode, ['Tunai', 'Transfer/QRIS'], true)) {

        $error = 'Pilih metode pembayaran.';

    } elseif ($terima < $total) {

        $error = 'Uang diterima kurang dari total pembayaran.';

    } else {

        try {

            // memulai transaksi database
            $pdo->beginTransaction();

            // membuat kode transaksi
            $kode = 'LL07-' . date('ymdHis') . '-' . random_int(10, 99);

            // menyimpan transaksi utama
            $st = $pdo->prepare("
                INSERT INTO transaksi (
                    kode_transaksi,
                    id_user,
                    jenis_pesanan,
                    nama_pelanggan,
                    nomor_meja,
                    total_harga,
                    metode_pembayaran,
                    uang_diterima,
                    kembalian
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $st->execute([
                $kode,
                current_user()['id_user'],
                $jenis,
                $nama,
                $meja,
                $total,
                $metode,
                $terima,
                max(0, $terima - $total)
            ]);

            // mengambil ID transaksi
            $tid = (int)$pdo->lastInsertId();

            // menyimpan detail pesanan
            $d = $pdo->prepare("
                INSERT INTO detail_transaksi (
                    id_transaksi,
                    id_menu,
                    varian,
                    jumlah,
                    harga_satuan,
                    subtotal,
                    catatan
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($items as $it) {

                $d->execute([
                    $tid,
                    $it['menu']['id_menu'],
                    $it['variant'] ?: null,
                    $it['qty'],
                    $it['menu']['harga'],
                    $it['menu']['harga'] * $it['qty'],
                    null
                ]);

            }

            // menyimpan seluruh perubahan database
            $pdo->commit();

            // menuju halaman sukses dengan tanda untuk mengosongkan keranjang
            header('Location: sukses.php?id=' . $tid . '&clear_cart=1');
            exit;

        } catch (Throwable $e) {

            // membatalkan transaksi jika terjadi kesalahan
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = 'Transaksi gagal disimpan. Periksa kembali struktur database.';

        }

    }

}


// TAMPILAN PEMBAYARAN
$pageTitle = 'Pembayaran';

require __DIR__ . '/../includes/header.php';

?>

<div class="page-heading">
    <h1>Pembayaran</h1>

    <a href="pemesanan.php" class="btn btn-light">
        Kembali
    </a>
</div>

<?php if ($error): ?>

    <div class="alert alert-danger">
        <?= e($error) ?>
    </div>

<?php endif; ?>

<div class="row g-3">

    <!-- RINCIAN PESANAN -->
    <div class="col-lg-7">

        <div class="form-card">

            <h5 class="fw-bold">
                Rincian Pesanan
            </h5>

            <?php foreach ($items as $it): ?>

                <div class="d-flex justify-content-between py-2 border-bottom">

                    <span>
                        <?= e($it['menu']['nama_menu']) ?>
                        × <?= $it['qty'] ?>

                        <?= $it['variant']
                            ? '(' . e($it['variant']) . ')'
                            : ''
                        ?>
                    </span>

                    <strong>
                        <?= rupiah($it['menu']['harga'] * $it['qty']) ?>
                    </strong>

                </div>

            <?php endforeach; ?>

            <div class="cart-total d-flex justify-content-between mt-3">

                <span>Total</span>

                <span>
                    <?= rupiah($total) ?>
                </span>

            </div>

            <p class="muted mb-0">

                <?= e($jenis) ?>

                <?= $meja
                    ? '• Meja ' . e($meja)
                    : '• ' . e($nama)
                ?>

            </p>

        </div>

    </div>

    <!-- PEMBAYARAN -->
    <div class="col-lg-5">

        <div class="form-card">

            <h5 class="fw-bold">
                Pembayaran
            </h5>

            <form method="post">

                <input
                    type="hidden"
                    name="cart_json"
                    value="<?= e(json_encode($cart)) ?>"
                >

                <input
                    type="hidden"
                    name="jenis_pesanan"
                    value="<?= e($jenis) ?>"
                >

                <input
                    type="hidden"
                    name="nomor_meja"
                    value="<?= e($meja) ?>"
                >

                <input
                    type="hidden"
                    name="nama_pelanggan"
                    value="<?= e($nama) ?>"
                >

                <input
                    type="hidden"
                    name="proses"
                    value="1"
                >

                <label class="form-label">
                    Metode Pembayaran
                </label>

                <select
                    class="form-select mb-3"
                    name="metode_pembayaran"
                    id="metode"
                    required
                >

                    <option value="">
                        Pilih metode
                    </option>

                    <option value="Tunai">
                        Tunai
                    </option>

                    <option value="Transfer/QRIS">
                        Transfer/QRIS
                    </option>

                </select>

                <div id="cashField">

                    <label class="form-label">
                        Uang Diterima
                    </label>

                    <input
                        class="form-control mb-3"
                        type="text"
                        name="uang_diterima"
                        min="<?= $total ?>"
                        placeholder="Masukkan nominal tunai"
                    >

                </div>

                <div class="alert alert-info">

                    Untuk Transfer/QRIS, pastikan pembayaran sudah diterima sebelum menekan tombol simpan.

                </div>

                <button class="btn-green w-100" type="submit">

                    Konfirmasi Pembayaran

                </button>

            </form>

        </div>

    </div>

</div>

<script>

document.getElementById('metode').addEventListener('change', function() {

    const cashField = document.getElementById('cashField');
    const cashInput = document.querySelector('input[name="uang_diterima"]');

    cashField.hidden = this.value === 'Transfer/QRIS';

    cashInput.required = this.value === 'Tunai';

});

</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
