<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$userId = (int)$_SESSION['user_id'];
$accountType = $_SESSION['account_type'] ?? '';
if (!in_array($accountType, ['student', 'alumni'], true)) { header('Location: index.php'); exit; }
if (empty($_SESSION['csrf_my_items'])) $_SESSION['csrf_my_items'] = bin2hex(random_bytes(32));

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rupiah($v): string { return 'Rp' . number_format((float)$v, 0, ',', '.'); }
function go_items(string $message): void { header('Location: my-items.php?message=' . urlencode($message)); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_my_items'], $_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Permintaan tidak valid. Muat ulang halaman.'); }
    $action = $_POST['action'] ?? '';
    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    if (!$productId) go_items('Produk tidak valid.');

    $owner = $conn->prepare('SELECT product_id, status FROM products WHERE product_id=? AND seller_id=? LIMIT 1');
    $owner->bind_param('ii', $productId, $userId); $owner->execute();
    $owned = $owner->get_result()->fetch_assoc(); $owner->close();
    if (!$owned) go_items('Produk tidak ditemukan atau bukan milikmu.');

    if ($action === 'delete') {
        if (!in_array($owned['status'], ['pending','approved','rejected'], true)) go_items('Produk dengan status ini tidak dapat dihapus.');
        $stmt = $conn->prepare("UPDATE products SET status='deleted', deleted_at=NOW(), deleted_by=NULL, updated_at=NOW() WHERE product_id=? AND seller_id=?");
        $stmt->bind_param('ii', $productId, $userId); $stmt->execute(); $stmt->close();
        go_items('Produk berhasil dihapus.');
    }
    if ($action === 'sold') {
        if ($owned['status'] !== 'approved') go_items('Hanya produk yang sudah tayang yang dapat ditandai terjual.');
        $stmt = $conn->prepare("UPDATE products SET status='sold', updated_at=NOW() WHERE product_id=? AND seller_id=?");
        $stmt->bind_param('ii', $productId, $userId); $stmt->execute(); $stmt->close();
        go_items('Produk ditandai sebagai terjual.');
    }
    if ($action === 'update') {
        if (!in_array($owned['status'], ['pending','approved','rejected'], true)) go_items('Produk ini tidak dapat diedit.');
        $name = trim($_POST['product_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_INT);
        $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
        $conditionMap = ['new'=>'new','like_new'=>'like_new','good'=>'good','fair'=>'fair'];
        $condition = $conditionMap[$_POST['item_condition'] ?? ''] ?? null;
        $location = trim($_POST['location'] ?? '');
        if ($name === '' || mb_strlen($name) > 150 || $description === '' || !$price || $price < 1 || !$categoryId || !$condition || $location === '') go_items('Data produk belum lengkap atau tidak valid.');
        $cat = $conn->prepare('SELECT category_id FROM categories WHERE category_id=? AND is_active=1');
        $cat->bind_param('i', $categoryId); $cat->execute(); $validCategory = $cat->get_result()->num_rows > 0; $cat->close();
        if (!$validCategory) go_items('Kategori tidak valid.');
        // Set pending lagi agar perubahan diperiksa admin sebelum ditayangkan.
        $stmt = $conn->prepare("UPDATE products SET category_id=?, product_name=?, description=?, price=?, item_condition=?, location=?, status='pending', admin_note=NULL, updated_at=NOW() WHERE product_id=? AND seller_id=?");
        $stmt->bind_param('ississii', $categoryId, $name, $description, $price, $condition, $location, $productId, $userId);
        $stmt->execute(); $stmt->close();
        go_items('Perubahan berhasil disimpan dan dikirim ulang untuk moderasi admin.');
    }
    go_items('Aksi tidak dikenali.');
}

$categories = $conn->query('SELECT category_id, category_name FROM categories WHERE is_active=1 ORDER BY category_name')->fetch_all(MYSQLI_ASSOC);
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editProduct = null;
if ($editId) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE product_id=? AND seller_id=? AND status IN ('pending','approved','rejected') LIMIT 1");
    $stmt->bind_param('ii', $editId, $userId); $stmt->execute(); $editProduct = $stmt->get_result()->fetch_assoc(); $stmt->close();
}

$sql = "SELECT p.product_id,p.product_name,p.price,p.item_condition,p.location,p.status,p.admin_note,p.created_at,c.category_name,
        (SELECT pi.image_path FROM product_images pi WHERE pi.product_id=p.product_id ORDER BY pi.is_primary DESC,pi.image_id ASC LIMIT 1) AS image_path
        FROM products p LEFT JOIN categories c ON c.category_id=p.category_id WHERE p.seller_id=? ORDER BY p.created_at DESC";
