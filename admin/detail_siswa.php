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

// Get academic statistics
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total_tugas,
    SUM(CASE WHEN status = 'DINILAI' THEN 1 ELSE 0 END) as graded_tasks,
    AVG(CASE WHEN nilai IS NOT NULL THEN nilai ELSE NULL END) as avg_nilai,
    MAX(CASE WHEN nilai IS NOT NULL THEN nilai ELSE NULL END) as max_nilai,
    MIN(CASE WHEN nilai IS NOT NULL THEN nilai ELSE NULL END) as min_nilai
    FROM pengumpulan_tugas pt 
    JOIN tugas t ON pt.id_tugas = t.id 
    WHERE pt.id_user = ?");
$stmt->execute([$siswa_id]);
$academic_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent submissions
$stmt = $pdo->prepare("SELECT pt.*, t.judul_tugas, t.deadline 
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? 
                       ORDER BY pt.waktu_pengumpulan DESC 
                       LIMIT 5");
$stmt->execute([$siswa_id]);
$recent_submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-person-badge me-2"></i>Detail Siswa
    </h2>
    <div>
        <a href="kelola_siswa.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i>Kembali
        </a>
        <a href="edit_siswa.php?id=<?php echo $siswa['id']; ?>" class="btn btn-warning">
            <i class="bi bi-pencil me-2"></i>Edit
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <!-- Student Info -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h4 class="mb-0">Informasi Pribadi</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-muted mb-1">Nama Lengkap</h6>
                            <p class="mb-0 fw-semibold"><?php echo htmlspecialchars($siswa['nama_lengkap']); ?></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-muted mb-1">Username</h6>
                            <p class="mb-0 fw-semibold"><?php echo htmlspecialchars($siswa['username']); ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-muted mb-1">Jurusan</h6>
                            <span class="badge bg-<?php echo getJurusanColor($siswa['jurusan']); ?> fs-6">
                                <?php echo $siswa['jurusan']; ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-muted mb-1">Kelas</h6>
                            <p class="mb-0 fw-semibold"><?php echo htmlspecialchars($siswa['kelas']); ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-muted mb-1">Email</h6>
                            <p class="mb-0"><?php echo htmlspecialchars($siswa['email'] ?: '-'); ?></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-muted mb-1">Status</h6>
                            <?php if ($siswa['status'] == 'aktif'): ?>
                                <span class="badge bg-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Tidak Aktif</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-muted mb-1">Terdaftar Sejak</h6>
                            <p class="mb-0"><?php echo formatTanggal($siswa['created_at']); ?></p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <h6 class="text-muted mb-1">Terakhir Login</h6>
                            <p class="mb-0"><?php echo $siswa['last_login'] ? formatTanggal($siswa['last_login']) : 'Belum pernah login'; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Academic Statistics -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h4 class="mb-0">Statistik Akademik</h4>
            </div>
            <div class="card-body">
                <?php if ($academic_stats['total_tugas'] > 0): ?>
                    <div class="row">
                        <div class="col-md-3 col-sm-6">
                            <div class="text-center mb-4">
                                <div class="h3 text-primary mb-0"><?php echo $academic_stats['total_tugas']; ?></div>
                                <div class="small text-muted">Total Tugas</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="text-center mb-4">
                                <div class="h3 text-success mb-0"><?php echo $academic_stats['graded_tasks']; ?></div>
                                <div class="small text-muted">Sudah Dinilai</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="text-center mb-4">
                                <div class="h3 text-info mb-0"><?php echo $academic_stats['avg_nilai'] ? round($academic_stats['avg_nilai'], 1) : '-'; ?></div>
                                <div class="small text-muted">Rata-rata</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="text-center mb-4">
                                <div class="h3 text-warning mb-0"><?php echo $academic_stats['max_nilai'] ?: '-'; ?></div>
                                <div class="small text-muted">Tertinggi</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="progress mb-2" style="height: 25px;">
                        <div class="progress-bar bg-success" role="progressbar" 
                             style="width: <?php echo $academic_stats['total_tugas'] > 0 ? ($academic_stats['graded_tasks'] / $academic_stats['total_tugas']) * 100 : 0; ?>%"
                             aria-valuenow="<?php echo $academic_stats['total_tugas'] > 0 ? ($academic_stats['graded_tasks'] / $academic_stats['total_tugas']) * 100 : 0; ?>" 
                             aria-valuemin="0" aria-valuemax="100">
                            <?php echo $academic_stats['total_tugas'] > 0 ? round(($academic_stats['graded_tasks'] / $academic_stats['total_tugas']) * 100) : 0; ?>%
                        </div>
                    </div>
                    <small class="text-muted"><?php echo $academic_stats['graded_tasks']; ?> dari <?php echo $academic_stats['total_tugas']; ?> tugas sudah dinilai</small>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">Belum ada data akademik</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Recent Submissions -->
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Pengumpulan Terbaru</h4>
                <a href="portofolio_siswa.php?id=<?php echo $siswa['id']; ?>" class="btn btn-sm btn-primary">
                    Lihat Semua
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_submissions)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">Belum ada pengumpulan tugas</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Tugas</th>
                                    <th>Deadline</th>
                                    <th>Dikumpulkan</th>
                                    <th>Status</th>
                                    <th>Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_submissions as $sub): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($sub['judul_tugas']); ?></strong>
                                        </td>
                                        <td><?php echo formatTanggal($sub['deadline']); ?></td>
                                        <td><?php echo formatTanggal($sub['waktu_pengumpulan']); ?></td>
                                        <td><?php echo getStatusBadge($sub['status']); ?></td>
                                        <td>
                                            <?php if ($sub['nilai']): ?>
                                                <span class="badge bg-success"><?php echo $sub['nilai']; ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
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
    
    <div class="col-md-4">
        <!-- Quick Actions -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Aksi Cepat</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="edit_siswa.php?id=<?php echo $siswa['id']; ?>" class="btn btn-warning">
                        <i class="bi bi-pencil me-2"></i>Edit Data
                    </a>
                    <a href="portofolio_siswa.php?id=<?php echo $siswa['id']; ?>" class="btn btn-info">
                        <i class="bi bi-award me-2"></i>Lihat Portofolio
                    </a>
                    <a href="reset_password.php?id=<?php echo $siswa['id']; ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-key me-2"></i>Reset Password
                    </a>
                    <button onclick="confirmDelete(<?php echo $siswa['id']; ?>, '<?php echo htmlspecialchars($siswa['nama_lengkap']); ?>')" 
                            class="btn btn-outline-danger">
                        <i class="bi bi-trash me-2"></i>Hapus Siswa
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Account Status -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Status Akun</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Status Login</h6>
                    <?php if ($siswa['status'] == 'aktif'): ?>
                        <div class="d-flex align-items-center">
                            <span class="badge bg-success me-2">Aktif</span>
                            <small class="text-muted">Bisa login ke sistem</small>
                        </div>
                    <?php else: ?>
                        <div class="d-flex align-items-center">
                            <span class="badge bg-danger me-2">Tidak Aktif</span>
                            <small class="text-muted">Tidak bisa login</small>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Aktivitas Terakhir</h6>
                    <small class="text-muted">
                        <?php echo $siswa['last_login'] ? 'Login terakhir: ' . formatTanggal($siswa['last_login']) : 'Belum pernah login'; ?>
                    </small>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Keamanan</h6>
                    <small class="text-muted">
                        Password terenkripsi dengan bcrypt
                    </small>
                </div>
            </div>
        </div>
        
        <!-- Performance Chart -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">Performa Akademik</h5>
            </div>
            <div class="card-body">
                <?php if ($academic_stats['total_tugas'] > 0): ?>
                    <div class="mb-3">
                        <h6 class="text-muted mb-1">Completion Rate</h6>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-<?php echo $academic_stats['graded_tasks'] / $academic_stats['total_tugas'] >= 0.8 ? 'success' : 'warning'; ?>" 
                                 style="width: <?php echo ($academic_stats['graded_tasks'] / $academic_stats['total_tugas']) * 100; ?>%"></div>
                        </div>
                        <small class="text-muted"><?php echo round(($academic_stats['graded_tasks'] / $academic_stats['total_tugas']) * 100); ?>% tugas selesai</small>
                    </div>
                    
                    <div class="mb-3">
                        <h6 class="text-muted mb-1">Grade Distribution</h6>
                        <?php if ($academic_stats['avg_nilai']): ?>
                        <div class="alert alert-info mb-0">
                            <i class="bi bi-graph-up me-2"></i>
                            Rata-rata: <?php echo round($academic_stats['avg_nilai'], 1); ?>
                            <br>
                            <small>
                                Tertinggi: <?php echo $academic_stats['max_nilai']; ?> | 
                                Terendah: <?php echo $academic_stats['min_nilai']; ?>
                            </small>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-secondary mb-0">
                            <i class="bi bi-info-circle me-2"></i>
                            Belum ada nilai
                        </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-graph-down text-muted" style="font-size: 2rem;"></i>
                        <p class="text-muted mt-2">Belum ada data performa</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, nama) {
    if (confirm(`Apakah Anda yakin ingin menghapus siswa "${nama}"?\nSemua data terkait siswa ini juga akan dihapus.`)) {
        window.location.href = `hapus_siswa.php?id=${id}`;
    }
}
</script>

<?php include '../includes/footer.php'; ?>