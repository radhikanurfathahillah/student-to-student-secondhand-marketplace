<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/database.php';

$categories = [];
$categoryResult = $conn->query("SELECT category_id, category_name FROM categories WHERE is_active = 1 ORDER BY category_name ASC");
if ($categoryResult) {
    while ($row = $categoryResult->fetch_assoc()) $categories[] = $row;
}

$products = [];
$sql = "SELECT p.product_id, p.product_name, p.description, p.price, p.item_condition, p.location,
               c.category_name,
               (SELECT pi.image_path FROM product_images pi
                WHERE pi.product_id = p.product_id
                ORDER BY pi.is_primary DESC, pi.image_id ASC LIMIT 1) AS image_path
        FROM products p
        INNER JOIN categories c ON c.category_id = p.category_id
        WHERE p.status = 'approved' AND p.deleted_at IS NULL
        ORDER BY p.created_at DESC LIMIT 60";
$productResult = $conn->query($sql);
if ($productResult) {
    while ($row = $productResult->fetch_assoc()) $products[] = $row;
}

$conditionLabels = [
    'new' => 'Baru',
    'like_new' => 'Seperti baru',
    'good' => 'Baik',
    'fair' => 'Cukup baik'
];
$isLoggedIn = !empty($_SESSION['user_id']);
$displayName = $_SESSION['full_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Second.id | Student-to-Student Secondhand Marketplace</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="site-header">
    <a class="brand" href="index.php">Second<span>.id</span></a>
    <nav class="main-nav">
      <a class="active" href="index.php">Beranda</a>
      <?php if ($isLoggedIn): ?><a href="my-items.php">Barang Saya</a><a href="profile.php">Profil</a><?php endif; ?>
      <a href="#kategori">Kategori</a>
      <a href="#tentang">Tentang</a>
    </nav>
    <div class="header-actions">
      <?php if ($isLoggedIn): ?>
        <span class="text-link">Halo, <?= htmlspecialchars($displayName) ?></span>
        <a class="button button-dark button-small" href="upload.php">Mulai Jual</a>
        <a class="text-link" href="logout.php">Keluar</a>
      <?php else: ?>
        <a class="text-link" href="login.php">Masuk</a>
        <a class="button button-dark button-small" href="login.php">Mulai Jual</a>
      <?php endif; ?>
    </div>
  </header>

  <main>
    <section class="hero">
      <div class="hero-copy">
        <p class="eyebrow">STUDENT-TO-STUDENT MARKETPLACE</p>
        <h1>Barang layak pakai,<br><span>kesempatan baru.</span></h1>
        <p class="hero-description">Temukan barang second berkualitas dari mahasiswa dan alumni. Lebih hemat, lebih bermanfaat.</p>
        <a class="button button-dark" href="#katalog">Jelajahi Barang <span aria-hidden="true">→</span></a>
      </div>
    </section>

    <section class="search-section" aria-label="Pencarian barang">
      <div class="search-box">
        <span class="search-icon">⌕</span>
        <input id="searchInput" type="search" placeholder="Cari laptop, buku, kalkulator..." aria-label="Cari barang">
        <button id="searchButton" class="button button-dark button-small" type="button">Cari</button>
      </div>
    </section>

    <section id="kategori" class="section-block">
      <div class="section-heading"><div><p class="eyebrow">JELAJAHI</p><h2>Kategori barang</h2></div></div>
      <div class="category-list">
        <button class="category-chip selected" data-category="Semua" type="button">Semua</button>
        <?php foreach ($categories as $category): ?>
          <button class="category-chip" data-category="<?= htmlspecialchars($category['category_name'], ENT_QUOTES) ?>" type="button">
            <?= htmlspecialchars($category['category_name']) ?>
          </button>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="katalog" class="section-block catalog-section">
      <div class="section-heading catalog-heading">
        <div><p class="eyebrow">PILIHAN KOMUNITAS</p><h2>Temukan barang</h2></div>
        <span id="resultCount" class="muted"><?= count($products) ?> barang</span>
      </div>
      <div id="productGrid" class="product-grid">
        <?php foreach ($products as $product):
          $imagePath = !empty($product['image_path']) ? $product['image_path'] : 'images/product-placeholder.svg';
          $condition = $conditionLabels[$product['item_condition']] ?? $product['item_condition'];
        ?>
          <article class="product-card"
                   data-category="<?= htmlspecialchars($product['category_name'], ENT_QUOTES) ?>"
                   data-name="<?= htmlspecialchars($product['product_name'] . ' ' . ($product['description'] ?? ''), ENT_QUOTES) ?>">
            <a href="product-detail.php?id=<?= (int)$product['product_id'] ?>" class="product-visual" aria-label="Lihat <?= htmlspecialchars($product['product_name'], ENT_QUOTES) ?>">
              <span><?= htmlspecialchars(mb_strtoupper($product['category_name'])) ?></span>
              <img src="<?= htmlspecialchars($imagePath, ENT_QUOTES) ?>" alt="<?= htmlspecialchars($product['product_name'], ENT_QUOTES) ?>" onerror="this.src='images/product-placeholder.svg'" style="width:100%;height:100%;object-fit:cover">
            </a>
            <div class="product-info">
              <p class="product-category"><?= htmlspecialchars($product['category_name']) ?></p>
              <h3><?= htmlspecialchars($product['product_name']) ?></h3>
              <p class="product-condition"><?= htmlspecialchars($condition) ?> · <?= htmlspecialchars($product['location']) ?></p>
              <div class="product-bottom">
                <strong>Rp<?= number_format((float)$product['price'], 0, ',', '.') ?></strong>
                <a href="product-detail.php?id=<?= (int)$product['product_id'] ?>">Lihat</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <p id="emptyMessage" class="empty-message" <?= count($products) > 0 ? 'hidden' : '' ?>>
        <?= count($products) > 0 ? 'Barang tidak ditemukan. Coba kata kunci atau kategori lain.' : 'Belum ada barang yang tersedia. Produk akan muncul setelah disetujui admin.' ?>
      </p>
    </section>

    <section id="tentang" class="info-strip">
      <div><h2>Transaksi tetap<br>di tangan pengguna.</h2></div>
      <p>Second.id mempertemukan penjual dan calon pembeli. Negosiasi, pembayaran, dan serah terima barang dilakukan langsung antara pengguna di luar platform.</p>
    </section>
  </main>
  <footer class="site-footer"><a class="brand" href="index.php">Second<span>.id</span></a><p>Student-to-Student Secondhand Marketplace</p><small>© 2026 Second.id · Project prototype</small></footer>
  <script src="main.js"></script>
<?php include __DIR__ . '/includes/mobile-nav.php'; ?>
</body>
</html>
