<?php
require_once '../includes/functions.php';
if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}
require_once '../config/database.php';

// Ambil semua guru
$stmt = $pdo->query("SELECT * FROM users WHERE role = 'guru' ORDER BY created_at DESC");
$gurus = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-person-workspace me-2"></i>Daftar Guru</h2>
    <a href="guru_add.php" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i> Tambah Guru
    </a>
</div>

<div class="card">
    <div class="card-body">
        <?php if (empty($gurus)): ?>
            <p class="text-muted">Belum ada guru.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($gurus as $g): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($g['nama_lengkap']); ?></td>
                                <td><?php echo htmlspecialchars($g['username']); ?></td>
                                <td><?php echo htmlspecialchars($g['email']); ?></td>
                                <td><?php echo formatTanggal($g['created_at']); ?></td>
                                <td>
                                    <a href="guru_edit.php?id=<?php echo $g['id']; ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="guru_delete.php?id=<?php echo $g['id']; ?>" 
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Yakin ingin menghapus guru ini?');">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
