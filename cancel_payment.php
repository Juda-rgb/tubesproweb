<?php
session_start();
require 'koneksi.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);
$id_transaksi = (int)($data['id_transaksi'] ?? 0);

if ($id_transaksi <= 0) {
  echo json_encode([
    'status' => 'error',
    'message' => 'ID transaksi tidak valid'
  ]);
  exit;
}

// 🔒 Pastikan hanya transaksi PENDING yang boleh dibatalkan
$cek = mysqli_query($conn, "
  SELECT id_transaksi 
  FROM transaksi 
  WHERE id_transaksi = $id_transaksi
    AND status_transaksi = 'PENDING'
");

if (mysqli_num_rows($cek) === 0) {
  echo json_encode([
    'status' => 'error',
    'message' => 'Transaksi tidak ditemukan atau sudah diproses'
  ]);
  exit;
}

// 🔥 HAPUS DETAIL TRANSAKSI
mysqli_query($conn, "
  DELETE FROM detail_transaksi 
  WHERE id_transaksi = $id_transaksi
");

// 🔥 HAPUS TRANSAKSI
mysqli_query($conn, "
  DELETE FROM transaksi 
  WHERE id_transaksi = $id_transaksi
");

echo json_encode([
  'status' => 'success'
]);
