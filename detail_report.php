<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'koneksi.php';

// ===============================
// PARAMETER
// ===============================
$type  = $_GET['type']  ?? '';
$value = $_GET['value'] ?? '';

if (!$type || !$value) {
  die('Parameter laporan tidak valid');
}

// ===============================
// FILTER PERIODE
// ===============================
if ($type === 'daily') {
  $where = "DATE(t.created_at) = '$value'";
  $typeLabel = 'Harian';
  $title = date('d M Y', strtotime($value));
}
elseif ($type === 'weekly') {
  $where = "YEARWEEK(t.created_at,1) = '$value'";
  $typeLabel = 'Mingguan';
  $title = 'Minggu ' . $value;
}
elseif ($type === 'monthly') {
  $where = "DATE_FORMAT(t.created_at,'%Y-%m') = '$value'";
  $typeLabel = 'Bulanan';
  $title = date('F Y', strtotime($value . '-01'));
}
else {
  die('Tipe laporan tidak dikenali');
}

// ===============================
// URL KEMBALI (KONTEKS TETAP)
// ===============================
$backUrl = "admin_dashboard.php?section=reports&report=$type";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Detail Pesanan</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="detail_report.css">
</head>
<body>

<div class="container-fluid">

  <!-- ================= HEADER ================= -->
  <div class="report-header">
    <a href="<?= $backUrl ?>" class="btn-back">← Kembali</a>

    <div class="report-title">
      <h1>Detail Pesanan</h1>
      <div class="report-meta">
        <span class="report-type"><?= $typeLabel ?></span> • <?= $title ?>
      </div>
    </div>
  </div>

<?php
// ===============================
// QUERY TRANSAKSI
// ===============================
$sqlTransaksi = "
  SELECT 
    t.id_transaksi,
    t.total_belanja,
    t.created_at,
    a.username,
    a.status,
    a.is_premium
  FROM transaksi t
  JOIN akun a ON t.id_akun = a.id_akun
  WHERE t.status_transaksi = 'SELESAI'
    AND $where
  ORDER BY t.created_at DESC
";

$resultTransaksi = mysqli_query($conn, $sqlTransaksi);
?>

<?php if (mysqli_num_rows($resultTransaksi) == 0): ?>
  <div class="alert alert-warning mt-4">
    Tidak ada transaksi pada periode ini
  </div>
<?php endif; ?>

<?php while ($trx = mysqli_fetch_assoc($resultTransaksi)): ?>

<?php
// ===============================
// STATUS USER
// ===============================
if ($trx['status'] === 'guest') {
  $statusUser = 'Guest';
  $badgeClass = 'status-guest';
}
elseif ($trx['status'] === 'customer' && $trx['is_premium'] == 1) {
  $statusUser = 'Membership';
  $badgeClass = 'status-membership';
}
else {
  $statusUser = 'Customer';
  $badgeClass = 'status-member';
}
?>

<div class="card mt-4">

  <div class="card-header d-flex justify-content-between align-items-center">
    <div>
      <strong>Transaksi #<?= $trx['id_transaksi'] ?></strong><br>
      <small class="text-muted">
        <?= date('d M Y, H:i', strtotime($trx['created_at'])) ?>
      </small><br>
      User: <strong><?= htmlspecialchars($trx['username']) ?></strong>
    </div>

    <span class="badge <?= $badgeClass ?>"><?= $statusUser ?></span>
  </div>

  <div class="card-body p-0">

<?php
// ===============================
// DETAIL ITEM + CATATAN
// ===============================
$sqlDetail = "
  SELECT 
    m.nama_menu,
    d.jumlah,
    m.harga_menu AS harga,
    (d.jumlah * m.harga_menu) AS subtotal,
    d.catatan
  FROM detail_transaksi d
  JOIN menu m ON d.id_menu = m.id_menu
  WHERE d.id_transaksi = {$trx['id_transaksi']}
";

$resultDetail = mysqli_query($conn, $sqlDetail);
?>

<table class="table align-middle mb-0">
  <thead>
    <tr>
      <th>Menu</th>
      <th class="text-center">Qty</th>
      <th class="text-end">Harga</th>
      <th class="text-end">Subtotal</th>
    </tr>
  </thead>
  <tbody>

<?php while ($d = mysqli_fetch_assoc($resultDetail)): ?>
<tr>
  <td>
    <strong><?= htmlspecialchars($d['nama_menu']) ?></strong>

    <?php if (!empty($d['catatan'])): ?>
      <div class="note-box">
        <?= htmlspecialchars($d['catatan']) ?>
      </div>
    <?php endif; ?>
  </td>

  <td class="text-center"><?= $d['jumlah'] ?></td>
  <td class="text-end">Rp<?= number_format($d['harga'],0,',','.') ?></td>
  <td class="text-end">
    <strong>Rp<?= number_format($d['subtotal'],0,',','.') ?></strong>
  </td>
</tr>
<?php endwhile; ?>

  </tbody>
</table>

  </div>

  <div class="card-footer text-end">
    Total Transaksi:
    <strong>Rp<?= number_format($trx['total_belanja'],0,',','.') ?></strong>
  </div>

</div>

<?php endwhile; ?>

<!-- ================= FOOTER BUTTON ================= -->
<div class="report-footer">
  <a href="<?= $backUrl ?>" class="btn-back-bottom">
    ← Kembali ke Laporan
  </a>
</div>

</div>
</body>
</html>
