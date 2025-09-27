<?php
// view_certificate.php
require_once 'config/database.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['user_id'];

if (!isset($_GET['id'])) {
    die('ID sertifikat tidak diberikan.');
}
$cid = (int)$_GET['id'];

// cek ownership / admin bisa lihat semua
$stmt = $pdo->prepare("SELECT * FROM certificates WHERE id = :id LIMIT 1");
$stmt->execute([':id'=>$cid]);
$cert = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$cert) die('Sertifikat tidak ditemukan.');

// jika bukan pemilik dan bukan admin, blokir
$stmt2 = $pdo->prepare("SELECT role FROM users WHERE id = :id LIMIT 1");
$stmt2->execute([':id'=>$user_id]);
$u = $stmt2->fetch(PDO::FETCH_ASSOC);
if ($u['role'] !== 'admin' && $cert['user_id'] != $user_id) {
    die('Akses ditolak.');
}

$file = __DIR__ . '/' . $cert['file_path'];
if (!file_exists($file)) {
    die('File sertifikat tidak ditemukan.');
}

// tampilkan inline PDF
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . basename($file) . '"');
readfile($file);
exit;
