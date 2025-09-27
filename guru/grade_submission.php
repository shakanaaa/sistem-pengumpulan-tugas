<?php
require_once '../includes/functions.php';
if (!isLoggedIn() || $_SESSION['role'] !== 'guru') {
    redirect('../guru_login.php');
}
require_once '../config/database.php';

 $nama = $_SESSION['nama_lengkap'] ?? 'Guru';
 $guru_id = $_SESSION['user_id'];
 $guru_username = $_SESSION['username'];

// Dapatkan jurusan guru
 $stmt = $pdo->prepare("SELECT jurusan FROM users WHERE id = ?");
 $stmt->execute([$guru_id]);
 $guru_data = $stmt->fetch(PDO::FETCH_ASSOC);
 $guru_jurusan = $guru_data['jurusan'];

// Get submission ID from URL
 $submission_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($submission_id <= 0) {
    $_SESSION['error'] = "ID pengumpulan tidak valid!";
    redirect('guru_nilai_tugas.php');
}

// Get submission details with task info
 $stmt = $pdo->prepare("SELECT pt.*, t.judul_tugas, t.id as tugas_id, t.deskripsi, t.deadline, 
                              t.jurusan_target, t.kelas as target_kelas, t.created_by,
                              u.nama_lengkap, u.kelas, u.jurusan 
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       JOIN users u ON pt.id_user = u.id 
                       WHERE pt.id = ?");
 $stmt->execute([$submission_id]);
 $submission = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$submission) {
    $_SESSION['error'] = "Data pengumpulan tidak ditemukan!";
    redirect('guru_nilai_tugas.php');
}

// Check if teacher has access to this task
 $has_access = ($submission['created_by'] == $guru_username || 
                $submission['jurusan_target'] == $guru_jurusan || 
                $submission['jurusan_target'] == 'SEMUA');

