
<?php

// manggil koneksi database dan fungsi bantuan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// cek apakah pengguna sudah login
require_login();

// cek apakah halaman diakses lewat post
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('transaksi/pemesanan.php');
}

// mengambil data keranjang dari form
$cart = json_decode($_POST['cart_json'] ?? '[]', true);

// cek apakah keranjang berisi pesanan
if (!is_array($cart) || !count($cart)) {
    redirect('transaksi/pemesanan.php');
}

// menyiapkan data pesanan dan total harga
$items = [];
$total = 0;

// mengecek setiap menu yang ada di keranjang
foreach ($cart as $x) {

    $id = (int)($x['id'] ?? 0);
    $qty = (int)($x['qty'] ?? 0);

    // melewati menu jika id atau jumlahnya tidak valid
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

    // melewati menu jika tidak ditemukan
    if (!$m) {
        continue;
    }

    $variant = $x['variant'] ?? null;

    // cek apakah pilihan bagian ayam sudah sesuai
    if (
        is_chicken($m['nama_menu']) &&
        !in_array($variant, ['Dada', 'Paha'], true)
    ) {
        redirect('transaksi/pemesanan.php');
    }

    // menyimpan data menu ke daftar pesanan
    $items[] = [
        'menu' => $m,
        'qty' => $qty,
        'variant' => $variant
    ];

    // menghitung total harga pesanan
    $total += (float)$m['harga'] * $qty;
}

// cek apakah ada pesanan dan total harganya
if (!$items || $total <= 0) {
    redirect('transaksi/pemesanan.php');
}

// mengambil jenis pesanan
$jenis = $_POST['jenis_pesanan'] ?? 'Makan di Tempat';

// cek apakah jenis pesanan sesuai pilihan
if (!in_array($jenis, ['Makan di Tempat', 'Bungkus'], true)) {
    redirect('transaksi/pemesanan.php');
}

// mengambil nomor meja atau nama pelanggan sesuai jenis pesanan
$meja = $jenis === 'Makan di Tempat'
    ? trim($_POST['nomor_meja'] ?? '')
    : null;

$nama = $jenis === 'Bungkus'
    ? trim($_POST['nama_pelanggan'] ?? '')
    : null;

// cek apakah nomor meja atau nama pelanggan sudah diisi
if (
    ($jenis === 'Makan di Tempat' && !$meja) ||
    ($jenis === 'Bungkus' && !$nama)
) {
    redirect('transaksi/pemesanan.php');
}

$error = '';

// mengambil metode dan nominal pembayaran sebelumnya
$metode = $_POST['metode_pembayaran'] ?? '';
$uangDiterima = trim((string)($_POST['uang_diterima'] ?? ''));

// proses pembayaran
if (isset($_POST['proses'])) {

    // mengubah nominal uang menjadi angka
    $uangAngka = str_replace('.', '', $uangDiterima);

    // mengecek format nominal uang
    $formatUangValid = preg_match('/^\d+(?:\.\d{3})*$/', $uangDiterima) === 1;

    // mengambil uang yang diterima atau menggunakan total untuk transfer/qris
    $terima = $metode === 'Tunai'
        ? (int)$uangAngka
        : $total;

    // mengecek metode pembayaran yang dipilih
    if (!in_array($metode, ['Tunai', 'Transfer/QRIS'], true)) {

        $error = 'Pilih metode pembayaran.';

    // mengecek apakah nominal tunai berupa angka
    } elseif (
        $metode === 'Tunai' &&
        !$formatUangValid
    ) {

        $error = 'Nominal uang diterima harus berupa angka.';

    // mengecek apakah uang yang diterima sudah cukup
    } elseif ($terima < $total) {

        $error = 'Uang diterima kurang dari total pembayaran.';

    } else {

        try {

            // memulai transaksi database
            $pdo->beginTransaction();

            // membuat kode transaksi secara otomatis
            $kode = 'LL07-' . date('ymdHis') . '-' . random_int(10, 99);

            // menyimpan data transaksi utama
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

            // mengambil id transaksi yang baru dibuat
            $tid = (int)$pdo->lastInsertId();

            // menyiapkan query untuk menyimpan detail pesanan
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

            // menyimpan setiap menu ke detail transaksi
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

            // menyimpan semua perubahan ke database
            $pdo->commit();

            // pindah ke halaman sukses dan mengosongkan keranjang
            header('Location: sukses.php?id=' . $tid . '&clear_cart=1');
            exit;

        } catch (Throwable $e) {

            // membatalkan penyimpanan jika terjadi kesalahan
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = 'Transaksi gagal disimpan. Periksa kembali struktur database.';

        }

    }

}

// mengatur judul dan tampilan halaman pembayaran
$pageTitle = 'Pembayaran';

