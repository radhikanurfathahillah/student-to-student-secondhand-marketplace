<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/config/database.php';

if (($_SESSION['account_type'] ?? '') === 'admin') { header('Location: admin.php'); exit; }
if (empty($_SESSION['csrf_profile'])) $_SESSION['csrf_profile'] = bin2hex(random_bytes(32));
$userId = (int)$_SESSION['user_id'];
$message = '';
$error = '';
function pe(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_profile'], $_POST['csrf_token'] ?? '')) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'update_profile') {
            $name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $university = trim($_POST['university'] ?? '');
            $studyProgram = trim($_POST['study_program'] ?? '');
            $whatsapp = preg_replace('/[\s-]+/', '', trim($_POST['whatsapp'] ?? ''));
            if (mb_strlen($name) < 3 || $university === '' || $studyProgram === '') $error = 'Nama, universitas, dan program studi wajib diisi.';
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Format email tidak valid.';
            elseif (!preg_match('/^(08|628|\+628)\d{7,11}$/', $whatsapp)) $error = 'Format nomor WhatsApp tidak valid. Contoh: 081234567890.';
            else {
                $check = $conn->prepare('SELECT user_id FROM users WHERE email = ? AND user_id <> ? LIMIT 1');
                $check->bind_param('si', $email, $userId); $check->execute();
                $exists = $check->get_result()->num_rows > 0; $check->close();
                if ($exists) $error = 'Email sudah digunakan akun lain.';
                else {
                    $stmt = $conn->prepare('UPDATE users SET full_name=?, email=?, university=?, study_program=?, whatsapp=?, updated_at=NOW() WHERE user_id=?');
                    $stmt->bind_param('sssssi', $name, $email, $university, $studyProgram, $whatsapp, $userId);
                    if ($stmt->execute()) {
                        $_SESSION['full_name'] = $name; $_SESSION['email'] = $email;
                        $message = 'Profil berhasil diperbarui.';
                    } else $error = 'Profil gagal diperbarui.';
                    $stmt->close();
                }
            }
        } elseif ($action === 'change_password') {
            $old = $_POST['old_password'] ?? ''; $new = $_POST['new_password'] ?? ''; $confirm = $_POST['confirm_password'] ?? '';
            $stmt = $conn->prepare('SELECT password_hash FROM users WHERE user_id=?');
            $stmt->bind_param('i', $userId); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if (!$row || !password_verify($old, $row['password_hash'])) $error = 'Password lama tidak sesuai.';
            elseif (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) $error = 'Password baru minimal 8 karakter dan mengandung huruf serta angka.';
            elseif ($new !== $confirm) $error = 'Konfirmasi password tidak sama.';
            elseif (password_verify($new, $row['password_hash'])) $error = 'Password baru tidak boleh sama dengan password lama.';
            else {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE users SET password_hash=?, updated_at=NOW() WHERE user_id=?');
                $stmt->bind_param('si', $hash, $userId);
                if ($stmt->execute()) $message = 'Password berhasil diubah.'; else $error = 'Password gagal diubah.';
                $stmt->close();
            }
        } elseif ($action === 'request_status') {
            $requested = $_POST['requested_type'] ?? '';
            $current = $_SESSION['account_type'] ?? '';
            $validTarget = ($current === 'student' && $requested === 'alumni') || ($current === 'alumni' && $requested === 'student');
            $file = $_FILES['document'] ?? null;
            if (!$validTarget) $error = 'Jenis perubahan status tidak valid.';
            elseif (!$file || $file['error'] !== UPLOAD_ERR_OK) $error = 'Dokumen pendukung wajib diunggah.';
            elseif ($file['size'] > 5 * 1024 * 1024) $error = 'Ukuran dokumen maksimal 5 MB.';
            else {
                $finfo = new finfo(FILEINFO_MIME_TYPE); $mime = $finfo->file($file['tmp_name']);
                $allowed = ['application/pdf'=>'pdf', 'image/jpeg'=>'jpg', 'image/png'=>'png'];
                if (!isset($allowed[$mime])) $error = 'Format dokumen harus PDF, JPG, atau PNG.';
                else {
                    $pending = $conn->prepare("SELECT request_id FROM status_change_requests WHERE user_id=? AND status='pending' LIMIT 1");
                    $pending->bind_param('i', $userId); $pending->execute(); $hasPending = $pending->get_result()->num_rows > 0; $pending->close();
                    if ($hasPending) $error = 'Masih ada pengajuan perubahan status yang menunggu pemeriksaan.';
                    else {
                        $dir = __DIR__ . '/uploads/status-requests/'; if (!is_dir($dir)) mkdir($dir, 0755, true);
                        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                        $relative = 'uploads/status-requests/' . $filename;
                        if (!move_uploaded_file($file['tmp_name'], $dir . $filename)) $error = 'Dokumen gagal disimpan.';
                        else {
                            $stmt = $conn->prepare("INSERT INTO status_change_requests (user_id, requested_type, document_path, status) VALUES (?, ?, ?, 'pending')");
                            $stmt->bind_param('iss', $userId, $requested, $relative);
                            if ($stmt->execute()) $message = 'Pengajuan perubahan status berhasil dikirim dan menunggu pemeriksaan admin.';
                            else { unlink($dir . $filename); $error = 'Pengajuan gagal disimpan. Pastikan tabel status_change_requests tersedia.'; }
                            $stmt->close();
                        }
                    }
                }
            }
        }
    }
}

