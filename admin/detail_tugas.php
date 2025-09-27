<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

$tugas_id = $_GET['id'] ?? 0;

// Get task details
$stmt = $pdo->prepare("SELECT * FROM tugas WHERE id = ?");
$stmt->execute([$tugas_id]);
$tugas = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tugas) {
    $_SESSION['error'] = "Tugas tidak ditemukan!";
    redirect('kelola_tugas.php');
}

// Get all submissions for this task
$stmt = $pdo->prepare("SELECT pt.*, u.nama_lengkap, u.jurusan, u.kelas 
                       FROM pengumpulan_tugas pt 
                       JOIN users u ON pt.id_user = u.id 
                       WHERE pt.id_tugas = ? 
                       ORDER BY pt.waktu_pengumpulan DESC");
$stmt->execute([$tugas_id]);
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$total_siswa = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'siswa'")->fetch(PDO::FETCH_ASSOC)['total'];
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pengumpulan_tugas WHERE id_tugas = ?");
$stmt->execute([$tugas_id]);
$total_dikumpulkan = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pengumpulan_tugas WHERE id_tugas = ? AND status = 'DINILAI'");
$stmt->execute([$tugas_id]);
$total_dinilai = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-eye me-2"></i>Detail Tugas
    </h2>
    <div>
        <a href="edit_tugas.php?id=<?php echo $tugas_id; ?>" class="btn btn-warning me-2">
            <i class="bi bi-pencil me-2"></i>Edit Tugas
        </a>
        <a href="kelola_tugas.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i>Kembali
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h4 class="mb-0"><?php echo htmlspecialchars($tugas['judul_tugas']); ?></h4>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Target Jurusan:</strong></p>
                        <?php if ($tugas['jurusan_target'] == 'SEMUA'): ?>
                            <span class="badge bg-dark fs-6">Semua Jurusan</span>
                        <?php else: ?>
                            <span class="badge bg-<?php echo getJurusanColor($tugas['jurusan_target']); ?> fs-6">
                                <?php echo $tugas['jurusan_target']; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Deadline:</strong></p>
                        <span class="<?php echo isDeadlinePassed($tugas['deadline']) ? 'deadline-urgent' : ''; ?>">
                            <?php echo formatTanggal($tugas['deadline']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Dibuat Oleh:</strong></p>
                        <span><?php echo htmlspecialchars($tugas['created_by']); ?></span>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Dibuat Tanggal:</strong></p>
                        <span><?php echo formatTanggal($tugas['created_at']); ?></span>
                    </div>
                </div>
                
                <hr>
                
                <h5 class="mb-3">Deskripsi Tugas:</h5>
                <div class="bg-light p-3 rounded">
                    <?php echo nl2br(htmlspecialchars($tugas['deskripsi'])); ?>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-file-earmark-check me-2"></i>Daftar Pengumpulan
                </h5>
                <span class="badge bg-info"><?php echo count($submissions); ?> pengumpulan</span>
            </div>
            <div class="card-body">
                <?php if (empty($submissions)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-3">Belum ada siswa yang mengumpulkan tugas</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nama Siswa</th>
                                    <th>Jurusan</th>
                                    <th>Kelas</th>
                                    <th>Waktu Pengumpulan</th>
                                    <th>Status</th>
                                    <th>Nilai</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($submissions as $sub): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($sub['nama_lengkap']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo getJurusanColor($sub['jurusan']); ?>">
                                                <?php echo $sub['jurusan']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($sub['kelas']); ?></td>
                                        <td><?php echo formatTanggal($sub['waktu_pengumpulan']); ?></td>
                                        <td><?php echo getStatusBadge($sub['status']); ?></td>
                                        <td>
                                            <?php if ($sub['nilai']): ?>
                                                <span class="badge bg-success"><?php echo $sub['nilai']; ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($sub['file_tugas']): ?>
                                                <a href="../uploads/<?php echo htmlspecialchars($sub['file_tugas']); ?>" 
                                                   class="btn btn-sm btn-outline-primary me-1" target="_blank">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($sub['status'] == 'DIKUMPULKAN'): ?>
                                                <a href="nilai_tugas.php?id=<?php echo $sub['id']; ?>" 
                                                   class="btn btn-sm btn-success">
                                                    <i class="bi bi-pencil-square"></i> Nilai
                                                </a>
                                            <?php elseif ($sub['status'] == 'DINILAI'): ?>
                                                <a href="edit_nilai.php?id=<?php echo $sub['id']; ?>" 
                                                   class="btn btn-sm btn-warning">
                                                    <i class="bi bi-pencil"></i> Edit Nilai
                                                </a>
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
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-graph-up me-2"></i>Statistik Pengumpulan
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Total Siswa</span>
                        <span><?php echo $total_siswa; ?></span>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Sudah Dikumpulkan</span>
                        <span><?php echo $total_dikumpulkan; ?></span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar bg-info" 
                             style="width: <?php echo $total_siswa > 0 ? ($total_dikumpulkan / $total_siswa) * 100 : 0; ?>%"></div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Sudah Dinilai</span>
                        <span><?php echo $total_dinilai; ?></span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar bg-success" 
                             style="width: <?php echo $total_dikumpulkan > 0 ? ($total_dinilai / $total_dikumpulkan) * 100 : 0; ?>%"></div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Belum Dinilai</span>
                        <span><?php echo $total_dikumpulkan - $total_dinilai; ?></span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar bg-warning" 
                             style="width: <?php echo $total_dikumpulkan > 0 ? (($total_dikumpulkan - $total_dinilai) / $total_dikumpulkan) * 100 : 0; ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-info-circle me-2"></i>Informasi Tugas
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-muted">Status Deadline</h6>
                    <?php if (isDeadlinePassed($tugas['deadline'])): ?>
                        <span class="badge bg-danger">Deadline Telah Berakhir</span>
                    <?php else: ?>
                        <span class="badge bg-success">Masih Aktif</span>
                    <?php endif; ?>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted">ID Tugas</h6>
                    <code>#<?php echo str_pad($tugas['id'], 5, '0', STR_PAD_LEFT); ?></code>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted">Target Siswa</h6>
                    <?php
                    if ($tugas['jurusan_target'] == 'SEMUA') {
                        echo '<span class="text-primary">Semua siswa aktif</span>';
                    } else {
                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM users WHERE jurusan = ? AND role = 'siswa'");
                        $stmt->execute([$tugas['jurusan_target']]);
                        $count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                        echo '<span class="text-primary">' . $count . ' siswa jurusan ' . $tugas['jurusan_target'] . '</span>';
                    }
                    ?>
                </div>
                
                <hr>
                
                <div class="d-grid gap-2">
                    <button onclick="exportSubmissions(<?php echo $tugas_id; ?>)" class="btn btn-outline-primary">
                        <i class="bi bi-download me-2"></i>Export Data
                    </button>
                    <button onclick="window.print()" class="btn btn-outline-secondary">
                        <i class="bi bi-printer me-2"></i>Cetak Halaman
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportSubmissions(tugasId) {
    window.location.href = 'export_pengumpulan.php?id=' + tugasId;
}
</script>

<?php include '../includes/footer.php'; ?>