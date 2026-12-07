<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_admin();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); exit('ID dokumen tidak valid.'); }
$stmt = $conn->prepare('SELECT document_path FROM status_change_requests WHERE request_id=? LIMIT 1');
$stmt->bind_param('i', $id); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$row) { http_response_code(404); exit('Dokumen tidak ditemukan.'); }
$base = realpath(__DIR__ . '/uploads/status-requests');
$file = realpath(__DIR__ . '/' . $row['document_path']);
if (!$base || !$file || strpos($file, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) { http_response_code(404); exit('File tidak tersedia.'); }
$mime = mime_content_type($file);
$allowed = ['application/pdf', 'image/jpeg', 'image/png'];
if (!in_array($mime, $allowed, true)) { http_response_code(415); exit('Jenis file tidak didukung.'); }
header('Content-Type: ' . $mime); header('Content-Length: ' . filesize($file)); header('X-Content-Type-Options: nosniff'); header('Content-Disposition: inline; filename="' . basename($file) . '"');
readfile($file);
