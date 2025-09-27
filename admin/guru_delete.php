<?php
require_once '../includes/functions.php';
if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}
require_once '../config/database.php';

$id = $_GET['id'] ?? null;
if (!$id) redirect('guru.php');

// Hapus guru
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'guru'");
$stmt->execute([$id]);

$_SESSION['success'] = "Guru berhasil dihapus!";
redirect('guru.php');
