<?php
session_start();

if (!isset($_SESSION['id_akun']) || $_SESSION['status'] !== 'dapur') {
  header("Location: login.html");
  exit;
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Krusty Krab | Dapur</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f5f6fa;
    }

    .navbar {
      background: #fff;
      box-shadow: 0 2px 4px rgba(0,0,0,0.08);
      padding: 1rem 2rem;
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1000;
      height: 70px;
    }

    .navbar-brand {
      font-size: 1.5rem;
      font-weight: 700;
      color: #2c3e50;
    }

    .sidebar {
      position: fixed;
      top: 70px;
      left: 0;
      width: 250px;
      height: calc(100vh - 70px);
      background: #2c3e50;
      padding: 2rem 0;
      overflow-y: auto;
    }

    .sidebar .nav-link {
      color: rgba(255,255,255,0.8);
      padding: 0.875rem 1.5rem;
      display: flex;
      align-items: center;
      transition: all 0.3s;
      border-left: 3px solid transparent;
    }

    .sidebar .nav-link i {
      margin-right: 0.75rem;
      font-size: 1.1rem;
    }

    .sidebar .nav-link:hover {
      background: rgba(255,255,255,0.1);
      color: #fff;
    }

    .sidebar .nav-link.active {
      background: rgba(52, 152, 219, 0.2);
      color: #fff;
      border-left-color: #3498db;
    }

    .main-content {
      margin-left: 250px;
      margin-top: 70px;
      padding: 2rem;
      min-height: calc(100vh - 70px);
    }

    .card {
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.08);
      border: none;
    }

    .card-header {
      background: #fff;
      border-bottom: 1px solid #ecf0f1;
      padding: 1.25rem 1.5rem;
      font-weight: 600;
      color: #2c3e50;
    }

    .table {
      margin-bottom: 0;
    }

    .table thead th {
      border-bottom: 2px solid #ecf0f1;
      color: #7f8c8d;
      font-weight: 600;
      font-size: 0.875rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      padding: 1rem;
    }

    .table tbody td {
      padding: 1rem;
      vertical-align: middle;
      color: #2c3e50;
    }

    .table tbody tr {
      transition: background 0.2s;
    }

    .table tbody tr:hover {
      background: #f8f9fa;
    }

    .badge {
      padding: 0.5rem 0.875rem;
      font-weight: 500;
      border-radius: 6px;
    }

    .btn {
      padding: 0.5rem 1.25rem;
      border-radius: 6px;
      font-weight: 500;
      transition: all 0.3s;
    }

    .menu-card {
      border-radius: 8px;
      overflow: hidden;
      transition: all 0.3s;
    }

    .menu-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 16px rgba(0,0,0,0.15);
    }

    .menu-card img {
      height: 200px;
      object-fit: cover;
      width: 100%;
    }

    .section {
      animation: fadeIn 0.5s;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .section.d-none {
      display: none !important;
    }

    .stock-badge {
      font-size: 0.85rem;
      padding: 0.4rem 0.8rem;
    }

    .stock-low {
      background: #e74c3c;
      color: #fff;
    }

    .stock-medium {
      background: #f39c12;
      color: #fff;
    }

    .stock-high {
      background: #2ecc71;
      color: #fff;
    }

    .order-urgent {
      border-left: 4px solid #e74c3c;
      background: #fee;
    }

    .order-cooking {
      border-left: 4px solid #f39c12;
      background: #fef9e7;
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
  <div class="container-fluid px-0">
    <span class="navbar-brand">👨‍🍳 Krusty Krab Dapur</span>
    <div class="d-flex align-items-center gap-3">
      <i class="bi bi-bell fs-5 text-muted position-relative">
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">5</span>
      </i>
      <span class="fw-semibold">Dapur</span>
      <button class="btn btn-danger btn-sm" id="logoutBtn">
        <i class="bi bi-box-arrow-right"></i> Logout
      </button>
    </div>
  </div>
</nav>

<!-- Sidebar -->
<div class="sidebar">
  <nav class="nav flex-column">
    <a class="nav-link active" href="#" data-section="orders">
      <i class="bi bi-clipboard-check"></i> Kelola Pesanan
    </a>
    <a class="nav-link" href="#" data-section="menu">
      <i class="bi bi-box"></i> Kelola Menu
    </a>
  </nav>
</div>

<!-- Main Content -->
<main class="main-content">

  <!-- ORDERS SECTION -->
  <div class="section" id="orders">
    <h2 class="mb-4">Kelola Pesanan</h2>

    <div class="card">
      <div class="card-body p-0">
        <table class="table table-striped">
          <thead>
            <tr>
              <th>ID</th>
              <th>Meja</th>
              <th>Customer</th>
              <th>Items</th>
              <th>Total</th>
              <th>Waktu</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
          <?php
          require 'koneksi.php';

          $sql = "
            SELECT 
              kp.id_pesanan,
              kp.no_meja,
              kp.item,
              kp.status,
              kp.waktu,
              t.total_belanja,
              a.username
            FROM kelola_pesanan kp
            JOIN transaksi t ON kp.id_transaksi = t.id_transaksi
            JOIN akun a ON t.id_akun = a.id_akun
            ORDER BY kp.waktu DESC
          ";

          $result = mysqli_query($conn, $sql);

          while ($row = mysqli_fetch_assoc($result)):
            $rowClass = '';
            if ($row['status'] == 'COOKING') {
              $rowClass = 'order-cooking';
            }
          ?>
            <tr class="<?= $rowClass ?>">
              <td><strong>#<?= $row['id_pesanan'] ?></strong></td>
              <td><span class="badge bg-dark">Meja <?= $row['no_meja'] ?></span></td>
              <td><?= htmlspecialchars($row['username']) ?></td>
              <td><strong><?= htmlspecialchars($row['item']) ?></strong></td>
              <td>Rp<?= number_format($row['total_belanja'],0,',','.') ?></td>
              <td><?= date('H:i', strtotime($row['waktu'])) ?></td>
              <td>
                <?php if ($row['status'] == 'COOKING'): ?>
                  <span class="badge bg-warning text-dark">
                    <i class="bi bi-fire"></i> <?= $row['status'] ?>
                  </span>
                <?php else: ?>
                  <span class="badge bg-info"><?= $row['status'] ?></span>
                <?php endif; ?>
              </td>
              <td>
                <form action="update_status.php" method="post">
                  <input type="hidden" name="id_pesanan" value="<?= $row['id_pesanan'] ?>">
                  <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="COOKING" <?= $row['status']=='COOKING'?'selected':'' ?>>COOKING</option>
                    <option value="SERVED" <?= $row['status']=='SERVED'?'selected':'' ?>>SERVED</option>
                  </select>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- MENU SECTION -->
<div class="section <?= $activeSection=='menu'?'':'d-none' ?>" id="menu">

  <h2 class="mb-4">Kelola Menu & Stok</h2>

  <!-- FILTER -->
  <div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span>
        <i class="bi bi-list-ul me-2"></i>Daftar Menu
      </span>

      <form method="GET" class="d-flex">
        <input type="hidden" name="section" value="menu">

        <select name="kategori"
                class="form-select form-select-sm w-auto"
                onchange="this.form.submit()">

          <?php $kategori = $_GET['kategori'] ?? 'all'; ?>

          <option value="all" <?= $kategori=='all'?'selected':'' ?>>All</option>
          <option value="MAIN_COURSE" <?= $kategori=='MAIN_COURSE'?'selected':'' ?>>Main Course</option>
          <option value="APPETIZER" <?= $kategori=='APPETIZER'?'selected':'' ?>>Appetizer</option>
          <option value="DRINK" <?= $kategori=='DRINK'?'selected':'' ?>>Drinks</option>
          <option value="DESSERT" <?= $kategori=='DESSERT'?'selected':'' ?>>Dessert</option>
        </select>
      </form>
    </div>
  </div>

<?php
require 'koneksi.php';

$tipeList = ['MAIN_COURSE','APPETIZER','DRINK','DESSERT'];

foreach ($tipeList as $tipe):

  if ($kategori != 'all' && $kategori != $tipe) continue;

  $q = mysqli_query($conn,"
    SELECT * FROM menu
    WHERE tipe = '$tipe'
    ORDER BY nama_menu
  ");

  if (mysqli_num_rows($q) == 0) continue;

  // LABEL
  $labelMap = [
    'MAIN_COURSE' => ['Main Course','secondary'],
    'APPETIZER'   => ['Appetizer','warning'],
    'DRINK'       => ['Drinks','info'],
    'DESSERT'     => ['Dessert','success']
  ];
?>

  <!-- HEADER PER KATEGORI -->
  <h4 class="mb-3 mt-4">
    <span class="badge bg-<?= $labelMap[$tipe][1] ?>">
      <?= $labelMap[$tipe][0] ?>
    </span>
  </h4>

  <div class="row g-3">

  <?php while ($menu = mysqli_fetch_assoc($q)):

    $stok = (int)$menu['jumlah_stock'];

    if ($stok <= 0) {
      $stockClass = 'stock-empty';
      $stockIcon  = 'x-octagon-fill';
      $stockLabel = 'HABIS';
      $habis = true;
    }
    elseif ($stok <= 10) {
      $stockClass = 'stock-low';
      $stockIcon  = 'exclamation-triangle-fill';
      $stockLabel = 'Menipis';
      $habis = false;
    }
    elseif ($stok <= 30) {
      $stockClass = 'stock-medium';
      $stockIcon  = 'exclamation-circle-fill';
      $stockLabel = 'Cukup';
      $habis = false;
    }
    else {
      $stockClass = 'stock-high';
      $stockIcon  = 'check-circle-fill';
      $stockLabel = 'Aman';
      $habis = false;
    }
  ?>

    <div class="col-md-4">
      <div class="card menu-card <?= $habis?'menu-habis':'' ?>">

        <img src="https://picsum.photos/400/300?random=<?= $menu['id_menu'] ?>" class="card-img-top">

        <div class="card-body">
          <h5><?= htmlspecialchars($menu['nama_menu']) ?></h5>

          <p class="fw-bold text-primary">
            Rp<?= number_format($menu['harga_menu'],0,',','.') ?>
          </p>

          <div class="mb-2">
            <span class="badge bg-<?= $labelMap[$tipe][1] ?>">
              <?= $labelMap[$tipe][0] ?>
            </span>
          </div>

          <div class="d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-<?= $stockIcon ?> text-danger"></i>
            <span class="badge <?= $stockClass ?>">
              <?= $stockLabel ?> · <?= $stok ?>
            </span>
          </div>



        </div>
      </div>
    </div>

  <?php endwhile; ?>
  </div>

<?php endforeach; ?>
</div>


  <!-- REPORTS SECTION -->

<!-- REPORTS SECTION -->
<div class="section d-none" id="reports">
  <h2 class="mb-4">Laporan Penjualan</h2>

  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span>
        <i class="bi bi-file-earmark-bar-graph me-2"></i>
        Data Penjualan
      </span>

      <!-- FILTER -->
      <form method="GET" action="admin_dashboard.php">
        <input type="hidden" name="section" value="reports">

        <select name="report"
          class="form-select form-select-sm w-auto"
          onchange="this.form.submit()">

          <option value="daily" <?= ($_GET['report'] ?? 'daily')=='daily'?'selected':'' ?>>Harian</option>
          <option value="weekly" <?= ($_GET['report'] ?? '')=='weekly'?'selected':'' ?>>Mingguan</option>
          <option value="monthly" <?= ($_GET['report'] ?? '')=='monthly'?'selected':'' ?>>Bulanan</option>

        </select>
      </form>
    </div>

    <div class="card-body p-0">

<?php
require 'koneksi.php';

$filter = $_GET['report'] ?? 'daily';

switch ($filter) {
  case 'daily':
    $sql = "
      SELECT 
        DATE(created_at) periode,
        COUNT(id_transaksi) total_pesanan,
        SUM(total_belanja) total_pendapatan
      FROM transaksi
      WHERE status_transaksi='SELESAI'
      GROUP BY DATE(created_at)
      ORDER BY periode DESC
    ";
    break;

  case 'weekly':
    $sql = "
      SELECT 
        YEARWEEK(created_at,1) periode,
        COUNT(id_transaksi) total_pesanan,
        SUM(total_belanja) total_pendapatan
      FROM transaksi
      WHERE status_transaksi='SELESAI'
      GROUP BY YEARWEEK(created_at,1)
      ORDER BY periode DESC
    ";
    break;

  default:
    $sql = "
      SELECT 
        DATE_FORMAT(created_at,'%Y-%m') periode,
        COUNT(id_transaksi) total_pesanan,
        SUM(total_belanja) total_pendapatan
      FROM transaksi
      WHERE status_transaksi='SELESAI'
      GROUP BY DATE_FORMAT(created_at,'%Y-%m')
      ORDER BY periode DESC
    ";
}

$result = mysqli_query($conn, $sql);
?>

      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>Periode</th>
              <th>Total Pesanan</th>
              <th>Total Pendapatan</th>
              <th>Detail</th>
            </tr>
          </thead>
          <tbody>

<?php if ($result && mysqli_num_rows($result) > 0): ?>
<?php while ($row = mysqli_fetch_assoc($result)): ?>

<?php
if ($filter=='daily') {
  $label = date('d M Y', strtotime($row['periode']));
  $value = $row['periode'];
}
elseif ($filter=='weekly') {
  $label = 'Minggu '.$row['periode'];
  $value = $row['periode'];
}
else {
  $label = date('F Y', strtotime($row['periode'].'-01'));
  $value = $row['periode'];
}
?>

<tr>
  <td><strong><?= $label ?></strong></td>
  <td><span class="badge bg-primary"><?= $row['total_pesanan'] ?></span></td>
  <td><strong>Rp<?= number_format($row['total_pendapatan'],0,',','.') ?></strong></td>
  <td>
    <a href="detail_report.php?type=<?= $filter ?>&value=<?= $value ?>"
       class="btn btn-sm btn-info">
      <i class="bi bi-eye"></i> Lihat Detail
    </a>
  </td>
</tr>

<?php endwhile; ?>
<?php else: ?>
<tr>
  <td colspan="4" class="text-center text-muted py-4">
    Tidak ada data
  </td>
</tr>
<?php endif; ?>

          </tbody>
        </table>
      </div>

    </div>
  </div>
</div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Sidebar Navigation
  document.querySelectorAll('.sidebar .nav-link').forEach(link => {
    link.addEventListener('click', (e) => {
      e.preventDefault();
      
      document.querySelectorAll('.sidebar .nav-link').forEach(l => l.classList.remove('active'));
      link.classList.add('active');
      
      document.querySelectorAll('.section').forEach(section => section.classList.add('d-none'));
      
      const sectionId = link.dataset.section;
      document.getElementById(sectionId).classList.remove('d-none');
    });
  });

  // Logout
  document.getElementById('logoutBtn').addEventListener('click', () => {
    if (confirm('Yakin ingin logout?')) {
      window.location.href = 'logout.php';
    }
  });
</script>

</body>
</html>