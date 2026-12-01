
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$pageTitle = 'Pemesanan';

// mengambil semua kategori
$cats = $pdo->query("
    SELECT * FROM kategori
    ORDER BY nama_kategori
")->fetchAll();

// mengambil kategori yang dipilih
$cat = (int)($_GET['kategori'] ?? 0);

// mengambil menu berdasarkan kategori dan menu habis tetap di tampilkan
$st = $pdo->prepare("
    SELECT * FROM menu
    WHERE (? = 0 OR id_kategori = ?)
    ORDER BY nama_menu
");

$st->execute([$cat, $cat]);
$menus = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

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

        <!-- Kategori Menu -->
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

        <!-- Daftar Menu -->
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

                                <?php if ($m['status_menu'] !== 'Tersedia'): ?>

                                    <span class="status-pill status-off">
                                        Habis
                                    </span>

                                <?php else: ?>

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

                <div class="col-12">
                    <div class="alert alert-light text-center">
                        Belum ada menu pada kategori ini.
                    </div>
                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- Keranjang Pesanan -->
    <aside class="col-lg-4">

        <div class="panel cart-panel">

            <h5 class="fw-bold text-success">
                <i class="fa fa-shopping-cart"></i>
                Keranjang Pesanan
            </h5>

            <div id="cartItems" class="empty">
                Belum ada pesanan.<br>
                Pilih menu terlebih dahulu.
            </div>

            <hr>

            <form
                action="bayar.php"
                method="post"
                id="orderForm"
            >

                <input
                    type="hidden"
                    name="cart_json"
                    id="cartJson"
                >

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

                <div class="cart-total d-flex justify-content-between my-3">

                    <span>Total</span>

                    <span id="cartTotal">
                        Rp 0
                    </span>

                </div>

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


// MENYIMPAN DAN MEMANGGIL KERANJANG
const CART_KEY = 'lalapan07_cart';

// cek apakah halaman dibuka setelah transaksi berhasil
const params = new URLSearchParams(window.location.search);

if (params.get('clear_cart') === '1') {

    localStorage.removeItem(CART_KEY);

    // membersihkan parameter dari URL
    window.history.replaceState(
        {},
        document.title,
        window.location.pathname
    );

}

let cart = {};

try {

    cart = JSON.parse(
        localStorage.getItem(CART_KEY) || '{}'
    );

    if (
        !cart ||
        typeof cart !== 'object' ||
        Array.isArray(cart)
    ) {
        cart = {};
    }

} catch (error) {

    cart = {};

}

// format harga
const fmt = n => 'Rp ' + Number(n).toLocaleString('id-ID');

// menyimpan keranjang
function saveCart() {

    localStorage.setItem(
        CART_KEY,
        JSON.stringify(cart)
    );

}

// MENAMPILKAN KERANJANG
function render() {

    let box = document.getElementById('cartItems');
    let total = 0;
    let html = '';

    Object.values(cart).forEach(x => {

        total += Number(x.price) * Number(x.qty);

        html += `
            <div class="cart-line">

                <div class="d-flex justify-content-between">

                    <strong>${x.name}</strong>

                    <button
                        type="button"
                        class="btn btn-sm text-danger"
                        onclick="removeItem(${x.id})"
                    >
                        ×
                    </button>

                </div>

                ${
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

                        <button
                            type="button"
                            class="btn btn-sm btn-light"
                            onclick="qty(${x.id}, -1)"
                        >
                            −
                        </button>

                        ${x.qty}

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

    // menghitung total
    document.getElementById('cartTotal').textContent = fmt(total);

    // memasukkan data keranjang ke form pembayaran
    document.getElementById('cartJson').value =
        JSON.stringify(Object.values(cart));

    // menyimpan setiap perubahan keranjang
    saveCart();

    // memeriksa kelengkapan varian ayam
    document.getElementById('checkoutBtn').disabled =
        !total ||
        Object.values(cart).some(x =>
            [
                'Paket Ayam Bakar Serundeng',
                'Paket Pecel Ayam Serundeng'
            ].includes(x.name) && !x.variant
        );

}


// MEMILIH VARIAN AYAM
function setVariant(id, v) {

    if (cart[id]) {
        cart[id].variant = v;
    }

    render();

}


// MENAMBAH / MENGURANGI JUMLAH
function qty(id, n) {

    if (!cart[id]) return;

    cart[id].qty += n;

    if (cart[id].qty < 1) {
        delete cart[id];
    }

    render();

}


// MENGHAPUS MENU DARI KERANJANG
function removeItem(id) {

    delete cart[id];

    render();

}


// MENAMBAHKAN MENU KE KERANJANG
document.querySelectorAll('.add-to-cart').forEach(b => {

    b.addEventListener('click', () => {

        let id = +b.dataset.id;
        let name = b.dataset.name;
        let price = +b.dataset.price;

        if (cart[id]) {

            cart[id].qty++;

        } else {

            cart[id] = {
                id: id,
                name: name,
                price: price,
                qty: 1
            };

        }

        render();

    });

});


// MENAMPILKAN KERANJANG SAAT HALAMAN DIBUKA
render();

// JENIS PESANAN
const jenisPesanan = document.querySelectorAll('input[name="jenis_pesanan"]');
const fieldMeja = document.querySelector('.field-meja');
const fieldPelanggan = document.querySelector('.field-pelanggan');
const inputMeja = document.querySelector('input[name="nomor_meja"]');
const inputPelanggan = document.querySelector('input[name="nama_pelanggan"]');

function aturJenisPesanan() {

    const pilihan = document.querySelector('input[name="jenis_pesanan"]:checked').value;

    if (pilihan === 'Makan di Tempat') {

        fieldMeja.hidden = false;
        fieldPelanggan.hidden = true;

        inputMeja.required = true;
        inputPelanggan.required = false;

    } else {

        fieldMeja.hidden = true;
        fieldPelanggan.hidden = false;

        inputMeja.required = false;
        inputPelanggan.required = true;

    }

}

jenisPesanan.forEach(radio => {
    radio.addEventListener('change', aturJenisPesanan);
});

aturJenisPesanan();

</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