if (!$has_access) {
    $_SESSION['error'] = "Anda tidak memiliki akses ke tugas ini!";
    redirect('guru_nilai_tugas.php');
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate input
    $nilai = isset($_POST['nilai']) ? (int)$_POST['nilai'] : null;
    $feedback = isset($_POST['feedback']) ? trim($_POST['feedback']) : '';
    
    // Validate nilai
    if ($nilai === null || $nilai < 0 || $nilai > 100) {
        $error = "Nilai harus berupa angka antara 0 dan 100!";
    } else {
        try {
            // Update submission with grade
            $stmt = $pdo->prepare("UPDATE pengumpulan_tugas SET 
                                  nilai = ?, 
                                  keterangan = ?, 
                                  status = 'DINILAI' 
                                  WHERE id = ?");
            $stmt->execute([$nilai, $feedback, $submission_id]);
            
            $_SESSION['success'] = "Nilai berhasil disimpan!";
            redirect('submissions.php?tugas_id=' . $submission['tugas_id']);
        } catch (PDOException $e) {
            $error = "Gagal menyimpan nilai: " . $e->getMessage();
            // Log error for debugging
            error_log("Grade submission error: " . $e->getMessage());
        }
    }
}

include '../includes/header.php';
?>

<style>
    .grade-container {
        background: white;
        border-radius: 1rem;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        overflow: hidden;
    }

    .grade-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 2rem;
    }

    .grade-body {
        padding: 2rem;
    }

    .student-info {
        background: #f8f9fa;
        border-radius: 0.75rem;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .task-info {
        background: #f8f9fa;
        border-radius: 0.75rem;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .file-preview {
        background: #f8f9fa;
        border-radius: 0.75rem;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .file-info {
        display: flex;
        align-items: center;
    }

    .file-info i {
        font-size: 3rem;
        margin-right: 1.5rem;
        color: #6c757d;
    }

    .grade-input-group {
        position: relative;
        margin-bottom: 1.5rem;
    }

    .grade-input {
        font-size: 3rem;
        font-weight: bold;
        text-align: center;
        border: 2px solid #dee2e6;
        border-radius: 0.75rem;
        padding: 1rem;
        transition: all 0.3s ease;
    }

    .grade-input:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
    }

    .grade-suffix {
        position: absolute;
        right: 1.5rem;
        top: 50%;
        transform: translateY(-50%);
        font-size: 1.5rem;
        color: #6c757d;
    }

    .grade-indicators {
        display: flex;
        justify-content: space-between;
        margin-top: 1rem;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .grade-indicator {
        flex: 1;
        min-width: 100px;
        text-align: center;
        padding: 0.5rem;
        border-radius: 0.5rem;
        font-size: 0.875rem;
        font-weight: 600;
    }

    .grade-indicator.excellent {
        background: #d4edda;
        color: #155724;
    }

    .grade-indicator.good {
        background: #cce5ff;
        color: #004085;
    }

    .grade-indicator.sufficient {
        background: #fff3cd;
        color: #856404;
    }

    .grade-indicator.insufficient {
        background: #f8d7da;
        color: #721c24;
    }

    .grade-indicator.poor {
        background: #f5c6cb;
        color: #721c24;
    }

    .feedback-templates {
        margin-bottom: 1.5rem;
    }

    .template-btn {
        margin: 0.25rem;
        border-radius: 0.5rem;
    }

    .action-buttons {
        display: flex;
        gap: 1rem;
        margin-top: 2rem;
    }

    .action-buttons .btn {
        flex: 1;
        padding: 0.75rem;
        border-radius: 0.75rem;
        font-weight: 600;
    }

    .grading-guidelines {
        background: #f8f9fa;
        border-radius: 0.75rem;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .guideline-item {
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #dee2e6;
    }

    .guideline-item:last-child {
        margin-bottom: 0;
        padding-bottom: 0;
        border-bottom: none;
    }

    .guideline-range {
        font-weight: bold;
        margin-bottom: 0.25rem;
    }

    .guideline-desc {
        font-size: 0.875rem;
        color: #6c757d;
    }

    .recent-grades {
        background: #f8f9fa;
        border-radius: 0.75rem;
        padding: 1.5rem;
    }

    .recent-grade-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 0;
        border-bottom: 1px solid #dee2e6;
    }

    .recent-grade-item:last-child {
        border-bottom: none;
    }

    .recent-grade-title {
        font-weight: 600;
    }

    .recent-grade-date {
        font-size: 0.875rem;
        color: #6c757d;
    }

    .recent-grade-value {
        font-weight: bold;
        padding: 0.25rem 0.75rem;
        border-radius: 0.5rem;
    }

    @media (max-width: 768px) {
        .grade-header, .grade-body {
            padding: 1.5rem;
        }
        
        .file-info {
            flex-direction: column;
            text-align: center;
        }
        
        .file-info i {
            margin-right: 0;
            margin-bottom: 1rem;
        }
        
        .grade-input {
            font-size: 2rem;
        }
        
        .action-buttons {
            flex-direction: column;
        }
    }
</style>

<div class="container-fluid">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">Beri Nilai Tugas</h2>
            <p class="text-muted mb-0">Berikan nilai dan feedback untuk pengumpulan tugas siswa</p>
        </div>
        <a href="submissions.php?tugas_id=<?php echo $submission['tugas_id']; ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i>Kembali ke Daftar
        </a>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="grade-container">
                <div class="grade-header">
                    <h3 class="mb-2"><?php echo htmlspecialchars($submission['judul_tugas']); ?></h3>
                    <p class="mb-0 opacity-75">Deadline: <?php echo formatTanggal($submission['deadline']); ?></p>
                </div>
                
                <div class="grade-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Student Info -->
                    <div class="student-info">
                        <h5 class="mb-3">Informasi Siswa</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Nama:</strong> <?php echo htmlspecialchars($submission['nama_lengkap']); ?></p>
                                <p class="mb-1"><strong>Kelas:</strong> <?php echo htmlspecialchars($submission['kelas']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Jurusan:</strong> 
                                    <span class="badge bg-<?php echo getJurusanColor($submission['jurusan']); ?>">
                                        <?php echo htmlspecialchars($submission['jurusan']); ?>
                                    </span>
                                </p>
                                <p class="mb-1"><strong>Status:</strong> 
                                    <?php echo getStatusBadge($submission['status']); ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Task Info -->
                    <div class="task-info">
                        <h5 class="mb-3">Deskripsi Tugas</h5>
                        <p><?php echo nl2br(htmlspecialchars($submission['deskripsi'])); ?></p>
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Dibuat oleh:</strong> <?php echo htmlspecialchars($submission['created_by']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Target:</strong> 
                                    <?php echo $submission['jurusan_target'] == 'SEMUA' ? 'Semua Jurusan' : htmlspecialchars($submission['jurusan_target']); ?>, 
                                    <?php echo $submission['target_kelas'] == 'SEMUA' ? 'Semua Kelas' : htmlspecialchars($submission['target_kelas']); ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- File Preview -->
                    <?php if (!empty($submission['file_tugas'])): ?>
                        <div class="file-preview">
                            <div class="file-info">
                                <i class="bi <?php echo getFileIcon($submission['file_tugas']); ?>"></i>
                                <div>
                                    <div class="fw-bold"><?php echo htmlspecialchars($submission['file_tugas']); ?></div>
                                    <div class="text-muted">
                                        Dikumpulkan: <?php echo formatTanggal($submission['waktu_pengumpulan']); ?>
                                    </div>
                                </div>
                            </div>
                            <a href="<?php echo generateDownloadLink($submission['file_tugas'], true); ?>" 
                               class="btn btn-primary" target="_blank">
                                <i class="bi bi-download me-1"></i> Download
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            Siswa belum mengumpulkan file tugas
                        </div>
                    <?php endif; ?>

                    <!-- Grading Form -->
                    <form method="POST" action="" id="gradingForm">
                        <div class="grade-input-group">
                            <label for="nilai" class="form-label fw-bold">Nilai (0-100)</label>
                            <input type="number" class="form-control grade-input" id="nilai" name="nilai"
                                min="0" max="100" value="<?php echo isset($submission['nilai']) ? htmlspecialchars($submission['nilai']) : ''; ?>" required>
                            <span class="grade-suffix">/ 100</span>
                            
                            <div class="grade-indicators">
                                <div class="grade-indicator excellent">90-100<br>Sangat Baik</div>
                                <div class="grade-indicator good">80-89<br>Baik</div>
                                <div class="grade-indicator sufficient">70-79<br>Cukup</div>
                                <div class="grade-indicator insufficient">60-69<br>Kurang</div>
                                <div class="grade-indicator poor">0-59<br>Sangat Kurang</div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="feedback" class="form-label fw-bold">Feedback / Komentar</label>
                            <textarea class="form-control" id="feedback" name="feedback" rows="5"
                                placeholder="Berikan feedback atau komentar untuk siswa..."><?php
                                echo htmlspecialchars($submission['keterangan'] ?? '');
                                ?></textarea>
                            <div class="form-text">Feedback akan dilihat oleh siswa</div>
                        </div>

                        <!-- Quick Feedback Templates -->
                        <div class="feedback-templates">
                            <h6 class="mb-2">Template Feedback Cepat:</h6>
                            <div class="d-flex flex-wrap">
                                <button type="button" class="btn btn-outline-secondary template-btn" onclick="setFeedback('Tugas sudah baik, pertahankan!')">
                                    Bagus
                                </button>
                                <button type="button" class="btn btn-outline-secondary template-btn" onclick="setFeedback('Perlu perbaikan pada beberapa bagian')">
                                    Perbaiki
                                </button>
                                <button type="button" class="btn btn-outline-secondary template-btn" onclick="setFeedback('Kerja keras, hasilnya memuaskan!')">
                                    Puas
                                </button>
                                <button type="button" class="btn btn-outline-secondary template-btn" onclick="setFeedback('Tepat waktu, kualitas baik')">
                                    Tepat Waktu
                                </button>
                                <button type="button" class="btn btn-outline-secondary template-btn" onclick="setFeedback('Tugas lengkap dan sesuai dengan instruksi')">
                                    Lengkap
                                </button>
                                <button type="button" class="btn btn-outline-secondary template-btn" onclick="setFeedback('Perlu lebih banyak effort dan perhatian pada detail')">
                                    Perlu Effort
                                </button>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <button type="submit" class="btn btn-success" onclick="return confirm('Apakah Anda yakin ingin menyimpan nilai ini?')">
                                <i class="bi bi-check-circle me-2"></i>Simpan Nilai
                            </button>
                            <button type="reset" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-clockwise me-2"></i>Reset
                            </button>
                            <a href="submissions.php?tugas_id=<?php echo $submission['tugas_id']; ?>" class="btn btn-outline-danger">
                                <i class="bi bi-x-circle me-2"></i>Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Grading Guidelines -->
            <div class="grading-guidelines mb-4">
                <h5 class="mb-3">
                    <i class="bi bi-clipboard-check me-2"></i>Pedoman Penilaian
                </h5>
                
                <div class="guideline-item">
                    <div class="guideline-range text-success">90-100 (Sangat Baik)</div>
                    <div class="guideline-desc">Tugas lengkap, kualitas excellent, melebihi ekspektasi</div>
                </div>
                
                <div class="guideline-item">
                    <div class="guideline-range text-primary">80-89 (Baik)</div>
                    <div class="guideline-desc">Tugas lengkap, kualitas baik, memenuhi semua kriteria</div>
                </div>
                
                <div class="guideline-item">
                    <div class="guideline-range text-warning">70-79 (Cukup)</div>
                    <div class="guideline-desc">Tugas cukup lengkap, memenuhi sebagian kriteria</div>
                </div>
                
                <div class="guideline-item">
                    <div class="guideline-range text-info">60-69 (Kurang)</div>
                    <div class="guideline-desc">Tugas kurang lengkap, banyak kesalahan</div>
                </div>
                
                <div class="guideline-item">
                    <div class="guideline-range text-danger">0-59 (Sangat Kurang)</div>
                    <div class="guideline-desc">Tugas tidak lengkap atau tidak sesuai</div>
                </div>
            </div>

            <!-- Recent Grades -->
            <div class="recent-grades">
                <h5 class="mb-3">
                    <i class="bi bi-graph-up me-2"></i>Nilai Terakhir Siswa
                </h5>
                
                <?php
                $stmt = $pdo->prepare("SELECT pt.nilai, t.judul_tugas, pt.waktu_pengumpulan 
                                      FROM pengumpulan_tugas pt 
                                      JOIN tugas t ON pt.id_tugas = t.id 
                                      WHERE pt.id_user = ? 
                                      AND pt.nilai IS NOT NULL 
                                      AND pt.id != ? 
                                      ORDER BY pt.waktu_pengumpulan DESC 
                                      LIMIT 5");
                $stmt->execute([$submission['id_user'], $submission_id]);
                $recent_grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>

                <?php if (empty($recent_grades)): ?>
                    <p class="text-muted mb-0">Belum ada nilai sebelumnya</p>
                <?php else: ?>
                    <?php foreach ($recent_grades as $grade): ?>
                        <?php
                            $badgeColor = getGradeBadgeColor($grade['nilai']);
                        ?>
                        <div class="recent-grade-item">
                            <div>
                                <div class="recent-grade-title"><?php echo htmlspecialchars($grade['judul_tugas']); ?></div>
                                <div class="recent-grade-date"><?php echo formatTanggal($grade['waktu_pengumpulan']); ?></div>
                            </div>
                            <span class="recent-grade-value bg-<?php echo $badgeColor; ?>">
                                <?php echo htmlspecialchars($grade['nilai']); ?>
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
            return false;
        }
        return true;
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

    // Highlight grade indicators based on input value
    document.getElementById('nilai').addEventListener('input', function() {
        const value = parseInt(this.value);
        const indicators = document.querySelectorAll('.grade-indicator');
        
        // Reset all indicators
        indicators.forEach(indicator => {
            indicator.style.transform = 'scale(1)';
            indicator.style.boxShadow = 'none';
        });
        
        // Highlight appropriate indicator
        if (value >= 90 && value <= 100) {
            indicators[0].style.transform = 'scale(1.05)';
            indicators[0].style.boxShadow = '0 4px 8px rgba(40, 167, 69, 0.3)';
        } else if (value >= 80 && value <= 89) {
            indicators[1].style.transform = 'scale(1.05)';
            indicators[1].style.boxShadow = '0 4px 8px rgba(0, 123, 255, 0.3)';
        } else if (value >= 70 && value <= 79) {
            indicators[2].style.transform = 'scale(1.05)';
            indicators[2].style.boxShadow = '0 4px 8px rgba(255, 193, 7, 0.3)';
        } else if (value >= 60 && value <= 69) {
            indicators[3].style.transform = 'scale(1.05)';
            indicators[3].style.boxShadow = '0 4px 8px rgba(23, 162, 184, 0.3)';
        } else if (value >= 0 && value <= 59) {
            indicators[4].style.transform = 'scale(1.05)';
            indicators[4].style.boxShadow = '0 4px 8px rgba(220, 53, 69, 0.3)';
        }
    });
</script>

<?php include '../includes/footer.php'; ?>