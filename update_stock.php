<?php
session_start();
require 'koneksi.php';

// ✅ Proteksi role yang diperbolehkan hanya 'supplier' atau 'admin'
if (!isset($_SESSION['id_akun']) || ($_SESSION['role'] !== 'supplier' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.html");
    exit;
}
   

// ✅ Cek metode pengiriman
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ✅ Validasi input form
    if (!isset($_POST['id_menu']) || !isset($_POST['jumlah_stok'])) {
        die("Input tidak lengkap.");
    }

    $id_menu = intval($_POST['id_menu']);
    $jumlah_stok = intval($_POST['jumlah_stok']);

    // ✅ Cek apakah menu dengan ID tersebut ada
    $cek = $conn->prepare("SELECT id_menu FROM menu WHERE id_menu = ?");
    $cek->bind_param("i", $id_menu);
    $cek->execute();
    $result = $cek->get_result();

    if ($result->num_rows === 0) {
        die("Menu tidak ditemukan.");
    }

    // ✅ Update jumlah stok menu
    $stmt = $conn->prepare("UPDATE menu SET jumlah_stock = ? WHERE id_menu = ?");
    $stmt->bind_param("ii", $jumlah_stok, $id_menu);

    if ($stmt->execute()) {
        // ✅ Redirect balik ke supplier.php (bisa tambahkan #menu jika ingin scroll langsung)
        if ($_SESSION['role'] === 'admin') {
            header("Location: admin_dashboard.php?status=success#menu");
        } 
        else {
        header("Location: supplier.php?status=success#menu");
        exit;
        }
    } else {
        echo "Gagal memperbarui stok.";
    }

    $stmt->close();
    $cek->close();
    $conn->close();

} else {
    echo "Metode tidak valid.";
}
?>
