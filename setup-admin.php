<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/session.php';
$count = (int)$conn->query("SELECT COUNT(*) n FROM users WHERE account_type='admin'")->fetch_assoc()['n'];
$message='';
if ($count > 0) { http_response_code(403); exit('Akun admin sudah tersedia. Hapus file setup-admin.php dari folder proyek demi keamanan.'); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
 $name=trim($_POST['name']??''); $email=trim($_POST['email']??''); $password=$_POST['password']??'';
 if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8) $message='Isi nama, email valid, dan kata sandi minimal 8 karakter.';
 else {
  $hash=password_hash($password,PASSWORD_DEFAULT); $type='admin'; $status='not_required';
  $stmt=$conn->prepare('INSERT INTO users (full_name,email,password_hash,account_type,verification_status) VALUES (?,?,?,?,?)'); $stmt->bind_param('sssss',$name,$email,$hash,$type,$status);
  if ($stmt->execute()) { $stmt->close(); header('Location: login.php?admin_created=1'); exit; }
  $message='Gagal membuat admin. Periksa apakah email sudah digunakan.'; $stmt->close();
 }
}
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Buat Admin | Second.id</title><link rel="stylesheet" href="style.css"><style>body{background:#fafafa}.setup{max-width:440px;margin:8vh auto;background:#fff;padding:28px;border:1px solid #eee;border-radius:8px}.setup label{display:block;margin:14px 0 6px}.setup input{width:100%;padding:12px;border:1px solid #ddd;border-radius:5px}.setup button{margin-top:18px;width:100%}.notice{font-size:13px;color:#a21b1b}</style></head><body><main class="setup"><a class="brand" href="index.php">Second<span>.id</span></a><h1>Buat akun admin pertama</h1><p>Halaman ini hanya dapat digunakan jika belum ada akun admin.</p><?php if($message): ?><p class="notice"><?= htmlspecialchars($message) ?></p><?php endif; ?><form method="post"><label>Nama admin</label><input name="name" required><label>Email admin</label><input name="email" type="email" required><label>Kata sandi (minimal 8 karakter)</label><input name="password" type="password" minlength="8" required><button class="button button-dark" type="submit">Buat akun admin</button></form><p style="font-size:12px;color:#888;margin-top:18px">Setelah akun dibuat, segera hapus file setup-admin.php dari folder proyek.</p></main></body></html>
