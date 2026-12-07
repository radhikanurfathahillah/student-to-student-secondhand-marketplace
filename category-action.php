<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: admin.php#categories'); exit; }
if (!hash_equals($_SESSION['csrf_admin'] ?? '', $_POST['csrf_token'] ?? '')) { http_response_code(400); exit('Permintaan tidak valid. Muat ulang dashboard.'); }
$action = $_POST['action'] ?? ''; $adminId = (int)$_SESSION['user_id'];
$name = trim($_POST['category_name'] ?? ''); $description = trim($_POST['description'] ?? '');
$id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
try {
 if ($action === 'create') {
  if ($name === '' || mb_strlen($name) > 80) throw new RuntimeException('Nama kategori wajib diisi (maksimal 80 karakter).');
  $stmt=$conn->prepare('SELECT category_id FROM categories WHERE LOWER(category_name)=LOWER(?) LIMIT 1'); $stmt->bind_param('s',$name); $stmt->execute(); $exists=$stmt->get_result()->num_rows>0; $stmt->close(); if($exists) throw new RuntimeException('Nama kategori sudah digunakan.');
  $stmt=$conn->prepare('INSERT INTO categories (category_name,description,is_active,created_at) VALUES (?,?,1,NOW())'); $stmt->bind_param('ss',$name,$description); $stmt->execute(); $newId=$stmt->insert_id; $stmt->close(); $log='Menambahkan kategori '.$name.' (ID '.$newId.')';
 } elseif ($action === 'update') {
  if(!$id || $name==='' || mb_strlen($name)>80) throw new RuntimeException('Data kategori tidak valid.');
  $stmt=$conn->prepare('SELECT category_id FROM categories WHERE LOWER(category_name)=LOWER(?) AND category_id<>? LIMIT 1'); $stmt->bind_param('si',$name,$id); $stmt->execute(); $exists=$stmt->get_result()->num_rows>0; $stmt->close(); if($exists) throw new RuntimeException('Nama kategori sudah digunakan.');
  $stmt=$conn->prepare('UPDATE categories SET category_name=?,description=? WHERE category_id=?'); $stmt->bind_param('ssi',$name,$description,$id); $stmt->execute(); $stmt->close(); $log='Memperbarui kategori ID '.$id.' menjadi '.$name;
 } elseif(in_array($action,['activate','deactivate'],true)) {
  if(!$id) throw new RuntimeException('Kategori tidak valid.'); $active=$action==='activate'?1:0;
  $stmt=$conn->prepare('UPDATE categories SET is_active=? WHERE category_id=?'); $stmt->bind_param('ii',$active,$id); $stmt->execute(); $stmt->close(); $log=($active?'Mengaktifkan':'Menonaktifkan').' kategori ID '.$id;
 } else throw new RuntimeException('Aksi tidak dikenal.');
 $label='Pengelolaan kategori'; $stmt=$conn->prepare('INSERT INTO admin_logs (admin_id,action,description,created_at) VALUES (?,?,?,NOW())'); $stmt->bind_param('iss',$adminId,$label,$log); $stmt->execute(); $stmt->close();
 header('Location: admin.php?done=category#categories'); exit;
} catch(Throwable $e) { http_response_code(400); echo 'Kategori gagal diproses: '.htmlspecialchars($e->getMessage(),ENT_QUOTES,'UTF-8').' <a href="admin.php#categories">Kembali</a>'; }
