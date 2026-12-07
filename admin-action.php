<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: admin.php'); exit; }
if (!hash_equals($_SESSION['csrf_admin'] ?? '', $_POST['csrf_token'] ?? '')) { http_response_code(400); exit('Permintaan tidak valid. Muat ulang dashboard.'); }
$type = $_POST['type'] ?? '';
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$decision = $_POST['decision'] ?? '';
$reason = trim($_POST['reason'] ?? '');
$adminId = (int)$_SESSION['user_id'];
if (!$id || !in_array($type, ['user','product','status','report'], true)) { http_response_code(400); exit('Data keputusan tidak valid.'); }
$validDecisions = $type === 'report' ? ['reviewed','resolved','rejected'] : ['approve','reject'];
if (!in_array($decision, $validDecisions, true)) { http_response_code(400); exit('Tindakan tidak valid.'); }
if ($type !== 'report' && $decision === 'reject' && mb_strlen($reason) < 5) { http_response_code(400); exit('Alasan penolakan minimal 5 karakter.'); }
$conn->begin_transaction();
try {
 if ($type === 'user') {
  $newStatus = $decision === 'approve' ? 'verified' : 'rejected';
  $check = $conn->prepare("SELECT user_id FROM users WHERE user_id=? AND verification_status='pending' AND account_type IN ('student','alumni')");
  $check->bind_param('i',$id); $check->execute(); $exists=$check->get_result()->num_rows===1; $check->close();
  if (!$exists) throw new RuntimeException('Akun tidak ditemukan atau sudah diproses.');
  $stmt=$conn->prepare('UPDATE users SET verification_status=? WHERE user_id=?'); $stmt->bind_param('si',$newStatus,$id); $stmt->execute(); $stmt->close();
  $docStatus = $decision === 'approve' ? 'approved' : 'rejected';
  $stmt=$conn->prepare("UPDATE user_verifications SET status=?, reviewed_by=?, admin_note=?, reviewed_at=NOW() WHERE user_id=? AND status='pending'"); $stmt->bind_param('sisi',$docStatus,$adminId,$reason,$id); $stmt->execute(); $stmt->close();
  $description = 'Verifikasi akun user_id '.$id.' : '.$newStatus.($reason!==''?' | Alasan: '.$reason:''); $action='Verifikasi akun';
 } elseif ($type === 'product') {
  $newStatus = $decision === 'approve' ? 'approved' : 'rejected';
  $check=$conn->prepare("SELECT product_id FROM products WHERE product_id=? AND status='pending'"); $check->bind_param('i',$id); $check->execute(); $exists=$check->get_result()->num_rows===1; $check->close();
  if (!$exists) throw new RuntimeException('Produk tidak ditemukan atau sudah diproses.');
  $stmt=$conn->prepare('UPDATE products SET status=?, admin_note=? WHERE product_id=?'); $stmt->bind_param('ssi',$newStatus,$reason,$id); $stmt->execute(); $stmt->close();
  $stmt=$conn->prepare('INSERT INTO product_moderation (product_id,admin_id,decision,admin_note,reviewed_at) VALUES (?,?,?,?,NOW())'); $stmt->bind_param('iiss',$id,$adminId,$newStatus,$reason); $stmt->execute(); $stmt->close();
  $description = 'Moderasi produk product_id '.$id.' : '.$newStatus.($reason!==''?' | Alasan: '.$reason:''); $action='Moderasi produk';
 } elseif ($type === 'status') {
  $check=$conn->prepare("SELECT request_id,user_id,requested_type FROM status_change_requests WHERE request_id=? AND status='pending'");
  $check->bind_param('i',$id); $check->execute(); $request=$check->get_result()->fetch_assoc(); $check->close();
  if (!$request) throw new RuntimeException('Pengajuan tidak ditemukan atau sudah diproses.');
  $requestStatus = $decision === 'approve' ? 'approved' : 'rejected';
  $stmt=$conn->prepare('UPDATE status_change_requests SET status=?, reviewed_by=?, admin_note=?, reviewed_at=NOW() WHERE request_id=?');
  $stmt->bind_param('sisi',$requestStatus,$adminId,$reason,$id); $stmt->execute(); $stmt->close();
  if ($decision === 'approve') {
   $stmt=$conn->prepare("UPDATE users SET account_type=?, verification_status='verified', updated_at=NOW() WHERE user_id=?");
   $stmt->bind_param('si',$request['requested_type'],$request['user_id']); $stmt->execute(); $stmt->close();
  }
  $description = 'Pengajuan perubahan status request_id '.$id.' untuk user_id '.$request['user_id'].' : '.$requestStatus.($decision==='approve'?' menjadi '.$request['requested_type']:' | Alasan: '.$reason);
  $action='Perubahan status pengguna';
 } else {
  $check=$conn->prepare('SELECT report_id FROM reports WHERE report_id=?');
  $check->bind_param('i',$id); $check->execute(); $exists=$check->get_result()->num_rows===1; $check->close();
  if (!$exists) throw new RuntimeException('Laporan tidak ditemukan.');
  $stmt=$conn->prepare('UPDATE reports SET status=?, admin_note=?, reviewed_by=?, reviewed_at=NOW() WHERE report_id=?');
  $stmt->bind_param('ssii',$decision,$reason,$adminId,$id); $stmt->execute(); $stmt->close();
  $description='Laporan report_id '.$id.' diperbarui menjadi '.$decision.($reason!==''?' | Catatan: '.$reason:''); $action='Penanganan laporan produk';
 }
 $stmt=$conn->prepare('INSERT INTO admin_logs (admin_id,action,description,created_at) VALUES (?,?,?,NOW())'); $stmt->bind_param('iss',$adminId,$action,$description); $stmt->execute(); $stmt->close();
 $conn->commit(); header('Location: admin.php?done='.$type.'#'.($type==='user'?'users':($type==='status'?'status-requests':($type==='report'?'reports':'products')))); exit;
} catch (Throwable $e) { $conn->rollback(); http_response_code(400); echo 'Keputusan tidak dapat disimpan: '.htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8').' <a href="admin.php">Kembali</a>'; }
