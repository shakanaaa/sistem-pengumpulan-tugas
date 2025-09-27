<?php
require_once '../includes/functions.php';
if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (nama_lengkap, username, email, password, role, created_at) 
                           VALUES (?, ?, ?, ?, 'guru', NOW())");
    $stmt->execute([$nama, $username, $email, $password]);

    $_SESSION['success'] = "Guru berhasil ditambahkan!";
    redirect('guru.php');
}

include '../includes/header.php';
?>
<div class="card">
    <div class="card-header bg-primary text-white">
        <h4><i class="bi bi-plus-circle me-2"></i>Tambah Guru</h4>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i> Simpan</button>
            <a href="guru.php" class="btn btn-secondary">Kembali</a>
        </form>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
