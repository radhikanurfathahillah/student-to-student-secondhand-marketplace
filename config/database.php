<?php
// Konfigurasi koneksi MySQL XAMPP
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'secondid_db';

$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    http_response_code(500);
    die('Koneksi database gagal. Periksa konfigurasi MySQL XAMPP.');
}
$conn->set_charset('utf8mb4');
