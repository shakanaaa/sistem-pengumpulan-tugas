<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

$tugas_id = $_GET['id'] ?? 0;

// Get task details
$stmt = $pdo->prepare("SELECT * FROM tugas WHERE id = ?");
$stmt->execute([$tugas_id]);
$tugas = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tugas) {
    $_SESSION['error'] = "Tugas tidak ditemukan!";
    redirect('kelola_tugas.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul_tugas = $_POST['judul_tugas'];
    $deskripsi = $_POST['deskripsi'];
    $jurusan_target = $_POST['jurusan_target'];
    $deadline = $_POST['deadline'];
    
    try {
        $stmt = $pdo->prepare("UPDATE tugas SET 
                              judul_tugas = ?, 
                              deskripsi = ?, 
                              jurusan_target = ?, 
                              deadline = ? 
                              WHERE id = ?");
        $stmt->execute([$judul_tugas, $deskripsi, $jurusan_target, $deadline, $tugas_id]);
        
        $_SESSION['success'] = "Tugas berhasil diperbarui!";
        redirect('detail_tugas.php?id=' . $tugas_id);
    } catch(PDOException $e) {
        $error = "Gagal memperbarui tugas: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-pencil me-2"></i>Edit Tugas
    </h2>
    <a href="detail_tugas.php?id=<?php echo $tugas_id; ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i>Kembali ke Detail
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
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="judul_tugas" class="form-label">Judul Tugas</label>
                        <input type="text" class="form-control" id="judul_tugas" name="judul_tugas" 
                               value="<?php echo htmlspecialchars($tugas['judul_tugas']); ?>" required>
                        <div class="invalid-feedback">
                            Judul tugas harus diisi!
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="deskripsi" class="form-label">Deskripsi Tugas</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="6" required><?php 
                            echo htmlspecialchars($tugas['deskripsi']); 
                        ?></textarea>
                        <div class="invalid-feedback">
                            Deskripsi tugas harus diisi!
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="jurusan_target" class="form-label">Target Jurusan</label>
                                <select class="form-select" id="jurusan_target" name="jurusan_target" required>
                                    <option value="">Pilih Jurusan</option>
                                    <option value="RPL" <?php echo $tugas['jurusan_target'] == 'RPL' ? 'selected' : ''; ?>>
                                        Rekayasa Perangkat Lunak (RPL)
                                    </option>
                                    <option value="KULINER" <?php echo $tugas['jurusan_target'] == 'KULINER' ? 'selected' : ''; ?>>
                                        Kuliner
                                    </option>
                                    <option value="BUSANA" <?php echo $tugas['jurusan_target'] == 'BUSANA' ? 'selected' : ''; ?>>
                                        Busana
                                    </option>
                                    <option value="ATPH" <?php echo $tugas['jurusan_target'] == 'ATPH' ? 'selected' : ''; ?>>
                                        ATPH
                                    </option>
                                    <option value="SEMUA" <?php echo $tugas['jurusan_target'] == 'SEMUA' ? 'selected' : ''; ?>>
                                        Semua Jurusan
                                    </option>
                                </select>
                                <div class="invalid-feedback">
                            Pilih target jurusan!
                        </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="deadline" class="form-label">Deadline</label>
                                <input type="datetime-local" class="form-control" id="deadline" name="deadline" 
                                       value="<?php echo date('Y-m-d\TH:i', strtotime($tugas['deadline'])); ?>" required>
                                <div class="invalid-feedback">
                                    Deadline harus diisi!
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <strong>Peringatan:</strong> Mengubah deadline atau target jurusan dapat mempengaruhi akses siswa yang sudah mengumpulkan tugas.
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>Simpan Perubahan
                        </button>
                        <button type="reset" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-clockwise me-2"></i>Reset
                        </button>
                        <a href="detail_tugas.php?id=<?php echo $tugas_id; ?>" class="btn btn-outline-danger">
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
                    <i class="bi bi-info-circle me-2"></i>Informasi Tugas
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-muted">ID Tugas</h6>
                    <code>#<?php echo str_pad($tugas['id'], 5, '0', STR_PAD_LEFT); ?></code>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted">Dibuat Oleh</h6>
                    <span><?php echo htmlspecialchars($tugas['created_by']); ?></span>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted">Dibuat Tanggal</h6>
                    <span><?php echo formatTanggal($tugas['created_at']); ?></span>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted">Terakhir Diubah</h6>
                    <span><?php echo formatTanggal($tugas['created_at']); ?></span>
                </div>
                
                <hr>
                
                <h6 class="mb-3">Statistik Saat Ini:</h6>
                <?php
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pengumpulan_tugas WHERE id_tugas = ?");
                $stmt->execute([$tugas_id]);
                $total_submissions = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                
                $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pengumpulan_tugas WHERE id_tugas = ? AND status = 'DINILAI'");
                $stmt->execute([$tugas_id]);
                $total_graded = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                ?>
                
                <div class="d-flex justify-content-between mb-2">
                    <span>Total Pengumpulan:</span>
                    <span class="badge bg-info"><?php echo $total_submissions; ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Sudah Dinilai:</span>
                    <span class="badge bg-success"><?php echo $total_graded; ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Belum Dinilai:</span>
                    <span class="badge bg-warning"><?php echo $total_submissions - $total_graded; ?></span>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-lightbulb me-2"></i>Tips Pengeditan
                </h5>
            </div>
            <div class="card-body">
                <ul class="small mb-0">
                    <li class="mb-2">Pastikan judul tugas tetap relevan</li>
                    <li class="mb-2">Periksa kembali deskripsi sebelum menyimpan</li>
                    <li class="mb-2">Hanya ubah deadline jika sangat diperlukan</li>
                    <li class="mb-2">Informasikan perubahan kepada siswa</li>
                    <li>Backup data penting sebelum mengedit</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
(function () {
    'use strict'
    var forms = document.querySelectorAll('.needs-validation')
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault()
                event.stopPropagation()
            }
            form.classList.add('was-validated')
        }, false)
    })
})()
</script>

<?php include '../includes/footer.php'; ?>