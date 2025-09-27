<?php
require_once 'config/database.php';

$username = 'admin';
$password = password_hash('admin123', PASSWORD_DEFAULT);
$nama_lengkap = 'Administrator';
$jurusan = 'RPL';
$kelas = 'ADMIN';
$role = 'admin';

try {
    $stmt = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, jurusan, kelas, role) 
                          VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$username, $password, $nama_lengkap, $jurusan, $kelas, $role]);
    
    echo "Akun admin berhasil dibuat!<br>";
    echo "Username: admin<br>";
    echo "Password: admin123<br>";
    echo "<a href='admin/login.php'>Login Admin</a>";
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>