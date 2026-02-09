<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: login.html");
  exit;
}

$id = $_GET['id'] ?? 0;

// Ambil data akun
$sql = "SELECT * FROM akun WHERE id_akun = ? AND status != 'admin'";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$akun = mysqli_fetch_assoc($result)) {
  die("Akun tidak ditemukan atau tidak boleh diedit");
}

// SIMPAN PERUBAHAN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username   = trim($_POST['username']);
  $email      = trim($_POST['email']);
  $status     = $_POST['status'];
  $isPremium  = ($status === 'customer') ? ($_POST['is_premium'] ?? 0) : 0;

  $update = "
    UPDATE akun SET
      username = ?,
      email = ?,
      status = ?,
      is_premium = ?
    WHERE id_akun = ?
  ";

  $stmt = mysqli_prepare($conn, $update);
  mysqli_stmt_bind_param(
    $stmt,
    "sssii",
    $username,
    $email,
    $status,
    $isPremium,
    $id
  );

  mysqli_stmt_execute($stmt);

  header("Location: admin_dashboard.php?section=kelola-akun");
  exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Edit Akun</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5" style="max-width:600px;">
  <div class="card">
    <div class="card-header fw-bold">
      Edit Akun
    </div>

    <form method="POST" class="card-body">

      <div class="mb-3">
        <label class="form-label">Username</label>
        <input type="text" name="username"
               class="form-control"
               value="<?= htmlspecialchars($akun['username']) ?>"
               required>
      </div>

      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email"
               class="form-control"
               value="<?= htmlspecialchars($akun['email']) ?>">
      </div>

      <div class="mb-3">
        <label class="form-label">Role</label>
        <select name="status" class="form-select" id="roleSelect">
          <option value="guest" <?= $akun['status']=='guest'?'selected':'' ?>>Guest</option>
          <option value="customer" <?= $akun['status']=='customer'?'selected':'' ?>>Customer</option>
          <option value="kasir" <?= $akun['status']=='kasir'?'selected':'' ?>>Kasir</option>
          <option value="dapur" <?= $akun['status']=='dapur'?'selected':'' ?>>Dapur</option>
          <option value="supplier" <?= $akun['status']=='supplier'?'selected':'' ?>>Supplier</option>
        </select>
      </div>

      <!-- PREMIUM -->
      <div class="mb-3" id="premiumBox">
        <label class="form-label">Membership</label>
        <select name="is_premium" class="form-select">
          <option value="0" <?= $akun['is_premium']==0?'selected':'' ?>>Non Premium</option>
          <option value="1" <?= $akun['is_premium']==1?'selected':'' ?>>Premium</option>
        </select>
      </div>

      <div class="d-flex justify-content-between">
        <a href="admin_dashboard.php?section=kelola-akun"
           class="btn btn-secondary">Batal</a>

        <button type="submit" class="btn btn-primary">
          Simpan Perubahan
        </button>
      </div>

    </form>
  </div>
</div>

<script>
const roleSelect = document.getElementById('roleSelect');
const premiumBox = document.getElementById('premiumBox');

function togglePremium() {
  premiumBox.style.display =
    roleSelect.value === 'customer' ? 'block' : 'none';
}

togglePremium();
roleSelect.addEventListener('change', togglePremium);
</script>

</body>
</html>
