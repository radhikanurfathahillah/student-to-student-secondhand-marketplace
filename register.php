<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['csrf_register'])) {
    $_SESSION['csrf_register'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_register'], $_POST['csrf_token'] ?? '')) {
        $_SESSION['register_error'] = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
        header('Location: register.php?error=1');
        exit;
    }
    $status = $_POST['status'] ?? 'mahasiswa';
    $accountType = $status === 'alumni' ? 'alumni' : 'student';
    $fullName = trim($_POST['nama'] ?? '');
    $nim = trim($_POST['nim'] ?? '');
    $year = (int)($_POST['tahun'] ?? 0);
    $university = trim($_POST['univ'] ?? '');
    $studyProgram = trim($_POST['prodi'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $file = $_FILES['doc'] ?? null;
    $error = '';

    if ($fullName === '' || strlen($fullName) < 3 || $nim === '' || $university === '' || $studyProgram === '') {
        $error = 'Mohon lengkapi seluruh data diri.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = 'Password minimal 8 karakter dan harus mengandung huruf serta angka.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak sama.';
    } elseif ($year < 1990 || $year > (int)date('Y')) {
        $error = 'Tahun masuk/lulus tidak valid.';
    } elseif (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Dokumen bukti wajib diunggah.';
    } elseif ($file['size'] > 5 * 1024 * 1024) {
        $error = 'Ukuran dokumen maksimal 5 MB.';
    }

    $allowedMime = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
    ];
    $mime = '';
    if ($error === '' && $file) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset($allowedMime[$mime])) {
            $error = 'Format dokumen harus PDF, JPG, atau PNG.';
        }
    }

    if ($error === '') {
        $check = $conn->prepare('SELECT user_id FROM users WHERE email = ? OR nim = ? LIMIT 1');
        $check->bind_param('ss', $email, $nim);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();
        if ($exists) $error = 'Email atau NIM sudah terdaftar.';
    }

    if ($error === '') {
        $uploadDir = __DIR__ . '/uploads/verifications/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedMime[$mime];
        $absolutePath = $uploadDir . $fileName;
        $relativePath = 'uploads/verifications/' . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
            $error = 'Dokumen gagal disimpan. Periksa izin folder uploads.';
        } else {
            try {
                $conn->begin_transaction();
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $entryYear = $accountType === 'student' ? $year : null;
                $graduationYear = $accountType === 'alumni' ? $year : null;
                $stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash, account_type, nim, university, study_program, entry_year, graduation_year, verification_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->bind_param('sssssssii', $fullName, $email, $passwordHash, $accountType, $nim, $university, $studyProgram, $entryYear, $graduationYear);
                $stmt->execute();
                $userId = $conn->insert_id;
                $stmt->close();

                $documentType = 'student_card';
                if ($accountType === 'alumni') {
                    $requestedDocType = $_POST['doc_type'] ?? 'diploma';
                    $documentType = in_array($requestedDocType, ['diploma', 'alumni_letter'], true) ? $requestedDocType : 'diploma';
                }
                $stmt = $conn->prepare("INSERT INTO user_verifications (user_id, document_path, document_type, status) VALUES (?, ?, ?, 'pending')");
                $stmt->bind_param('iss', $userId, $relativePath, $documentType);
                $stmt->execute();
                $stmt->close();
                $conn->commit();
                $_SESSION['csrf_register'] = bin2hex(random_bytes(32));
                header('Location: login.php?registered=1');
                exit;
            } catch (Throwable $e) {
                $conn->rollback();
                if (is_file($absolutePath)) unlink($absolutePath);
                $error = 'Pendaftaran gagal disimpan. Pastikan struktur tabel database sesuai rancangan.';
            }
        }
    }
    $_SESSION['register_error'] = $error;
    header('Location: register.php?error=1');
    exit;
}
$registerError = $_SESSION['register_error'] ?? '';
unset($_SESSION['register_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar | Second.id</title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="account.css">
</head>
<body>
  <header class="site-header">
    <a class="brand" href="index.php">Second<span>.id</span></a>
    <nav class="main-nav">
      <a href="index.php">Beranda</a>
      <a href="index.php#kategori">Kategori</a>
      <a href="index.php#tentang">Tentang</a>
    </nav>
    <div class="header-actions">
      <a class="text-link" href="login.php">Masuk</a>
      <a class="button button-dark button-small" href="register.php">Daftar</a>
    </div>
  </header>

  <main class="acc-main">
    <aside class="acc-intro">
      <p class="eyebrow">BUAT AKUN</p>
      <h1>Bergabung dengan <span>komunitas kampus.</span></h1>
      <p>Second.id khusus untuk mahasiswa aktif dan alumni. Kami meminta bukti status agar jual-beli tetap aman dan terpercaya.</p>
      <ol class="acc-steps">
        <li><strong>Isi data diri</strong>Sesuai status kamu saat ini.</li>
        <li><strong>Unggah dokumen bukti</strong>KTM, ijazah, atau surat alumni.</li>
        <li><strong>Tunggu verifikasi admin</strong>Akun aktif penuh setelah disetujui.</li>
      </ol>
    </aside>

    <section class="acc-card">
      <?php if ($registerError !== ""): ?><p class="notice" role="alert" style="color:#b42318"><?= htmlspecialchars($registerError) ?></p><?php endif; ?>
      <div id="successBox" class="panel" hidden>
        <div class="notice notice-wait" role="status">
          <strong>Pendaftaran berhasil dikirim</strong>
          Akun kamu sedang menunggu verifikasi admin. Kami akan memeriksa dokumen buktimu. Selama menunggu, kamu bisa melihat profil dengan status <b>Menunggu verifikasi</b>.
        </div>
        <div class="card-actions">
          <a class="button button-dark" href="login.php">Masuk ke Akun</a>
          <a class="button button-outline" href="index.php">Ke Beranda</a>
        </div>
      </div>

      <form id="registerForm" method="POST" action="register.php" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_register'], ENT_QUOTES, 'UTF-8') ?>">
        <h2>Registrasi akun</h2>
        <p class="sub">Semua kolom wajib diisi.</p>

        <div class="field" id="f-status">
          <span class="label">Status pengguna</span>
          <div class="seg-group">
            <label class="seg"><input type="radio" name="status" value="mahasiswa" checked><span>Mahasiswa aktif<small>Sedang kuliah</small></span></label>
            <label class="seg"><input type="radio" name="status" value="alumni"><span>Alumni<small>Sudah lulus</small></span></label>
          </div>
        </div>

        <div class="field" id="f-nama">
          <label for="nama">Nama lengkap</label>
          <input type="text" id="nama" name="nama" autocomplete="name" placeholder="Nama sesuai identitas">
          <p class="error-text"></p>
        </div>

        <div class="field-row">
          <div class="field" id="f-nim">
            <label for="nim" id="nimLabel">NIM</label>
            <input type="text" id="nim" name="nim" inputmode="numeric" placeholder="Contoh: 2210511001">
            <p class="error-text"></p>
          </div>
          <div class="field" id="f-tahun">
            <label for="tahun" id="tahunLabel">Tahun masuk</label>
            <input type="number" id="tahun" name="tahun" placeholder="Contoh: 2022">
            <p class="error-text"></p>
          </div>
        </div>

        <div class="field" id="f-univ">
          <label for="univ">Universitas</label>
          <input type="text" id="univ" name="univ" placeholder="Nama perguruan tinggi">
          <p class="error-text"></p>
        </div>

        <div class="field" id="f-prodi">
          <label for="prodi">Program studi</label>
          <input type="text" id="prodi" name="prodi" placeholder="Contoh: Sistem Informasi">
          <p class="error-text"></p>
        </div>

        <div class="field" id="f-email">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" autocomplete="email" placeholder="nama@email.com">
          <p class="error-text"></p>
        </div>

        <div class="field-row">
          <div class="field" id="f-password">
            <label for="password">Password</label>
            <div class="pw-wrap">
              <input type="password" id="password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter">
              <button type="button" class="pw-toggle" data-target="password" aria-label="Tampilkan password">Tampil</button>
            </div>
            <p class="error-text"></p>
          </div>
          <div class="field" id="f-confirm">
            <label for="confirm">Konfirmasi password</label>
            <div class="pw-wrap">
              <input type="password" id="confirm" name="confirm" autocomplete="new-password" placeholder="Ulangi password">
              <button type="button" class="pw-toggle" data-target="confirm" aria-label="Tampilkan konfirmasi password">Tampil</button>
            </div>
            <p class="error-text"></p>
          </div>
        </div>

        <div class="field" id="alumniDocType" hidden>
          <label for="doc_type">Jenis dokumen alumni</label>
          <select id="doc_type" name="doc_type">
            <option value="diploma">Ijazah</option>
            <option value="alumni_letter">Surat keterangan alumni</option>
          </select>
        </div>

        <div class="field" id="f-doc">
          <span class="label" id="docLabel">Dokumen bukti (KTM) <span class="hint">· PDF, JPG, atau PNG, maks. 5 MB</span></span>
          <label class="file-drop">
            <input type="file" id="doc" name="doc" accept=".pdf,.jpg,.jpeg,.png">
            <span class="btn-look">Pilih file</span>
            <span class="file-name" id="fileName">Belum ada file dipilih</span>
          </label>
          <p class="error-text"></p>
        </div>

        <div class="field" id="f-agree">
          <label class="check">
            <input type="checkbox" id="agree" name="agree">
            <span>Saya menyetujui <a href="#" onclick="return false">Syarat &amp; Ketentuan</a> dan <a href="#" onclick="return false">Kebijakan Privasi</a> Second.id.</span>
          </label>
          <p class="error-text"></p>
        </div>

        <button type="submit" class="button button-dark button-full">Daftar Sekarang</button>
        <p class="form-foot">Sudah punya akun? <a href="login.php">Masuk</a></p>
      </form>
    </section>
  </main>

  <footer class="site-footer"><a class="brand" href="index.php">Second<span>.id</span></a><p>Student-to-Student Secondhand Marketplace</p><small>© 2026 Second.id · Project prototype</small></footer>
  <script src="register.js"></script>
</body>
</html>
