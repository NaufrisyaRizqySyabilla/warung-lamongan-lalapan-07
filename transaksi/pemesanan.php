
<?php
// memanggil koneksi database dan fungsi bantuan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// cek apakah pengguna sudah login
require_login();

// judul halaman
$pageTitle = 'Pemesanan';

// mengambil semua kategori
$cats = $pdo->query("
    SELECT * FROM kategori
    ORDER BY nama_kategori
")->fetchAll();

// mengambil kategori yang dipilih
$cat = (int)($_GET['kategori'] ?? 0);

// mengambil menu berdasarkan kategori dan menu habis tetap ditampilkan
$st = $pdo->prepare("
    SELECT * FROM menu
    WHERE (? = 0 OR id_kategori = ?)
    ORDER BY nama_menu
");

$st->execute([$cat, $cat]);
$menus = $st->fetchAll();

// memanggil bagian header
require __DIR__ . '/../includes/header.php';
?>

<!-- judul halaman pemesanan -->
<div class="page-heading">
    <div>
        <h1>Pemesanan</h1>
        <div class="muted">
            Pilih menu untuk dimasukkan ke pesanan.
        </div>
    </div>
</div>

<div class="row g-3">

    <section class="col-lg-8">

        <!-- menampilkan pilihan kategori menu -->
        <div class="category-pills">

            <a
                class="<?= $cat === 0 ? 'active' : '' ?>"
                href="pemesanan.php"
            >
                Semua
            </a>

            <?php foreach ($cats as $c): ?>

                <a
                    class="<?= $cat === (int)$c['id_kategori'] ? 'active' : '' ?>"
                    href="?kategori=<?= $c['id_kategori'] ?>"
                >
                    <?= e($c['nama_kategori']) ?>
                </a>

            <?php endforeach; ?>

        </div>

        <!-- menampilkan daftar menu -->
        <div class="row row-cols-2 row-cols-md-3 g-3">

            <?php if (count($menus) > 0): ?>

                <?php foreach ($menus as $m): ?>

                    <div class="col">

                        <div class="menu-card">

                            <img
                                class="menu-photo"
                                src="../<?= e($m['gambar_menu'] ?: 'assets/img/logo.png') ?>"
                                alt="<?= e($m['nama_menu']) ?>"
                            >

                            <div class="menu-card-body">

                                <h3>
                                    <?= e($m['nama_menu']) ?>
                                </h3>

                                <div class="price">
                                    <?= rupiah($m['harga']) ?>
                                </div>

                                <!-- mengecek apakah menu tersedia -->
                                <?php if ($m['status_menu'] !== 'Tersedia'): ?>

                                    <span class="status-pill status-off">
                                        Habis
                                    </span>

                                <?php else: ?>

                                    <!-- tombol untuk menambahkan menu ke keranjang -->
                                    <button
                                        type="button"
                                        class="btn-green w-100 mt-2 add-to-cart"
                                        data-id="<?= $m['id_menu'] ?>"
                                        data-name="<?= e($m['nama_menu']) ?>"
                                        data-price="<?= $m['harga'] ?>"
                                    >
                                        <i class="fa fa-cart-plus"></i>
                                        Tambah
                                    </button>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <!-- pesan jika kategori belum memiliki menu -->
                <div class="col-12">
                    <div class="alert alert-light text-center">
                        Belum ada menu pada kategori ini.
                    </div>
                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- bagian keranjang pesanan -->
    <aside class="col-lg-4">

        <div class="panel cart-panel">

            <h5 class="fw-bold text-success">
                <i class="fa fa-shopping-cart"></i>
                Keranjang Pesanan
            </h5>

            <!-- tempat menampilkan menu yang dipilih -->
            <div id="cartItems" class="empty">
                Belum ada pesanan.<br>
                Pilih menu terlebih dahulu.
            </div>

            <hr>

            <!-- form untuk mengirim pesanan ke halaman pembayaran -->
            <form
                action="bayar.php"
                method="post"
                id="orderForm"
            >

                <!-- menyimpan data keranjang dalam bentuk json -->
                <input
                    type="hidden"
                    name="cart_json"
                    id="cartJson"
                >

                <!-- memilih jenis pesanan -->
                <div class="mb-2 fw-bold">
                    Jenis Pesanan
                </div>

                <label class="d-block">
                    <input
                        type="radio"
                        name="jenis_pesanan"
                        value="Makan di Tempat"
                        checked
                    >
                    Makan di Tempat
                </label>

                <label class="d-block mb-2">
                    <input
                        type="radio"
                        name="jenis_pesanan"
                        value="Bungkus"
                    >
                    Bungkus (Take Away)
                </label>

                <!-- input nomor meja untuk pesanan makan di tempat -->
                <div class="field-meja mb-2">

                    <label class="form-label">
                        Nomor Meja *
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        name="nomor_meja"
                        placeholder="Contoh: 01"
                    >

                </div>

                <!-- input nama pelanggan untuk pesanan bungkus -->
                <div class="field-pelanggan mb-2" hidden>

                    <label class="form-label">
                        Nama Pelanggan *
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        name="nama_pelanggan"
                    >

                </div>

                <!-- menampilkan total harga pesanan -->
                <div class="cart-total d-flex justify-content-between my-3">

                    <span>Total</span>

                    <span id="cartTotal">
                        Rp 0
                    </span>

                </div>

                <!-- tombol menuju pembayaran -->
                <button
                    type="submit"
                    class="btn-green w-100"
                    id="checkoutBtn"
                    disabled
                >
                    Lanjut Pembayaran
                </button>

            </form>

        </div>

    </aside>

</div>

<script>

// menyimpan dan memanggil keranjang
const CART_KEY = 'lalapan07_cart';
const ORDER_KEY = 'lalapan07_order_info';

// mengecek apakah halaman dibuka setelah transaksi berhasil
const params = new URLSearchParams(window.location.search);

if (params.get('clear_cart') === '1') {

    // menghapus keranjang dari localstorage
    localStorage.removeItem(CART_KEY);
    localStorage.removeItem(ORDER_KEY);

    // membersihkan parameter dari url
    window.history.replaceState(
        {},
        document.title,
        window.location.pathname
    );

}

// mengambil data keranjang yang tersimpan
let cart = {};

try {

    cart = JSON.parse(
        localStorage.getItem(CART_KEY) || '{}'
    );

    // memastikan data keranjang berbentuk objek
    if (
        !cart ||
        typeof cart !== 'object' ||
        Array.isArray(cart)
    ) {
        cart = {};
    }

} catch (error) {

    // mengosongkan keranjang jika data tidak bisa dibaca
    cart = {};

}

// mengubah angka menjadi format rupiah
const fmt = n => 'Rp ' + Number(n).toLocaleString('id-ID');

// menyimpan data keranjang ke localstorage
function saveCart() {

    localStorage.setItem(
        CART_KEY,
        JSON.stringify(cart)
    );

}

// menampilkan isi keranjang
function render() {

    let box = document.getElementById('cartItems');
    let total = 0;
    let html = '';

    // mengulang semua menu yang ada di keranjang
    Object.values(cart).forEach(x => {

        // menghitung total harga setiap menu
        total += Number(x.price) * Number(x.qty);

        // membuat tampilan setiap menu di keranjang
        html += `
            <div class="cart-line">

                <div class="d-flex justify-content-between">

                    <strong>${x.name}</strong>

                    <!-- tombol menghapus menu -->
                    <button
                        type="button"
                        class="btn btn-sm text-danger"
                        onclick="removeItem(${x.id})"
                    >
                        ×
                    </button>

                </div>

                ${
                    // menampilkan pilihan varian untuk menu ayam tertentu
                    [
                        'Paket Ayam Bakar Serundeng',
                        'Paket Pecel Ayam Serundeng'
                    ].includes(x.name)
                    ?
                    `
                        <label class="small fw-bold mt-2">
                            Pilih varian (wajib)
                        </label>

                        <select
                            class="form-select form-select-sm mb-2"
                            onchange="setVariant(${x.id}, this.value)"
                        >

                            <option value="">
                                Pilih Dada/Paha
                            </option>

                            <option
                                value="Dada"
                                ${x.variant === 'Dada' ? 'selected' : ''}
                            >
                                Dada
                            </option>

                            <option
                                value="Paha"
                                ${x.variant === 'Paha' ? 'selected' : ''}
                            >
                                Paha
                            </option>

                        </select>
                    `
                    : ''
                }

                <div class="d-flex justify-content-between align-items-center">

                    <small>${fmt(x.price)}</small>

                    <div>

                        <!-- tombol mengurangi jumlah menu -->
                        <button
                            type="button"
                            class="btn btn-sm btn-light"
                            onclick="qty(${x.id}, -1)"
                        >
                            −
                        </button>

                        ${x.qty}

                        <!-- tombol menambah jumlah menu -->
                        <button
                            type="button"
                            class="btn btn-sm btn-light"
                            onclick="qty(${x.id}, 1)"
                        >
                            +
                        </button>

                    </div>

                </div>

            </div>
        `;

    });

    // menampilkan isi keranjang
    box.innerHTML = html || 'Belum ada pesanan.<br>Pilih menu terlebih dahulu.';

    box.className = html ? '' : 'empty';

    // menampilkan total harga
    document.getElementById('cartTotal').textContent = fmt(total);

    // memasukkan data keranjang ke form pembayaran
    document.getElementById('cartJson').value =
        JSON.stringify(Object.values(cart));

    // menyimpan setiap perubahan keranjang
    saveCart();

    // memeriksa apakah varian ayam sudah dipilih
    document.getElementById('checkoutBtn').disabled =
        !total ||
        Object.values(cart).some(x =>
            [
                'Paket Ayam Bakar Serundeng',
                'Paket Pecel Ayam Serundeng'
            ].includes(x.name) && !x.variant
        );

}

// memilih varian dada atau paha
function setVariant(id, v) {

    if (cart[id]) {
        cart[id].variant = v;
    }

    // memperbarui tampilan keranjang
    render();

}

// menambah atau mengurangi jumlah menu
function qty(id, n) {

    if (!cart[id]) return;

    cart[id].qty += n;

    // menghapus menu jika jumlahnya kurang dari satu
    if (cart[id].qty < 1) {
        delete cart[id];
    }

    // memperbarui tampilan keranjang
    render();

}

// menghapus menu dari keranjang
function removeItem(id) {

    delete cart[id];

    // memperbarui tampilan keranjang
    render();

}

// menambahkan menu ke keranjang saat tombol tambah diklik
document.querySelectorAll('.add-to-cart').forEach(b => {

    b.addEventListener('click', () => {

        // mengambil data menu dari atribut tombol
        let id = +b.dataset.id;
        let name = b.dataset.name;
        let price = +b.dataset.price;

        // menambah jumlah jika menu sudah ada di keranjang
        if (cart[id]) {

            cart[id].qty++;

        } else {

            // membuat data baru jika menu belum ada
            cart[id] = {
                id: id,
                name: name,
                price: price,
                qty: 1
            };

        }

        // memperbarui tampilan keranjang
        render();

    });

});

// menampilkan keranjang saat halaman pertama kali dibuka
render();

// mengatur tampilan berdasarkan jenis pesanan
const jenisPesanan = document.querySelectorAll('input[name="jenis_pesanan"]');
const fieldMeja = document.querySelector('.field-meja');
const fieldPelanggan = document.querySelector('.field-pelanggan');
const inputMeja = document.querySelector('input[name="nomor_meja"]');
const inputPelanggan = document.querySelector('input[name="nama_pelanggan"]');

// mengambil data jenis pesanan yang pernah disimpan
let orderInfo = {};

try {

    orderInfo = JSON.parse(
        localStorage.getItem(ORDER_KEY) || '{}'
    );

    if (!orderInfo || typeof orderInfo !== 'object') {
        orderInfo = {};
    }

} catch (error) {

    orderInfo = {};

}

// mengembalikan pilihan jenis pesanan sebelumnya
jenisPesanan.forEach(radio => {

    if (radio.value === orderInfo.jenis_pesanan) {
        radio.checked = true;
    }

});

// mengembalikan nomor meja dan nama pelanggan
inputMeja.value = orderInfo.nomor_meja || '';
inputPelanggan.value = orderInfo.nama_pelanggan || '';

// menyimpan pilihan jenis dan informasi pesanan
function simpanInfoPesanan() {

    const pilihan = document.querySelector(
        'input[name="jenis_pesanan"]:checked'
    );

    localStorage.setItem(
        ORDER_KEY,
        JSON.stringify({
            jenis_pesanan: pilihan ? pilihan.value : '',
            nomor_meja: inputMeja.value,
            nama_pelanggan: inputPelanggan.value
        })
    );

}

// mengatur input yang harus diisi berdasarkan jenis pesanan
function aturJenisPesanan() {

    const pilihan = document.querySelector('input[name="jenis_pesanan"]:checked').value;

    if (pilihan === 'Makan di Tempat') {

        // menampilkan nomor meja dan menyembunyikan nama pelanggan
        fieldMeja.hidden = false;
        fieldPelanggan.hidden = true;

        // nomor meja wajib diisi
        inputMeja.required = true;
        inputPelanggan.required = false;

    } else {

        // menampilkan nama pelanggan dan menyembunyikan nomor meja
        fieldMeja.hidden = true;
        fieldPelanggan.hidden = false;

        // nama pelanggan wajib diisi
        inputMeja.required = false;
        inputPelanggan.required = true;

    }

}

// menjalankan pengaturan saat jenis pesanan berubah
jenisPesanan.forEach(radio => {

    radio.addEventListener('change', () => {

        aturJenisPesanan();
        simpanInfoPesanan();

    });

});

// menyimpan perubahan nomor meja
inputMeja.addEventListener('input', simpanInfoPesanan);

// menyimpan perubahan nama pelanggan
inputPelanggan.addEventListener('input', simpanInfoPesanan);

// mengatur tampilan sesuai pilihan yang tersimpan
aturJenisPesanan();

</script>

<?php
// memanggil bagian footer
require __DIR__ . '/../includes/footer.php';
?>
