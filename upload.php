<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$accountType = $_SESSION['account_type'] ?? '';
$verificationStatus = $_SESSION['verification_status'] ?? '';

if (!in_array($accountType, ['student', 'alumni'], true)) {
    http_response_code(403);
    exit('Akun admin tidak dapat mengunggah produk.');
}
if ($verificationStatus !== 'verified') {
    http_response_code(403);
    $message = 'Akun kamu belum terverifikasi. Kamu dapat mengunggah produk setelah verifikasi akun disetujui admin.';
}

$categories = [];
$result = $conn->query("SELECT category_id, category_name FROM categories WHERE is_active = 1 ORDER BY category_name");
if ($result) {
    while ($row = $result->fetch_assoc()) $categories[] = $row;
}

if (empty($_SESSION['csrf_upload'])) {
    $_SESSION['csrf_upload'] = bin2hex(random_bytes(32));
}
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $verificationStatus === 'verified') {
    if (!hash_equals($_SESSION['csrf_upload'], $_POST['csrf_token'] ?? '')) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    }

    $name = trim($_POST['namaBarang'] ?? '');
    $categoryId = filter_input(INPUT_POST, 'kategori', FILTER_VALIDATE_INT);
    $price = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_INT);
    $conditionMap = [
        'Baru' => 'new',
        'Sangat Baik' => 'like_new',
        'Baik' => 'good',
        'Cukup' => 'fair'
    ];
    $conditionInput = $_POST['kondisi'] ?? '';
    $condition = $conditionMap[$conditionInput] ?? null;
    $location = trim($_POST['lokasi'] ?? '');
    $description = trim($_POST['deskripsi'] ?? '');
    $whatsapp = preg_replace('/\D+/', '', $_POST['whatsapp'] ?? '');

    if ($name === '' || mb_strlen($name) > 150) $errors[] = 'Nama produk wajib diisi (maksimal 150 karakter).';
    if (!$categoryId) $errors[] = 'Pilih kategori produk.';
    if (!$price || $price < 1) $errors[] = 'Harga harus berupa angka lebih dari 0.';
    if (!$condition) $errors[] = 'Pilih kondisi produk yang valid.';
    if ($location === '') $errors[] = 'Lokasi pengambilan wajib diisi.';
    if ($description === '') $errors[] = 'Deskripsi produk wajib diisi.';
    if (strlen($whatsapp) < 10 || strlen($whatsapp) > 15) $errors[] = 'Nomor WhatsApp harus terdiri dari 10–15 angka.';

    $categoryCheck = false;
    if ($categoryId) {
        $check = $conn->prepare('SELECT category_id FROM categories WHERE category_id = ? AND is_active = 1');
        $check->bind_param('i', $categoryId);
        $check->execute();
        $categoryCheck = $check->get_result()->num_rows > 0;
        $check->close();
    }
    if (!$categoryCheck) $errors[] = 'Kategori tidak ditemukan atau sedang tidak aktif.';

    $files = $_FILES['foto'] ?? null;
    if (!$files || !isset($files['name']) || !is_array($files['name'])) {
        $errors[] = 'Unggah minimal satu foto produk.';
        $fileCount = 0;
    } else {
        $fileCount = count(array_filter($files['name'], fn($v) => $v !== ''));
        if ($fileCount < 1 || $fileCount > 5) $errors[] = 'Pilih minimal 1 dan maksimal 5 foto.';
    }

    $validUploads = [];
    if ($files && is_array($files['name'])) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        foreach ($files['name'] as $i => $originalName) {
            if ($originalName === '') continue;
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $errors[] = 'Salah satu foto gagal diunggah. Coba pilih ulang.';
                continue;
            }
            if (($files['size'][$i] ?? 0) > 5 * 1024 * 1024) {
                $errors[] = 'Ukuran setiap foto maksimal 5 MB.';
                continue;
            }
            $tmp = $files['tmp_name'][$i];
            $mime = $finfo->file($tmp);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
            if (!isset($extensions[$mime]) || getimagesize($tmp) === false) {
                $errors[] = 'Format foto harus JPG atau PNG yang valid.';
                continue;
            }
            $validUploads[] = ['tmp' => $tmp, 'extension' => $extensions[$mime]];
        }
    }

    if (!$errors && count($validUploads) === $fileCount) {
        $uploadDir = __DIR__ . '/uploads/products';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
            $errors[] = 'Folder penyimpanan foto tidak dapat dibuat.';
        } else {
            $savedPaths = [];
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("INSERT INTO products (seller_id, category_id, product_name, description, price, item_condition, location, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->bind_param('iississ', $userId, $categoryId, $name, $description, $price, $condition, $location);
                $stmt->execute();
                $productId = $conn->insert_id;
                $stmt->close();

                $imageStmt = $conn->prepare('INSERT INTO product_images (product_id, image_path, is_primary) VALUES (?, ?, ?)');
                foreach ($validUploads as $index => $file) {
                    $filename = bin2hex(random_bytes(16)) . '.' . $file['extension'];
                    $destination = $uploadDir . '/' . $filename;
                    if (!move_uploaded_file($file['tmp'], $destination)) {
                        throw new RuntimeException('Gagal menyimpan salah satu foto.');
                    }
                    $relativePath = 'uploads/products/' . $filename;
                    $savedPaths[] = $destination;
                    $isPrimary = $index === 0 ? 1 : 0;
                    $imageStmt->bind_param('isi', $productId, $relativePath, $isPrimary);
                    $imageStmt->execute();
                }
                $imageStmt->close();

                $update = $conn->prepare('UPDATE users SET whatsapp = ? WHERE user_id = ?');
                $update->bind_param('si', $whatsapp, $userId);
                $update->execute();
                $update->close();

                $conn->commit();
                $success = true;
                $_SESSION['csrf_upload'] = bin2hex(random_bytes(32));
            } catch (Throwable $e) {
                $conn->rollback();
                foreach ($savedPaths as $path) if (is_file($path)) unlink($path);
                $errors[] = 'Produk belum berhasil disimpan. Periksa koneksi database dan coba kembali.';
            }
        }
    }
}

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Produk | Second.id</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="upload.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php">Second<span>.id</span></a>
    <nav class="main-nav">
        <a href="index.php">Beranda</a>
        <a href="my-items.php">Barang Saya</a>
        <a class="active" href="upload.php">Jual Barang</a>
        <a href="profile.php">Profil</a>
    </nav>
    <div class="header-actions">
        <span class="text-link">Halo, <?= e($_SESSION['full_name'] ?? 'Pengguna') ?></span>
        <a class="button button-dark button-small" href="logout.php">Keluar</a>
    </div>
