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

// Inisialisasi filter jurusan di session jika belum ada
if (!isset($_SESSION['filter_jurusan'])) {
    $_SESSION['filter_jurusan'] = $guru_jurusan; // Default ke jurusan guru
}

// Proses perubahan filter jurusan
if (isset($_GET['set_jurusan']) && in_array($_GET['set_jurusan'], ['RPL', 'KULINER', 'BUSANA', 'ATPH', 'SEMUA'])) {
    $_SESSION['filter_jurusan'] = $_GET['set_jurusan'];
    // Redirect untuk menghilangkan parameter dari URL
    header("Location: guru_nilai_tugas.php");
    exit();
}

// Filter parameters
 $status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
 $search = isset($_GET['search']) ? trim($_GET['search']) : '';
 $filter_jurusan = $_SESSION['filter_jurusan']; // Ambil dari session

// Query dasar untuk mendapatkan tugas yang bisa diakses guru
 $base_query = "SELECT t.*, 
               (SELECT COUNT(*) FROM pengumpulan_tugas WHERE id_tugas = t.id) as total_pengumpulan,
               (SELECT COUNT(*) FROM pengumpulan_tugas WHERE id_tugas = t.id AND status = 'DINILAI') as total_dinilai,
               (SELECT COUNT(*) FROM pengumpulan_tugas WHERE id_tugas = t.id AND status = 'DIKUMPULKAN') as total_menunggu
               FROM tugas t 
               WHERE (t.created_by = ? OR t.jurusan_target = ? OR t.jurusan_target = 'SEMUA')";

// Tambahkan filter jurusan yang dipilih
if ($filter_jurusan !== 'SEMUA') {
    $base_query .= " AND (t.jurusan_target = ? OR t.jurusan_target = 'SEMUA')";
}

 $params = [$guru_username, $guru_jurusan];
if ($filter_jurusan !== 'SEMUA') {
    $params[] = $filter_jurusan;
}

// Tambahkan filter pencarian
if (!empty($search)) {
    $base_query .= " AND t.judul_tugas LIKE ?";
    $params[] = "%$search%";
}

// Tambahkan filter status
if ($status_filter == 'pending') {
    $base_query .= " AND EXISTS (SELECT 1 FROM pengumpulan_tugas WHERE id_tugas = t.id AND status = 'DIKUMPULKAN')";
} elseif ($status_filter == 'completed') {
    $base_query .= " AND NOT EXISTS (SELECT 1 FROM pengumpulan_tugas WHERE id_tugas = t.id AND status = 'DIKUMPULKAN')";
}

 $base_query .= " ORDER BY t.created_at DESC";

