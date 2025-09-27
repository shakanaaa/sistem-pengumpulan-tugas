<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

$submission_id = $_GET['id'] ?? 0;

// Get submission details
$stmt = $pdo->prepare("SELECT pt.*, t.judul_tugas, t.id as tugas_id, t.deskripsi, u.nama_lengkap, u.jurusan, u.kelas 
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
                              keterangan = ?, 
                              status = 'DINILAI' 
                              WHERE id = ?");
        $stmt->execute([$nilai, $feedback, $submission_id]);

        $_SESSION['success'] = "Nilai berhasil disimpan!";
        redirect('submissions.php');
    } catch (PDOException $e) {
        $error = "Gagal menyimpan nilai: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-pencil-square me-2"></i>Beri Nilai Tugas
    </h2>
    <a href="submissions.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i>Kembali ke Daftar
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h4 class="mb-0"><?php echo htmlspecialchars($submission['judul_tugas']); ?></h4>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Student Info -->
                <div class="alert alert-info mb-4">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="mb-1">Siswa</h6>
                            <p class="mb-0"><strong><?php echo htmlspecialchars($submission['nama_lengkap']); ?></strong></p>
                            <p class="mb-0 text-muted"><?php echo htmlspecialchars($submission['kelas']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="mb-1">Jurusan</h6>
                            <span class="badge bg-<?php echo getJurusanColor($submission['jurusan']); ?> fs-6">
                                <?php echo $submission['jurusan']; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Task Description -->
                <div class="mb-4">
                    <h6 class="mb-2">Deskripsi Tugas</h6>
                    <div class="bg-light p-3 rounded">
                        <?php echo nl2br(htmlspecialchars($submission['deskripsi'])); ?>
                    </div>
                </div>

                <!-- Submission File -->
                <?php if ($submission['file_tugas']): ?>
                    <div class="mb-4">
                        <h6 class="mb-2">File Tugas</h6>
                        <div class="d-flex align-items-center p-3 bg-light rounded">
                            <i class="bi <?php echo getFileIcon($submission['file_tugas']); ?> text-primary fs-4 me-3"></i>
                            <div class="flex-grow-1">
                                <div class="fw-semibold"><?php echo htmlspecialchars($submission['file_tugas']); ?></div>
                                <small class="text-muted">Dikumpulkan pada <?php echo formatTanggal($submission['waktu_pengumpulan']); ?></small>
                            </div>
                            <?php if ($submission['file_tugas']): ?>
                                <a href="<?php echo generateDownloadLink($submission['file_tugas'], true); ?>"
                                    class="btn btn-primary" target="_blank">
                                    <i class="bi bi-download me-1"></i>Download
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Grading Form -->
                <form method="POST" action="" id="gradingForm">
                    <div class="mb-4">
                        <label for="nilai" class="form-label">Nilai (0-100)</label>
                        <div class="input-group">
                            <input type="number" class="form-control form-control-lg" id="nilai" name="nilai"
                                min="0" max="100" required>
                            <span class="input-group-text">/ 100</span>
                        </div>
                        <div class="form-text">Masukkan nilai antara 0 hingga 100</div>

                        <!-- Grade Indicators -->
                        <div class="mt-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="badge bg-danger">0-59 (Sangat Kurang)</span>
                                <span class="badge bg-warning">60-69 (Kurang)</span>
                                <span class="badge bg-info">70-79 (Cukup)</span>
                                <span class="badge bg-primary">80-89 (Baik)</span>
                                <span class="badge bg-success">90-100 (Sangat Baik)</span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="feedback" class="form-label">Feedback / Komentar</label>
                        <textarea class="form-control" id="feedback" name="feedback" rows="5"
                            placeholder="Berikan feedback atau komentar untuk siswa..."><?php
                                                                                        echo htmlspecialchars($submission['keterangan'] ?? '');
                                                                                        ?></textarea>
                        <div class="form-text">Feedback akan dilihat oleh siswa</div>
                    </div>

                    <!-- Quick Feedback Templates -->
                    <div class="mb-4">
                        <h6 class="mb-2">Template Feedback Cepat:</h6>
                        <div class="btn-group flex-wrap" role="group">
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setFeedback('Tugas sudah baik, pertahankan!')">
                                Bagus
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setFeedback('Perlu perbaikan pada beberapa bagian')">
                                Perbaiki
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setFeedback('Kerja keras, hasilnya memuaskan!')">
                                Puas
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setFeedback('Tepat waktu, kualitas baik')">
                                Tepat Waktu
                            </button>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="bi bi-check-circle me-2"></i>Simpan Nilai
                        </button>
                        <button type="reset" class="btn btn-outline-secondary btn-lg">
                            <i class="bi bi-arrow-clockwise me-2"></i>Reset
                        </button>
                        <a href="submissions.php" class="btn btn-outline-danger btn-lg">
                            <i class="bi bi-x-circle me-2"></i>Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <!-- Submission Info -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-info-circle me-2"></i>Informasi Pengumpulan
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-muted mb-1">ID Pengumpulan</h6>
                    <code>#<?php echo str_pad($submission['id'], 5, '0', STR_PAD_LEFT); ?></code>
                </div>

                <div class="mb-3">
                    <h6 class="text-muted mb-1">Waktu Pengumpulan</h6>
                    <span><?php echo formatTanggal($submission['waktu_pengumpulan']); ?></span>
                </div>

                <div class="mb-3">
                    <h6 class="text-muted mb-1">Status</h6>
                    <?php echo getStatusBadge($submission['status']); ?>
                </div>

                <div class="mb-3">
                    <h6 class="text-muted mb-1">File Size</h6>
                    <?php
                    if ($submission['file_tugas'] && file_exists('../uploads/' . $submission['file_tugas'])) {
                        $file_size = filesize('../uploads/' . $submission['file_tugas']);
                        echo formatFileSize($file_size);
                    } else {
                        echo '<span class="text-muted">-</span>';
                    }
                    ?>
                </div>
            </div>
        </div>

        <!-- Grading Guidelines -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-clipboard-check me-2"></i>Pedoman Penilaian
                </h5>
            </div>
            <div class="card-body">
                <h6 class="mb-3">Standar Penilaian:</h6>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>90-100</span>
                        <span class="badge bg-success">Sangat Baik</span>
                    </div>
                    <small class="text-muted">Tugas lengkap, kualitas excellent, melebihi ekspektasi</small>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>80-89</span>
                        <span class="badge bg-primary">Baik</span>
                    </div>
                    <small class="text-muted">Tugas lengkap, kualitas baik, memenuhi semua kriteria</small>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>70-79</span>
                        <span class="badge bg-info">Cukup</span>
                    </div>
                    <small class="text-muted">Tugas cukup lengkap, memenuhi sebagian kriteria</small>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>60-69</span>
                        <span class="badge bg-warning">Kurang</span>
                    </div>
                    <small class="text-muted">Tugas kurang lengkap, banyak kesalahan</small>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <span>0-59</span>
                        <span class="badge bg-danger">Sangat Kurang</span>
                    </div>
                    <small class="text-muted">Tugas tidak lengkap atau tidak sesuai</small>
                </div>
            </div>
        </div>

        <!-- Recent Grades -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-graph-up me-2"></i>Nilai Terakhir Siswa
                </h5>
            </div>
            <div class="card-body">
                <?php
                $stmt = $pdo->prepare("SELECT pt.nilai, t.judul_tugas, pt.waktu_pengumpulan 
                                      FROM pengumpulan_tugas pt 
                                      JOIN tugas t ON pt.id_tugas = t.id 
                                      WHERE pt.id_user = (SELECT id_user FROM pengumpulan_tugas WHERE id = ?) 
                                      AND pt.nilai IS NOT NULL 
                                      ORDER BY pt.waktu_pengumpulan DESC 
                                      LIMIT 5");
                $stmt->execute([$submission_id]);
                $recent_grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>

                <?php if (empty($recent_grades)): ?>
                    <p class="text-muted mb-0">Belum ada nilai sebelumnya</p>
                <?php else: ?>
                    <?php foreach ($recent_grades as $grade): ?>
                        <?php
                            $badgeColor = getGradeBadgeColor($grade['nilai']);
                            $gradeLabel = getGradeLabel($grade['nilai']);
                        ?>
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <div>
                                <div class="fw-semibold small"><?php echo htmlspecialchars($grade['judul_tugas']); ?></div>
                                <small class="text-muted"><?php echo formatTanggal($grade['waktu_pengumpulan']); ?></small>
                            </div>
                            <span class="badge bg-<?php echo $badgeColor; ?>">
                                <?php echo $grade['nilai']; ?> - <?php echo $gradeLabel; ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    function setFeedback(text) {
        document.getElementById('feedback').value = text;
    }

    // Form validation
    document.getElementById('gradingForm').addEventListener('submit', function(e) {
        const nilai = document.getElementById('nilai').value;
        if (nilai < 0 || nilai > 100) {
            e.preventDefault();
            alert('Nilai harus antara 0 dan 100!');
        }
    });

    // Auto-save feedback (optional)
    let saveTimeout;
    document.getElementById('feedback').addEventListener('input', function() {
        clearTimeout(saveTimeout);
        saveTimeout = setTimeout(() => {
            // Auto-save logic here if needed
            console.log('Auto-saving feedback...');
        }, 2000);
    });
</script>

<?php
include '../includes/footer.php';
?>