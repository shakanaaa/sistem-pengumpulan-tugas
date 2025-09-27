<?php
require_once '../includes/functions.php';
if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}
require_once '../config/database.php';

$id = $_GET['id'] ?? null;
if (!$id) redirect('guru.php');

// Ambil data guru
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'guru'");
$stmt->execute([$id]);
$guru = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$guru) {
    $_SESSION['error'] = "Guru tidak ditemukan!";
    redirect('guru.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : $guru['password'];

    $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, username = ?, email = ?, password = ? WHERE id = ?");
    $stmt->execute([$nama, $username, $email, $password, $id]);

    $_SESSION['success'] = "Data guru berhasil diperbarui!";
    redirect('guru.php');
}

include '../includes/header.php';
?>
<div class="card">
    <div class="card-header bg-warning text-white">
        <h4><i class="bi bi-pencil me-2"></i>Edit Guru</h4>
    </div>
    <div class="card-body">
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars($guru['nama_lengkap']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($guru['username']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($guru['email']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password (Kosongkan jika tidak diganti)</label>
                <input type="password" name="password" class="form-control">
            </div>
            <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i> Update</button>
            <a href="guru.php" class="btn btn-secondary">Kembali</a>
        </form>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
