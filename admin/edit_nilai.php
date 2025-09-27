<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

$submission_id = $_GET['id'] ?? 0;

// Get submission details
$stmt = $pdo->prepare("SELECT pt.*, t.judul_tugas, t.id as tugas_id, u.nama_lengkap, u.jurusan, u.kelas 
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       JOIN users u ON pt.id_user = u.id 
                       WHERE pt.id = ?");
$stmt->execute([$submission_id]);
$submission = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$submission) {
    $_SESSION['error'] = "Data pengumpulan tidak ditemukan!";
    redirect('submissions.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nilai = $_POST['nilai'];
    $feedback = $_POST['feedback'];
    
    try {
        $stmt = $pdo->prepare("UPDATE pengumpulan_tugas SET 
                              nilai = ?, 
                              keterangan = ? 
                              WHERE id = ?");
        $stmt->execute([$nilai, $feedback, $submission_id]);
        
        $_SESSION['success'] = "Nilai berhasil diperbarui!";
        redirect('submissions.php');
    } catch(PDOException $e) {
        $error = "Gagal memperbarui nilai: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-pencil me-2"></i>Edit Nilai Tugas
    </h2>
    <a href="submissions.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i>Kembali ke Daftar
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Student Info -->
                <div class="alert alert-warning mb-4">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="mb-1">Siswa</h6>
                            <p class="mb-0"><strong><?php echo htmlspecialchars($submission['nama_lengkap']); ?></strong></p>
                            <p class="mb-0 text-muted"><?php echo htmlspecialchars($submission['kelas']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="mb-1">Tugas</h6>
                            <p class="mb-0"><strong><?php echo htmlspecialchars($submission['judul_tugas']); ?></strong></p>
                            <p class="mb-0 text-muted">Nilai saat ini: <span class="badge bg-success"><?php echo $submission['nilai']; ?></span></p>
                        </div>
                    </div>
                </div>
                
                <!-- Edit Form -->
                <form method="POST" action="">
                    <div class="mb-4">
                        <label for="nilai" class="form-label">Nilai Baru (0-100)</label>
                        <div class="input-group">
                            <input type="number" class="form-control form-control-lg" id="nilai" name="nilai" 
                                   value="<?php echo htmlspecialchars($submission['nilai']); ?>" min="0" max="100" required>
                            <span class="input-group-text">/ 100</span>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="feedback" class="form-label">Feedback / Komentar</label>
                        <textarea class="form-control" id="feedback" name="feedback" rows="5"><?php 
                            echo htmlspecialchars($submission['keterangan'] ?? ''); 
                        ?></textarea>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Info:</strong> Mengubah nilai akan langsung terlihat oleh siswa di dashboard mereka.
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-warning btn-lg">
                            <i class="bi bi-save me-2"></i>Update Nilai
                        </button>
                        <a href="submissions.php" class="btn btn-outline-secondary btn-lg">
                            <i class="bi bi-x-circle me-2"></i>Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-clock-history me-2"></i>Riwayat Perubahan
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Dinilai Pada</h6>
                    <span><?php echo formatTanggal($submission['waktu_pengumpulan']); ?></span>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Nilai Awal</h6>
                    <span class="badge bg-success"><?php echo $submission['nilai']; ?></span>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Feedback Awal</h6>
                    <div class="bg-light p-2 rounded small">
                        <?php echo nl2br(htmlspecialchars($submission['keterangan'] ?? 'Tidak ada feedback')); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>