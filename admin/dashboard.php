<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'siswa'");
$total_siswa = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM tugas");
$total_tugas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM pengumpulan_tugas WHERE status = 'DIKUMPULKAN'");
$pending = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM pengumpulan_tugas WHERE status = 'DINILAI'");
$graded = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get alumni statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM alumni");
$total_alumni = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT jurusan, COUNT(*) as total FROM alumni GROUP BY jurusan");
$alumni_by_major = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent alumni
$stmt = $pdo->query("SELECT * FROM alumni ORDER BY created_at DESC LIMIT 5");
$recent_alumni = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent submissions
$stmt = $pdo->query("SELECT pt.*, t.judul_tugas, u.nama_lengkap, u.jurusan 
                     FROM pengumpulan_tugas pt 
                     JOIN tugas t ON pt.id_tugas = t.id 
                     JOIN users u ON pt.id_user = u.id 
                     ORDER BY pt.waktu_pengumpulan DESC 
                     LIMIT 5");
$recent_submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get pending grading by major
$stmt = $pdo->query("SELECT u.jurusan, COUNT(*) as total 
                     FROM pengumpulan_tugas pt 
                     JOIN users u ON pt.id_user = u.id 
                     JOIN tugas t ON pt.id_tugas = t.id 
                     WHERE pt.status = 'DIKUMPULKAN' 
                     GROUP BY u.jurusan");
$pending_by_major = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent tasks
$stmt = $pdo->query("SELECT t.*, 
                     (SELECT COUNT(*) FROM pengumpulan_tugas WHERE id_tugas = t.id) as total_pengumpulan,
                     (SELECT COUNT(*) FROM pengumpulan_tugas WHERE id_tugas = t.id AND status = 'DINILAI') as total_dinilai
                     FROM tugas t 
                     ORDER BY t.created_at DESC 
                     LIMIT 4");
$recent_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get today's statistics
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pengumpulan_tugas WHERE DATE(waktu_pengumpulan) = ?");
$stmt->execute([$today]);
$today_submissions = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pengumpulan_tugas WHERE DATE(waktu_pengumpulan) = ? AND status = 'DINILAI'");
$stmt->execute([$today]);
$today_graded = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Get average grade by major
$stmt = $pdo->query("SELECT u.jurusan, AVG(pt.nilai) as avg_nilai 
                     FROM pengumpulan_tugas pt 
                     JOIN users u ON pt.id_user = u.id 
                     WHERE pt.nilai IS NOT NULL 
                     GROUP BY u.jurusan");
$avg_grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get submission trends for last 7 days
$trends = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pengumpulan_tugas WHERE DATE(waktu_pengumpulan) = ?");
    $stmt->execute([$date]);
    $submissions = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pengumpulan_tugas WHERE DATE(waktu_pengumpulan) = ? AND status = 'DINILAI'");
    $stmt->execute([$date]);
    $graded_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $trends[] = [
        'date' => date('d/m', strtotime($date)),
        'submissions' => $submissions,
        'graded' => $graded_count
    ];
}

include '../includes/header.php';
?>

<!-- Welcome Section -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-gradient-danger text-white border-0 shadow-lg">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="display-5 fw-bold mb-2">Selamat Datang, Admin!</h1>
                        <p class="lead mb-0 opacity-75">
                            Dashboard Manajemen Tugas Online & Data Alumni
                        </p>
                        <div class="mt-3">
                            <span class="badge bg-white text-danger me-2">
                                <i class="bi bi-people-fill me-1"></i><?php echo $total_siswa; ?> Siswa Aktif
                            </span>
                            <span class="badge bg-white text-danger me-2">
                                <i class="bi bi-journal-text me-1"></i><?php echo $total_tugas; ?> Total Tugas
                            </span>
                            <span class="badge bg-white text-danger me-2">
                                <i class="bi bi-person-badge me-1"></i><?php echo $total_alumni; ?> Alumni
                            </span>
                            <?php if ($pending > 0): ?>
                            <span class="badge bg-warning text-dark animate-pulse">
                                <i class="bi bi-exclamation-triangle me-1"></i><?php echo $pending; ?> Menunggu Nilai
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <i class="bi bi-shield-fill" style="font-size: 5rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Siswa</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_siswa; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-people-fill fs-2 text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Tugas</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_tugas; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-journal-text fs-2 text-gray-300"></i>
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
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $pending; ?></div>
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
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total Alumni</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_alumni; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-person-badge fs-2 text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Today's Activity -->
<div class="row mb-4">
    <div class="col-xl-8 col-lg-7">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Aktivitas Hari Ini</h6>
                <span class="text-muted small"><?php echo date('d F Y'); ?></span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="text-center mb-4">
                            <div class="h2 text-primary mb-1"><?php echo $today_submissions; ?></div>
                            <div class="small text-muted">Pengumpulan Hari Ini</div>
                            <div class="progress mt-2" style="height: 8px;">
                                <div class="progress-bar bg-primary" style="width: 100%"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-center mb-4">
                            <div class="h2 text-success mb-1"><?php echo $today_graded; ?></div>
                            <div class="small text-muted">Sudah Dinilai</div>
                            <div class="progress mt-2" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: <?php echo $today_submissions > 0 ? ($today_graded / $today_submissions) * 100 : 0; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <h6 class="mb-3">Progress Penilaian Hari Ini</h6>
                <div class="progress mb-2" style="height: 25px;">
                    <div class="progress-bar bg-success" role="progressbar" 
                         style="width: <?php echo $today_submissions > 0 ? ($today_graded / $today_submissions) * 100 : 0; ?>%"
                         aria-valuenow="<?php echo $today_submissions > 0 ? ($today_graded / $today_submissions) * 100 : 0; ?>" 
                         aria-valuemin="0" aria-valuemax="100">
                        <?php echo $today_submissions > 0 ? round(($today_graded / $today_submissions) * 100) : 0; ?>%
                    </div>
                </div>
                <small class="text-muted"><?php echo $today_graded; ?> dari <?php echo $today_submissions; ?> pengumpulan sudah dinilai</small>
            </div>
        </div>
    </div>

    <!-- Pending Grading by Major -->
    <div class="col-xl-4 col-lg-5">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Tugas Menunggu Nilai per Jurusan</h6>
            </div>
            <div class="card-body">
                <?php if (empty($pending_by_major)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-check-circle text-success" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">Semua tugas sudah dinilai</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($pending_by_major as $item): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span><?php echo $item['jurusan']; ?></span>
                                <span class="badge bg-warning"><?php echo $item['total']; ?></span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-<?php echo getJurusanColor($item['jurusan']); ?>" 
                                     style="width: <?php echo ($item['total'] / max(array_column($pending_by_major, 'total'))) * 100; ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="text-center mt-3">
                        <a href="submissions.php?status=DIKUMPULKAN" class="btn btn-warning btn-sm">
                            <i class="bi bi-pencil-square me-1"></i>Beri Nilai Sekarang
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Alumni Statistics -->
<div class="row mb-4">
    <div class="col-lg-6 mb-4">
        <div class="card shadow">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-person-badge me-2"></i>Statistik Alumni per Jurusan
                </h6>
                <a href="data_alumni.php" class="btn btn-sm btn-primary">Lihat Semua</a>
            </div>
            <div class="card-body">
                <?php if (empty($alumni_by_major)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-person-x text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">Belum ada data alumni</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($alumni_by_major as $item): ?>
                            <div class="list-group-item px-0 border-bottom">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-<?php echo getJurusanColor($item['jurusan']); ?> me-2">
                                            <?php echo $item['jurusan']; ?>
                                        </span>
                                    </div>
                                    <div class="fw-bold">
                                        <?php echo $item['total']; ?> Alumni
                                    </div>
                                </div>
                                <div class="progress mt-2" style="height: 8px;">
                                    <div class="progress-bar bg-<?php echo getJurusanColor($item['jurusan']); ?>" 
                                         style="width: <?php echo ($item['total'] / $total_alumni) * 100; ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-4">
        <div class="card shadow">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-person-badge me-2"></i>Alumni Terbaru
                </h6>
                <a href="data_alumni.php" class="btn btn-sm btn-primary">Lihat Semua</a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_alumni)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-person-x text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">Belum ada data alumni</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_alumni as $alumni): ?>
                            <div class="list-group-item px-0 border-bottom">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($alumni['nama_lengkap']); ?></h6>
                                        <div class="d-flex align-items-center mb-1">
                                            <span class="badge bg-<?php echo getJurusanColor($alumni['jurusan']); ?> me-2">
                                                <?php echo $alumni['jurusan']; ?>
                                            </span>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($alumni['kelas']); ?>
                                            </small>
                                        </div>
                                        <small class="text-muted">
                                            <i class="bi bi-calendar3 me-1"></i>
                                            Lulus: <?php echo $alumni['tahun_lulus']; ?>
                                        </small>
                                    </div>
                                    <div class="ms-3">
                                        <span class="badge bg-secondary">Alumni</span>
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

<!-- Recent Submissions and Tasks -->
<div class="row mb-4">
    <!-- Recent Submissions -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-clock-history me-2"></i>Pengumpulan Terbaru
                </h6>
                <a href="submissions.php" class="btn btn-sm btn-primary">Lihat Semua</a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_submissions)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">Belum ada pengumpulan</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_submissions as $sub): ?>
                            <div class="list-group-item px-0 border-bottom">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($sub['judul_tugas']); ?></h6>
                                        <div class="d-flex align-items-center mb-1">
                                            <span class="badge bg-<?php echo getJurusanColor($sub['jurusan']); ?> me-2">
                                                <?php echo $sub['jurusan']; ?>
                                            </span>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($sub['nama_lengkap']); ?>
                                            </small>
                                        </div>
                                        <small class="text-muted">
                                            <i class="bi bi-calendar3 me-1"></i>
                                            <?php echo formatTanggal($sub['waktu_pengumpulan']); ?>
                                        </small>
                                    </div>
                                    <div class="ms-3">
                                        <?php echo getStatusBadge($sub['status']); ?>
                                        <?php if ($sub['nilai']): ?>
                                            <span class="badge bg-success ms-1"><?php echo $sub['nilai']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <?php if ($sub['status'] == 'DIKUMPULKAN'): ?>
                                        <a href="nilai_tugas.php?id=<?php echo $sub['id']; ?>" class="btn btn-sm btn-success">
                                            <i class="bi bi-pencil-square me-1"></i> Beri Nilai
                                        </a>
                                    <?php else: ?>
                                        <a href="detail_pengumpulan.php?id=<?php echo $sub['id']; ?>" class="btn btn-sm btn-info">
                                            <i class="bi bi-eye me-1"></i> Detail
                                        </a>
                                    <?php endif; ?>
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
                <a href="kelola_tugas.php" class="btn btn-sm btn-primary">Kelola Semua</a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_tasks)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-journal-plus text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">Belum ada tugas</p>
                        <a href="buat_tugas.php" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle me-1"></i>Buat Tugas
                        </a>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_tasks as $task): ?>
                            <div class="list-group-item px-0 border-bottom">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($task['judul_tugas']); ?></h6>
                                        <small class="text-muted">
                                            <i class="bi bi-calendar3 me-1"></i>
                                            <?php echo formatTanggal($task['deadline']); ?>
                                        </small>
                                    </div>
                                    <div class="ms-3">
                                        <div class="small text-muted mb-1">
                                            <?php echo $task['total_pengumpulan']; ?> pengumpulan
                                        </div>
                                        <div class="small text-success">
                                            <?php echo $task['total_dinilai']; ?> dinilai
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <a href="detail_tugas.php?id=<?php echo $task['id']; ?>" class="btn btn-sm btn-outline-primary me-1">
                                        <i class="bi bi-eye me-1"></i> Detail
                                    </a>
                                    <a href="edit_tugas.php?id=<?php echo $task['id']; ?>" class="btn btn-sm btn-outline-warning">
                                        <i class="bi bi-pencil me-1"></i> Edit
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<!-- Quick Actions -->
<div class="row">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="bi bi-lightning-charge me-2"></i>Aksi Cepat
                </h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2 d-md-grid grid-columns-4">
                    <!-- Buat Tugas Baru (Modal) -->
                    <button type="button" class="btn btn-primary h-100 d-flex align-items-center justify-content-center"
                        data-bs-toggle="modal" data-bs-target="#modalBuatTugas">
                        <div class="text-center">
                            <i class="bi bi-plus-circle d-block mb-2" style="font-size: 2rem;"></i>
                            <span>Buat Tugas Baru</span>
                        </div>
                    </button>

                    <!-- Beri Nilai -->
                    <button type="button" class="btn btn-warning h-100 d-flex align-items-center justify-content-center"
                        data-bs-toggle="modal" data-bs-target="#modalBeriNilai">
                        <div class="text-center">
                            <i class="bi bi-pencil-square d-block mb-2" style="font-size: 2rem;"></i>
                            <span>Beri Nilai
                            <?php if ($pending > 0): ?>
                            <span class="badge bg-danger ms-1"><?php echo $pending; ?></span>
                            <?php endif; ?>
                            </span>
                        </div>
                    </button>

                    <!-- Kelola Siswa -->
                    <a href="kelola_siswa.php" class="btn btn-info h-100 d-flex align-items-center justify-content-center">
                        <div class="text-center">
                            <i class="bi bi-people d-block mb-2" style="font-size: 2rem;"></i>
                            <span>Kelola Siswa</span>
                        </div>
                    </a>

                    <!-- Kelola Alumni -->
                    <a href="data_alumni.php" class="btn btn-secondary h-100 d-flex align-items-center justify-content-center">
                        <div class="text-center">
                            <i class="bi bi-person-badge d-block mb-2" style="font-size: 2rem;"></i>
                            <span>Kelola Alumni</span>
                        </div>
                    </a>

                    <!-- Kelola Guru (baru ditambahkan) -->
                    <a href="guru.php" class="btn btn-dark h-100 d-flex align-items-center justify-content-center">
                        <div class="text-center">
                            <i class="bi bi-person-workspace d-block mb-2" style="font-size: 2rem;"></i>
                            <span>Kelola Guru</span>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Buat Tugas Baru -->
<div class="modal fade" id="modalBuatTugas" tabindex="-1" aria-labelledby="modalBuatTugasLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalBuatTugasLabel"><i class="bi bi-plus-circle me-2"></i>Buat Tugas Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        Anda akan diarahkan ke halaman pembuatan tugas baru.<br>
        Pastikan data tugas yang akan dibuat sudah benar.
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="confirmBuatTugas">Lanjutkan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Beri Nilai -->
<div class="modal fade" id="modalBeriNilai" tabindex="-1" aria-labelledby="modalBeriNilaiLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalBeriNilaiLabel"><i class="bi bi-pencil-square me-2"></i>Beri Nilai</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        Anda akan diarahkan ke halaman penilaian tugas yang menunggu dinilai.<br>
        Pastikan Anda sudah siap untuk melakukan penilaian.
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-warning" id="confirmBeriNilai">Lanjutkan</button>
      </div>
    </div>
  </div>
</div>

<script>
// Modal action handlers
document.getElementById('confirmBuatTugas').onclick = function() {
    window.location.href = 'buat_tugas.php';
};
document.getElementById('confirmBeriNilai').onclick = function() {
    window.location.href = 'submissions.php?status=DIKUMPULKAN';
};

// Submission Trends Chart
const ctx = document.getElementById('submissionTrendsChart').getContext('2d');
const submissionTrendsChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($trends, 'date')); ?>,
        datasets: [{ 
            label: 'Pengumpulan',
            data: <?php echo json_encode(array_column($trends, 'submissions')); ?>,
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.1
        }, {
            label: 'Dinilai',
            data: <?php echo json_encode(array_column($trends, 'graded')); ?>,
            borderColor: 'rgb(54, 162, 235)',
            backgroundColor: 'rgba(54, 162, 235, 0.2)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'top',
            },
            title: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>

<style>
.border-left-primary {
    border-left: 0.25rem solid #4e73df !important;
}
.border-left-success {
    border-left: 0.25rem solid #1cc88a !important;
}
.border-left-warning {
    border-left: 0.25rem solid #f6c23e !important;
}
.border-left-info {
    border-left: 0.25rem solid #36b9cc !important;
}
.bg-gradient-danger {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
}
.animate-pulse {
    animation: pulse 2s infinite;
}
.grid-columns-4 {
    grid-template-columns: repeat(4, 1fr);
}
@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(245, 87, 108, 0.7); }
    70% { box-shadow: 0 0 0 10px rgba(245, 87, 108, 0); }
    100% { box-shadow: 0 0 0 0 rgba(245, 87, 108, 0); }
}
@media (max-width: 768px) {
    .grid-columns-4 {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<?php include '../includes/footer.php'; ?>