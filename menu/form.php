<?php

// fungsi untuk menyimpan dan memvalidasi data menu
function save_menu(PDO $pdo, ?array $old = null): array
{
    // mengambil data menu dari form
    $nama = trim($_POST['nama_menu'] ?? '');
    $kategori = (int) ($_POST['id_kategori'] ?? 0);
    $harga = (float) ($_POST['harga'] ?? 0);
    $status = $_POST['status_menu'] ?? 'Tersedia';

    // menggunakan foto lama jika tidak ada foto baru
    $gambar = $old['gambar_menu'] ?? null;

    // validasi data menu
    if ($nama === '' || $kategori < 1 || $harga <= 0) {
        throw new Exception(
            'Lengkapi nama, kategori, dan harga dengan benar.'
        );
    }

    // memastikan status menu sesuai pilihan yang tersedia
    if (!in_array($status, ['Tersedia', 'Tidak Tersedia'], true)) {
        $status = 'Tersedia';
    }

    // memeriksa apakah ada foto baru yang diunggah
    if (!empty($_FILES['gambar']['name'])) {

        // mengambil informasi file yang diunggah
        $f = $_FILES['gambar'];

        // memeriksa apakah proses upload berhasil
        if ($f['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Upload foto gagal.');
        }

        // membatasi ukuran foto maksimal 3 mb
        if ($f['size'] > 3 * 1024 * 1024) {
            throw new Exception('Ukuran foto maksimal 3 MB.');
        }

        // memeriksa jenis file berdasarkan tipe mime
        $mime = (new finfo(FILEINFO_MIME_TYPE))
            ->file($f['tmp_name']);

        // menentukan ekstensi berdasarkan tipe foto
        $ext = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ][$mime] ?? null;

        // menolak file jika formatnya tidak sesuai
        if (!$ext) {
            throw new Exception(
                'Format foto harus JPG, PNG, atau WebP.'
            );
        }

        // membuat nama file acak agar tidak bentrok
        $filename = bin2hex(random_bytes(12)) . '.' . $ext;

        // menentukan lokasi penyimpanan foto
        $dest = __DIR__ . '/../uploads/menu/' . $filename;

        // memindahkan foto ke folder uploads/menu
        if (!move_uploaded_file($f['tmp_name'], $dest)) {
            throw new Exception('Tidak dapat menyimpan foto.');
        }

        // menyimpan lokasi foto baru
        $gambar = 'uploads/menu/' . $filename;
    }

    // mengembalikan data menu yang sudah diproses
    return [
        $nama,
        $kategori,
        $harga,
        $status,
        $gambar
    ];
}