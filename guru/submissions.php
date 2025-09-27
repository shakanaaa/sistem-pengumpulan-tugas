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

// Get tugas ID from URL
 $tugas_id = isset($_GET['tugas_id']) ? (int)$_GET['tugas_id'] : 0;

if ($tugas_id <= 0) {
    $_SESSION['error'] = "ID tugas tidak valid!";
    redirect('guru_nilai_tugas.php');
}

// Get task details
 $stmt = $pdo->prepare("SELECT * FROM tugas WHERE id = ?");
 $stmt->execute([$tugas_id]);
 $tugas = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tugas) {
    $_SESSION['error'] = "Tugas tidak ditemukan!";
    redirect('guru_nilai_tugas.php');
}

// Check if teacher has access to this task
 $has_access = ($tugas['created_by'] == $guru_username || $tugas['jurusan_target'] == $guru_jurusan || $tugas['jurusan_target'] == 'SEMUA');

if (!$has_access) {
    $_SESSION['error'] = "Anda tidak memiliki akses ke tugas ini!";
    redirect('guru_nilai_tugas.php');
}

// Get submissions for this task
 $stmt = $pdo->prepare("SELECT pt.*, u.nama_lengkap, u.kelas, u.jurusan 
                       FROM pengumpulan_tugas pt 
                       JOIN users u ON pt.id_user = u.id 
                       WHERE pt.id_tugas = ? 
                       ORDER BY pt.waktu_pengumpulan DESC");
 $stmt->execute([$tugas_id]);
 $submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<style>
    .submission-card {
        border-radius: 1rem;
        border: none;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
        margin-bottom: 1.5rem;
        overflow: hidden;
    }

    .submission-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }

    .submission-header {
        padding: 1.25rem;
        border-bottom: 1px solid #f0f0f0;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    }

    .submission-body {
        padding: 1.25rem;
    }

    .status-badge {
        font-size: 0.75rem;
        padding: 0.35rem 0.65rem;
        border-radius: 0.5rem;
        font-weight: 600;
    }

    .grade-badge {
        font-size: 1.25rem;
        font-weight: bold;
        padding: 0.5rem 1rem;
        border-radius: 0.75rem;
        min-width: 80px;
        text-align: center;
    }

    .task-info {
        background: white;
        border-radius: 1rem;
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
    }

    .empty-state {
        text-align: center;
        padding: 3rem;
    }

    .empty-state i {
        font-size: 4rem;
        color: #dee2e6;
        margin-bottom: 1rem;
    }

    .file-preview {
        background: #f8f9fa;
        border-radius: 0.5rem;
        padding: 1rem;
        margin-top: 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .file-info {
        display: flex;
        align-items: center;
    }

    .file-info i {
        font-size: 2rem;
        margin-right: 1rem;
        color: #6c757d;
    }
</style>

<div class="container-fluid">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">Pengumpulan Tugas</h2>
            <p class="text-muted mb-0">Daftar pengumpulan untuk tugas: <?php echo htmlspecialchars($tugas['judul_tugas']); ?></p>
        </div>
        <div>
            <a href="guru_nilai_tugas.php" class="btn btn-outline-secondary me-2">
                <i class="bi bi-arrow-left me-2"></i>Kembali
            </a>
            <a href="guru_detail_tugas.php?id=<?php echo $tugas_id; ?>" class="btn btn-primary">
                <i class="bi bi-info-circle me-2"></i>Detail Tugas
            </a>
        </div>
    </div>

    <!-- Task Info -->
    <div class="task-info">
        <div class="row">
            <div class="col-md-8">
                <h5><?php echo htmlspecialchars($tugas['judul_tugas']); ?></h5>
                <p class="text-muted"><?php echo nl2br(htmlspecialchars($tugas['deskripsi'])); ?></p>
                <div class="d-flex flex-wrap gap-3 mt-3">
                    <div>
                        <small class="text-muted d-block">Deadline</small>
                        <strong><?php echo formatTanggal($tugas['deadline']); ?></strong>
                    </div>
                    <div>
                        <small class="text-muted d-block">Target Jurusan</small>
                        <strong><?php echo $tugas['jurusan_target'] == 'SEMUA' ? 'Semua Jurusan' : htmlspecialchars($tugas['jurusan_target']); ?></strong>
                    </div>
                    <div>
                        <small class="text-muted d-block">Target Kelas</small>
                        <strong><?php echo $tugas['kelas'] == 'SEMUA' ? 'Semua Kelas' : htmlspecialchars($tugas['kelas']); ?></strong>
                    </div>
                </div>
            </div>
            <div class="col-md-4 text-end">
                <div class="d-flex flex-column align-items-end">
                    <?php
                    $total_submitted = 0;
                    $total_graded = 0;
                    foreach ($submissions as $submission) {
                        if ($submission['status'] != 'BELUM_DIKUMPULKAN') {
                            $total_submitted++;
                        }
                        if ($submission['status'] == 'DINILAI') {
                            $total_graded++;
                        }
                    }
                    ?>
                    <div class="mb-2">
                        <span class="badge bg-primary fs-6"><?php echo $total_submitted; ?> Pengumpulan</span>
                    </div>
                    <div>
                        <span class="badge bg-success fs-6"><?php echo $total_graded; ?> Dinilai</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Submissions List -->
    <?php if (!empty($submissions)): ?>
        <div class="row">
            <?php foreach ($submissions as $submission): ?>
                <div class="col-lg-6">
                    <div class="submission-card">
                        <div class="submission-header">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="mb-1"><?php echo htmlspecialchars($submission['nama_lengkap']); ?></h5>
                                    <div class="d-flex gap-3">
                                        <span class="text-muted small">
                                            <i class="bi bi-building me-1"></i><?php echo htmlspecialchars($submission['jurusan']); ?>
                                        </span>
                                        <span class="text-muted small">
                                            <i class="bi bi-mortarboard me-1"></i><?php echo htmlspecialchars($submission['kelas']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <?php if ($submission['status'] == 'BELUM_DIKUMPULKAN'): ?>
                                        <span class="badge bg-secondary status-badge">Belum Dikumpulkan</span>
                                    <?php elseif ($submission['status'] == 'DIKUMPULKAN'): ?>
                                        <span class="badge bg-warning status-badge">Menunggu Penilaian</span>
                                    <?php else: ?>
                                        <span class="badge bg-success status-badge">Sudah Dinilai</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="submission-body">
                            <div class="row align-items-center">
                                <div class="col-8">
                                    <?php if ($submission['status'] != 'BELUM_DIKUMPULKAN'): ?>
                                        <div class="file-preview">
                                            <div class="file-info">
                                                <i class="bi bi-file-earmark-text"></i>
                                                <div>
                                                    <div class="fw-semibold"><?php echo htmlspecialchars($submission['file_tugas']); ?></div>
                                                    <small class="text-muted">
                                                        Dikumpulkan: <?php echo formatTanggal($submission['waktu_pengumpulan']); ?>
                                                    </small>
                                                </div>
                                            </div>
                                            <a href="<?php echo generateDownloadLink($submission['file_tugas'], true); ?>" 
                                               class="btn btn-sm btn-primary" target="_blank">
                                                <i class="bi bi-download"></i>
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted mb-0">Siswa belum mengumpulkan tugas</p>
                                    <?php endif; ?>
                                </div>
                                <div class="col-4 text-end">
                                    <?php if ($submission['status'] == 'DINILAI'): ?>
                                        <div class="grade-badge bg-success text-white">
                                            <?php echo $submission['nilai']; ?>
                                        </div>
                                        <small class="text-muted d-block mt-1">Nilai</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if ($submission['status'] == 'DIKUMPULKAN'): ?>
                                <div class="d-flex gap-2 mt-3">
                                    <a href="grade_submission.php?id=<?php echo $submission['id']; ?>" class="btn btn-warning btn-sm">
                                        <i class="bi bi-pencil-square me-1"></i> Beri Nilai
                                    </a>
                                </div>
                            <?php elseif ($submission['status'] == 'DINILAI'): ?>
                                <div class="d-flex gap-2 mt-3">
                                    <a href="grade_submission.php?id=<?php echo $submission['id']; ?>" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-pencil me-1"></i> Edit Nilai
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <h4>Belum ada pengumpulan</h4>
            <p class="text-muted">Belum ada siswa yang mengumpulkan tugas ini.</p>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>