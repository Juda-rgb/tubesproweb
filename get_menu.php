<?php
require 'koneksi.php';

// Daftar kategori berurutan
$categories = [
  'MAIN_COURSE' => 'Main Course',
  'APPETIZER'   => 'Appetizer',
  'DRINK'       => 'Drinks',
  'DESSERT'     => 'Dessert'
];

foreach ($categories as $tipe => $label):

  $sql = "
    SELECT id_menu, nama_menu, harga_menu, jumlah_stock, gambar
    FROM menu
    WHERE is_aktif = 1 AND tipe = '$tipe'
    ORDER BY nama_menu
  ";

  $result = mysqli_query($conn, $sql);
  if (!$result || mysqli_num_rows($result) === 0) continue;

  // Badge kategori
  switch ($tipe) {
    case 'MAIN_COURSE': $badgeClass = 'bg-secondary'; break;
    case 'APPETIZER':   $badgeClass = 'bg-warning text-dark'; break;
    case 'DRINK':       $badgeClass = 'bg-info'; break;
    case 'DESSERT':     $badgeClass = 'bg-success'; break;
    default:            $badgeClass = 'bg-secondary';
  }
?>

<section class="menu-section" data-tipe="<?= $tipe ?>">
  <div class="menu-container">

    <?php while ($menu = mysqli_fetch_assoc($result)): 
      $stokHabis = ((int)$menu['jumlah_stock'] <= 0);

      // === SATU-SATUNYA LOGIKA BARU (GAMBAR DARI INPUT) ===
      $gambar = !empty($menu['gambar'])
        ? $menu['gambar']
        : 'assets/img/default_menu.png';
    ?>

    <div class="menu-card menu-item <?= $stokHabis ? 'menu-disabled' : '' ?>"
         data-tipe="<?= $tipe ?>">

      <!-- ❌ BUKAN RANDOM -->
      <!-- ✅ GAMBAR DARI DATABASE -->
      <img
        loading="lazy"
        src="<?= htmlspecialchars($gambar) ?>"
        alt="<?= htmlspecialchars($menu['nama_menu']) ?>"
      >

      <h3 class="menu-title">
        <?= htmlspecialchars($menu['nama_menu']) ?>
      </h3>

      <p class="menu-price">
        Rp<?= number_format($menu['harga_menu'], 0, ',', '.') ?>
      </p>

      <span class="badge <?= $badgeClass ?> mb-2 d-inline-block">
        <?= $label ?>
      </span>

      <?php if ($stokHabis): ?>
        <div class="stock-label">Stok Habis</div>
        <button class="add-btn disabled" disabled>
          Habis
        </button>
      <?php else: ?>
        <button
          class="add-btn"
          onclick="openOrder(
            '<?= htmlspecialchars($menu['nama_menu'], ENT_QUOTES) ?>',
            <?= (int)$menu['harga_menu'] ?>
          )"
        >
          Add
        </button>
      <?php endif; ?>

    </div>

    <?php endwhile; ?>
  </div>
</section>

<?php endforeach; ?>
