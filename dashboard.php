<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

require_once 'config/database.php';

// Get user info
 $user_id = $_SESSION['user_id'] ?? null;
 $role    = $_SESSION['role'] ?? 'guest';
 $nama    = $_SESSION['nama_lengkap'] ?? 'Pengguna';

// Pastikan jurusan & kelas ada (default jika tidak ada)
 $jurusan = $_SESSION['jurusan'] ?? 'SEMUA';
 $kelas   = $_SESSION['kelas'] ?? '-';

// Get statistics dengan join table users dan tugas untuk filter kelas
 $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tugas 
                       WHERE (jurusan_target = ? OR jurusan_target = 'SEMUA') 
                       AND (kelas = ? OR kelas = 'SEMUA')");
 $stmt->execute([$jurusan, $kelas]);
 $total_tugas = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

 $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.status = 'DIKUMPULKAN'");
 $stmt->execute([$user_id]);
 $terkumpul = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

 $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.status = 'DINILAI'");
 $stmt->execute([$user_id]);
 $dinilai = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Get average grade
 $stmt = $pdo->prepare("SELECT AVG(nilai) as avg_nilai FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.nilai IS NOT NULL");
 $stmt->execute([$user_id]);
 $avg_nilai = round($stmt->fetch(PDO::FETCH_ASSOC)['avg_nilai'] ?? 0);

