<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

$tugas_id = $_GET['id'] ?? 0;

try {
    $stmt = $pdo->prepare("DELETE FROM tugas WHERE id = ?");
    $stmt->execute([$tugas_id]);
    
    $_SESSION['success'] = "Tugas berhasil dihapus!";
} catch(PDOException $e) {
    $_SESSION['error'] = "Gagal menghapus tugas: " . $e->getMessage();
}

redirect('kelola_tugas.php');
?>