<?php
session_start();
header('Content-Type: application/json');
require 'koneksi.php';

$data = json_decode(file_get_contents("php://input"), true);
$id_transaksi = (int)($data['id_transaksi'] ?? 0);

if ($id_transaksi <= 0) {
  echo json_encode([
    'status' => 'error',
    'message' => 'ID transaksi tidak valid'
  ]);
  exit;
}

mysqli_begin_transaction($conn);

try {

  /* =========================
     1. AMBIL DETAIL TRANSAKSI
  ========================= */
  $detailSql = "
    SELECT 
      dt.id_menu,
      dt.jumlah,
      dt.no_meja,
      dt.catatan,
      m.nama_menu,
      m.jumlah_stock
    FROM detail_transaksi dt
    JOIN menu m ON dt.id_menu = m.id_menu
    WHERE dt.id_transaksi = ?
  ";

  $stmt = mysqli_prepare($conn, $detailSql);
  mysqli_stmt_bind_param($stmt, "i", $id_transaksi);
  mysqli_stmt_execute($stmt);
  $details = mysqli_stmt_get_result($stmt);

  if (mysqli_num_rows($details) === 0) {
    throw new Exception('Detail transaksi kosong');
  }

  /* =========================
     2. CEK STOK DULU (WAJIB)
  ========================= */
  $items = [];
  $no_meja = null;

  while ($row = mysqli_fetch_assoc($details)) {

    if ($row['jumlah_stock'] < $row['jumlah']) {
      throw new Exception(
        $row['nama_menu'] .
        ' stok tersisa ' . $row['jumlah_stock']
      );
    }

    $no_meja = $row['no_meja'];

    $itemText = $row['jumlah'] . 'x ' . $row['nama_menu'];
    if (!empty($row['catatan'])) {
      $itemText .= ' (' . $row['catatan'] . ')';
    }

    $items[] = [
      'id_menu' => $row['id_menu'],
      'jumlah'  => $row['jumlah'],
      'text'    => $itemText
    ];
  }

  /* =========================
     3. UPDATE TRANSAKSI
  ========================= */
  $updateTrx = "
    UPDATE transaksi
    SET status_transaksi = 'SELESAI'
    WHERE id_transaksi = ?
      AND status_transaksi = 'PENDING'
  ";

  $stmt = mysqli_prepare($conn, $updateTrx);
  mysqli_stmt_bind_param($stmt, "i", $id_transaksi);
  mysqli_stmt_execute($stmt);

  if (mysqli_stmt_affected_rows($stmt) === 0) {
    throw new Exception('Transaksi sudah diproses');
  }

  /* =========================
     4. KURANGI STOK MENU
  ========================= */
  $updateStock = "
    UPDATE menu
    SET jumlah_stock = jumlah_stock - ?
    WHERE id_menu = ?
  ";
  $stmtStock = mysqli_prepare($conn, $updateStock);

  foreach ($items as $i) {
    mysqli_stmt_bind_param(
      $stmtStock,
      "ii",
      $i['jumlah'],
      $i['id_menu']
    );
    mysqli_stmt_execute($stmtStock);
  }

  /* =========================
     5. INSERT KELOLA_PESANAN
  ========================= */
  $itemFinal = implode(', ', array_column($items, 'text'));

  $insertPesanan = "
    INSERT INTO kelola_pesanan
    (id_transaksi, no_meja, item, status)
    VALUES (?, ?, ?, 'COOKING')
  ";

  $stmt = mysqli_prepare($conn, $insertPesanan);
  mysqli_stmt_bind_param(
    $stmt,
    "iis",
    $id_transaksi,
    $no_meja,
    $itemFinal
  );
  mysqli_stmt_execute($stmt);

  mysqli_commit($conn);

  echo json_encode([
    'status'  => 'success',
    'message' => 'Pembayaran berhasil'
  ]);

} catch (Exception $e) {

  mysqli_rollback($conn);

  echo json_encode([
    'status'  => 'error',
    'message' => $e->getMessage()
  ]);
}
