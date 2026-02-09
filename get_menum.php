<?php

require 'koneksi.php';

/*
|--------------------------------------------------------------------------
| CEK PREMIUM (MEMBERSHIP)
|--------------------------------------------------------------------------
*/
$isPremium = isset($_SESSION['is_premium']) && $_SESSION['is_premium'] == 1;

/*
|--------------------------------------------------------------------------
| DISKON RANDOM KHUSUS PREMIUM (1x per session)
|--------------------------------------------------------------------------
*/
if ($isPremium && !isset($_SESSION['member_discount'])) {
    $_SESSION['member_discount'] = rand(5, 20); // 5% - 20%
}
$memberDiscount = $isPremium ? $_SESSION['member_discount'] : 0;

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

      // GAMBAR DARI DATABASE
      $gambar = !empty($menu['gambar'])
        ? $menu['gambar']
        : 'assets/img/default_menu.png';

      // HARGA
      $hargaAsli = (int)$menu['harga_menu'];
      $hargaFinal = $isPremium
        ? $hargaAsli - ($hargaAsli * $memberDiscount / 100)
        : $hargaAsli;
    ?>

    <div class="menu-card menu-item <?= $stokHabis ? 'menu-disabled' : '' ?>"
         data-tipe="<?= $tipe ?>">

      <img
        loading="lazy"
        src="<?= htmlspecialchars($gambar) ?>"
        alt="<?= htmlspecialchars($menu['nama_menu']) ?>"
      >

      <h3 class="menu-title">
        <?= htmlspecialchars($menu['nama_menu']) ?>
      </h3>

      <?php if ($isPremium): ?>
        <p class="menu-price" style="text-decoration: line-through; color:#888;">
          Rp<?= number_format($hargaAsli, 0, ',', '.') ?>
        </p>
        <p class="menu-price" style="color:red;font-weight:bold;">
          Rp<?= number_format($hargaFinal, 0, ',', '.') ?>
          <small>(Premium <?= $memberDiscount ?>%)</small>
        </p>
      <?php else: ?>
        <p class="menu-price">
          Rp<?= number_format($hargaAsli, 0, ',', '.') ?>
        </p>
      <?php endif; ?>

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
            <?= (int)$hargaFinal ?>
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
