<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

$siswa_id = $_GET['id'] ?? 0;

// Get student data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'siswa'");
$stmt->execute([$siswa_id]);
$siswa = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$siswa) {
    $_SESSION['error'] = "Siswa tidak ditemukan!";
    redirect('kelola_siswa.php');
}

// Get portfolio data
$stmt = $pdo->prepare("SELECT pt.*, t.judul_tugas, t.deadline 
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.status = 'DINILAI' 
                       ORDER BY pt.waktu_pengumpulan DESC");
$stmt->execute([$siswa_id]);
$portfolio = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$stmt = $pdo->prepare("SELECT AVG(nilai) as avg_nilai, MAX(nilai) as max_nilai, MIN(nilai) as min_nilai, COUNT(*) as total_graded 
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.status = 'DINILAI'");
$stmt->execute([$siswa_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Grade distribution
$stmt = $pdo->prepare("SELECT 
                       CASE 
                           WHEN nilai >= 90 THEN 'A'
                           WHEN nilai >= 80 THEN 'B'
                           WHEN nilai >= 70 THEN 'C'
                           WHEN nilai >= 60 THEN 'D'
                           ELSE 'E'
                       END as grade,
                       COUNT(*) as count
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.status = 'DINILAI' 
                       GROUP BY grade 
                       ORDER BY grade DESC");
$stmt->execute([$siswa_id]);
$grade_distribution = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2>
            <i class="bi bi-award me-2"></i>Portofolio Siswa
        </h2>
        <p class="text-muted mb-0">
            <?php echo htmlspecialchars($siswa['nama_lengkap']); ?> - 
            <?php echo $siswa['jurusan']; ?>
        </p>
    </div>
    <div>
        <a href="detail_siswa.php?id=<?php echo $siswa['id']; ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i>Kembali
        </a>
    </div>
</div>

<!-- Statistics Overview -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Dinilai</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_graded']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-award fs-2 text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Nilai Rata-rata</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['avg_nilai'] ? round($stats['avg_nilai'], 1) : '-'; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-graph-up fs-2 text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Nilai Tertinggi</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['max_nilai'] ?: '-'; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-arrow-up-circle fs-2 text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Nilai Terendah</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['min_nilai'] ?: '-'; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-arrow-down-circle fs-2 text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Grade Distribution -->
    <div class="col-lg-4 mb-4">
        <div class="card shadow">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-pie-chart me-2"></i>Distribusi Nilai
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($grade_distribution)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-graph-down text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">Belum ada data nilai</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($grade_distribution as $grade): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold">Nilai <?php echo $grade['grade']; ?></span>
                                <span class="badge bg-<?php echo getGradeColor($grade['grade']); ?>"><?php echo $grade['count']; ?></span>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-<?php echo getGradeColor($grade['grade']); ?>" 
                                     style="width: <?php echo ($grade['count'] / $stats['total_graded']) * 100; ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Portfolio Items -->
    <div class="col-lg-8 mb-4">
        <div class="card shadow">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-file-earmark-check me-2"></i>Tugas Dinilai
                </h5>
                <div>
                    <span class="badge bg-success me-2"><?php echo $stats['total_graded']; ?> Tugas</span>
                    <span class="badge bg-info">Rata-rata: <?php echo $stats['avg_nilai'] ? round($stats['avg_nilai'], 1) : 0; ?></span>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($portfolio)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                        <h4 class="text-muted mt-3">Belum Ada Tugas Dinilai</h4>
                        <p class="text-muted">Tugas yang sudah dikerjakan dan dinilai akan muncul di sini</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($portfolio as $task): ?>
                            <div class="col-lg-6 mb-4">
                                <div class="card h-100 task-card">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($task['judul_tugas']); ?></h6>
                                                <small class="text-muted">
                                                    <i class="bi bi-calendar3 me-1"></i>
                                                    <?php echo formatTanggal($task['deadline']); ?>
                                                </small>
                                            </div>
                                            <span class="badge bg-success fs-6"><?php echo $task['nilai']; ?></span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <span class="badge bg-<?php echo getGradeBadgeColor($task['nilai']); ?>">
                                                <?php echo getGradeLabel($task['nilai']); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <small class="text-muted d-block">Dikumpulkan: <?php echo formatTanggal($task['waktu_pengumpulan']); ?></small>
                                        </div>
                                        
                                        <?php if ($task['keterangan']): ?>
                                        <div class="mb-3">
                                            <h6 class="text-muted mb-1">Feedback:</h6>
                                            <div class="bg-light p-2 rounded small">
                                                <?php echo htmlspecialchars(substr($task['keterangan'], 0, 100)) . '...'; ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <div class="d-grid gap-2">
                                            <a href="../download.php?file=<?php echo urlencode($task['file_tugas']); ?>" 
                                               class="btn btn-outline-success btn-sm" target="_blank">
                                                <i class="bi bi-download me-1"></i>Download File
                                            </a>
                                            <a href="detail_pengumpulan.php?id=<?php echo $task['id']; ?>" 
                                               class="btn btn-outline-primary btn-sm">
                                                <i class="bi bi-eye me-1"></i>Detail
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.task-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: 2px solid transparent;
}

.task-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    border-color: #17a2b8;
}
</style>

<?php 
// Helper functions
// function getGradeColor($grade) {
//     $colors = [
//         'A' => 'success',
//         'B' => 'primary',
//         'C' => 'info',
//         'D' => 'warning',
//         'E' => 'danger'
//     ];
//     return $colors[$grade] ?? 'secondary';
// }

// function getGradeBadgeColor($nilai) {
//     if ($nilai >= 90) return 'success';
//     if ($nilai >= 80) return 'primary';
//     if ($nilai >= 70) return 'info';
//     if ($nilai >= 60) return 'warning';
//     return 'danger';
// }

// function getGradeLabel($nilai) {
//     if ($nilai >= 90) return 'A (Sangat Baik)';
//     if ($nilai >= 80) return 'B (Baik)';
//     if ($nilai >= 70) return 'C (Cukup)';
//     if ($nilai >= 60) return 'D (Kurang)';
//     return 'E (Sangat Kurang)';
// }

include '../includes/footer.php'; 
?>