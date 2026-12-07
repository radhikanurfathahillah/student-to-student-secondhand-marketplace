<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/database.php';

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$productId) { http_response_code(404); exit('Produk tidak ditemukan.'); }

$stmt = $conn->prepare("SELECT p.*, c.category_name, u.full_name, u.account_type, u.whatsapp
    FROM products p
    INNER JOIN categories c ON c.category_id = p.category_id
    INNER JOIN users u ON u.user_id = p.seller_id
    WHERE p.product_id = ? AND p.status = 'approved' AND p.deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $productId);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$product) { http_response_code(404); exit('Produk tidak ditemukan atau belum disetujui admin.'); }

$imageStmt = $conn->prepare('SELECT image_path FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, image_id ASC');
$imageStmt->bind_param('i', $productId);
$imageStmt->execute();
$imageResult = $imageStmt->get_result();
$images = [];
while ($image = $imageResult->fetch_assoc()) $images[] = $image['image_path'];
$imageStmt->close();
if (!$images) $images[] = 'images/product-placeholder.svg';

$error = '';
$success = '';
if (empty($_SESSION['csrf_report'])) $_SESSION['csrf_report'] = bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_report'])) {
    if (empty($_SESSION['user_id'])) {
        $error = 'Silakan masuk terlebih dahulu untuk melaporkan produk.';
    } elseif (!hash_equals($_SESSION['csrf_report'], $_POST['csrf_token'] ?? '')) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif ((int)$product['seller_id'] === (int)$_SESSION['user_id']) {
        $error = 'Kamu tidak dapat melaporkan produk milik sendiri.';
    } else {
        $reason = trim($_POST['reason'] ?? '');
        if ($reason === '' || mb_strlen($reason) > 1000) {
            $error = 'Alasan laporan wajib diisi dan maksimal 1.000 karakter.';
        } else {
            $reporterId = (int)$_SESSION['user_id'];
            $duplicateStmt = $conn->prepare("SELECT report_id FROM reports WHERE product_id=? AND reporter_id=? AND status IN ('pending','reviewed') LIMIT 1");
            $duplicateStmt->bind_param('ii', $productId, $reporterId);
            $duplicateStmt->execute();
            $hasOpenReport = $duplicateStmt->get_result()->num_rows > 0;
            $duplicateStmt->close();
            if ($hasOpenReport) {
                $error = 'Kamu sudah memiliki laporan aktif untuk produk ini.';
            } else {
                $reportStmt = $conn->prepare("INSERT INTO reports (product_id, reporter_id, reason, status) VALUES (?, ?, ?, 'pending')");
                $reportStmt->bind_param('iis', $productId, $reporterId, $reason);
                if ($reportStmt->execute()) {
                    $success = 'Laporan berhasil dikirim. Terima kasih.';
                    $_SESSION['csrf_report'] = bin2hex(random_bytes(32));
                } else $error = 'Laporan belum dapat dikirim. Silakan coba lagi.';
                $reportStmt->close();
            }
        }
    }
}

$conditionLabels = ['new' => 'Baru', 'like_new' => 'Seperti baru', 'good' => 'Baik', 'fair' => 'Cukup baik'];
$accountLabels = ['student' => 'Mahasiswa', 'alumni' => 'Alumni'];
$isVerifiedStudent = !empty($_SESSION['user_id'])
    && ($_SESSION['account_type'] ?? '') === 'student'
    && ($_SESSION['verification_status'] ?? '') === 'verified';
