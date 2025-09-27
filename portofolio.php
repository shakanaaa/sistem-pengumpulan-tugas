<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

require_once 'config/database.php';

// Pastikan session aman
$user_id = $_SESSION['user_id'] ?? null;
$jurusan = $_SESSION['jurusan'] ?? 'SEMUA';
$nama    = $_SESSION['nama_lengkap'] ?? 'Pengguna';

// Get all graded tasks
$stmt = $pdo->prepare("SELECT pt.*, t.judul_tugas, t.deskripsi, t.deadline, t.created_at as tugas_created_at 
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.status = 'DINILAI' 
                       ORDER BY pt.waktu_pengumpulan DESC");
$stmt->execute([$user_id]);
$graded_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get tasks still pending grading
$stmt = $pdo->prepare("SELECT pt.*, t.judul_tugas, t.deadline 
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.status = 'DIKUMPULKAN' 
                       ORDER BY pt.waktu_pengumpulan DESC");
$stmt->execute([$user_id]);
$pending_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$stmt = $pdo->prepare("SELECT AVG(nilai) as avg_nilai, MAX(nilai) as max_nilai, MIN(nilai) as min_nilai, COUNT(*) as total_graded 
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.status = 'DINILAI'");
$stmt->execute([$user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
    'avg_nilai' => 0, 'max_nilai' => 0, 'min_nilai' => 0, 'total_graded' => 0
];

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
$stmt->execute([$user_id]);
$grade_distribution = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<!-- Portfolio Header -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-gradient-info text-white border-0 shadow-lg">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-5 fw-bold mb-2">Portofolio Saya</h1>
                        <p class="lead mb-0 opacity-75">
                            <span class="badge bg-white text-info me-2"><?= htmlspecialchars($nama); ?></span>
                            <span class="badge bg-white text-info"><?= htmlspecialchars($jurusan); ?></span>
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="d-flex align-items-center justify-content-md-end mt-3 mt-md-0">
                            <div class="text-center me-3">
                                <div class="h3 mb-0"><?php echo $stats['avg_nilai'] ? round($stats['avg_nilai'], 1) : 0; ?></div>
                                <small class="opacity-75">Nilai Rata-rata</small>
                            </div>
                            <i class="bi bi-trophy-fill" style="font-size: 3rem; opacity: 0.5;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Overview -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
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

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Nilai Tertinggi</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['max_nilai'] ?: '-'; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-arrow-up-circle fs-2 text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Menunggu Nilai</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($pending_tasks); ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-hourglass-split fs-2 text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Nilai Terendah</div>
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
                                    style="width: <?php echo ($stats['total_graded'] > 0 ? ($grade['count'] / $stats['total_graded']) * 100 : 0); ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Pending Tasks -->
    <div class="col-lg-8 mb-4">
        <div class="card shadow">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-hourglass-split me-2"></i>Menunggu Penilaian
                </h5>
                <span class="badge bg-warning"><?php echo count($pending_tasks); ?></span>
            </div>
            <div class="card-body">
                <?php if (empty($pending_tasks)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-check-circle text-success" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">Semua tugas sudah dinilai</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Tugas</th>
                                    <th>Dikumpulkan</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_tasks as $task): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($task['judul_tugas']); ?></strong>
                                        </td>
                                        <td><?php echo formatTanggal($task['waktu_pengumpulan']); ?></td>
                                        <td><?php echo formatTanggal($task['deadline']); ?></td>
                                        <td>
                                            <span class="badge bg-warning">Menunggu Nilai</span>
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
</div>

<!-- Graded Tasks -->
<div class="row">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-award me-2"></i>Tugas Sudah Dinilai
                </h5>
                <div>
                    <span class="badge bg-success me-2"><?php echo $stats['total_graded']; ?> Tugas</span>
                    <span class="badge bg-info">Rata-rata: <?php echo $stats['avg_nilai'] ? round($stats['avg_nilai'], 1) : 0; ?></span>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($graded_tasks)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                        <h4 class="text-muted mt-3">Belum Ada Tugas Dinilai</h4>
                        <p class="text-muted">Tugas yang sudah Anda kerjakan dan dinilai akan muncul di sini</p>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($graded_tasks as $task): ?>
                            <div class="col-lg-6 col-xl-4 mb-4">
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
                                            <small class="text-muted d-block">Dinilai: <?php echo formatTanggal($task['waktu_pengumpulan']); ?></small>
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
                                            <a href="detail_tugas.php?id=<?php echo $task['id_tugas']; ?>" class="btn btn-outline-primary btn-sm">
                                                <i class="bi bi-eye me-1"></i>Lihat Detail
                                            </a>
                                            <?php if ($task['file_tugas']): ?>
                                                <a href="download.php?file=<?php echo urlencode($task['file_tugas']); ?>"
                                                    class="btn btn-outline-success btn-sm" target="_blank">
                                                    <i class="bi bi-download me-1"></i>Download File
                                                </a>
                                            <?php endif; ?>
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
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        border-color: #17a2b8;
    }

    .bg-gradient-info {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
</style>

<?php include 'includes/footer.php'; ?>