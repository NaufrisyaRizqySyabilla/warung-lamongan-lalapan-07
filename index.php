
<?php

// memanggil koneksi database
require_once __DIR__ . '/config/database.php';

// menghitung jumlah akun yang sudah terdaftar
$n = (int) $pdo->query("
    SELECT COUNT(*)
    FROM users
")->fetchColumn();

// mengarahkan pengguna sesuai kondisi akun
header(
    'Location: ' . ($n ? 'auth/login.php' : 'auth/setup.php')
);

// menghentikan proses setelah diarahkan
exit;
