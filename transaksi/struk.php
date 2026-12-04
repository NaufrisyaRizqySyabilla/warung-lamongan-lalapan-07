
<?php

// memanggil koneksi database dan fungsi bantuan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// cek apakah pengguna sudah login
require_login();

// mengambil ID transaksi
$id = (int) ($_GET['id'] ?? 0);

// mengambil data transaksi dan pengelola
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

// menghentikan proses jika transaksi tidak ditemukan
if (!$t) {
    exit('Transaksi tidak ditemukan');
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

?>

<!doctype html>
<html lang="id">

<head>

    <meta charset="utf-8">

    <!-- menampilkan kode transaksi pada judul tab -->
    <title>Nota <?= e($t['kode_transaksi']) ?></title>

    <!-- mengatur tampilan nota -->
    <style>
        body {
            font: 14px Arial;
            color: #222;
        }

        .receipt {
            width: 320px;
            margin: 20px auto;
        }

        .center {
            text-align: center;
        }

        .logo {
            width: 80px;
        }

        .line {
            border-top: 1px dashed #555;
            margin: 10px 0;
        }

        /* mengatur tampilan informasi transaksi */
        .info {
            text-align: left;
            font-size: 14px;
        }

        .info-row {
            display: grid;
            grid-template-columns: 85px 12px 1fr;
            margin-bottom: 2px;
        }

        /* mengatur tampilan tabel menu */
        table {
            width: 100%;
            font-size: 13px;
            border-collapse: collapse;
            text-align: left;
        }

        td {
            padding: 4px 0;
        }

        .menu-name {
            text-align: left;
        }

        .right {
            text-align: right;
        }

        /* menyembunyikan tombol saat nota dicetak */
        @media print {
            button {
                display: none;
            }
        }
    </style>

</head>

<body>

    <!-- bagian utama nota -->
    <div class="receipt center">

        <!-- menampilkan logo warung -->
        <img
            class="logo"
            src="../assets/img/logo.png"
        >

        <!-- menampilkan nama dan slogan warung -->
        <h3>Warung Lamongan Lalapan 07</h3>

        <small>
            Nikmat, Lezat, dan Bikin Kenyang!
        </small>

        <div class="line"></div>

        <!-- menampilkan informasi transaksi -->
        <div class="info">

            <div class="info-row">
                <span>Kode</span>
                <span>:</span>
                <span><?= e($t['kode_transaksi']) ?></span>
            </div>

            <div class="info-row">
                <span>Tanggal</span>
                <span>:</span>
                <span><?= e($t['tanggal_transaksi']) ?></span>
            </div>

            <div class="info-row">
                <span>Pengelola</span>
                <span>:</span>
                <span><?= e($t['nama']) ?></span>
            </div>

            <div class="info-row">
                <span>Jenis</span>
                <span>:</span>
                <span><?= e($t['jenis_pesanan']) ?></span>
            </div>

            <!-- menampilkan nomor meja atau nama pelanggan -->
            <div class="info-row">

                <?php if ($t['nomor_meja']): ?>

                    <span>Meja</span>
                    <span>:</span>
                    <span><?= e($t['nomor_meja']) ?></span>

                <?php else: ?>

                    <span>Pelanggan</span>
                    <span>:</span>
                    <span><?= e($t['nama_pelanggan']) ?></span>

                <?php endif; ?>

            </div>

        </div>

        <div class="line"></div>

        <!-- menampilkan daftar menu yang dipesan -->
        <table>

            <?php foreach ($items as $x): ?>

                <tr>
                    <td colspan="2" class="menu-name">

                        <?= e($x['nama_menu']) ?>

                        <?= $x['varian']
                            ? '(' . e($x['varian']) . ')'
                            : ''
                        ?>

                    </td>
                </tr>

                <!-- menampilkan jumlah, harga, dan subtotal menu -->
                <tr>

                    <td>
                        <?= $x['jumlah'] ?>
                        x
                        <?= rupiah($x['harga_satuan']) ?>
                    </td>

                    <td class="right">
                        <?= rupiah($x['subtotal']) ?>
                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

        <div class="line"></div>

        <!-- menampilkan total dan informasi pembayaran -->
        <table>

            <tr>
                <td>
                    <b>Total</b>
                </td>

                <td class="right">
                    <b>
                        <?= rupiah($t['total_harga']) ?>
                    </b>
                </td>
            </tr>

            <tr>
                <td>Metode</td>

                <td class="right">
                    <?= e($t['metode_pembayaran']) ?>
                </td>
            </tr>

            <tr>
                <td>Diterima</td>

                <td class="right">
                    <?= rupiah($t['uang_diterima']) ?>
                </td>
            </tr>

            <tr>
                <td>Kembalian</td>

                <td class="right">
                    <?= rupiah($t['kembalian']) ?>
                </td>
            </tr>

        </table>

        <div class="line"></div>

        <!-- menampilkan ucapan terima kasih -->
        Terima kasih telah berkunjung!

        <p>
            <!-- tombol untuk mencetak nota -->
            <button onclick="window.print()">
                Cetak Nota
            </button>
        </p>

    </div>

    <!-- menjalankan cetak nota secara otomatis saat halaman dibuka -->
    <script>
        window.onload = () => window.print();
    </script>

</body>

</html>
