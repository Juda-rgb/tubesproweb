<?php
session_start();
require 'koneksi.php';

// ================= SECURITY =================
if (
  !isset($_SESSION['id_akun']) ||
  $_SESSION['role'] !== 'admin'
) {
  header("Location: login.html");
  exit;
}

// ================= VALIDASI ID =================
$id = $_GET['id'] ?? null;
if (!$id || !is_numeric($id)) {
  die('ID tidak valid');
}

// ================= HAPUS (NON ADMIN) =================
$sql = "DELETE FROM akun WHERE id_akun = ? AND status != 'admin'";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

header("Location: admin_dashboard.php?section=kelola-akun");
exit;
