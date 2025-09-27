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

// Statistik - hanya tugas yang dibuat oleh guru ini atau tugas yang sesuai dengan jurusan guru
 $total_tugas = $pdo->prepare("SELECT COUNT(*) FROM tugas WHERE created_by = ? OR jurusan_target = ? OR jurusan_target = 'SEMUA'");
 $total_tugas->execute([$guru_username, $guru_jurusan]);
 $total_tugas = $total_tugas->fetchColumn();

// Tugas menunggu penilaian - hanya tugas yang bisa diakses oleh guru
 $tugas_menunggu = $pdo->prepare("SELECT COUNT(*) FROM pengumpulan_tugas pt 
                                 JOIN tugas t ON pt.id_tugas = t.id 
                                 WHERE pt.status = 'DIKUMPULKAN' 
                                 AND (t.created_by = ? OR t.jurusan_target = ? OR t.jurusan_target = 'SEMUA')");
 $tugas_menunggu->execute([$guru_username, $guru_jurusan]);
 $tugas_menunggu = $tugas_menunggu->fetchColumn();

// Total sertifikat - semua sertifikat (guru bisa melihat semua sertifikat)
 $total_sertifikat = $pdo->query("SELECT COUNT(*) FROM certificates")->fetchColumn();

// Total siswa - hanya siswa dengan jurusan yang sama dengan guru
 $total_siswa = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'siswa' AND jurusan = ?");
 $total_siswa->execute([$guru_jurusan]);
 $total_siswa = $total_siswa->fetchColumn();

// Tugas terbaru - hanya tugas yang bisa diakses oleh guru
 $tugas_terbaru_query = $pdo->prepare("SELECT t.*, 
                                      (SELECT COUNT(*) FROM pengumpulan_tugas WHERE id_tugas = t.id) as total_pengumpulan,
                                      (SELECT COUNT(*) FROM pengumpulan_tugas WHERE id_tugas = t.id AND status = 'DINILAI') as total_dinilai
                                      FROM tugas t 
                                      WHERE t.created_by = ? OR t.jurusan_target = ? OR t.jurusan_target = 'SEMUA'
                                      ORDER BY t.created_at DESC LIMIT 5");
 $tugas_terbaru_query->execute([$guru_username, $guru_jurusan]);
 $tugas_terbaru = $tugas_terbaru_query->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<style>
    /* Modern Color Template */
    :root {
        --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
        --success-gradient: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
        --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        --dark-gradient: linear-gradient(135deg, #30cfd0 0%, #330867 100%);

        --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        --hover-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        --transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);

        --glass-bg: rgba(255, 255, 255, 0.25);
        --glass-border: rgba(255, 255, 255, 0.18);
    }

    body {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        min-height: 100vh;
        font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
        color: #2d3748;
        position: relative;
        overflow-x: hidden;
    }

    body::before {
        content: "";
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: url('data:image/svg+xml,<svg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"><g fill="none" fill-rule="evenodd"><g fill="%239C92AC" fill-opacity="0.05"><path d="M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z"/></g></g></svg>');
        z-index: -1;
    }

    .container-fluid {
        max-width: 1400px;
        margin: 0 auto;
        padding: 2rem;
    }

    /* Header Card */
    .card.bg-gradient-primary {
        background: var(--primary-gradient);
        border-radius: 1.5rem;
        box-shadow: 0 20px 40px rgba(102, 126, 234, 0.3);
        transition: var(--transition);
        overflow: hidden;
        position: relative;
    }

    .card.bg-gradient-primary::before {
        content: "";
        position: absolute;
        top: -50%;
        right: -10%;
        width: 400px;
        height: 400px;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.2) 0%, transparent 70%);
        border-radius: 50%;
        animation: float 6s ease-in-out infinite;
    }

    .card.bg-gradient-primary::after {
        content: "";
        position: absolute;
        bottom: -30%;
        left: -10%;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.15) 0%, transparent 70%);
        border-radius: 50%;
        animation: float 8s ease-in-out infinite reverse;
    }

    /* Statistic Cards */
    .stat-card {
        border-radius: 1.25rem;
        border: none;
        box-shadow: var(--card-shadow);
        transition: var(--transition);
        overflow: hidden;
        height: 100%;
        position: relative;
        background: white;
    }

    .stat-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 5px;
        background: var(--primary-gradient);
        transform: scaleX(0);
        transform-origin: left;
        transition: transform 0.5s ease;
    }

    .stat-card:hover::before {
        transform: scaleX(1);
    }

    .stat-card:hover {
        transform: translateY(-10px) scale(1.02);
        box-shadow: var(--hover-shadow);
    }

    .stat-card .card-body {
        padding: 1.75rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-height: 140px;
        position: relative;
        z-index: 0;
    }

    .stat-card i {
        font-size: 2.75rem;
        opacity: 0.8;
        transition: var(--transition);
        filter: drop-shadow(0 4px 6px rgba(0, 0, 0, 0.1));
    }

    .stat-card:hover i {
        transform: scale(1.15) rotate(5deg);
    }

    .stat-card.primary-accent::before {
        background: var(--primary-gradient);
    }

    .stat-card.warning-accent::before {
        background: var(--warning-gradient);
    }

    .stat-card.success-accent::before {
        background: var(--success-gradient);
    }

    .stat-card.info-accent::before {
        background: var(--info-gradient);
    }

    /* Quick Action Cards */
    .action-card {
        border-radius: 1rem;
        border: none;
        box-shadow: var(--card-shadow);
        transition: var(--transition);
        overflow: hidden;
        height: 100%;
        cursor: pointer;
        position: relative;
        background: white;
    }

    .action-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: var(--primary-gradient);
        opacity: 0;
        transition: opacity 0.4s ease;
        z-index: 0;
    }

    .action-card:hover::before {
        opacity: 0.9;
    }

    .action-card .card-body {
        padding: 1.75rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        position: relative;
        z-index: 0;
        transition: var(--transition);
    }

    .action-card:hover .card-body {
        color: white;
    }

    .action-card i {
        font-size: 3rem;
        margin-bottom: 1rem;
        transition: var(--transition);
        filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.2));
    }

    .action-card:hover i {
        transform: translateY(-10px) scale(1.2);
    }

    .action-card .btn {
        opacity: 0;
        transform: translateY(20px);
        transition: var(--transition);
        background: white !important;
        color: #667eea !important;
        border: none;
        font-weight: 600;
        padding: 0.5rem 1.5rem;
        border-radius: 2rem;
    }

    .action-card:hover .btn {
        opacity: 1;
        transform: translateY(0);
    }

    .action-card.primary-bg {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .action-card.warning-bg {
        background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    }

    .action-card.success-bg {
        background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
    }

    .action-card.info-bg {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }

    /* Task List */
    .task-list-item {
        border-radius: 1rem;
        border: none;
        padding: 1.25rem;
        margin-bottom: 1rem;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        transition: var(--transition);
        background: white;
        position: relative;
        overflow: hidden;
    }

    .task-list-item::before {
        content: "";
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(102, 126, 234, 0.1), transparent);
        transition: left 0.6s ease;
    }

    .task-list-item:hover::before {
        left: 100%;
    }

    .task-list-item:hover {
        transform: translateX(10px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }

    /* Notification Card */
    .notification-card {
        border-radius: 1.25rem;
        border: none;
        box-shadow: var(--card-shadow);
        transition: var(--transition);
        background: white;
        overflow: hidden;
    }

    .notification-card:hover {
        transform: translateY(-8px);
        box-shadow: var(--hover-shadow);
    }

    .notification-card .alert {
        border-radius: 0.75rem;
        border: none;
        padding: 1rem 1.25rem;
        margin-bottom: 0;
    }

    .alert-warning {
        background: linear-gradient(135deg, #fff5f5 0%, #fed7d7 100%);
        color: #c53030;
        border-left: 4px solid #f56565;
    }

    .alert-success {
        background: linear-gradient(135deg, #f0fff4 0%, #c6f6d5 100%);
        color: #276749;
        border-left: 4px solid #48bb78;
    }

    /* Progress Bar */
    .progress {
        height: 12px;
        border-radius: 10px;
        background: #e2e8f0;
        overflow: hidden;
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .progress-bar {
        background: var(--primary-gradient);
        border-radius: 10px;
        transition: width 1.5s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }

    .progress-bar::after {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        bottom: 0;
        right: 0;
        background: linear-gradient(90deg,
                transparent,
                rgba(255, 255, 255, 0.3),
                transparent);
        animation: shimmer 2s infinite;
    }

    /* Animations */
    @keyframes float {
        0%, 100% {
            transform: translateY(0) rotate(0deg);
        }
        50% {
            transform: translateY(-20px) rotate(10deg);
        }
    }

    @keyframes shimmer {
        0% {
            transform: translateX(-100%);
        }
        100% {
            transform: translateX(100%);
        }
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes scaleIn {
        from {
            transform: scale(0.9);
            opacity: 0;
        }
        to {
            transform: scale(1);
            opacity: 1;
        }
    }

    .animate-fade-in {
        animation: fadeInUp 0.8s ease-out forwards;
    }

    .animate-scale-in {
        animation: scaleIn 0.6s ease-out forwards;
    }

    .stagger-1 {
        animation-delay: 0.1s;
    }

    .stagger-2 {
        animation-delay: 0.2s;
    }

    .stagger-3 {
        animation-delay: 0.3s;
    }

    .stagger-4 {
        animation-delay: 0.4s;
    }

    /* Buttons */
    .btn {
        border-radius: 0.5rem;
        font-weight: 600;
        padding: 0.5rem 1.25rem;
        transition: var(--transition);
        border: none;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
    }

    .btn-outline-primary {
        color: #667eea;
        border: 2px solid #667eea;
        background: white;
    }

    .btn-outline-primary:hover {
        background: var(--primary-gradient);
        border-color: transparent;
        color: white;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .container-fluid {
            padding: 1rem;
        }

        .stat-card,
        .action-card,
        .notification-card {
            margin-bottom: 1.5rem;
        }
    }
</style>

<div class="container-fluid">
    <!-- Header Welcome -->
    <div class="row mb-4 animate-fade-in">
        <div class="col-12">
            <div class="card bg-gradient-primary text-white shadow-lg border-0">
                <div class="card-body py-5">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2 class="fw-bold mb-2">Halo, <?php echo htmlspecialchars($nama); ?> 👨‍🏫</h2>
                            <p class="mb-0 opacity-90 fs-5">
                                Selamat datang di panel kontrol guru.
                                Kelola tugas, nilai siswa, dan pantau sertifikat dengan mudah.
                            </p>
                            <p class="mb-0 opacity-75">
                                <i class="bi bi-mortarboard-fill me-1"></i> Jurusan: <?php echo htmlspecialchars($guru_jurusan); ?>
                            </p>
                        </div>
                        <div class="col-md-4 text-end">
                            <i class="bi bi-person-badge" style="font-size: 5rem; opacity: 0.8;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistik Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4 animate-scale-in stagger-1">
            <div class="card stat-card primary-accent">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Tugas</div>
                        <div class="h4 mb-0 font-weight-bold"><?php echo $total_tugas; ?></div>
                    </div>
                    <i class="bi bi-journal-text text-primary"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4 animate-scale-in stagger-2">
            <div class="card stat-card warning-accent">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Menunggu Penilaian</div>
                        <div class="h4 mb-0 font-weight-bold"><?php echo $tugas_menunggu; ?></div>
                    </div>
                    <i class="bi bi-clock-history text-warning"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4 animate-scale-in stagger-3">
            <div class="card stat-card success-accent">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Sertifikat Diterbitkan</div>
                        <div class="h4 mb-0 font-weight-bold"><?php echo $total_sertifikat; ?></div>
                    </div>
                    <i class="bi bi-award text-success"></i>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4 animate-scale-in stagger-4">
            <div class="card stat-card info-accent">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Siswa Aktif</div>
                        <div class="h4 mb-0 font-weight-bold"><?php echo $total_siswa; ?></div>
                    </div>
                    <i class="bi bi-people text-info"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Quick Actions + Tugas Terbaru -->
        <div class="col-lg-8 mb-4">
            <!-- Aksi Cepat -->
            <div class="card shadow mb-4 animate-fade-in">
                <div class="card-header py-3 bg-white border-0">
                    <h6 class="m-0 fw-bold text-primary">Aksi Cepat</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="card action-card primary-bg text-white">
                                <div class="card-body">
                                    <i class="bi bi-plus-circle"></i>
                                    <h6 class="mt-2">Buat Tugas</h6>
                                    <a href="guru_create_tugas.php" class="btn">Tambah</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card action-card warning-bg text-white">
                                <div class="card-body">
                                    <i class="bi bi-clipboard-check"></i>
                                    <h6 class="mt-2">Nilai Siswa</h6>
                                    <a href="guru_nilai_tugas.php" class="btn">Cek Nilai</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card action-card success-bg text-white">
                                <div class="card-body">
                                    <i class="bi bi-award"></i>
                                    <h6 class="mt-2">Sertifikat</h6>
                                    <a href="guru_sertifikat.php" class="btn">Kelola</a>
                                </div>
                            </div>
                        </div>
                        <!-- Card baru: Kelola Siswa -->
                        <div class="col-md-3">
                            <div class="card action-card info-bg text-white">
                                <div class="card-body">
                                    <i class="bi bi-people"></i>
                                    <h6 class="mt-2">Kelola Siswa</h6>
                                    <a href="kelola_siswa.php" class="btn">Kelola</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tugas Terbaru -->
            <div class="card shadow animate-fade-in">
                <div class="card-header py-3 bg-white border-0">
                    <h6 class="m-0 fw-bold text-primary">Tugas Terbaru</h6>
                </div>
                <div class="card-body">
                    <?php if ($tugas_terbaru): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($tugas_terbaru as $task): ?>
                                <div class="list-group-item px-0 border-bottom">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($task['judul_tugas']); ?></h6>
                                            <div class="d-flex flex-wrap align-items-center text-muted small">
                                                <span class="me-3"><i class="bi bi-calendar3 me-1"></i><?php echo formatTanggal($task['deadline']); ?></span>
                                                <span class="me-3"><i class="bi bi-person-badge me-1"></i><?php echo htmlspecialchars($task['created_by']); ?></span>
                                                <span><i class="bi bi-tag me-1"></i>
                                                    <?php 
                                                    if ($task['jurusan_target'] == 'SEMUA') {
                                                        echo 'Semua Jurusan';
                                                    } else {
                                                        echo htmlspecialchars($task['jurusan_target']);
                                                    }
                                                    ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="ms-3 text-end">
                                            <div class="small text-muted mb-1">
                                                <?php echo $task['total_pengumpulan'] ?? 0; ?> pengumpulan
                                            </div>
                                            <div class="small text-success">
                                                <?php echo $task['total_dinilai'] ?? 0; ?> dinilai
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <a href="guru_detail_tugas.php?id=<?php echo $task['id']; ?>" class="btn btn-sm btn-outline-primary me-1">
                                            <i class="bi bi-eye me-1"></i> Detail
                                        </a>
                                        <a href="edit_tugas.php?id=<?php echo $task['id']; ?>" class="btn btn-sm btn-outline-warning">
                                            <i class="bi bi-pencil me-1"></i> Edit
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Belum ada tugas dibuat.</p>
                            <a href="guru_create_tugas.php" class="btn btn-sm btn-primary">
                                <i class="bi bi-plus-circle me-1"></i> Buat Tugas Baru
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4 mb-4">
            <!-- Pemberitahuan -->
            <div class="card notification-card mb-4 animate-fade-in">
                <div class="card-header py-3 bg-white border-0">
                    <h6 class="m-0 fw-bold text-primary">Pemberitahuan</h6>
                </div>
                <div class="card-body">
                    <?php if ($tugas_menunggu > 0): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            Ada <strong><?php echo $tugas_menunggu; ?> tugas</strong> menunggu penilaian.
                            <div class="mt-2">
                                <a href="guru_nilai_tugas.php" class="btn btn-sm btn-warning">
                                    <i class="bi bi-clipboard-check me-1"></i> Nilai Sekarang
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle me-2"></i>
                            Semua tugas sudah dinilai.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Statistik Singkat -->
            <div class="card notification-card animate-fade-in">
                <div class="card-header py-3 bg-white border-0">
                    <h6 class="m-0 fw-bold text-primary">Statistik Singkat</h6>
                </div>
                <div class="card-body">
                    <small class="text-muted">Progress Penilaian</small>
                    <div class="progress mb-3">
                        <?php 
                        $progress_percent = $total_tugas > 0 ? round((($total_tugas - $tugas_menunggu) / $total_tugas) * 100) : 0;
                        ?>
                        <div class="progress-bar" style="width: <?php echo $progress_percent; ?>%">
                            <?php echo $progress_percent; ?>%
                        </div>
                    </div>
                    <div class="d-grid gap-2 mt-4">
                        <a href="guru_nilai_tugas.php" class="btn btn-outline-primary">
                            <i class="bi bi-speedometer2 me-1"></i> Dashboard Penilaian
                        </a>
                        <a href="laporan.php" class="btn btn-outline-secondary">
                            <i class="bi bi-graph-up me-1"></i> Laporan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Animasi saat halaman dimuat
    document.addEventListener('DOMContentLoaded', function() {
        // Progress bar animation
        const progressBar = document.querySelector('.progress-bar');
        if (progressBar) {
            const width = progressBar.style.width;
            progressBar.style.width = '0';
            setTimeout(() => {
                progressBar.style.width = width;
            }, 500);
        }

        // Tambahkan efek hover pada kartu aksi
        const actionCards = document.querySelectorAll('.action-card');
        actionCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.querySelector('i').style.transform = 'translateY(-15px) scale(1.3) rotate(10deg)';
            });

            card.addEventListener('mouseleave', function() {
                this.querySelector('i').style.transform = 'translateY(0) scale(1) rotate(0deg)';
            });
        });

        // Efek parallax pada header
        const headerCard = document.querySelector('.card.bg-gradient-primary');
        if (headerCard) {
            window.addEventListener('scroll', function() {
                const scrolled = window.pageYOffset;
                const parallax = scrolled * 0.3;
                headerCard.style.transform = `translateY(${parallax}px)`;
            });
        }

        // Animasi masuk untuk elemen
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.animate-fade-in, .animate-scale-in').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            observer.observe(el);
        });
    });
</script>

<?php include '../includes/footer.php'; ?>