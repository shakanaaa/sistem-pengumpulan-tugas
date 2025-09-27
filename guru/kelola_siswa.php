<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'guru') {
    redirect('../guru_login.php');
}

require_once '../config/database.php';

$guru_jurusan = $_SESSION['jurusan'] ?? null;
$success = '';
$error = '';

// Ambil data siswa sesuai jurusan guru
$stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'siswa' AND jurusan = ? ORDER BY nama_lengkap ASC");
$stmt->execute([$guru_jurusan]);
$siswa_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hapus siswa
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'siswa' AND jurusan = ?");
    if ($stmt->execute([$id, $guru_jurusan])) {
        $success = "Siswa berhasil dihapus.";
    } else {
        $error = "Gagal menghapus siswa.";
    }
    header("Location: kelola_siswa.php");
    exit;
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>
            <i class="bi bi-people me-2"></i>Kelola Siswa (Jurusan: <?php echo htmlspecialchars($guru_jurusan); ?>)
        </h2>
        <a href="tambah_siswa.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Tambah Siswa
        </a>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card shadow">
        <div class="card-body">
            <?php if (empty($siswa_list)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                    <h4 class="text-muted mt-3">Belum Ada Siswa</h4>
                    <p class="text-muted">Belum ada siswa yang terdaftar di jurusan ini.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nama Lengkap</th>
                                <th>Username</th>
                                <th>Kelas</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($siswa_list as $index => $siswa): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><strong><?php echo htmlspecialchars($siswa['nama_lengkap']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($siswa['username']); ?></td>
                                    <td><?php echo htmlspecialchars($siswa['kelas']); ?></td>
                                    <td>
                                        <a href="edit_siswa.php?id=<?php echo $siswa['id']; ?>" 
                                           class="btn btn-sm btn-warning">
                                           <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <a href="kelola_siswa.php?hapus=<?php echo $siswa['id']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Yakin ingin menghapus siswa ini?');">
                                           <i class="bi bi-trash"></i> Hapus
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
</div>

<?php include '../includes/footer.php'; ?>