// Eksekusi query
 $stmt = $pdo->prepare($base_query);
 $stmt->execute($params);
 $tugas_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<style>
    .task-card {
        border-radius: 1rem;
        border: none;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
        margin-bottom: 1.5rem;
        overflow: hidden;
    }

    .task-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }

    .task-header {
        padding: 1.25rem;
        border-bottom: 1px solid #f0f0f0;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    }

    .task-body {
        padding: 1.25rem;
    }

    .status-badge {
        font-size: 0.75rem;
        padding: 0.35rem 0.65rem;
        border-radius: 0.5rem;
        font-weight: 600;
    }

    .progress-container {
        margin-top: 1rem;
    }

    .progress {
        height: 8px;
        border-radius: 10px;
        background-color: #e9ecef;
    }

    .progress-bar {
        border-radius: 10px;
        background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
    }

    .filter-section {
        background: white;
        border-radius: 1rem;
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
    }

    .btn-filter {
        border-radius: 0.5rem;
        margin: 0.25rem;
        font-weight: 500;
    }

    .btn-filter.active {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-color: transparent;
    }

    .jurusan-filter {
        border-radius: 0.75rem;
        padding: 0.75rem 1rem;
        margin: 0.25rem;
        font-weight: 500;
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }

    .jurusan-filter:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .jurusan-filter.active {
        border-color: #667eea;
        background: rgba(102, 126, 234, 0.1);
        color: #667eea;
    }

    .search-box {
        position: relative;
    }

    .search-box input {
        padding-left: 2.5rem;
        border-radius: 0.75rem;
        border: 1px solid #dee2e6;
        transition: all 0.3s ease;
    }

    .search-box input:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
    }

    .search-box i {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: #6c757d;
    }

    .stats-card {
        border-radius: 1rem;
        border: none;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        padding: 1.25rem;
        text-align: center;
        transition: all 0.3s ease;
    }

    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }

    .stats-card .number {
        font-size: 2rem;
        font-weight: bold;
        margin: 0.5rem 0;
    }

    .stats-card.primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .stats-card.warning {
        background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        color: white;
    }

    .stats-card.success {
        background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
        color: white;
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

    .task-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        margin-top: 1rem;
    }

    .meta-item {
        display: flex;
        align-items: center;
        font-size: 0.875rem;
        color: #6c757d;
    }

    .meta-item i {
        margin-right: 0.5rem;
    }

    .filter-info {
        background: #f8f9fa;
        border-radius: 0.75rem;
        padding: 1rem;
        margin-bottom: 1rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .filter-badge {
        font-size: 0.875rem;
        padding: 0.35rem 0.75rem;
        border-radius: 0.5rem;
        font-weight: 600;
    }
</style>

<div class="container-fluid">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold">Nilai Tugas Siswa</h2>
            <p class="text-muted mb-0">Kelola dan beri nilai untuk tugas yang telah dikumpulkan siswa</p>
        </div>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i>Kembali ke Dashboard
        </a>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <!-- Filter Info -->
        <div class="filter-info">
            <div>
                <span class="text-muted me-2">Filter aktif:</span>
                <span class="filter-badge bg-<?php echo getJurusanColor($filter_jurusan); ?>">
                    <?php echo $filter_jurusan == 'SEMUA' ? 'Semua Jurusan' : $filter_jurusan; ?>
                </span>
            </div>
            <a href="?set_jurusan=<?php echo $guru_jurusan; ?>" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-clockwise me-1"></i> Reset ke Jurusan Saya
            </a>
        </div>

        <!-- Filter Jurusan (Permanen) -->
        <div class="mb-3">
            <label class="form-label fw-bold">Filter Jurusan (Permanen)</label>
            <div class="d-flex flex-wrap">
                <a href="?set_jurusan=SEMUA" class="btn btn-outline-secondary jurusan-filter <?php echo $filter_jurusan == 'SEMUA' ? 'active' : ''; ?>">
                    <i class="bi bi-grid-3x3-gap me-1"></i> Semua Jurusan
                </a>
                <a href="?set_jurusan=RPL" class="btn btn-outline-secondary jurusan-filter <?php echo $filter_jurusan == 'RPL' ? 'active' : ''; ?>">
                    <i class="bi bi-cpu me-1"></i> RPL
                </a>
                <a href="?set_jurusan=KULINER" class="btn btn-outline-secondary jurusan-filter <?php echo $filter_jurusan == 'KULINER' ? 'active' : ''; ?>">
                    <i class="bi bi-egg-fried me-1"></i> KULINER
                </a>
                <a href="?set_jurusan=BUSANA" class="btn btn-outline-secondary jurusan-filter <?php echo $filter_jurusan == 'BUSANA' ? 'active' : ''; ?>">
                    <i class="bi bi-bag me-1"></i> BUSANA
                </a>
                <a href="?set_jurusan=ATPH" class="btn btn-outline-secondary jurusan-filter <?php echo $filter_jurusan == 'ATPH' ? 'active' : ''; ?>">
                    <i class="bi bi-building me-1"></i> ATPH
                </a>
            </div>
            <small class="text-muted">Filter jurusan akan disimpan dan tetap aktif meskipun halaman di-refresh</small>
        </div>

        <div class="row align-items-end">
            <div class="col-md-6">
                <label class="form-label fw-bold">Filter Status</label>
                <div>
                    <a href="?status=all" class="btn btn-outline-primary btn-filter <?php echo $status_filter == 'all' ? 'active' : ''; ?>">
                        Semua Tugas
                    </a>
                    <a href="?status=pending" class="btn btn-outline-warning btn-filter <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">
                        Menunggu Penilaian
                    </a>
                    <a href="?status=completed" class="btn btn-outline-success btn-filter <?php echo $status_filter == 'completed' ? 'active' : ''; ?>">
                        Selesai Dinilai
                    </a>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-bold">Cari Tugas</label>
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" class="form-control" placeholder="Cari judul tugas..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           onchange="window.location.href='?status=<?php echo $status_filter; ?>&search=' + this.value">
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Overview -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stats-card primary">
                <i class="bi bi-journal-text fs-2"></i>
                <div class="number"><?php echo count($tugas_list); ?></div>
                <div>Total Tugas</div>
            </div>
        </div>
        <div class="col-md-4">
            <?php
            $total_menunggu = 0;
            foreach ($tugas_list as $tugas) {
                $total_menunggu += $tugas['total_menunggu'];
            }
            ?>
            <div class="stats-card warning">
                <i class="bi bi-clock-history fs-2"></i>
                <div class="number"><?php echo $total_menunggu; ?></div>
                <div>Menunggu Penilaian</div>
            </div>
        </div>
        <div class="col-md-4">
            <?php
            $total_dinilai = 0;
            foreach ($tugas_list as $tugas) {
                $total_dinilai += $tugas['total_dinilai'];
            }
            ?>
            <div class="stats-card success">
                <i class="bi bi-check-circle fs-2"></i>
                <div class="number"><?php echo $total_dinilai; ?></div>
                <div>Sudah Dinilai</div>
            </div>
        </div>
    </div>

    <!-- Task List -->
    <?php if (!empty($tugas_list)): ?>
        <div class="row">
            <?php foreach ($tugas_list as $tugas): ?>
                <div class="col-lg-6">
                    <div class="task-card">
                        <div class="task-header">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="mb-1"><?php echo htmlspecialchars($tugas['judul_tugas']); ?></h5>
                                    <div class="task-meta">
                                        <div class="meta-item">
                                            <i class="bi bi-calendar3"></i>
                                            <?php echo formatTanggal($tugas['deadline']); ?>
                                        </div>
                                        <div class="meta-item">
                                            <i class="bi bi-person-badge"></i>
                                            <?php echo htmlspecialchars($tugas['created_by']); ?>
                                        </div>
                                        <div class="meta-item">
                                            <i class="bi bi-tag"></i>
                                            <?php echo $tugas['jurusan_target'] == 'SEMUA' ? 'Semua Jurusan' : htmlspecialchars($tugas['jurusan_target']); ?>
                                        </div>
                                    </div>
                                </div>
                                <?php if ($tugas['total_menunggu'] > 0): ?>
                                    <span class="badge bg-warning status-badge">
                                        <?php echo $tugas['total_menunggu']; ?> Menunggu
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success status-badge">
                                        Selesai
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="task-body">
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="fw-bold text-primary"><?php echo $tugas['total_pengumpulan']; ?></div>
                                    <div class="small text-muted">Pengumpulan</div>
                                </div>
                                <div class="col-4">
                                    <div class="fw-bold text-warning"><?php echo $tugas['total_menunggu']; ?></div>
                                    <div class="small text-muted">Menunggu</div>
                                </div>
                                <div class="col-4">
                                    <div class="fw-bold text-success"><?php echo $tugas['total_dinilai']; ?></div>
                                    <div class="small text-muted">Dinilai</div>
                                </div>
                            </div>
                            
                            <?php if ($tugas['total_pengumpulan'] > 0): ?>
                                <div class="progress-container">
                                    <div class="progress">
                                        <?php 
                                        $progress_percent = $tugas['total_pengumpulan'] > 0 ? 
                                            round(($tugas['total_dinilai'] / $tugas['total_pengumpulan']) * 100) : 0;
                                        ?>
                                        <div class="progress-bar" style="width: <?php echo $progress_percent; ?>%">
                                            <?php echo $progress_percent; ?>%
                                        </div>
                                    </div>
                                    <small class="text-muted">Progress Penilaian</small>
                                </div>
                            <?php endif; ?>
                            
                            <div class="d-flex gap-2 mt-3">
                                <a href="guru_detail_tugas.php?id=<?php echo $tugas['id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="bi bi-eye me-1"></i> Detail
                                </a>
                                <?php if ($tugas['total_menunggu'] > 0): ?>
                                    <a href="submissions.php?tugas_id=<?php echo $tugas['id']; ?>" class="btn btn-warning btn-sm">
                                        <i class="bi bi-clipboard-check me-1"></i> Nilai Sekarang
                                    </a>
                                <?php endif; ?>
                                <a href="edit_tugas.php?id=<?php echo $tugas['id']; ?>" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-pencil me-1"></i> Edit
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <h4>Tidak ada tugas ditemukan</h4>
            <p class="text-muted">Tidak ada tugas yang sesuai dengan filter yang Anda pilih.</p>
            <a href="?status=all" class="btn btn-primary">
                <i class="bi bi-arrow-clockwise me-1"></i> Reset Filter
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>