$isAlumni = !empty($_SESSION['user_id']) && ($_SESSION['account_type'] ?? '') === 'alumni';
$whatsapp = preg_replace('/\D+/', '', $product['whatsapp'] ?? '');
$canContact = $isVerifiedStudent && $whatsapp !== '' && (int)$product['seller_id'] !== (int)($_SESSION['user_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($product['product_name']) ?> | Second.id</title>
  <link rel="stylesheet" href="style.css"><link rel="stylesheet" href="product-detail.css">
</head>
<body>
<header class="site-header">
  <a class="brand" href="index.php">Second<span>.id</span></a>
  <nav class="main-nav"><a href="index.php">Beranda</a><?php if (!empty($_SESSION['user_id']) && ($_SESSION['account_type'] ?? '') !== 'admin'): ?><a href="my-items.php">Barang Saya</a><a href="profile.php">Profil</a><?php endif; ?><a href="index.php#kategori">Kategori</a><a href="index.php#tentang">Tentang</a></nav>
  <div class="header-actions">
    <?php if (!empty($_SESSION['user_id'])): ?>
      <span class="text-link">Halo, <?= htmlspecialchars($_SESSION['full_name'] ?? 'Pengguna') ?></span>
      <a class="text-link" href="logout.php">Keluar</a>
    <?php else: ?><a class="text-link" href="login.php">Masuk</a><?php endif; ?>
  </div>
</header>
<main class="detail-container">
  <a href="index.php#katalog" class="back-link">← Kembali ke katalog</a>
  <div class="detail-layout">
    <section class="detail-gallery">
      <div class="main-photo"><img id="mainPhoto" src="<?= htmlspecialchars($images[0], ENT_QUOTES) ?>" alt="<?= htmlspecialchars($product['product_name'], ENT_QUOTES) ?>" onerror="this.src='images/product-placeholder.svg'"></div>
      <?php if (count($images) > 1): ?><div class="thumbnail-list">
        <?php foreach ($images as $index => $image): ?><button class="thumbnail <?= $index === 0 ? 'active' : '' ?>" type="button" data-image="<?= htmlspecialchars($image, ENT_QUOTES) ?>"><img src="<?= htmlspecialchars($image, ENT_QUOTES) ?>" alt="Foto <?= $index + 1 ?>" onerror="this.src='images/product-placeholder.svg'"></button><?php endforeach; ?>
      </div><?php endif; ?>
    </section>
    <section class="detail-info">
      <p class="detail-category"><?= htmlspecialchars(mb_strtoupper($product['category_name'])) ?></p>
      <h1><?= htmlspecialchars($product['product_name']) ?></h1>
      <p class="detail-price">Rp<?= number_format((float)$product['price'], 0, ',', '.') ?></p>
      <div class="detail-status"><span>Kondisi: <strong><?= htmlspecialchars($conditionLabels[$product['item_condition']] ?? $product['item_condition']) ?></strong></span><span>Lokasi: <strong><?= htmlspecialchars($product['location']) ?></strong></span></div>
      <hr>
      <div class="detail-description"><h3>Deskripsi Produk</h3><p><?= nl2br(htmlspecialchars($product['description'] ?? 'Tidak ada deskripsi.')) ?></p></div>
      <hr>
      <div class="detail-extra"><div><span>ID Produk</span><strong>PRD-<?= str_pad((string)$product['product_id'], 4, '0', STR_PAD_LEFT) ?></strong></div><div><span>Tanggal Upload</span><strong><?= date('d F Y', strtotime($product['created_at'])) ?></strong></div><div><span>Lokasi Pengambilan</span><strong><?= htmlspecialchars($product['location']) ?></strong></div></div>
      <hr>
      <div class="seller-information"><h3>Informasi Penjual</h3><div class="seller-profile"><div class="seller-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($product['full_name'], 0, 1))) ?></div><div><strong><?= htmlspecialchars($product['full_name']) ?></strong><span><?= htmlspecialchars($accountLabels[$product['account_type']] ?? 'Pengguna') ?></span></div></div></div>
      <?php if ($canContact): ?>
        <a class="button button-dark button-full" href="https://wa.me/<?= htmlspecialchars($whatsapp) ?>" target="_blank" rel="noopener">Hubungi Penjual →</a>
      <?php elseif ($isAlumni): ?>
        <p class="contact-note">Akun alumni dapat menjual barang, tetapi tidak dapat menghubungi penjual untuk membeli.</p>
      <?php elseif (empty($_SESSION['user_id'])): ?>
        <a class="button button-dark button-full" href="login.php">Masuk untuk menghubungi penjual</a>
      <?php elseif (($_SESSION['verification_status'] ?? '') !== 'verified'): ?>
        <p class="contact-note">Akun kamu belum terverifikasi sebagai mahasiswa aktif, sehingga belum dapat menghubungi penjual.</p>
      <?php elseif ((int)$product['seller_id'] === (int)$_SESSION['user_id']): ?>
        <p class="contact-note">Ini adalah produk yang kamu jual.</p>
      <?php else: ?>
        <p class="contact-note">Penjual belum mencantumkan nomor WhatsApp.</p>
      <?php endif; ?>
      <p class="contact-note">Negosiasi, pembayaran, dan serah terima dilakukan langsung di luar platform.</p>
      <hr>
      <h3>Laporkan Produk</h3>
      <?php if ($error): ?><p class="form-message" style="color:#b42318"><?= htmlspecialchars($error) ?></p><?php endif; ?>
      <?php if ($success): ?><p class="form-message" style="color:#167a43"><?= htmlspecialchars($success) ?></p><?php endif; ?>
      <?php if (empty($_SESSION['user_id'])): ?>
        <p class="contact-note"><a href="login.php">Masuk</a> untuk mengirim laporan produk.</p>
      <?php elseif ((int)$product['seller_id'] === (int)$_SESSION['user_id']): ?>
        <p class="contact-note">Kamu tidak dapat melaporkan produk milik sendiri.</p>
      <?php else: ?>
        <form method="post" class="report-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_report'], ENT_QUOTES) ?>">
          <label for="reason">Alasan laporan</label>
          <textarea id="reason" name="reason" rows="3" maxlength="1000" required placeholder="Jelaskan alasan kamu melaporkan produk ini"></textarea>
          <button class="report-button" type="submit" name="submit_report">Kirim Laporan</button>
        </form>
      <?php endif; ?>
    </section>
  </div>
</main>
<footer class="site-footer"><a class="brand" href="index.php">Second<span>.id</span></a><p>Student-to-Student Secondhand Marketplace</p><small>© 2026 Second.id · Project prototype</small></footer>
<script>
document.querySelectorAll('.thumbnail').forEach(button => button.addEventListener('click', () => {
  document.getElementById('mainPhoto').src = button.dataset.image;
  document.querySelectorAll('.thumbnail').forEach(item => item.classList.remove('active'));
  button.classList.add('active');
}));
</script>
<?php include __DIR__ . '/includes/mobile-nav.php'; ?>
</body></html>