require __DIR__ . '/../includes/header.php';

?>

<!-- menampilkan judul halaman dan tombol kembali -->
<div class="page-heading">
    <h1>Pembayaran</h1>

    <a href="pemesanan.php" class="btn btn-light">
        Kembali
    </a>
</div>

<!-- menampilkan pesan jika pembayaran mengalami kesalahan -->
<?php if ($error): ?>

    <div class="alert alert-danger">
        <?= e($error) ?>
    </div>

<?php endif; ?>

<!-- membagi tampilan menjadi dua bagian -->
<div class="row g-3">

    <!-- bagian rincian pesanan -->
    <div class="col-lg-7">

        <div class="form-card">

            <h5 class="fw-bold">
                Rincian Pesanan
            </h5>

            <!-- menampilkan semua menu yang dipesan -->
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

                    <!-- menampilkan harga setiap menu -->
                    <strong>
                        <?= rupiah($it['menu']['harga'] * $it['qty']) ?>
                    </strong>

                </div>

            <?php endforeach; ?>

            <!-- menampilkan total seluruh pesanan -->
            <div class="cart-total d-flex justify-content-between mt-3">

                <span>Total</span>

                <span>
                    <?= rupiah($total) ?>
                </span>

            </div>

            <!-- menampilkan jenis pesanan dan informasi pelanggan -->
            <p class="muted mb-0">

                <?= e($jenis) ?>

                <?= $meja
                    ? '• Meja ' . e($meja)
                    : '• ' . e($nama)
                ?>

            </p>

        </div>

    </div>

    <!-- bagian form pembayaran -->
    <div class="col-lg-5">

        <div class="form-card">

            <h5 class="fw-bold">
                Pembayaran
            </h5>

            <!-- form untuk mengirim data pembayaran -->
            <form method="post">

                <!-- menyimpan data keranjang -->
                <input
                    type="hidden"
                    name="cart_json"
                    value="<?= e(json_encode($cart)) ?>"
                >

                <!-- menyimpan jenis pesanan -->
                <input
                    type="hidden"
                    name="jenis_pesanan"
                    value="<?= e($jenis) ?>"
                >

                <!-- menyimpan nomor meja -->
                <input
                    type="hidden"
                    name="nomor_meja"
                    value="<?= e($meja) ?>"
                >

                <!-- menyimpan nama pelanggan -->
                <input
                    type="hidden"
                    name="nama_pelanggan"
                    value="<?= e($nama) ?>"
                >

                <!-- penanda untuk menjalankan proses pembayaran -->
                <input
                    type="hidden"
                    name="proses"
                    value="1"
                >

                <!-- memilih metode pembayaran -->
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

                    <option
                        value="Tunai"
                        <?= $metode === 'Tunai' ? 'selected' : '' ?>
                    >
                        Tunai
                    </option>

                    <option
                        value="Transfer/QRIS"
                        <?= $metode === 'Transfer/QRIS' ? 'selected' : '' ?>
                    >
                        Transfer/QRIS
                    </option>

                </select>

                <!-- tempat memasukkan uang jika pembayaran tunai -->
                <div id="cashField">

                    <label class="form-label">
                        Uang Diterima
                    </label>

                    <input
                        class="form-control mb-3"
                        type="text"
                        name="uang_diterima"
                        value="<?= e($uangDiterima) ?>"
                        placeholder="Masukkan nominal tunai"
                    >

                </div>

                <!-- menampilkan informasi pembayaran transfer/qris -->
                <div class="alert alert-info">

                    Untuk Transfer/QRIS, pastikan pembayaran sudah diterima sebelum menekan tombol simpan.

                </div>

                <!-- tombol untuk konfirmasi pembayaran -->
                <button class="btn-green w-100" type="submit">

                    Konfirmasi Pembayaran

                </button>

            </form>

        </div>

    </div>

</div>

<!-- mengatur tampilan input uang berdasarkan metode pembayaran -->
<script>

const metode = document.getElementById('metode');
const cashField = document.getElementById('cashField');
const cashInput = document.querySelector('input[name="uang_diterima"]');

// mengatur tampilan berdasarkan metode pembayaran
function aturMetode() {

    // menyembunyikan input uang jika memilih transfer/qris
    cashField.hidden = metode.value === 'Transfer/QRIS';

    // mewajibkan input uang jika memilih tunai
    cashInput.required = metode.value === 'Tunai';

}

// menjalankan pengaturan saat metode berubah
metode.addEventListener('change', aturMetode);

// mengembalikan tampilan sesuai metode yang tersimpan
aturMetode();

</script>

<!-- memanggil bagian footer -->
<?php require __DIR__ . '/../includes/footer.php'; ?>
