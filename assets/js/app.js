// menjalankan kode setelah seluruh halaman selesai dimuat
document.addEventListener('DOMContentLoaded', () => {
    // mengambil tombol toggle dan sidebar
    const t = document.getElementById('menuToggle');
    const s = document.getElementById('sidebar');

    // mengecek apakah tombol dan sidebar tersedia
    if (t && s) {
        // membuka atau menutup sidebar saat tombol diklik
        t.addEventListener('click', () => {
            s.classList.toggle('open');
        });
    }

    // mengambil semua elemen yang memiliki atribut data-confirm
    document.querySelectorAll('[data-confirm]').forEach(el => {
        // menampilkan konfirmasi saat elemen diklik
        el.addEventListener('click', e => {
            // membatalkan aksi jika pengguna memilih batal
            if (!confirm(el.dataset.confirm)) {
                e.preventDefault();
            }
        });
    });

    // mengambil pilihan jenis pesanan
    const jenis = document.querySelectorAll('input[name="jenis_pesanan"]');

    // mengatur tampilan form sesuai jenis pesanan
    function toggleOrder() {
        // mengambil jenis pesanan yang sedang dipilih
        const v = document.querySelector('input[name="jenis_pesanan"]:checked')?.value;

        // menampilkan kolom nomor meja jika makan di tempat
        document.querySelectorAll('.field-meja').forEach(x => {
            x.hidden = v !== 'Makan di Tempat';
        });

        // menampilkan kolom nama pelanggan jika bungkus
        document.querySelectorAll('.field-pelanggan').forEach(x => {
            x.hidden = v !== 'Bungkus';
        });

        // mengambil input nomor meja dan nama pelanggan
        const meja = document.querySelector('[name="nomor_meja"]');
        const nama = document.querySelector('[name="nama_pelanggan"]');

        // membuat nomor meja wajib diisi jika makan di tempat
        if (meja) meja.required = v === 'Makan di Tempat';

        // membuat nama pelanggan wajib diisi jika bungkus
        if (nama) nama.required = v === 'Bungkus';
    }

    // menjalankan pengaturan saat pilihan jenis pesanan berubah
    jenis.forEach(x => {
        x.addEventListener('change', toggleOrder);
    });

    // menjalankan pengaturan saat halaman pertama kali dibuka
    toggleOrder();

    // mengambil input uang diterima
    const uangDiterima = document.getElementById('uang_diterima');

    // mengecek apakah input uang diterima tersedia
    if (uangDiterima) {
        // memformat angka saat pengguna mengetik
        uangDiterima.addEventListener('input', function () {
            // menghapus semua karakter selain angka
            let angka = this.value.replace(/\D/g, '');

            // menambahkan titik pemisah ribuan pada angka
            if (angka !== '') {
                this.value = Number(angka).toLocaleString('id-ID');
            } else {
                // mengosongkan input jika tidak ada angka
                this.value = '';
            }
        });
    }

});