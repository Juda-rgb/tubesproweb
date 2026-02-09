<?php
session_start();

if (!isset($_SESSION['status']) || $_SESSION['status'] !== 'admin') {
  header("Location: login.html");
  exit;
}

error_reporting(E_ALL);
ini_set('display_errors', 1);
$activeSection = $_GET['section'] ?? 'dashboard';
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Krusty Krab | Admin Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <link rel="stylesheet" href="admin_dashboard.css">
  <style>
  /* ===============================
   ACTION BUTTON EFFECT
================================ */

.btn-action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 4px;

  width: 52px;
  height: 52px;

  border-radius: 10px;
  border: none;

  transition: all 0.25s ease;
  box-shadow: 0 4px 10px rgba(0,0,0,0.08);
}

/* EDIT */
.btn-action.edit {
  background: linear-gradient(135deg, #f6c23e, #f39c12);
  color: #fff;
}

.btn-action.edit:hover {
  transform: translateY(-2px) scale(1.05);
  box-shadow: 0 8px 18px rgba(243, 156, 18, 0.35);
}

/* DELETE */
.btn-action.delete {
  background: linear-gradient(135deg, #e74c3c, #c0392b);
  color: #fff;
}

.btn-action.delete:hover {
  transform: translateY(-2px) scale(1.05);
  box-shadow: 0 8px 18px rgba(231, 76, 60, 0.35);
}

/* ICON SMOOTH */
.btn-action i {
  font-size: 0.9rem;
}
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
  <div class="container-fluid px-0">
    <span class="navbar-brand">🦀 Krusty Krab Admin</span>
    <div class="d-flex align-items-center gap-3">
      <i class="bi bi-bell fs-5 text-muted position-relative">
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">3</span>
      </i>
      <span class="fw-semibold">Admin</span>
      <button class="btn btn-danger btn-sm" id="logoutBtn">
        <i class="bi bi-box-arrow-right"></i> Logout
      </button>
    </div>
  </div>
</nav>

<!-- Sidebar -->
<div class="sidebar">
  <nav class="nav flex-column">
    <a class="nav-link active" href="#" data-section="dashboard">
      <i class="bi bi-speedometer2"></i> Dashboard
    </a>
    <a class="nav-link" href="#" onclick="return false;" data-section="orders">
      <i class="bi bi-clipboard-check"></i> Kelola Pesanan
    </a>
    <a class="nav-link" href="#" onclick="return false;" data-section="menu">
      <i class="bi bi-box"></i> Kelola Menu
    </a>
    <a class="nav-link" href="#" onclick="return false;" data-section="reports">
      <i class="bi bi-file-earmark-text"></i> Laporan
    </a>
    <a class="nav-link" href="#" onclick="return false;" data-section="customers">
      <i class="bi bi-people"></i> Data Customer
    </a>
    <li class="nav-item">
    <a class="nav-link" href="?section=kelola-akun" data-section="kelola-akun">
      <i class="bi bi-person-gear me-2"></i>Kelola Akun
    </a>
   </li>

    <a class="nav-link" href="#" onclick="return false;" data-section="analytics">
      <i class="bi bi-graph-up"></i> Analytics
    </a>
  </nav>
</div>

<!-- Main Content -->
<main class="main-content">


<?php
require 'koneksi.php';
/* ===============================
   DASHBOARD DATA (REAL DATABASE)
================================ */

// ===============================
// 1. PENDAPATAN HARI INI
// ===============================
$qTodayRevenue = "
  SELECT IFNULL(SUM(total_belanja),0) AS total
  FROM transaksi
  WHERE status_transaksi = 'SELESAI'
    AND DATE(created_at) = CURDATE()
";
$todayRevenue = mysqli_fetch_assoc(mysqli_query($conn, $qTodayRevenue))['total'];


// ===============================
// 2. PESANAN HARI INI
// ===============================
$qTodayOrder = "
  SELECT COUNT(*) AS total
  FROM transaksi
  WHERE DATE(created_at) = CURDATE()
";
$todayOrder = mysqli_fetch_assoc(mysqli_query($conn, $qTodayOrder))['total'];


// ===============================
// 3. PESANAN PENDING
// ===============================
$qPending = "
  SELECT COUNT(*) AS total
  FROM transaksi
  WHERE status_transaksi = 'PENDING'
";
$pendingOrder = mysqli_fetch_assoc(mysqli_query($conn, $qPending))['total'];


// ===============================
// 4. MENU TERLARIS (ALL TIME)
// ===============================
$qBestMenu = "
  SELECT 
    m.nama_menu,
    SUM(d.jumlah) AS sold
  FROM detail_transaksi d
  JOIN transaksi t ON d.id_transaksi = t.id_transaksi
  JOIN menu m ON d.id_menu = m.id_menu
  WHERE t.status_transaksi = 'SELESAI'
  GROUP BY m.id_menu
  ORDER BY sold DESC
  LIMIT 1
";
$bestMenu = mysqli_fetch_assoc(mysqli_query($conn, $qBestMenu));
$bestMenuName = $bestMenu['nama_menu'] ?? '-';


// ===============================
// 5. GRAFIK PENJUALAN 7 HARI
// ===============================
$qSalesChart = "
  SELECT 
    DATE(created_at) AS tanggal,
    SUM(total_belanja) AS total
  FROM transaksi
  WHERE status_transaksi = 'SELESAI'
    AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
  GROUP BY DATE(created_at)
  ORDER BY tanggal
";

$resChart = mysqli_query($conn, $qSalesChart);
$chartLabel = [];
$chartValue = [];

while ($c = mysqli_fetch_assoc($resChart)) {
  $chartLabel[] = date('D', strtotime($c['tanggal']));
  $chartValue[] = (int)$c['total'];
}


// ===============================
// 6. TRENDING MENU (TOP 3)
// ===============================
$qTrending = "
  SELECT 
    m.nama_menu,
    SUM(d.jumlah) AS sold,
    SUM(d.jumlah * m.harga_menu) AS revenue
  FROM detail_transaksi d
  JOIN transaksi t ON d.id_transaksi = t.id_transaksi
  JOIN menu m ON d.id_menu = m.id_menu
  WHERE t.status_transaksi = 'SELESAI'
  GROUP BY m.id_menu
  ORDER BY sold DESC
  LIMIT 3
";
$trendingMenu = mysqli_query($conn, $qTrending);


// ===============================
// 7. PESANAN TERBARU
// ===============================
$recentOrder = mysqli_query($conn, "
  SELECT 
    t.id_transaksi,
    t.total_belanja,
    t.status_transaksi,
    t.created_at,
    a.id_akun,
    a.username,
    GROUP_CONCAT(m.nama_menu SEPARATOR ', ') AS items
  FROM transaksi t
  JOIN akun a ON t.id_akun = a.id_akun
  JOIN detail_transaksi d ON t.id_transaksi = d.id_transaksi
  JOIN menu m ON d.id_menu = m.id_menu
  WHERE t.status_transaksi != 'CANCEL'
  GROUP BY t.id_transaksi
  ORDER BY t.created_at DESC
  LIMIT 5
");
?>

  <!-- DASHBOARD SECTION -->
   
<!-- DASHBOARD SECTION -->
<div class="section d-none" id="dashboard">

  <!-- HEADER -->
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="mb-1 fw-bold">Dashboard Overview</h2>
      <small class="text-muted">
        Ringkasan performa hari ini
      </small>
    </div>
  </div>

  <!-- STAT CARDS -->
  <div class="row g-3 mb-4">

    <!-- REVENUE -->
    <div class="col-md-3">
      <div class="stat-card success">
        <div class="d-flex align-items-center">
          <div class="icon me-3">
            <i class="bi bi-currency-dollar"></i>
          </div>
          <div>
            <small class="text-muted d-block">Pendapatan Hari Ini</small>
            <h4 class="mb-0 fw-bold">
              Rp<?= number_format($todayRevenue,0,',','.') ?>
            </h4>
          </div>
        </div>
      </div>
    </div>

    <!-- ORDERS -->
    <div class="col-md-3">
      <div class="stat-card primary">
        <div class="d-flex align-items-center">
          <div class="icon me-3">
            <i class="bi bi-cart-check"></i>
          </div>
          <div>
            <small class="text-muted d-block">Pesanan Hari Ini</small>
            <h4 class="mb-0 fw-bold"><?= $todayOrder ?></h4>
          </div>
        </div>
      </div>
    </div>

    <!-- PENDING -->
    <div class="col-md-3">
      <div class="stat-card warning">
        <div class="d-flex align-items-center">
          <div class="icon me-3">
            <i class="bi bi-clock-history"></i>
          </div>
          <div>
            <small class="text-muted d-block">Pesanan Pending</small>
            <h4 class="mb-0 fw-bold"><?= $pendingOrder ?></h4>
          </div>
        </div>
      </div>
    </div>

    <!-- BEST MENU -->
    <div class="col-md-3">
      <div class="stat-card danger">
        <div class="d-flex align-items-center">
          <div class="icon me-3">
            <i class="bi bi-star-fill"></i>
          </div>
          <div>
            <small class="text-muted d-block">Menu Terlaris</small>
            <h5 class="mb-0 fw-bold">
              <?= htmlspecialchars($bestMenuName) ?>
            </h5>
          </div>
        </div>
      </div>
    </div>

  </div>

  <!-- CHART & TRENDING -->
  <div class="row g-3 mb-4">

    <!-- SALES CHART -->
    <div class="col-md-8">
      <div class="card">
        <div class="card-header">
          <i class="bi bi-graph-up-arrow me-2"></i>
          Grafik Penjualan 7 Hari Terakhir
        </div>
        <div class="card-body">
          <div class="chart-container">
            <canvas id="salesChart"></canvas>
          </div>
        </div>
      </div>
    </div>

    <!-- TRENDING MENU -->
    <div class="col-md-4">
      <div class="card">
        <div class="card-header">
          <i class="bi bi-fire me-2 text-danger"></i>
          Trending Menu
        </div>
        <div class="card-body">

          <?php $rank=1; while($t=mysqli_fetch_assoc($trendingMenu)): ?>
          <div class="trending-item">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <div>
                <span class="badge bg-warning me-2"><?= $rank++ ?></span>
                <strong><?= htmlspecialchars($t['nama_menu']) ?></strong>
              </div>
              <div class="text-end">
                <small class="text-muted"><?= $t['sold'] ?> orders</small><br>
                <strong>
                  Rp<?= number_format($t['revenue'],0,',','.') ?>
                </strong>
              </div>
            </div>

            <div class="progress" style="height:6px;">
              <div class="progress-bar bg-warning"
                   style="width: <?= min(100, $t['sold']) ?>%">
              </div>
            </div>
          </div>
          <?php endwhile; ?>

        </div>
      </div>
    </div>

  </div>

  <!-- RECENT ORDERS -->
  <div class="card">
    <div class="card-header">
      <i class="bi bi-clock-history me-2"></i>
      Pesanan Terbaru
    </div>

    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>ID Order</th>
              <th>User</th>
              <th>Items</th>
              <th>Total</th>
              <th>Status</th>
              <th>Waktu</th>
            </tr>
          </thead>

          <tbody>
            <?php while($r = mysqli_fetch_assoc($recentOrder)): ?>
            <tr>
              <td>
                <strong>#<?= $r['id_transaksi'] ?></strong>
              </td>

              <td>
                <div>
                  <strong><?= htmlspecialchars($r['username']) ?></strong><br>
                  <small class="text-muted">ID: <?= $r['id_akun'] ?></small>
                </div>
              </td>

              <td>
                <?= htmlspecialchars($r['items']) ?>
              </td>

              <td>
                <strong>
                  Rp<?= number_format($r['total_belanja'],0,',','.') ?>
                </strong>
              </td>

              <td>
                <span class="badge 
                  <?= $r['status_transaksi']=='PENDING'?'bg-warning text-dark':
                      ($r['status_transaksi']=='COOKING'?'bg-info':
                      ($r['status_transaksi']=='SELESAI'?'bg-success':'bg-secondary')) ?>">
                  <?= $r['status_transaksi'] ?>
                </span>
              </td>

              <td>
                <?= date('H:i', strtotime($r['created_at'])) ?>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>

        </table>
      </div>
    </div>
  </div>

</div>

  
>
<!-- ORDERS SECTION -->
<div class="section d-none" id="orders">

  <!-- HEADER + FILTER -->
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Kelola Pesanan</h2>

    <!-- FILTER STATUS -->
    <form method="GET" action="admin_dashboard.php">
    <input type="hidden" name="section" value="orders">


      <select 
        name="status"
        class="form-select form-select-sm"
        onchange="this.form.submit()">

        <option value="all" <?= ($_GET['status'] ?? 'all')=='all'?'selected':'' ?>>
          All
        </option>
        <option value="COOKING" <?= ($_GET['status'] ?? '')=='COOKING'?'selected':'' ?>>
          Cooking
        </option>
        <option value="SERVED" <?= ($_GET['status'] ?? '')=='SERVED'?'selected':'' ?>>
          Served
        </option>
      </select>
    </form>
  </div>

  <div class="card">
    <div class="card-body p-0">

      <?php
      require 'koneksi.php';

      // FILTER STATUS
      $statusFilter = $_GET['status'] ?? 'all';
      $whereStatus = '';

      if ($statusFilter != 'all') {
        $whereStatus = "WHERE kp.status = '$statusFilter'";
      }

      // QUERY PESANAN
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
        $whereStatus
        ORDER BY kp.waktu DESC
      ";

      $result = mysqli_query($conn, $sql);
      ?>

      <table class="table table-striped mb-0">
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
        <?php if (mysqli_num_rows($result) == 0): ?>
          <tr>
            <td colspan="8" class="text-center text-muted py-4">
              Tidak ada pesanan
            </td>
          </tr>
        <?php endif; ?>

        <?php while ($row = mysqli_fetch_assoc($result)): ?>

        <?php
          // WARNA BADGE STATUS
          $badgeClass = 'bg-secondary';
          if ($row['status'] == 'COOKING') $badgeClass = 'bg-warning text-dark';
          if ($row['status'] == 'SERVED')  $badgeClass = 'bg-success';
        ?>

          <tr>
            <td>#<?= $row['id_pesanan'] ?></td>
            <td><?= $row['no_meja'] ?></td>
            <td><?= htmlspecialchars($row['username']) ?></td>
            <td><?= htmlspecialchars($row['item']) ?></td>
            <td>
              Rp<?= number_format($row['total_belanja'],0,',','.') ?>
            </td>
            <td><?= date('H:i', strtotime($row['waktu'])) ?></td>
            <td>
              <span class="badge <?= $badgeClass ?>">
                <?= $row['status'] ?>
              </span>
            </td>
            <td>
              <form action="update_status.php" method="POST">
                <input type="hidden" name="id_pesanan" value="<?= $row['id_pesanan'] ?>">
                <select 
                  name="status"
                  class="form-select form-select-sm"
                  onchange="this.form.submit()">
                  <option <?= $row['status']=='COOKING'?'selected':'' ?>>
                    COOKING
                  </option>
                  <option <?= $row['status']=='SERVED'?'selected':'' ?>>
                    SERVED
                  </option>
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

          <form method="POST" action="update_stock.php" class="mb-2">
            <input type="hidden" name="id_menu" value="<?= $menu['id_menu'] ?>">
            <div class="input-group input-group-sm">
              <button type="button" class="btn btn-secondary"
                onclick="this.nextElementSibling.stepDown()">−</button>

              <input type="number" name="jumlah_stok"
                     class="form-control text-center"
                     value="<?= $stok ?>" min="0">

              <button type="button" class="btn btn-secondary"
                onclick="this.previousElementSibling.stepUp()">+</button>

              <button class="btn btn-success">Update</button>
            </div>
          </form>

          <button class="btn btn-primary btn-sm w-100"
            data-bs-toggle="modal"
            data-bs-target="#editMenu<?= $menu['id_menu'] ?>">
            <i class="bi bi-pencil"></i> Edit Menu
          </button>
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


<!-- CUSTOMERS SECTION -->
<div class="section <?= $activeSection=='customers'?'':'d-none' ?>" id="customers">

  <h2 class="mb-4">Data Customer</h2>

  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span>
        <i class="bi bi-people-fill me-2"></i>Daftar Customer
      </span>

      <!-- FILTER (SESUAI DATABASE) -->
      <form method="GET" class="d-flex">
        <input type="hidden" name="section" value="customers">

        <select 
          name="type"
          class="form-select form-select-sm w-auto"
          onchange="this.form.submit()">

          <option value="all"
            <?= ($_GET['type'] ?? 'all')=='all'?'selected':'' ?>>
            All
          </option>

          <option value="membership"
            <?= ($_GET['type'] ?? '')=='membership'?'selected':'' ?>>
            Membership
          </option>

          <option value="customer"
            <?= ($_GET['type'] ?? '')=='customer'?'selected':'' ?>>
            Customer
          </option>

          <option value="guest"
            <?= ($_GET['type'] ?? '')=='guest'?'selected':'' ?>>
            Guest
          </option>

        </select>
      </form>
    </div>

    <div class="card-body p-0">

      <?php
      require 'koneksi.php';

      // FILTER TYPE (DIKUNCI SESUAI DATABASE)
      $type = $_GET['type'] ?? 'all';
      $where = '';

      if ($type == 'membership') {
        $where = "AND a.status = 'customer' AND a.is_premium = 1";
      } 
      elseif ($type == 'customer') {
        $where = "AND a.status = 'customer' AND a.is_premium = 0";
      } 
      elseif ($type == 'guest') {
        $where = "AND a.status = 'guest'";
      }

      $sql = "
        SELECT 
          a.id_akun,
          a.username,
          a.email,
          a.status,
          a.is_premium,
          a.created_at,
          COUNT(t.id_transaksi) total_order,
          COALESCE(SUM(t.total_belanja),0) total_belanja
        FROM akun a
        LEFT JOIN transaksi t 
          ON a.id_akun = t.id_akun
          AND t.status_transaksi = 'SELESAI'
        WHERE a.status IN ('customer','guest')
        $where
        GROUP BY a.id_akun
        ORDER BY total_belanja DESC
      ";

      $result = mysqli_query($conn, $sql);
      ?>

      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>ID</th>
              <th>Nama</th>
              <th>Email</th>
              <th>Status</th>
              <th>Pesanan</th>
              <th>Total Belanja</th>
              <th>Terdaftar</th>
            </tr>
          </thead>

          <tbody>
          <?php if (mysqli_num_rows($result) == 0): ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-4">
                Tidak ada data customer
              </td>
            </tr>
          <?php endif; ?>

          <?php while ($row = mysqli_fetch_assoc($result)): ?>

          <?php
            // LABEL STATUS FINAL (TIDAK BISA SALAH)
            if ($row['status'] == 'guest') {
              $badge = '<span class="badge bg-secondary">Guest</span>';
            } 
            elseif ($row['status'] == 'customer' && $row['is_premium'] == 1) {
              $badge = '<span class="badge bg-warning text-dark">Membership</span>';
            } 
            else {
              $badge = '<span class="badge bg-info">Customer</span>';
            }
          ?>

            <tr>
              <td>
                <strong>
                  C<?= str_pad($row['id_akun'],3,'0',STR_PAD_LEFT) ?>
                </strong>
              </td>

              <td><?= htmlspecialchars($row['username']) ?></td>

              <td><?= $row['email'] ?: '-' ?></td>

              <td><?= $badge ?></td>

              <td><?= $row['total_order'] ?></td>

              <td>
                <strong>
                  Rp<?= number_format($row['total_belanja'],0,',','.') ?>
                </strong>
              </td>

              <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
            </tr>

          <?php endwhile; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</div>



<!-- KELOLA AKUN SECTION -->
<!-- KELOLA AKUN SECTION -->
<div class="section <?= $activeSection=='kelola-akun'?'':'d-none' ?>" id="kelola-akun">

  <h2 class="mb-4">Kelola Akun</h2>

  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span>
        <i class="bi bi-person-gear me-2"></i>Daftar Akun
      </span>

      <!-- FILTER KHUSUS KELOLA AKUN -->
      <form method="GET" class="d-flex">
        <input type="hidden" name="section" value="kelola-akun">

        <?php
          // ⛔ FILTER DIKUNCI KE SECTION INI SAJA
          $type = ($_GET['section'] ?? '') === 'kelola-akun'
                  ? ($_GET['type'] ?? 'all')
                  : 'all';
        ?>

        <select name="type"
                class="form-select form-select-sm w-auto"
                onchange="this.form.submit()">

          <option value="all" <?= $type=='all'?'selected':'' ?>>Semua</option>
          <option value="guest" <?= $type=='guest'?'selected':'' ?>>Guest</option>
          <option value="customer" <?= $type=='customer'?'selected':'' ?>>Customer</option>
          <option value="membership" <?= $type=='membership'?'selected':'' ?>>Membership</option>
          <option value="kasir" <?= $type=='kasir'?'selected':'' ?>>Kasir</option>
          <option value="dapur" <?= $type=='dapur'?'selected':'' ?>>Dapur</option>
          <option value="supplier" <?= $type=='supplier'?'selected':'' ?>>Supplier</option>
        </select>
      </form>
    </div>

    <div class="card-body p-0">
<?php
require 'koneksi.php';

/* ===============================
   FILTER AMAN & TERKUNCI
================================ */
$where = "";

if ($type === 'guest') {
  $where = "AND a.status = 'guest'";
}
elseif ($type === 'customer') {
  $where = "AND a.status = 'customer' AND a.is_premium = 0";
}
elseif ($type === 'membership') {
  $where = "AND a.status = 'customer' AND a.is_premium = 1";
}
elseif (in_array($type, ['kasir','dapur','supplier'])) {
  $where = "AND a.status = '$type'";
}

/* ===============================
   QUERY UTAMA (ADMIN DIKECUALIKAN)
================================ */
$sql = "
  SELECT
    a.id_akun,
    a.username,
    a.email,
    a.status,
    a.is_premium,
    a.created_at
  FROM akun a
  WHERE a.status != 'admin'
  $where
  ORDER BY a.created_at DESC
";

$result = mysqli_query($conn, $sql);
?>

      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>ID</th>
              <th>Username</th>
              <th>Email</th>
              <th>Role</th>
              <th>Terdaftar</th>
              <th>Aksi</th>
            </tr>
          </thead>

          <tbody>
          <?php if (mysqli_num_rows($result) == 0): ?>
            <tr>
              <td colspan="6" class="text-center text-muted py-4">
                Tidak ada data akun
              </td>
            </tr>
          <?php endif; ?>

          <?php while ($row = mysqli_fetch_assoc($result)): ?>

          <?php
            // LABEL ROLE FINAL (ANTI SALAH)
            if ($row['status'] === 'guest') {
              $badge = '<span class="badge bg-secondary">Guest</span>';
            }
            elseif ($row['status'] === 'customer' && $row['is_premium'] == 1) {
              $badge = '<span class="badge bg-warning text-dark">Membership</span>';
            }
            elseif ($row['status'] === 'customer') {
              $badge = '<span class="badge bg-info">Customer</span>';
            }
            elseif ($row['status'] === 'kasir') {
              $badge = '<span class="badge bg-primary">Kasir</span>';
            }
            elseif ($row['status'] === 'dapur') {
              $badge = '<span class="badge bg-success">Dapur</span>';
            }
            elseif ($row['status'] === 'supplier') {
              $badge = '<span class="badge bg-dark">Supplier</span>';
            }
          ?>

            <tr>
              <td><strong>A<?= str_pad($row['id_akun'],3,'0',STR_PAD_LEFT) ?></strong></td>
              <td><?= htmlspecialchars($row['username']) ?></td>
              <td><?= $row['email'] ?: '-' ?></td>
              <td><?= $badge ?></td>
              <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
              <td>
              <a href="edit_akun.php?id=<?= $row['id_akun'] ?>"
                class="btn-action edit"
                title="Edit Akun">
                <i class="bi bi-pencil"></i>
              </a>

              <a href="hapus_akun.php?id=<?= $row['id_akun'] ?>"
                class="btn-action delete"
                title="Hapus Akun"
                onclick="return confirm('Yakin hapus akun ini?')">
                <i class="bi bi-trash"></i>
              </a>

              </td>
            </tr>

          <?php endwhile; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</div>


<?php
/* =======================
   ANALYTICS - REAL DATA
======================= */

// =======================
// REVENUE PER BULAN (EXCLUDE ADMIN)
// =======================
$qRevenue = "
  SELECT 
    DATE_FORMAT(t.created_at, '%b %Y') AS label,
    SUM(t.total_belanja) AS total
  FROM transaksi t
  JOIN akun a ON t.id_akun = a.id_akun
  WHERE 
    t.status_transaksi = 'SELESAI'
    AND a.status != 'admin'
  GROUP BY DATE_FORMAT(t.created_at, '%Y-%m')
  ORDER BY DATE_FORMAT(t.created_at, '%Y-%m')
";

$resRevenue = mysqli_query($conn, $qRevenue);
$revLabels = [];
$revValues = [];

while ($r = mysqli_fetch_assoc($resRevenue)) {
  $revLabels[] = $r['label'];
  $revValues[] = (int)$r['total'];
}


// =======================
// CATEGORY SALES (menu.tipe)
// =======================
$qCategory = "
  SELECT 
    m.tipe,
    SUM(d.jumlah) AS qty
  FROM detail_transaksi d
  JOIN transaksi t ON d.id_transaksi = t.id_transaksi
  JOIN akun a ON t.id_akun = a.id_akun
  JOIN menu m ON d.id_menu = m.id_menu
  WHERE 
    t.status_transaksi = 'SELESAI'
    AND a.status != 'admin'
  GROUP BY m.tipe
";

$resCategory = mysqli_query($conn, $qCategory);
$catLabels = [];
$catValues = [];

while ($c = mysqli_fetch_assoc($resCategory)) {
  // UBAH LABEL BIAR MANUSIAWI
  switch ($c['tipe']) {
    case 'MAIN_COURSE': $label = 'Main Course'; break;
    case 'APPETIZER':   $label = 'Appetizer'; break;
    case 'DRINK':       $label = 'Drink'; break;
    case 'DESSERT':     $label = 'Dessert'; break;
    default:            $label = $c['tipe'];
  }

  $catLabels[] = $label;
  $catValues[] = (int)$c['qty'];
}


// =======================
// BEST SELLER MENU
// =======================
$qBestMenu = "
  SELECT 
    m.nama_menu,
    SUM(d.jumlah) AS sold,
    SUM(d.jumlah * m.harga_menu) AS revenue
  FROM detail_transaksi d
  JOIN transaksi t ON d.id_transaksi = t.id_transaksi
  JOIN akun a ON t.id_akun = a.id_akun
  JOIN menu m ON d.id_menu = m.id_menu
  WHERE 
    t.status_transaksi = 'SELESAI'
    AND a.status != 'admin'
  GROUP BY m.id_menu
  ORDER BY sold DESC
  LIMIT 5
";

$bestMenu = mysqli_query($conn, $qBestMenu);


// =======================
// LOYAL CUSTOMERS (NO ADMIN)
// =======================
$qCustomer = "
  SELECT 
    a.username,
    COUNT(t.id_transaksi) AS orders,
    SUM(t.total_belanja) AS spent,
    a.status,
    a.is_premium
  FROM transaksi t
  JOIN akun a ON t.id_akun = a.id_akun
  WHERE 
    t.status_transaksi = 'SELESAI'
    AND a.status != 'admin'
  GROUP BY a.id_akun
  ORDER BY spent DESC
  LIMIT 5
";

$loyalCustomer = mysqli_query($conn, $qCustomer);
?>



<!-- ================= ANALYTICS SECTION ================= -->
<div class="section d-none" id="analytics">

  <!-- TITLE -->
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">
      <i class="bi bi-graph-up-arrow me-2 text-primary"></i>
      Analytics
    </h2>
    <span class="text-muted small">
      Ringkasan performa penjualan
    </span>
  </div>

  <!-- ================= CHART ROW ================= -->
  <div class="row g-4 mb-4">

    <!-- REVENUE CHART -->
    <div class="col-md-8">
      <div class="card h-100">
        <div class="card-header d-flex align-items-center">
          <i class="bi bi-bar-chart-line me-2 text-primary"></i>
          <strong>Revenue Periode</strong>
        </div>
        <div class="card-body">
          <div class="chart-container">
            <canvas id="revenueChart"></canvas>
          </div>
        </div>
      </div>
    </div>

    <!-- CATEGORY CHART -->
    <div class="col-md-4">
      <div class="card h-100">
        <div class="card-header d-flex align-items-center">
          <i class="bi bi-pie-chart-fill me-2 text-success"></i>
          <strong>Penjualan per Tipe</strong>
        </div>
        <div class="card-body d-flex align-items-center justify-content-center">
          <canvas id="categoryChart"></canvas>
        </div>
      </div>
    </div>

  </div>

  <!-- ================= TABLE ROW ================= -->
  <div class="row g-4">

    <!-- BEST SELLER -->
    <div class="col-md-6">
      <div class="card h-100">
        <div class="card-header d-flex align-items-center">
          <i class="bi bi-trophy-fill me-2 text-warning"></i>
          <strong>Best Seller Menu</strong>
        </div>

        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Menu</th>
                  <th class="text-center">Sold</th>
                  <th class="text-end">Revenue</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($m = mysqli_fetch_assoc($bestMenu)): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($m['nama_menu']) ?></strong></td>
                  <td class="text-center"><?= $m['sold'] ?></td>
                  <td class="text-end">
                    Rp<?= number_format($m['revenue'],0,',','.') ?>
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>

    <!-- LOYAL CUSTOMERS -->
    <div class="col-md-6">
      <div class="card h-100">
        <div class="card-header d-flex align-items-center">
          <i class="bi bi-star-fill me-2 text-info"></i>
          <strong>Loyal Customers</strong>
        </div>

        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Customer</th>
                  <th class="text-center">Orders</th>
                  <th class="text-end">Total Spent</th>
                  <th class="text-center">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($c = mysqli_fetch_assoc($loyalCustomer)): ?>
                <tr>
                  <td>
                    <strong><?= htmlspecialchars($c['username']) ?></strong>
                  </td>
                  <td class="text-center"><?= $c['orders'] ?></td>
                  <td class="text-end">
                    Rp<?= number_format($c['spent'],0,',','.') ?>
                  </td>
                  <td class="text-center">
                    <?php
                      if ($c['status'] === 'guest') {
                        echo '<span class="badge status-guest">Guest</span>';
                      } elseif ($c['is_premium'] == 1) {
                        echo '<span class="badge status-membership">Membership</span>';
                      } else {
                        echo '<span class="badge status-member">Customer</span>';
                      }
                    ?>
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>

  </div>
</div>
<!-- ================= END ANALYTICS ================= -->



</main>

<!-- Menu Modal -->
  <div class="modal fade" id="menuModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="menu_insert.php" class="modal-content">

      <div class="modal-header">
        <h5 class="modal-title">Tambah Menu Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Nama Menu</label>
          <input type="text" name="nama_menu" class="form-control" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Kategori</label>
          <select name="tipe" class="form-select" required>
            <option value="">Pilih Kategori</option>
            <option value="MAIN_COURSE">Main Course</option>
            <option value="APPETIZER">Appetizer</option>
            <option value="DRINK">Drinks</option>
            <option value="DESSERT">Dessert</option>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label">Harga</label>
          <input type="number" name="harga_menu" class="form-control" required>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
          Batal
        </button>
        <button type="submit" class="btn btn-success">
          <i class="bi bi-save"></i> Simpan
        </button>
      </div>

    </form>
  </div>
</div>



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
      alert('Logout berhasil!');
      
      // Redirect to login page or perform logout action
      window.location.href = 'logout.php';
    }
  });
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

  const sections = document.querySelectorAll('.section');
  const navLinks = document.querySelectorAll('.sidebar .nav-link');

  function showSection(sectionId) {
    sections.forEach(sec => sec.classList.add('d-none'));
    navLinks.forEach(link => link.classList.remove('active'));

    const target = document.getElementById(sectionId);
    const activeLink = document.querySelector(
      `.sidebar .nav-link[data-section="${sectionId}"]`
    );

    if (target) target.classList.remove('d-none');
    if (activeLink) activeLink.classList.add('active');

    window.scrollTo(0, 0);
  }

  // SIDEBAR CLICK
  navLinks.forEach(link => {
    link.addEventListener('click', function (e) {
      e.preventDefault();

      const sectionId = this.dataset.section;
      const url = new URL(window.location);
      url.searchParams.set('section', sectionId);
      history.pushState({}, '', url);

      showSection(sectionId);
    });
  });

  // PAGE LOAD
  const params = new URLSearchParams(window.location.search);
  const section = params.get('section') || 'dashboard';

  showSection(section);
});
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
new Chart(document.getElementById('revenueChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($revLabels) ?>,
    datasets: [{
      label: 'Revenue',
      data: <?= json_encode($revValues) ?>,
      borderWidth: 3,
      tension: 0.4,
      fill: true
    }]
  }
});

new Chart(document.getElementById('categoryChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($catLabels) ?>,
    datasets: [{
      data: <?= json_encode($catValues) ?>
    }]
  }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('salesChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($chartLabel) ?>,
    datasets: [{
      label: 'Pendapatan',
      data: <?= json_encode($chartValue) ?>,
      borderWidth: 3,
      tension: 0.4,
      fill: true
    }]
  },
  options: {
    scales: {
      y: {
        ticks: {
          callback: v => 'Rp' + v.toLocaleString('id-ID')
        }
      }
    }
  }
});
</script>

</body>
</html>