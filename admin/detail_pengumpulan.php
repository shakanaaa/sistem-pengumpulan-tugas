<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

$submission_id = $_GET['id'] ?? 0;

// Get submission details
$stmt = $pdo->prepare("SELECT pt.*, t.judul_tugas, t.deskripsi, t.deadline, u.nama_lengkap, u.jurusan, u.kelas 
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       JOIN users u ON pt.id_user = u.id 
                       WHERE pt.id = ?");
$stmt->execute([$submission_id]);
$submission = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$submission) {
    $_SESSION['error'] = "Data pengumpulan tidak ditemukan!";
    redirect('submissions.php');
}

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-file-earmark-text me-2"></i>Detail Pengumpulan Tugas
    </h2>
    <div>
        <?php if ($submission['status'] == 'DIKUMPULKAN'): ?>
            <a href="nilai_tugas.php?id=<?php echo $submission['id']; ?>" class="btn btn-success me-2">
                <i class="bi bi-pencil-square me-1"></i>Beri Nilai
            </a>
        <?php elseif ($submission['status'] == 'DINILAI'): ?>
            <a href="edit_nilai.php?id=<?php echo $submission['id']; ?>" class="btn btn-warning me-2">
                <i class="bi bi-pencil me-1"></i>Edit Nilai
            </a>
        <?php endif; ?>
        <a href="submissions.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <!-- Task Info -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h4 class="mb-0"><?php echo htmlspecialchars($submission['judul_tugas']); ?></h4>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Deadline:</strong></p>
                        <span class="<?php echo isDeadlinePassed($submission['deadline']) ? 'text-danger' : ''; ?>">
                            <?php echo formatTanggal($submission['deadline']); ?>
                        </span>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Status:</strong></p>
                        <?php echo getStatusBadge($submission['status']); ?>
                    </div>
                </div>

                <hr>

                <h5 class="mb-3">Deskripsi Tugas:</h5>
                <div class="bg-light p-3 rounded">
                    <?php echo nl2br(htmlspecialchars($submission['deskripsi'])); ?>
                </div>
            </div>
        </div>

        <!-- Student Submission -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-person-badge me-2"></i>Pengumpulan Siswa
                </h5>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Nama Siswa:</strong></p>
                        <p class="mb-0"><?php echo htmlspecialchars($submission['nama_lengkap']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Kelas/Jurusan:</strong></p>
                        <p class="mb-0">
                            <?php echo htmlspecialchars($submission['kelas']); ?> -
                            <span class="badge bg-<?php echo getJurusanColor($submission['jurusan']); ?>">
                                <?php echo $submission['jurusan']; ?>
                            </span>
                        </p>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Waktu Pengumpulan:</strong></p>
                        <p class="mb-0"><?php echo formatTanggal($submission['waktu_pengumpulan']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Terlambat:</strong></p>
                        <p class="mb-0">
                            <?php
                            $deadline = strtotime($submission['deadline']);
                            $submission_time = strtotime($submission['waktu_pengumpulan']);
                            echo $submission_time > $deadline ?
                                '<span class="text-danger">Ya (' . formatInterval($deadline, $submission_time) . ')</span>' :
                                '<span class="text-success">Tidak</span>';
                            ?>
                        </p>
                    </div>
                </div>

                <?php if ($submission['file_tugas']): ?>
                    <div class="mb-4">
                        <h6 class="mb-2">File Tugas:</h6>
                        <div class="d-flex align-items-center p-3 bg-light rounded">
                            <i class="bi bi-file-earmark-text text-primary fs-4 me-3"></i>
                            <div class="flex-grow-1">
                                <?php if ($submission['file_tugas']): ?>
                                    <a href="../download_simple.php?file=<?php echo urlencode($submission['file_tugas']); ?>"
                                        class="btn btn-primary" target="_blank">
                                        <i class="bi bi-download me-1"></i>Download
                                    </a>
                                <?php endif; ?>
                                <small class="text-muted ms-2"><?php echo htmlspecialchars($submission['file_tugas']); ?></small>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($submission['keterangan']): ?>
                    <div class="mb-4">
                        <h6 class="mb-2">Keterangan Siswa:</h6>
                        <div class="bg-light p-3 rounded">
                            <?php echo nl2br(htmlspecialchars($submission['keterangan'])); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($submission['status'] == 'DINILAI'): ?>
                    <div class="alert alert-success">
                        <h6 class="alert-heading">Hasil Penilaian</h6>
                        <p class="mb-2">
                            <strong>Nilai:</strong>
                            <span class="badge bg-success fs-6"><?php echo $submission['nilai']; ?></span>
                        </p>
                        <?php if ($submission['keterangan']): ?>
                            <p class="mb-0">
                                <strong>Feedback:</strong><br>
                                <?php echo nl2br(htmlspecialchars($submission['keterangan'])); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <!-- Quick Actions -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-lightning me-2"></i>Aksi Cepat
                </h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <?php if ($submission['file_tugas']): ?>
                        <a href="../download_simple.php?file=<?php echo urlencode($submission['file_tugas']); ?>"
                            class="btn btn-primary" target="_blank">
                            <i class="bi bi-download me-1"></i>Download
                        </a>
                    <?php endif; ?>

                    <?php if ($submission['status'] == 'DIKUMPULKAN'): ?>
                        <a href="nilai_tugas.php?id=<?php echo $submission['id']; ?>" class="btn btn-success">
                            <i class="bi bi-pencil-square me-2"></i>Beri Nilai
                        </a>
                    <?php elseif ($submission['status'] == 'DINILAI'): ?>
                        <a href="edit_nilai.php?id=<?php echo $submission['id']; ?>" class="btn btn-warning">
                            <i class="bi bi-pencil me-2"></i>Edit Nilai
                        </a>
                    <?php endif; ?>

                    <button onclick="window.print()" class="btn btn-outline-secondary">
                        <i class="bi bi-printer me-2"></i>Cetak Halaman
                    </button>
                </div>
            </div>
        </div>

        <!-- Submission Info -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-info-circle me-2"></i>Informasi
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-muted mb-1">ID Pengumpulan</h6>
                    <code>#<?php echo str_pad($submission['id'], 5, '0', STR_PAD_LEFT); ?></code>
                </div>

                <div class="mb-3">
                    <h6 class="text-muted mb-1">Status</h6>
                    <?php echo getStatusBadge($submission['status']); ?>
                </div>

                <?php if ($submission['nilai']): ?>
                    <div class="mb-3">
                        <h6 class="text-muted mb-1">Nilai</h6>
                        <span class="badge bg-success fs-6"><?php echo $submission['nilai']; ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Grade Statistics -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-graph-up me-2"></i>Statistik Nilai
                </h5>
            </div>
            <div class="card-body">
                <?php
                $stmt = $pdo->prepare("SELECT AVG(nilai) as avg_nilai, MAX(nilai) as max_nilai, MIN(nilai) as min_nilai 
                                      FROM pengumpulan_tugas 
                                      WHERE id_tugas = (SELECT id_tugas FROM pengumpulan_tugas WHERE id = ?) 
                                      AND nilai IS NOT NULL");
                $stmt->execute([$submission_id]);
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                ?>

                <?php if ($stats['avg_nilai']): ?>
                    <div class="mb-3">
                        <h6 class="text-muted mb-1">Rata-rata Kelas</h6>
                        <span class="fw-semibold"><?php echo round($stats['avg_nilai'], 1); ?></span>
                    </div>

                    <div class="mb-3">
                        <h6 class="text-muted mb-1">Nilai Tertinggi</h6>
                        <span class="fw-semibold text-success"><?php echo $stats['max_nilai']; ?></span>
                    </div>

                    <div class="mb-3">
                        <h6 class="text-muted mb-1">Nilai Terendah</h6>
                        <span class="fw-semibold text-danger"><?php echo $stats['min_nilai']; ?></span>
                    </div>

                    <?php if ($submission['nilai']): ?>
                        <hr>
                        <div class="text-center">
                            <small class="text-muted">Posisi siswa:</small>
                            <div class="fw-semibold mt-1">
                                <?php
                                if ($submission['nilai'] >= $stats['avg_nilai']) {
                                    echo '<span class="text-success">Di atas rata-rata</span>';
                                } else {
                                    echo '<span class="text-danger">Di bawah rata-rata</span>';
                                }
                                ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted mb-0">Belum ada data statistik</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// Helper functions
function formatFileSize($size)
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($size >= 1024 && $i < 3) {
        $size /= 1024;
        $i++;
    }
    return round($size, 2) . ' ' . $units[$i];
}

function formatInterval($start, $end)
{
    $interval = $end - $start;
    $days = floor($interval / (60 * 60 * 24));
    $hours = floor(($interval % (60 * 60 * 24)) / (60 * 60));

    if ($days > 0) {
        return "$days hari $hours jam";
    } else {
        return "$hours jam";
    }
}

include '../includes/footer.php';
?>