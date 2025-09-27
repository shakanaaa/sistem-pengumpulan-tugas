<?php
require_once '../includes/functions.php';
require_once '../config/database.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'guru') {
    redirect('../guru_login.php');
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = $_POST['judul_tugas'];
    $deskripsi = $_POST['deskripsi'];
    $kelas = $_POST['kelas'];
    $jurusan_target = $_POST['jurusan_target'];
    $deadline = $_POST['deadline'];

    $stmt = $pdo->prepare("INSERT INTO tugas 
        (judul_tugas, deskripsi, kelas, jurusan_target, deadline, created_by, created_at)
        VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$judul, $deskripsi, $kelas, $jurusan_target, $deadline, $_SESSION['username']]);
    $message = "✅ Tugas berhasil dibuat!";
}

include '../includes/header.php';
?>

<div class="container my-5">
    <div class="card shadow-lg border-0">
        <div class="card-header bg-gradient-primary text-white">
            <h4><i class="bi bi-journal-plus me-2"></i>Buat Tugas Baru (Guru)</h4>
        </div>
        <div class="card-body p-4">
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle-fill me-2"></i><?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Judul Tugas</label>
                    <input type="text" name="judul_tugas" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="4" required></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Kelas</label>
                        <select name="kelas" class="form-select" required>
                            <option value="X">X</option>
                            <option value="XI">XI</option>
                            <option value="XII">XII</option>
                            <option value="SEMUA">Semua</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Jurusan Target</label>
                        <select name="jurusan_target" class="form-select" required>
                            <option value="RPL">RPL</option>
                            <option value="TKJ">TKJ</option>
                            <option value="MM">Multimedia</option>
                            <option value="KULINER">Kuliner</option>
                            <option value="BUSANA">Busana</option>
                            <option value="ATPH">ATPH</option>
                            <option value="SEMUA">Semua Jurusan</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deadline</label>
                    <input type="datetime-local" name="deadline" class="form-control" required>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-2"></i>Simpan
                    </button>
                    <a href="dashboard_guru.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-2"></i>Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