// Get urgent tasks (deadline within 3 days) dengan filter kelas
 $stmt = $pdo->prepare("SELECT t.*, pt.status 
                       FROM tugas t 
                       LEFT JOIN pengumpulan_tugas pt ON t.id = pt.id_tugas AND pt.id_user = ? 
                       WHERE (t.jurusan_target = ? OR t.jurusan_target = 'SEMUA') 
                       AND (t.kelas = ? OR t.kelas = 'SEMUA')
                       AND t.deadline > NOW() 
                       AND t.deadline <= DATE_ADD(NOW(), INTERVAL 3 DAY) 
                       AND (pt.status IS NULL OR pt.status = 'BELUM_DIKUMPULKAN')
                       ORDER BY t.deadline ASC");
 $stmt->execute([$user_id, $jurusan, $kelas]);
 $urgent_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent tasks dengan filter kelas
 $stmt = $pdo->prepare("SELECT t.*, pt.status, pt.nilai 
                       FROM tugas t 
                       LEFT JOIN pengumpulan_tugas pt ON t.id = pt.id_tugas AND pt.id_user = ? 
                       WHERE (t.jurusan_target = ? OR t.jurusan_target = 'SEMUA') 
                       AND (t.kelas = ? OR t.kelas = 'SEMUA')
                       ORDER BY t.deadline DESC 
                       LIMIT 5");
 $stmt->execute([$user_id, $jurusan, $kelas]);
 $recent_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all tasks count for "Lihat Semua" button dengan filter kelas
 $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tugas t 
                       LEFT JOIN pengumpulan_tugas pt ON t.id = pt.id_tugas AND pt.id_user = ? 
                       WHERE (t.jurusan_target = ? OR t.jurusan_target = 'SEMUA') 
                       AND (t.kelas = ? OR t.kelas = 'SEMUA')");
 $stmt->execute([$user_id, $jurusan, $kelas]);
 $all_tasks_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Get upcoming deadlines dengan filter kelas
 $stmt = $pdo->prepare("SELECT t.*, pt.status 
                       FROM tugas t 
                       LEFT JOIN pengumpulan_tugas pt ON t.id = pt.id_tugas AND pt.id_user = ? 
                       WHERE (t.jurusan_target = ? OR t.jurusan_target = 'SEMUA') 
                       AND (t.kelas = ? OR t.kelas = 'SEMUA')
                       AND t.deadline > NOW() 
                       AND (pt.status IS NULL OR pt.status = 'BELUM_DIKUMPULKAN')
                       ORDER BY t.deadline ASC 
                       LIMIT 4");
 $stmt->execute([$user_id, $jurusan, $kelas]);
 $upcoming_deadlines = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent activities
 $stmt = $pdo->prepare("SELECT 'submit' as type, t.judul_tugas, pt.waktu_pengumpulan as waktu 
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? 
                       UNION ALL
                       SELECT 'graded' as type, t.judul_tugas, pt.waktu_pengumpulan as waktu 
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.status = 'DINILAI' 
                       ORDER BY waktu DESC 
                       LIMIT 5");
 $stmt->execute([$user_id, $user_id]);
 $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get portfolio statistics
 $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.status = 'DINILAI'");
 $stmt->execute([$user_id]);
 $graded_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

 $stmt = $pdo->prepare("SELECT AVG(nilai) as avg_nilai FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.nilai IS NOT NULL");
 $stmt->execute([$user_id]);
 $portfolio_avg = $stmt->fetch(PDO::FETCH_ASSOC)['avg_nilai'] ?? 0;

// Check for new tasks (tasks created in the last 7 days) dengan filter kelas
 $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tugas 
                       WHERE (jurusan_target = ? OR jurusan_target = 'SEMUA') 
                       AND (kelas = ? OR kelas = 'SEMUA')
                       AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
 $stmt->execute([$jurusan, $kelas]);
 $new_tasks_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Get student class info for display
 $stmt = $pdo->prepare("SELECT kelas FROM users WHERE id = ?");
 $stmt->execute([$user_id]);
 $student_data = $stmt->fetch(PDO::FETCH_ASSOC);
 $student_kelas = $student_data['kelas'] ?? '-';

include 'includes/header.php';
?>

<style>
    /* Responsive styles */
    :root {
        --card-radius: 0.75rem;
        --card-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        --card-hover-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        --transition: all 0.3s ease;
    }

    .card {
        border-radius: var(--card-radius);
        box-shadow: var(--card-shadow);
        transition: var(--transition);
        border: none;
        height: 100%;
    }

    .card:hover {
        box-shadow: var(--card-hover-shadow);
    }

    .card-header {
        background-color: transparent;
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        padding: 1rem 1.25rem;
    }

    .card-body {
        padding: 1.25rem;
    }

    .stat-card {
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
        padding: 1.5rem;
        height: 100%;
    }

    .stat-card .icon {
        font-size: 2.5rem;
        margin-bottom: 1rem;
        opacity: 0.8;
    }

    .stat-card .value {
        font-size: 1.75rem;
        font-weight: bold;
        margin-bottom: 0.5rem;
    }

    .stat-card .label {
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        opacity: 0.8;
    }

    .border-left-primary {
        border-left: 0.25rem solid #4e73df !important;
    }

    .border-left-success {
        border-left: 0.25rem solid #1cc88a !important;
    }

    .border-left-info {
        border-left: 0.25rem solid #36b9cc !important;
    }

    .border-left-warning {
        border-left: 0.25rem solid #f6c23e !important;
    }

    .bg-gradient-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .timeline {
        position: relative;
        padding-left: 30px;
    }

    .timeline::before {
        content: '';
        position: absolute;
        left: 10px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #e9ecef;
    }

    .timeline-item {
        position: relative;
        padding-bottom: 20px;
    }

    .timeline-marker {
        position: absolute;
        left: -30px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: white;
        border: 2px solid #e9ecef;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .timeline-marker i {
        font-size: 12px;
    }

    .task-item {
        padding: 0.75rem;
        border-radius: 0.5rem;
        margin-bottom: 0.75rem;
        transition: var(--transition);
    }

    .task-item:hover {
        background-color: #f8f9fa;
        transform: translateX(5px);
    }

    .btn {
        border-radius: 0.375rem;
        font-weight: 500;
        padding: 0.375rem 0.75rem;
        transition: var(--transition);
    }

    .btn:hover {
        transform: translateY(-2px);
    }

    .progress {
        height: 0.5rem;
        border-radius: 0.25rem;
        background-color: #e9ecef;
    }

    .progress-bar {
        border-radius: 0.25rem;
    }

    .badge {
        padding: 0.35em 0.65em;
        font-weight: 500;
        border-radius: 0.25rem;
    }

    .table {
        font-size: 0.875rem;
    }

    .table th {
        border-top: none;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.05em;
        color: #6c757d;
    }

    .alert-new-task {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 1050;
        max-width: 350px;
        border-radius: var(--card-radius);
        box-shadow: var(--card-hover-shadow);
        animation: slideIn 0.5s ease-out;
    }

    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes pulse {
        0% {
            box-shadow: 0 0 0 0 rgba(231, 76, 60, 0.7);
        }
        70% {
            box-shadow: 0 0 0 10px rgba(231, 76, 60, 0);
        }
        100% {
            box-shadow: 0 0 0 0 rgba(231, 76, 60, 0);
        }
    }

    .urgent-badge {
        animation: pulse 2s infinite;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .card-body {
            padding: 1rem;
        }
        
        .card-header {
            padding: 0.75rem 1rem;
        }
        
        .stat-card {
            padding: 1rem;
        }
        
        .stat-card .icon {
            font-size: 2rem;
        }
        
        .stat-card .value {
            font-size: 1.5rem;
        }
        
        h1, h2, h3, h4, h5, h6 {
            font-size: 1.25rem;
        }
        
        .display-5 {
            font-size: 1.75rem;
        }
        
        .table {
            font-size: 0.75rem;
        }
        
        .btn {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
        }
        
        .badge {
            font-size: 0.625rem;
        }
    }
</style>

<!-- Alert for new tasks -->
<?php if ($new_tasks_count > 0): ?>
<div class="alert alert-warning alert-dismissible fade show alert-new-task" role="alert">
    <div class="d-flex">
        <div class="me-3">
            <i class="bi bi-exclamation-circle-fill fs-4"></i>
        </div>
        <div>
            <h5 class="alert-heading">Tugas Baru Tersedia!</h5>
            <p class="mb-1">Ada <?php echo $new_tasks_count; ?> tugas baru untuk jurusan <?php echo htmlspecialchars($jurusan); ?> dan kelas <?php echo htmlspecialchars($student_kelas); ?> dalam 7 hari terakhir.</p>
            <a href="tugas.php" class="btn btn-sm btn-warning">Lihat Tugas</a>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
</div>
<?php endif; ?>

<!-- Welcome Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-gradient-primary text-white border-0 shadow-lg">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-5 fw-bold mb-2">Selamat Datang, <?php echo htmlspecialchars($nama); ?>!</h1>
                        <p class="lead mb-0 opacity-75">
                            <span class="badge bg-white text-primary me-2"><?php echo htmlspecialchars($jurusan); ?></span>
                            <span class="badge bg-white text-primary"><?php echo htmlspecialchars($student_kelas); ?></span>
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <div class="d-flex align-items-center justify-content-md-end mt-3 mt-md-0">
                            <div class="text-center me-3">
                                <div class="h3 mb-0"><?php echo $avg_nilai; ?></div>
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

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100">
            <div class="card-body stat-card">
                <i class="bi bi-journal-text text-primary icon"></i>
                <div class="value text-gray-800"><?php echo $total_tugas; ?></div>
                <div class="text-primary text-uppercase label">Total Tugas</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100">
            <div class="card-body stat-card">
                <i class="bi bi-check-circle text-success icon"></i>
                <div class="value text-gray-800"><?php echo $terkumpul; ?></div>
                <div class="text-success text-uppercase label">Terkumpul</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100">
            <div class="card-body stat-card">
                <i class="bi bi-award text-info icon"></i>
                <div class="value text-gray-800"><?php echo $dinilai; ?></div>
                <div class="text-info text-uppercase label">Dinilai</div>
                <div class="w-100 mt-2">
                    <div class="progress progress-sm">
                        <div class="progress-bar bg-info" role="progressbar"
                            style="width: <?php echo $terkumpul > 0 ? ($dinilai / $terkumpul) * 100 : 0; ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100">
            <div class="card-body stat-card">
                <i class="bi bi-exclamation-triangle text-warning icon <?php echo count($urgent_tasks) > 0 ? 'urgent-badge' : ''; ?>"></i>
                <div class="value text-gray-800"><?php echo count($urgent_tasks); ?></div>
                <div class="text-warning text-uppercase label">Mendesak</div>
            </div>
        </div>
    </div>
</div>

<!-- Progress Overview -->
<div class="row mb-4">
    <div class="col-xl-8 col-lg-7">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Progress Pembelajaran</h6>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <h6 class="small font-weight-bold">Progress Keseluruhan</h6>
                    <div class="progress mb-2" style="height: 20px;">
                        <div class="progress-bar bg-success" role="progressbar"
                            style="width: <?php echo $total_tugas > 0 ? ($terkumpul / $total_tugas) * 100 : 0; ?>%"
                            aria-valuenow="<?php echo $total_tugas > 0 ? ($terkumpul / $total_tugas) * 100 : 0; ?>"
                            aria-valuemin="0" aria-valuemax="100">
                            <?php echo $total_tugas > 0 ? round(($terkumpul / $total_tugas) * 100) : 0; ?>%
                        </div>
                    </div>
                    <small class="text-muted"><?php echo $terkumpul; ?> dari <?php echo $total_tugas; ?> tugas sudah dikumpulkan</small>
                </div>

                <div class="mb-4">
                    <h6 class="small font-weight-bold">Tugas Dinilai</h6>
                    <div class="progress mb-2" style="height: 20px;">
                        <div class="progress-bar bg-info" role="progressbar"
                            style="width: <?php echo $terkumpul > 0 ? ($dinilai / $terkumpul) * 100 : 0; ?>%"
                            aria-valuenow="<?php echo $terkumpul > 0 ? ($dinilai / $terkumpul) * 100 : 0; ?>"
                            aria-valuemin="0" aria-valuemax="100">
                            <?php echo $terkumpul > 0 ? round(($dinilai / $terkumpul) * 100) : 0; ?>%
                        </div>
                    </div>
                    <small class="text-muted"><?php echo $dinilai; ?> dari <?php echo $terkumpul; ?> tugas sudah dinilai</small>
                </div>

                <div class="text-center mt-4">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="h3 text-primary mb-0"><?php echo $total_tugas; ?></div>
                            <div class="small text-muted">Total Tugas</div>
                        </div>
                        <div class="col-md-4">
                            <div class="h3 text-success mb-0"><?php echo $terkumpul; ?></div>
                            <div class="small text-muted">Terkumpul</div>
                        </div>
                        <div class="col-md-4">
                            <div class="h3 text-info mb-0"><?php echo $dinilai; ?></div>
                            <div class="small text-muted">Dinilai</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="col-xl-4 col-lg-5">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Aktivitas Terkini</h6>
            </div>
            <div class="card-body">
                <?php if (empty($activities)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-activity text-muted" style="font-size: 2rem;"></i>
                        <p class="text-muted mt-2">Belum ada aktivitas</p>
                    </div>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($activities as $activity): ?>
                            <div class="timeline-item mb-3">
                                <div class="timeline-marker">
                                    <i class="bi <?php echo $activity['type'] == 'submit' ? 'bi-cloud-upload text-primary' : 'bi-award text-success'; ?>"></i>
                                </div>
                                <div class="timeline-content">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($activity['judul_tugas']); ?></h6>
                                    <small class="text-muted">
                                        <?php echo $activity['type'] == 'submit' ? 'Dikumpulkan' : 'Dinilai'; ?> -
                                        <?php echo formatTanggal($activity['waktu']); ?>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tasks Section -->
<div class="row">
    <!-- Urgent Tasks -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-danger">
                    <i class="bi bi-exclamation-triangle me-2"></i>Tugas Mendesak
                </h6>
                <a href="tugas.php" class="btn btn-sm btn-danger">Lihat Semua</a>
            </div>
            <div class="card-body">
                <?php if (empty($urgent_tasks)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-check-circle text-success" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">Tidak ada tugas mendesak</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($urgent_tasks as $task): ?>
                            <div class="list-group-item px-0 border-bottom task-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($task['judul_tugas']); ?></h6>
                                        <small class="text-danger">
                                            <i class="bi bi-clock-history me-1"></i>
                                            <?php echo formatTanggal($task['deadline']); ?>
                                        </small>
                                    </div>
                                    <div class="ms-3">
                                        <?php echo getStatusBadge($task['status'] ?? 'BELUM_DIKUMPULKAN'); ?>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <a href="detail_tugas.php?id=<?php echo $task['id']; ?>" class="btn btn-sm btn-danger">
                                        <i class="bi bi-lightning me-1"></i>Kerjakan Sekarang
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Portfolio Card -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-award me-2"></i>Portofolio Saya
                </h6>
                <a href="portofolio.php" class="btn btn-sm btn-primary">Lihat Semua</a>
            </div>
            <div class="card-body">
                <?php if ($graded_count > 0): ?>
                    <div class="text-center mb-3">
                        <div class="h2 text-primary mb-0"><?php echo round($portfolio_avg, 1); ?></div>
                        <small class="text-muted">Nilai Rata-rata</small>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Tugas Dinilai</span>
                        <span class="badge bg-success"><?php echo $graded_count; ?></span>
                    </div>

                    <div class="progress mb-3" style="height: 8px;">
                        <div class="progress-bar bg-success" style="width: 100%"></div>
                    </div>

                    <div class="d-grid">
                        <a href="portofolio.php" class="btn btn-primary">
                            <i class="bi bi-eye me-2"></i>Lihat Portofolio Lengkap
                        </a>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">Belum ada tugas dinilai</p>
                        <small class="text-muted">Kerjakan tugas untuk membangun portofolio Anda</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Upcoming Deadlines -->
<div class="row mb-4">
    <div class="col-lg-6 mb-4">
        <div class="card shadow">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-calendar-event me-2"></i>Deadline Mendatang
                </h6>
                <a href="tugas.php" class="btn btn-sm btn-primary">Lihat Semua</a>
            </div>
            <div class="card-body">
                <?php if (empty($upcoming_deadlines)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-calendar-check text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">Tidak ada deadline mendatang</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($upcoming_deadlines as $task): ?>
                            <div class="list-group-item px-0 border-bottom task-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($task['judul_tugas']); ?></h6>
                                        <small class="text-muted">
                                            <i class="bi bi-calendar3 me-1"></i>
                                            <?php echo formatTanggal($task['deadline']); ?>
                                        </small>
                                    </div>
                                    <div>
                                        <?php echo getStatusBadge($task['status'] ?? 'BELUM_DIKUMPULKAN'); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Tasks -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-list-task me-2"></i>Tugas Terbaru
                </h6>
                <?php if ($all_tasks_count > 3): ?>
                    <a href="tugas.php" class="btn btn-sm btn-primary">Lihat Semua Tugas</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($recent_tasks)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                        <h4 class="text-muted mt-3">Belum Ada Tugas</h4>
                        <p class="text-muted">Tugas untuk jurusan <?php echo htmlspecialchars($jurusan); ?> dan kelas <?php echo htmlspecialchars($student_kelas); ?> akan segera tersedia</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Judul Tugas</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th>Nilai</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_tasks as $task): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <i class="bi bi-journal-text text-primary me-2"></i>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($task['judul_tugas']); ?></strong>
                                                    <?php if (isDeadlinePassed($task['deadline'])): ?>
                                                        <span class="badge bg-danger ms-2">Terlambat</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="<?php echo isDeadlinePassed($task['deadline']) ? 'deadline-urgent' : ''; ?>">
                                                <?php echo formatTanggal($task['deadline']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo getStatusBadge($task['status'] ?? 'BELUM_DIKUMPULKAN'); ?></td>
                                        <td>
                                            <?php if ($task['nilai']): ?>
                                                <span class="badge bg-success"><?php echo $task['nilai']; ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($task['status'] == 'BELUM_DIKUMPULKAN' && !isDeadlinePassed($task['deadline'])): ?>
                                                <a href="detail_tugas.php?id=<?php echo $task['id']; ?>" class="btn btn-sm btn-success">
                                                    <i class="bi bi-pencil-square me-1"></i> Kerjakan
                                                </a>
                                            <?php elseif ($task['status'] == 'DIKUMPULKAN'): ?>
                                                <a href="detail_tugas.php?id=<?php echo $task['id']; ?>" class="btn btn-sm btn-info">
                                                    <i class="bi bi-hourglass-split me-1"></i> Menunggu Nilai
                                                </a>
                                            <?php elseif ($task['status'] == 'DINILAI'): ?>
                                                <a href="detail_tugas.php?id=<?php echo $task['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-eye me-1"></i> Lihat Hasil
                                                </a>
                                            <?php elseif (isDeadlinePassed($task['deadline'])): ?>
                                                <button class="btn btn-sm btn-danger" disabled>
                                                    <i class="bi bi-x-circle me-1"></i> Terlambat
                                                </button>
                                            <?php endif; ?>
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

<?php include 'includes/footer.php'; ?>