$stmt = $conn->prepare($sql); $stmt->bind_param('i', $userId); $stmt->execute(); $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
$counts = ['all'=>count($items),'pending'=>0,'approved'=>0,'rejected'=>0,'sold'=>0,'deleted'=>0];
foreach ($items as $it) if (isset($counts[$it['status']])) $counts[$it['status']]++;
$filter = $_GET['status'] ?? 'all'; if (!array_key_exists($filter, $counts)) $filter='all';
$shown = array_values(array_filter($items, fn($it) => $filter==='all' || $it['status']===$filter));
$statusLabels = ['pending'=>'Menunggu moderasi','approved'=>'Tayang','rejected'=>'Ditolak','sold'=>'Terjual','deleted'=>'Dihapus'];
$conditionLabels = ['new'=>'Baru','like_new'=>'Seperti baru','good'=>'Baik','fair'=>'Cukup'];
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Barang Saya | Second.id</title><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="my-items.css"><style>
.mi-alert{padding:13px 16px;background:#f3f3f3;border-left:3px solid #111;margin:0 0 18px;font-size:13px}.mi-filter a{color:#555;text-decoration:none}.mi-filter a.selected{background:#111;color:#fff}.mi-photo img{width:100%;height:100%;object-fit:cover;border-radius:6px}.mi-status{font-size:11px}.mi-edit{background:#fff;border:1px solid #e5e5e5;border-radius:8px;padding:22px;margin-bottom:22px}.mi-edit h2{margin:0 0 14px;font-size:19px}.mi-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.mi-field{display:block;font-size:12px;font-weight:600;color:#555;margin-bottom:12px}.mi-field input,.mi-field select,.mi-field textarea{display:block;width:100%;margin-top:6px;padding:11px;border:1px solid #ddd;border-radius:6px;font:inherit;font-weight:400}.mi-field textarea{min-height:90px}.mi-edit-actions{display:flex;justify-content:flex-end;gap:8px}.mi-actions form{margin:0}.mi-actions .button{white-space:nowrap}.mi-reason{grid-column:1/-1;background:#fff0ef;color:#9b211b;padding:10px 12px;border-radius:6px;font-size:12px}.mi-empty{padding:40px;text-align:center;color:#777;border:1px dashed #ddd;border-radius:8px}@media(max-width:560px){.mi-grid{grid-template-columns:1fr}}
</style></head><body>
<header class="site-header"><a class="brand" href="index.php">Second<span>.id</span></a><nav class="main-nav"><a href="index.php">Beranda</a><a class="active" href="my-items.php">Barang Saya</a><a href="upload.php">Jual Barang</a><a href="profile.php">Profil</a></nav><div class="header-actions"><span class="text-link">Halo, <?= e($_SESSION['full_name'] ?? 'Pengguna') ?></span><a class="button button-dark button-small" href="logout.php">Keluar</a></div></header>
<main class="page"><div class="page-head"><div><p class="eyebrow">DASHBOARD PENJUAL</p><h1>Barang saya</h1><p>Kelola dan pantau status barang yang sudah kamu unggah.</p></div><a class="button button-dark" href="upload.php">+ Unggah barang</a></div>
<?php if(isset($_GET['message'])): ?><div class="mi-alert" role="status"><?= e($_GET['message']) ?></div><?php endif; ?>
<?php if($editProduct): ?><section class="mi-edit" id="edit"><h2>Edit barang</h2><p class="muted">Setelah diedit, produk akan kembali berstatus pending untuk diperiksa admin.</p><form method="post" action="my-items.php"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_my_items']) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="product_id" value="<?= (int)$editProduct['product_id'] ?>"><label class="mi-field">Nama barang<input name="product_name" maxlength="150" required value="<?= e($editProduct['product_name']) ?>"></label><div class="mi-grid"><label class="mi-field">Harga (Rp)<input type="number" name="price" min="1" required value="<?= (int)$editProduct['price'] ?>"></label><label class="mi-field">Kategori<select name="category_id" required><?php foreach($categories as $c): ?><option value="<?= (int)$c['category_id'] ?>" <?= (int)$editProduct['category_id']===(int)$c['category_id']?'selected':'' ?>><?= e($c['category_name']) ?></option><?php endforeach; ?></select></label><label class="mi-field">Kondisi<select name="item_condition" required><?php foreach($conditionLabels as $key=>$label): ?><option value="<?= e($key) ?>" <?= $editProduct['item_condition']===$key?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label><label class="mi-field">Lokasi<input name="location" required value="<?= e($editProduct['location']) ?>"></label></div><label class="mi-field">Deskripsi<textarea name="description" required><?= e($editProduct['description']) ?></textarea></label><div class="mi-edit-actions"><a class="button button-outline button-small" href="my-items.php">Batal</a><button class="button button-dark button-small" type="submit">Simpan & Ajukan Ulang</button></div></form></section><?php elseif($editId): ?><div class="mi-alert">Produk tidak ditemukan atau tidak dapat diedit.</div><?php endif; ?>
<section class="summary" aria-label="Ringkasan barang"><?php $summary=[['all','Semua'],['pending','Pending'],['approved','Tayang'],['rejected','Ditolak'],['sold','Terjual']]; foreach($summary as [$key,$label]): ?><a class="sum-card <?= $filter===$key?'selected':'' ?>" href="my-items.php?status=<?= e($key) ?>"><strong><?= (int)$counts[$key] ?></strong><span><?= e($label) ?></span></a><?php endforeach; ?></section>
<div class="filters mi-filter"><a class="category-chip <?= $filter==='all'?'selected':'' ?>" href="my-items.php?status=all">Semua</a><a class="category-chip <?= $filter==='pending'?'selected':'' ?>" href="my-items.php?status=pending">Pending</a><a class="category-chip <?= $filter==='approved'?'selected':'' ?>" href="my-items.php?status=approved">Tayang</a><a class="category-chip <?= $filter==='rejected'?'selected':'' ?>" href="my-items.php?status=rejected">Ditolak</a><a class="category-chip <?= $filter==='sold'?'selected':'' ?>" href="my-items.php?status=sold">Terjual</a><a class="category-chip <?= $filter==='deleted'?'selected':'' ?>" href="my-items.php?status=deleted">Dihapus</a><span class="muted"><?= count($shown) ?> barang</span></div>
<section class="item-list"><?php if(!$shown): ?><div class="mi-empty">Belum ada barang pada kategori ini.</div><?php else: foreach($shown as $it): $status=$it['status']; ?><article class="item-row <?= $status==='deleted'?'is-deleted':'' ?>"><div class="item-photo mi-photo"><?php if($it['image_path']): ?><img src="<?= e($it['image_path']) ?>" alt="<?= e($it['product_name']) ?>"><?php else: ?>SECOND.ID<?php endif; ?></div><div class="item-main"><span class="badge mi-status badge-<?= $status==='approved'?'listed':e($status) ?>"><?= e($statusLabels[$status] ?? $status) ?></span><h3><?= e($it['product_name']) ?></h3><p class="item-meta"><?= e($it['category_name'] ?? '-') ?> · <?= e($conditionLabels[$it['item_condition']] ?? '-') ?> · <?= e($it['location']) ?></p><p class="item-price"><?= rupiah($it['price']) ?></p></div><div class="item-actions mi-actions"><?php if(in_array($status,['pending','approved','rejected'],true)): ?><a class="button button-outline button-small" href="my-items.php?edit=<?= (int)$it['product_id'] ?>#edit">Edit</a><?php endif; ?><?php if($status==='approved'): ?><form method="post" onsubmit="return confirm('Tandai produk ini sebagai terjual?')"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_my_items']) ?>"><input type="hidden" name="action" value="sold"><input type="hidden" name="product_id" value="<?= (int)$it['product_id'] ?>"><button class="button button-dark button-small">Tandai terjual</button></form><?php endif; ?><?php if(in_array($status,['pending','approved','rejected'],true)): ?><form method="post" onsubmit="return confirm('Hapus produk ini? Produk akan disembunyikan dari katalog.')"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_my_items']) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="product_id" value="<?= (int)$it['product_id'] ?>"><button class="button button-outline button-small button-danger">Hapus</button></form><?php endif; ?></div><?php if($status==='rejected' && $it['admin_note']): ?><div class="mi-reason"><strong>Alasan penolakan admin:</strong> <?= e($it['admin_note']) ?></div><?php elseif($status==='pending'): ?><div class="admin-note">Produk sedang menunggu pemeriksaan admin.</div><?php elseif($status==='approved'): ?><div class="admin-note">Produk sudah tampil di katalog Second.id.</div><?php elseif($status==='sold'): ?><div class="admin-note">Produk sudah ditandai terjual.</div><?php elseif($status==='deleted'): ?><div class="admin-note">Produk telah dihapus (soft delete).</div><?php endif; ?></article><?php endforeach; endif; ?></section></main>
<footer class="site-footer"><a class="brand" href="index.php">Second<span>.id</span></a><p>Student-to-Student Secondhand Marketplace</p><small>© 2026 Second.id · Project prototype</small></footer><?php include __DIR__ . '/includes/mobile-nav.php'; ?>
</body></html>
