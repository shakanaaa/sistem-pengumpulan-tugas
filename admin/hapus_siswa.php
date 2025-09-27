<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

$siswa_id = $_GET['id'] ?? 0;

// Get student data before deletion
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'siswa'");
$stmt->execute([$siswa_id]);
$siswa = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$siswa) {
    $_SESSION['error'] = "Siswa tidak ditemukan!";
    redirect('kelola_siswa.php');
}

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // Delete student's submissions
    $stmt = $pdo->prepare("DELETE FROM pengumpulan_tugas WHERE id_user = ?");
    $stmt->execute([$siswa_id]);
    
    // Delete student
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$siswa_id]);
    
    // Commit transaction
    $pdo->commit();
    
    $_SESSION['success'] = "Siswa " . htmlspecialchars($siswa['nama_lengkap']) . " berhasil dihapus!";
    redirect('kelola_siswa.php');
    
} catch(PDOException $e) {
    // Rollback on error
    $pdo->rollBack();
    $_SESSION['error'] = "Gagal menghapus siswa: " . $e->getMessage();
    redirect('kelola_siswa.php');
}
?>