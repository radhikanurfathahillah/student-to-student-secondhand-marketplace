<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/config/database.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $mode = $_POST['account_mode'] ?? 'user';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Email atau kata sandi belum diisi dengan benar.';
    } else {
        $stmt = $conn->prepare('SELECT user_id, full_name, email, password_hash, account_type, verification_status FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Email atau kata sandi salah.';
        } elseif (($mode === 'admin' && $user['account_type'] !== 'admin') || ($mode === 'user' && $user['account_type'] === 'admin')) {
            $error = 'Jenis akun tidak sesuai dengan tab yang dipilih.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['account_type'] = $user['account_type'];
            $_SESSION['verification_status'] = $user['verification_status'];
            if ($user['account_type'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: index.php');
            }
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk | Second.id</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
  <header class="site-header auth-header">
    <a class="brand" href="index.php">Second<span>.id</span></a>
    <a class="text-link" href="index.php">← Kembali ke beranda</a>
  </header>
  <main class="auth-main">
    <section class="auth-intro">
      <p class="eyebrow">SELAMAT DATANG KEMBALI</p>
      <h1>Satu komunitas.<br><span>Banyak kemungkinan.</span></h1>
      <p>Masuk untuk mengelola barang atau menemukan kebutuhan kuliah dengan lebih hemat.</p>
    </section>
    <section class="auth-card">
      <h2>Masuk ke Second.id</h2>
      <p class="muted">Pilih jenis akun untuk melanjutkan.</p>
      <div class="auth-tabs" role="tablist" aria-label="Jenis akun">
        <button class="auth-tab active" type="button" data-mode="user" role="tab" aria-selected="true">Pengguna</button>
        <button class="auth-tab" type="button" data-mode="admin" role="tab" aria-selected="false">Admin</button>
      </div>
      <?php if ($error !== ''): ?><p class="form-message" role="alert" style="color:#b42318"><?= htmlspecialchars($error) ?></p><?php endif; ?>
      <?php if (isset($_GET['admin_created'])): ?><p class="form-message" role="status">Akun admin berhasil dibuat. Silakan masuk melalui tab Admin.</p><?php endif; ?>
      <?php if (isset($_GET['registered'])): ?><p class="form-message" role="status">Pendaftaran berhasil. Silakan masuk; akun menunggu verifikasi admin.</p><?php endif; ?>
      <form id="loginForm" method="POST" action="login.php">
        <input type="hidden" name="account_mode" id="accountMode" value="user">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" placeholder="nama@email.com" autocomplete="username" required>
        <label for="password">Kata sandi</label>
        <input id="password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
        <div class="form-meta"><label class="remember"><input type="checkbox"> Ingat saya</label><a href="#" id="forgotLink">Lupa kata sandi?</a></div>
        <button class="button button-dark button-full" type="submit">Masuk</button>
        <p id="loginMessage" class="form-message" role="status"></p>
      </form>
      <div class="auth-divider"><span>Belum memiliki akun?</span></div>
      <a class="button button-outline button-full" href="register.php" id="registerLink">Daftar akun baru</a>
      <p class="auth-footnote">Akun pengguna memerlukan verifikasi status mahasiswa/alumni sebelum fitur tertentu dapat digunakan.</p>
    </section>
  </main>
  <footer class="site-footer auth-footer"><p>Student-to-Student Secondhand Marketplace</p><small>© 2026 Second.id · Project prototype</small></footer>
  <script src="login.js"></script>
</body>
</html>
