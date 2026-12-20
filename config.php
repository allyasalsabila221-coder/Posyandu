<?php
session_start();

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'moora_posyandu';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Helper: aktif menu
function isActive($page) {
    return basename($_SERVER['PHP_SELF']) === $page ? 'active' : '';
}
?>