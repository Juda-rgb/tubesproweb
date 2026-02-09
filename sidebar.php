<?php
$role = $_SESSION['role'];

$menu = [
  'admin' => [
    ['Dashboard', 'speedometer2', '#dashboard', 'dashboard'],
    ['Kelola Pesanan', 'clipboard-check', '#orders', 'orders'],
    ['Kelola Menu', 'box', '#menu', 'menu'],
    ['Laporan', 'file-earmark-text', '#reports', 'reports'],
    ['Data Customer', 'people', '#customers', 'customers'],
    ['Analytics', 'graph-up', '#analytics', 'analytics'],
    ['Kasir', 'cash-coin', 'kasir.php', null],
    ['Dapur', 'fire', 'dapur.php', null],
    ['Supplier', 'truck', 'suplier.php', null],
  ],
];
?>

<nav class="nav flex-column">
<?php foreach ($menu[$role] as $item): ?>
  <a class="nav-link"
     href="<?= $item[2] ?>"
     <?php if ($item[3]): ?>
       data-section="<?= $item[3] ?>"
     <?php endif; ?>
  >
    <i class="bi bi-<?= $item[1] ?>"></i>
    <?= $item[0] ?>
  </a>
<?php endforeach; ?>
</nav>