$stmt = $conn->prepare('SELECT user_id, full_name, email, account_type, nim, university, study_program, entry_year, graduation_year, whatsapp, verification_status FROM users WHERE user_id=? LIMIT 1');
$stmt->bind_param('i', $userId); $stmt->execute(); $user = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$user) { session_destroy(); header('Location: login.php'); exit; }
$_SESSION['account_type'] = $user['account_type']; $_SESSION['verification_status'] = $user['verification_status'];
$docStmt = $conn->prepare('SELECT document_path, document_type, status, created_at FROM user_verifications WHERE user_id=? ORDER BY verification_id DESC LIMIT 1');
$docStmt->bind_param('i', $userId); $docStmt->execute(); $document = $docStmt->get_result()->fetch_assoc(); $docStmt->close();
$reqStmt = $conn->prepare("SELECT status, requested_type, created_at, admin_note FROM status_change_requests WHERE user_id=? ORDER BY request_id DESC LIMIT 1");
$reqStmt->bind_param('i', $userId); $reqStmt->execute(); $statusRequest = $reqStmt->get_result()->fetch_assoc(); $reqStmt->close();
$isAlumni = $user['account_type'] === 'alumni';
$verificationLabels = ['pending'=>'Menunggu verifikasi', 'verified'=>'Terverifikasi', 'rejected'=>'Verifikasi ditolak'];
$verificationLabel = $verificationLabels[$user['verification_status']] ?? 'Belum diverifikasi';
$yearLabel = $isAlumni ? 'Tahun lulus' : 'Tahun masuk';
$yearValue = $isAlumni ? $user['graduation_year'] : $user['entry_year'];
$docTypeLabels = ['student_card'=>'KTM', 'diploma'=>'Ijazah', 'alumni_letter'=>'Surat keterangan alumni'];
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Profil Saya | Second.id</title><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="account.css"><style>
.profile-wrap{max-width:980px;margin:48px auto 80px;padding:0 24px}.profile-head{display:flex;align-items:center;gap:18px;margin-bottom:28px}.profile-avatar{width:66px;height:66px;border-radius:50%;display:grid;place-items:center;background:#111;color:#fff;font-size:22px;font-weight:700}.profile-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.profile-grid .field{margin-bottom:14px}.profile-section{margin-top:22px}.profile-section h2{margin-bottom:8px}.profile-doc{padding:16px;background:#f6f6f6;border-radius:10px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.profile-alert{padding:13px 16px;border-radius:8px;margin-bottom:16px;background:#f1f1f1}.profile-alert.error{background:#fff0f0;color:#9d2525}.profile-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}.profile-wrap input,.profile-wrap select{width:100%}@media(max-width:650px){.profile-grid{grid-template-columns:1fr}.profile-wrap{margin-top:28px}}
</style></head><body>
<header class="site-header"><a class="brand" href="index.php">Second<span>.id</span></a><nav class="main-nav"><a href="index.php">Beranda</a><a href="my-items.php">Barang Saya</a><a href="upload.php">Jual Barang</a><a class="active" href="profile.php">Profil</a></nav><div class="header-actions"><span class="text-link">Halo, <?=pe($user['full_name'])?></span><a class="button button-dark button-small" href="logout.php">Keluar</a></div></header>
<main class="profile-wrap"><p class="eyebrow">AKUN SAYA</p><h1>Profil <span>pengguna.</span></h1><p class="muted">Kelola informasi pribadi dan keamanan akun Second.id.</p>
<?php if($message):?><div class="profile-alert" role="status"><?=pe($message)?></div><?php endif;?><?php if($error):?><div class="profile-alert error" role="alert"><?=pe($error)?></div><?php endif;?>
<section class="acc-card"><div class="profile-head"><div class="profile-avatar"><?=pe(strtoupper(substr($user['full_name'],0,1)))?></div><div><h2><?=pe($user['full_name'])?></h2><div class="badges"><span class="badge"><?=$isAlumni?'Alumni':'Mahasiswa aktif'?></span><span class="badge badge-<?=pe($user['verification_status'])?>"><?=pe($verificationLabel)?></span></div></div></div>
<dl class="info-list"><div><dt>NIM</dt><dd><?=pe($user['nim'] ?: '-')?></dd></div><div><dt><?=pe($yearLabel)?></dt><dd><?=pe((string)($yearValue ?: '-'))?></dd></div><div><dt>Universitas</dt><dd><?=pe($user['university'] ?: '-')?></dd></div><div><dt>Program studi</dt><dd><?=pe($user['study_program'] ?: '-')?></dd></div><div><dt>Email</dt><dd><?=pe($user['email'])?></dd></div><div><dt>WhatsApp penjual</dt><dd><?=pe($user['whatsapp'] ?: 'Belum diisi')?></dd></div></dl></section>
<section class="acc-card profile-section"><h2>Edit profil</h2><p class="sub">NIM dan jenis akun tidak dapat diubah langsung.</p><form method="post"><input type="hidden" name="csrf_token" value="<?=pe($_SESSION['csrf_profile'])?>"><input type="hidden" name="action" value="update_profile"><div class="profile-grid"><div class="field"><label>Nama lengkap</label><input name="full_name" required minlength="3" value="<?=pe($user['full_name'])?>"></div><div class="field"><label>Email</label><input type="email" name="email" required value="<?=pe($user['email'])?>"></div><div class="field"><label>Universitas</label><input name="university" required value="<?=pe($user['university'])?>"></div><div class="field"><label>Program studi</label><input name="study_program" required value="<?=pe($user['study_program'])?>"></div><div class="field"><label>Nomor WhatsApp</label><input name="whatsapp" type="tel" required placeholder="081234567890" value="<?=pe($user['whatsapp'] ?? '')?>"></div></div><div class="profile-actions"><button class="button button-dark" type="submit">Simpan Perubahan</button></div></form></section>
<section class="acc-card profile-section"><h2>Dokumen verifikasi</h2><p class="sub">Dokumen yang digunakan saat pendaftaran akun.</p><div class="profile-doc"><div><strong><?=pe($document ? ($docTypeLabels[$document['document_type']] ?? 'Dokumen') : 'Belum ada dokumen')?></strong><br><small><?=pe($document ? basename($document['document_path']) : 'Dokumen belum diunggah')?></small></div><span class="badge"><?=pe($document['status'] ?? '—')?></span></div></section>
<section class="acc-card profile-section"><h2>Keamanan akun</h2><form method="post"><input type="hidden" name="csrf_token" value="<?=pe($_SESSION['csrf_profile'])?>"><input type="hidden" name="action" value="change_password"><div class="profile-grid"><div class="field"><label>Password lama</label><input type="password" name="old_password" autocomplete="current-password" required></div><div class="field"><label>Password baru</label><input type="password" name="new_password" minlength="8" autocomplete="new-password" required></div><div class="field"><label>Konfirmasi password baru</label><input type="password" name="confirm_password" minlength="8" autocomplete="new-password" required></div></div><div class="profile-actions"><button class="button button-dark" type="submit">Ubah Password</button></div></form></section>
<section class="acc-card profile-section"><h2>Perubahan status pengguna</h2><p class="sub">Jika statusmu berubah, ajukan dokumen untuk diperiksa admin. Jenis akun tidak langsung berubah setelah formulir dikirim.</p><?php if($statusRequest):?><div class="profile-alert">Pengajuan terakhir: <strong><?=pe($statusRequest['requested_type']==='alumni'?'Alumni':'Mahasiswa aktif')?></strong> — <?=pe($statusRequest['status'])?><?php if($statusRequest['admin_note']):?><br>Catatan admin: <?=pe($statusRequest['admin_note'])?><?php endif;?></div><?php endif;?><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?=pe($_SESSION['csrf_profile'])?>"><input type="hidden" name="action" value="request_status"><div class="profile-grid"><div class="field"><label>Status yang diajukan</label><select name="requested_type" required><option value="">Pilih status</option><option value="<?=$isAlumni?'student':'alumni'?>"><?=$isAlumni?'Mahasiswa aktif':'Alumni'?></option></select></div><div class="field"><label>Dokumen pendukung (PDF/JPG/PNG, maks. 5 MB)</label><input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required></div></div><div class="profile-actions"><button class="button button-outline" type="submit">Kirim Pengajuan</button></div></form></section>
</main><footer class="site-footer"><a class="brand" href="index.php">Second<span>.id</span></a><p>Student-to-Student Secondhand Marketplace</p><small>© 2026 Second.id · Project prototype</small></footer><?php include __DIR__ . '/includes/mobile-nav.php'; ?>
</body></html>
