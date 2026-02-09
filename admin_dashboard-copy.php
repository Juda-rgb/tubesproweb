<?php
session_start();

// 1. PROTEKSI HALAMAN (KHUSUS DAPUR)
if (!isset($_SESSION['status']) || $_SESSION['status'] !== 'admin') {
  header("Location: login.html");
  exit;
}

require 'koneksi.php';

// Ambil parameter kategori untuk filter
$kategori = $_GET['kategori'] ?? 'all';
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Krusty Krab | Dapur - Kelola Menu</title>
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
    width: 40px; 
    height: 40px;
    border-radius: 10px;
    border: none;
    transition: all 0.25s ease;
    box-shadow: 0 4px 10px rgba(0,0,0,0.08);
    text-decoration: none;
  }

  /* EDIT */
  .btn-action.edit {
    background: linear-gradient(135deg, #f6c23e, #f39c12);
    color: #fff;
  }
  .btn-action.edit:hover {
    transform: translateY(-2px) scale(1.05);
    box-shadow: 0 8px 18px rgba(243, 156, 18, 0.35);
    color: #fff;
  }

  /* DELETE */
  .btn-action.delete {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: #fff;
  }
  .btn-action.delete:hover {
    transform: translateY(-2px) scale(1.05);
    box-shadow: 0 8px 18px rgba(231, 76, 60, 0.35);
    color: #fff;
  }

  /* Indikator Stok Habis (Grayscale) */
  .menu-habis img {
    filter: grayscale(100%);
    opacity: 0.8;
  }
  </style>
</head>
<body>

<nav class="navbar">
  <div class="container-fluid px-0">
    <span class="navbar-brand">👨‍🍳 Krusty Krab Dapur</span>
    <div class="d-flex align-items-center gap-3">
      <span class="fw-semibold">Dapur</span>
      <button class="btn btn-danger btn-sm" id="logoutBtn">
        <i class="bi bi-box-arrow-right"></i> Logout
      </button>
    </div>
  </div>
</nav>

<div class="sidebar">
  <nav class="nav flex-column">
    <a class="nav-link active" href="#">
      <i class="bi bi-box"></i> Kelola Menu & Stok
    </a>
    </nav>
</div>

<main class="main-content">

  <div class="section" id="menu">

    <h2 class="mb-4">Kelola Menu & Stok</h2>

    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>
          <i class="bi bi-list-ul me-2"></i>Daftar Menu
        </span>

        <div class="d-flex gap-2">
           <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#menuModal">
            <i class="bi bi-plus-lg"></i> Tambah Menu
          </button>

          <form method="GET" class="d-flex">
            <select name="kategori" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
              <option value="all" <?= $kategori=='all'?'selected':'' ?>>Semua Kategori</option>
              <option value="MAIN_COURSE" <?= $kategori=='MAIN_COURSE'?'selected':'' ?>>Main Course</option>
              <option value="APPETIZER" <?= $kategori=='APPETIZER'?'selected':'' ?>>Appetizer</option>
              <option value="DRINK" <?= $kategori=='DRINK'?'selected':'' ?>>Drinks</option>
              <option value="DESSERT" <?= $kategori=='DESSERT'?'selected':'' ?>>Dessert</option>
            </select>
          </form>
        </div>
      </div>
    </div>

    <?php
    // LOGIKA LOOPING MENU (SAMA PERSIS DENGAN ADMIN)
    $tipeList = ['MAIN_COURSE','APPETIZER','DRINK','DESSERT'];
    $labelMap = [
      'MAIN_COURSE' => ['Main Course','secondary'],
      'APPETIZER'   => ['Appetizer','warning'],
      'DRINK'       => ['Drinks','info'],
      'DESSERT'     => ['Dessert','success']
    ];

    foreach ($tipeList as $tipe):
      // Filter Logic
      if ($kategori != 'all' && $kategori != $tipe) continue;

      $q = mysqli_query($conn,"SELECT * FROM menu WHERE tipe = '$tipe' ORDER BY nama_menu");
      
      if (mysqli_num_rows($q) == 0) continue;
    ?>

      <h4 class="mb-3 mt-4">
        <span class="badge bg-<?= $labelMap[$tipe][1] ?>">
          <?= $labelMap[$tipe][0] ?>
        </span>
      </h4>

      <div class="row g-3">
      <?php while ($menu = mysqli_fetch_assoc($q)):
        $stok = (int)$menu['jumlah_stock'];

        // Logika Visual Stok (Empty/Low/Medium/High)
        if ($stok <= 0) {
          $stockClass = 'stock-empty'; $stockIcon = 'x-octagon-fill'; $stockLabel = 'HABIS'; $habis = true;
        } elseif ($stok <= 10) {
          $stockClass = 'stock-low'; $stockIcon = 'exclamation-triangle-fill'; $stockLabel = 'Menipis'; $habis = false;
        } elseif ($stok <= 30) {
          $stockClass = 'stock-medium'; $stockIcon = 'exclamation-circle-fill'; $stockLabel = 'Cukup'; $habis = false;
        } else {
          $stockClass = 'stock-high'; $stockIcon = 'check-circle-fill'; $stockLabel = 'Aman'; $habis = false;
        }
      ?>

        <div class="col-md-4 col-lg-3">
          <div class="card menu-card h-100 <?= $habis?'menu-habis':'' ?>">
            
            <img src="https://picsum.photos/400/300?random=<?= $menu['id_menu'] ?>" class="card-img-top">

            <div class="card-body d-flex flex-column">
              <h5 class="card-title text-truncate"><?= htmlspecialchars($menu['nama_menu']) ?></h5>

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

              <div class="mt-auto">
                <form method="POST" action="update_stock.php" class="mb-2">
                  <input type="hidden" name="id_menu" value="<?= $menu['id_menu'] ?>">
                  <div class="input-group input-group-sm">
                    <button type="button" class="btn btn-secondary" onclick="this.nextElementSibling.stepDown()">−</button>
                    <input type="number" name="jumlah_stok" class="form-control text-center" value="<?= $stok ?>" min="0">
                    <button type="button" class="btn btn-secondary" onclick="this.previousElementSibling.stepUp()">+</button>
                    <button class="btn btn-success">Update</button>
                  </div>
                </form>

                <div class="d-flex gap-2">
                    <button class="btn btn-primary btn-sm flex-grow-1" data-bs-toggle="modal" data-bs-target="#editMenu<?= $menu['id_menu'] ?>">
                        <i class="bi bi-pencil"></i> Edit
                    </button>
                    
                    <a href="menu_delete.php?id=<?= $menu['id_menu'] ?>" 
                       class="btn-action delete" 
                       onclick="return confirm('Hapus menu ini?')"
                       title="Hapus Menu">
                        <i class="bi bi-trash"></i>
                    </a>
                </div>
              </div>

            </div>
          </div>
        </div>

        <div class="modal fade" id="editMenu<?= $menu['id_menu'] ?>" tabindex="-1">
          <div class="modal-dialog">
            <form method="POST" action="menu_update.php" class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title">Edit Menu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body">
                <input type="hidden" name="id_menu" value="<?= $menu['id_menu'] ?>">
                
                <div class="mb-3">
                  <label class="form-label">Nama Menu</label>
                  <input type="text" name="nama_menu" class="form-control" value="<?= htmlspecialchars($menu['nama_menu']) ?>" required>
                </div>
                
                <div class="mb-3">
                  <label class="form-label">Harga</label>
                  <input type="number" name="harga_menu" class="form-control" value="<?= $menu['harga_menu'] ?>" required>
                </div>

                <div class="mb-3">
                  <label class="form-label">Kategori</label>
                  <select name="tipe" class="form-select">
                    <option value="MAIN_COURSE" <?= $menu['tipe']=='MAIN_COURSE'?'selected':'' ?>>Main Course</option>
                    <option value="APPETIZER" <?= $menu['tipe']=='APPETIZER'?'selected':'' ?>>Appetizer</option>
                    <option value="DRINK" <?= $menu['tipe']=='DRINK'?'selected':'' ?>>Drinks</option>
                    <option value="DESSERT" <?= $menu['tipe']=='DESSERT'?'selected':'' ?>>Dessert</option>
                  </select>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
              </div>
            </form>
          </div>
        </div>

      <?php endwhile; ?>
      </div>

    <?php endforeach; ?>
  </div>
  </main>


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
        
        <div class="mb-3">
            <label class="form-label">Stok Awal</label>
            <input type="number" name="jumlah_stock" class="form-control" value="20" required>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Simpan</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Logout Script
  document.getElementById('logoutBtn').addEventListener('click', () => {
    if (confirm('Yakin ingin logout?')) {
      window.location.href = 'logout.php';
    }
  });
</script>

</body>
</html>