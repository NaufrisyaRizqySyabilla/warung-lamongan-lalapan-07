<?php

// memanggil koneksi database dan fungsi bantuan
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// mengecek apakah pengguna sudah login
require_login();

// mengambil id menu dari url
$id = (int) ($_GET['id'] ?? 0);

// mencoba menghapus data menu
try {

    // menyiapkan query untuk menghapus menu berdasarkan id
    $st = $pdo->prepare("
        DELETE FROM menu
        WHERE id_menu = ?
    ");

    // menjalankan query penghapusan menu
    $st->execute([$id]);

    // menampilkan pesan jika menu berhasil dihapus
    set_flash('success', 'Menu berhasil dihapus.');

} catch (PDOException $e) {

    // menampilkan pesan jika menu tidak bisa dihapus
    set_flash(
        'error',
        'Menu tidak dapat dihapus karena sudah digunakan dalam riwayat transaksi. Ubah status menjadi Habis saja.'
    );

}

// kembali ke halaman daftar menu
redirect('menu/index.php');