</header>
<main class="upload-container">
    <div class="upload-heading">
        <p class="eyebrow">JUAL BARANGMU</p>
        <h1>Pasang produk <span>di Second.id.</span></h1>
        <p>Berikan kesempatan baru bagi barang yang sudah tidak kamu gunakan untuk dimanfaatkan mahasiswa lain.</p>
    </div>

    <?php if ($success): ?>
        <div class="upload-notice" role="status">
            <strong>Produk berhasil dikirim!</strong>
            <p>Produk tersimpan dengan status menunggu moderasi admin. Produk akan muncul di katalog setelah disetujui.</p>
            <a class="button button-dark" href="index.php">Kembali ke Beranda</a>
        </div>
    <?php else: ?>
        <?php if (!empty($message)): ?><div class="upload-notice"><strong>Verifikasi diperlukan</strong><p><?= e($message) ?></p></div><?php endif; ?>
        <?php foreach ($errors as $error): ?><div class="upload-notice" role="alert"><p><?= e($error) ?></p></div><?php endforeach; ?>
        <?php if ($verificationStatus === 'verified'): ?>
        <form id="uploadForm" class="upload-form" action="upload.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_upload']) ?>">
            <h2>Informasi Produk</h2>
            <p class="form-description">Lengkapi informasi barang yang ingin kamu jual.</p>
            <div class="form-group"><label for="namaBarang">Nama Barang</label><input type="text" id="namaBarang" name="namaBarang" maxlength="150" placeholder="Contoh: Laptop Lenovo ThinkPad" required></div>
            <div class="form-row">
                <div class="form-group"><label for="kategori">Kategori</label><select id="kategori" name="kategori" required><option value="">Pilih kategori</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['category_id'] ?>"><?= e($category['category_name']) ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label for="harga">Harga (Rp)</label><input type="number" id="harga" name="harga" min="1" step="1" placeholder="Contoh: 3500000" required></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="kondisi">Kondisi Barang</label><select id="kondisi" name="kondisi" required><option value="">Pilih kondisi</option><option value="Baru">Baru</option><option value="Sangat Baik">Sangat Baik</option><option value="Baik">Baik</option><option value="Cukup">Cukup</option></select></div>
                <div class="form-group"><label for="lokasi">Lokasi Pengambilan</label><input type="text" id="lokasi" name="lokasi" placeholder="Contoh: Depok" required></div>
            </div>
            <div class="form-group"><label for="deskripsi">Deskripsi Barang</label><textarea id="deskripsi" name="deskripsi" rows="5" placeholder="Jelaskan kondisi dan kelengkapan barang..." required></textarea></div>
            <div class="form-group"><label for="foto">Foto Produk</label><p class="input-note">Maksimal 5 foto, format JPG/PNG, maksimal 5 MB per foto.</p><input type="file" id="foto" name="foto[]" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple required><div id="previewContainer" class="preview-container"></div></div>
            <div class="form-group"><label for="whatsapp">Nomor WhatsApp</label><input type="tel" id="whatsapp" name="whatsapp" pattern="[0-9]{10,15}" placeholder="Contoh: 6281234567890" required></div>
            <div class="upload-notice"><strong>Informasi Moderasi Admin</strong><p>Produk yang kamu unggah akan diperiksa admin sebelum ditampilkan pada katalog Second.id.</p></div>
            <button type="submit" class="button button-dark button-full">Unggah Produk →</button>
        </form>
        <?php endif; ?>
    <?php endif; ?>
</main>
<footer class="site-footer"><a class="brand" href="index.php">Second<span>.id</span></a><p>Student-to-Student Secondhand Marketplace</p><small>© 2026 Second.id · Project prototype</small></footer>
<script src="upload.js"></script>
<?php include __DIR__ . '/includes/mobile-nav.php'; ?>
</body>
</html>
