<?php
require 'koneksi.php';

// folder gambar
$folder = 'image/';

// ambil semua file gambar
$files = glob($folder . '*.{jpg,jpeg,png,webp}', GLOB_BRACE);

if (!$files) {
    die('❌ Tidak ada file gambar ditemukan.');
}

echo "<pre>";

foreach ($files as $filePath) {

    // nama file tanpa folder
    $fileName = basename($filePath);

    // hapus ekstensi
    $namaMenu = pathinfo($fileName, PATHINFO_FILENAME);

    // underscore → spasi (cocokkan dengan nama_menu DB)
    $namaMenuDb = str_replace('_', ' ', $namaMenu);

    // UPDATE DATABASE (LANGSUNG)
    $sql = "
        UPDATE menu
        SET gambar = '$filePath'
        WHERE nama_menu = '$namaMenuDb'
    ";

    if (mysqli_query($conn, $sql)) {
        echo "✔ UPDATE: $namaMenuDb → $filePath\n";
    } else {
        echo "❌ GAGAL: $namaMenuDb → " . mysqli_error($conn) . "\n";
    }
}

echo "\nSELESAI.\n";
echo "</pre>";
