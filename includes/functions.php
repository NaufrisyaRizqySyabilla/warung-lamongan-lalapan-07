
<?php

// memulai session jika belum aktif
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

// mengamankan teks agar tidak menjalankan kode html
function e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

// mengubah angka menjadi format rupiah
function rupiah($v): string {
    return 'Rp ' . number_format((float)$v, 0, ',', '.');
}

// mengatur alamat dasar halaman website
function base_url(string $path=''): string {
    return '/lalapan_07_kasir/' . ltrim($path, '/');
}

// mengecek apakah pengguna sudah login
function require_login(): void {
    if (empty($_SESSION['user'])) {

        // mengarahkan pengguna ke halaman login jika belum login
        header('Location: '.base_url('auth/login.php'));
        exit;
    }
}

// mengambil data pengguna yang sedang login
function current_user(): array {
    return $_SESSION['user'] ?? [];
}

// mengecek apakah menu termasuk menu ayam yang memiliki varian
function is_chicken(string $name): bool {
    return in_array($name, ['Paket Ayam Bakar Serundeng','Paket Pecel Ayam Serundeng'], true);
}

// mengarahkan pengguna ke halaman tertentu
function redirect(string $path): never {
    header('Location: '.base_url($path));
    exit;
}

// menyimpan pesan notifikasi ke session
function set_flash(string $type,string $message): void {
    $_SESSION['flash']=['type'=>$type,'message'=>$message];
}

// menampilkan notifikasi menggunakan sweetalert2
function show_flash(): void {

    // mengecek apakah ada pesan notifikasi
    if (!empty($_SESSION['flash'])) {

        // mengambil pesan notifikasi
        $f=$_SESSION['flash'];

        // menghapus pesan setelah diambil
        unset($_SESSION['flash']);

        // menampilkan notifikasi setelah halaman selesai dimuat
        echo '<script>document.addEventListener("DOMContentLoaded",()=>Swal.fire({icon:'.json_encode($f['type']).',text:'.json_encode($f['message']).',confirmButtonColor:"#176b35"}));</script>';
    }
}
