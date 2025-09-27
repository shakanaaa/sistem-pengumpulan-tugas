<?php
require_once '../includes/functions.php';
require_once '../config/database.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'guru') {
    redirect('../guru_login.php');
}

$id = $_GET['id'] ?? 0;

// Ambil data tugas
$stmt = $pdo->prepare("SELECT * FROM tugas WHERE id = ?");
$stmt->execute([$id]);
$tugas = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tugas) {
    die("Tugas tidak ditemukan!");
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = $_POST['judul_tugas'];
    $deskripsi = $_POST['deskripsi'];
    $jurusan_target = $_POST['jurusan_target'];
    $deadline = $_POST['deadline'];

    $stmt = $pdo->prepare("UPDATE tugas 
                           SET judul_tugas = ?, deskripsi = ?, jurusan_target = ?, deadline = ? 
                           WHERE id = ?");
    $stmt->execute([$judul, $deskripsi, $jurusan_target, $deadline, $id]);

    $message = "✅ Tugas berhasil diperbarui!";
    // refresh data
    $stmt = $pdo->prepare("SELECT * FROM tugas WHERE id = ?");
    $stmt->execute([$id]);
    $tugas = $stmt->fetch(PDO::FETCH_ASSOC);
}

include '../includes/header.php';
?>

<div class="container mt-4">
    <div class="card">
        <div class="card-header bg-warning text-white">
            <h5 class="mb-0"><i class="bi bi-pencil"></i> Edit Tugas</h5>
        </div>
        <div class="card-body">
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Judul Tugas</label>
                    <input type="text" name="judul_tugas" value="<?php echo htmlspecialchars($tugas['judul_tugas']); ?>" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="4"><?php echo htmlspecialchars($tugas['deskripsi']); ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Jurusan Target</label>
                    <select name="jurusan_target" class="form-select">
                        <option value="RPL" <?php if($tugas['jurusan_target']=="RPL") echo "selected"; ?>>RPL</option>
                        <option value="TKJ" <?php if($tugas['jurusan_target']=="TKJ") echo "selected"; ?>>TKJ</option>
                        <option value="MM" <?php if($tugas['jurusan_target']=="MM") echo "selected"; ?>>MM</option>
                        <option value="SEMUA" <?php if($tugas['jurusan_target']=="SEMUA") echo "selected"; ?>>Semua Jurusan</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deadline</label>
                    <input type="datetime-local" name="deadline" class="form-control" 
                           value="<?php echo date('Y-m-d\TH:i', strtotime($tugas['deadline'])); ?>" required>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-warning"><i class="bi bi-save"></i> Simpan Perubahan</button>
                    <a href="guru_detail_tugas.php?id=<?php echo $tugas['id']; ?>" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
