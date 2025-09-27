<?php
// Aktifkan semua error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/functions.php';

// Debug: Cek session
error_log("=== DEBUG: Session Check ===");
error_log("Session data: " . print_r($_SESSION, true));

if (!isLoggedIn()) {
    error_log("ERROR: User not logged in");
    redirect('login.php');
}

require_once 'config/database.php';

// Debug: Cek koneksi database
error_log("=== DEBUG: Database Connection ===");
error_log("PDO Connection: " . ($pdo ? "Success" : "Failed"));

$tugas_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Ambil data user lengkap dari database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    error_log("ERROR: User not found with ID: $user_id");
    $_SESSION['error'] = "User tidak ditemukan!";
    redirect('login.php');
}

$jurusan = $user['jurusan'];
$kelas = $user['kelas'];

error_log("=== DEBUG: Basic Info ===");
error_log("Task ID: $tugas_id");
error_log("User ID: $user_id");
error_log("Jurusan: $jurusan");
error_log("Kelas: $kelas");

// Validasi ID tugas
if (empty($tugas_id) || !is_numeric($tugas_id)) {
    error_log("ERROR: Invalid task ID: $tugas_id");
    $_SESSION['error'] = "ID tugas tidak valid!";
    redirect('tugas.php');
}

// Get task details dengan error handling
try {
    $stmt = $pdo->prepare("SELECT * FROM tugas WHERE id = ?");
    $stmt->execute([$tugas_id]);
    $tugas = $stmt->fetch(PDO::FETCH_ASSOC);
    
    error_log("=== DEBUG: Task Query ===");
    error_log("Task found: " . ($tugas ? "Yes" : "No"));
    if ($tugas) {
        error_log("Task data: " . print_r($tugas, true));
    }
} catch (PDOException $e) {
    error_log("ERROR: Task query failed: " . $e->getMessage());
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    redirect('tugas.php');
}

if (!$tugas) {
    error_log("ERROR: Task not found with ID: $tugas_id");
    $_SESSION['error'] = "Tugas tidak ditemukan!";
    redirect('tugas.php');
}

// Get user's submission
try {
    $stmt = $pdo->prepare("SELECT * FROM pengumpulan_tugas WHERE id_tugas = ? AND id_user = ?");
    $stmt->execute([$tugas_id, $user_id]);
    $submission = $stmt->fetch(PDO::FETCH_ASSOC);
    
    error_log("=== DEBUG: Submission Query ===");
    error_log("Submission found: " . ($submission ? "Yes" : "No"));
    if ($submission) {
        error_log("Submission data: " . print_r($submission, true));
    }
} catch (PDOException $e) {
    error_log("ERROR: Submission query failed: " . $e->getMessage());
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    redirect('tugas.php');
}

// Get similar tasks
try {
    $stmt = $pdo->prepare("SELECT id, judul_tugas, deadline 
                           FROM tugas 
                           WHERE (jurusan_target = ? OR jurusan_target = 'SEMUA') 
                           AND id != ? 
                           ORDER BY deadline DESC 
                           LIMIT 3");
    $stmt->execute([$jurusan, $tugas_id]);
    $similar_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("ERROR: Similar tasks query failed: " . $e->getMessage());
    $similar_tasks = [];
}

// Update session dengan data terbaru
$_SESSION['jurusan'] = $jurusan;
$_SESSION['kelas'] = $kelas;
$_SESSION['nama_lengkap'] = $user['nama_lengkap'];

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <!-- Task Header -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h2 class="mb-2"><?php echo htmlspecialchars($tugas['judul_tugas']); ?></h2>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <?php if ($tugas['jurusan_target'] == 'SEMUA'): ?>
                                <span class="badge bg-dark fs-6">Semua Jurusan</span>
                            <?php else: ?>
                                <span class="badge bg-<?php echo getJurusanColor($tugas['jurusan_target']); ?> fs-6">
                                    <?php echo $tugas['jurusan_target']; ?>
                                </span>
                            <?php endif; ?>
                            <span class="badge bg-<?php echo isDeadlinePassed($tugas['deadline']) ? 'danger' : 'primary'; ?> fs-6">
                                <i class="bi bi-calendar3 me-1"></i>
                                <?php echo formatTanggal($tugas['deadline']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-secondary">ID: #<?php echo str_pad($tugas['id'], 5, '0', STR_PAD_LEFT); ?></span>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-person-badge text-primary me-2"></i>
                            <div>
                                <small class="text-muted d-block">Dibuat Oleh</small>
                                <span class="fw-semibold"><?php echo htmlspecialchars($tugas['created_by']); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-clock-history text-primary me-2"></i>
                            <div>
                                <small class="text-muted d-block">Dibuat Tanggal</small>
                                <span class="fw-semibold"><?php echo formatTanggal($tugas['created_at']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Task Description -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0">
                    <i class="bi bi-file-text me-2"></i>Deskripsi Tugas
                </h5>
            </div>
            <div class="card-body">
                <div class="bg-light p-4 rounded-3">
                    <?php echo nl2br(htmlspecialchars($tugas['deskripsi'])); ?>
                </div>
            </div>
        </div>

        <!-- Submission Section -->
        <?php if ($tugas['jurusan_target'] == 'SEMUA' || $tugas['jurusan_target'] == $jurusan): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0">
                        <i class="bi bi-cloud-upload me-2"></i>Status Pengumpulan
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($submission): ?>
                        <!-- Submitted Status -->
                        <div class="alert <?php echo $submission['status'] == 'DINILAI' ? 'alert-success' : 'alert-info'; ?> alert-dismissible fade show" role="alert">
                            <div class="d-flex align-items-center">
                                <i class="bi <?php echo $submission['status'] == 'DINILAI' ? 'bi-check-circle-fill' : 'bi-hourglass-split'; ?> me-2"></i>
                                <div>
                                    <h6 class="alert-heading mb-1">
                                        <?php if ($submission['status'] == 'DINILAI'): ?>
                                            Tugas Sudah Dinilai
                                        <?php else: ?>
                                            Tugas Sedang Dinilai
                                        <?php endif; ?>
                                    </h6>
                                    <p class="mb-1">
                                        <strong>Dikumpulkan:</strong> <?php echo formatTanggal($submission['waktu_pengumpulan']); ?>
                                    </p>
                                    <?php if ($submission['nilai']): ?>
                                        <p class="mb-0">
                                            <strong>Nilai:</strong>
                                            <span class="badge bg-success fs-6"><?php echo $submission['nilai']; ?></span>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ($submission['keterangan']): ?>
                                <hr>
                                <p class="mb-0">
                                    <strong>Keterangan:</strong><br>
                                    <?php echo nl2br(htmlspecialchars($submission['keterangan'])); ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <?php if ($submission['file_tugas']): ?>
                            <div class="mt-3">
                                <h6>File Tugas Anda:</h6>
                                <div class="d-flex align-items-center p-3 bg-light rounded">
                                    <i class="bi bi-file-earmark-text text-primary fs-4 me-3"></i>
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold"><?php echo htmlspecialchars($submission['file_tugas']); ?></div>
                                        <small class="text-muted">Dikumpulkan pada <?php echo formatTanggal($submission['waktu_pengumpulan']); ?></small>
                                    </div>
                                    <a href="download_simple.php?file=<?php echo urlencode($submission['file_tugas']); ?>"
                                        class="btn btn-outline-primary" target="_blank">
                                        <i class="bi bi-download"></i> Download
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (!isDeadlinePassed($tugas['deadline']) && $submission['status'] != 'DINILAI'): ?>
                            <div class="mt-4 text-center">
                                <a href="kumpulkan_tugas.php?id=<?php echo $tugas_id; ?>" class="btn btn-warning">
                                    <i class="bi bi-arrow-clockwise me-2"></i>Perbarui Pengumpulan
                                </a>
                                <small class="text-muted d-block mt-2">Anda masih bisa memperbarui tugas sebelum deadline</small>
                            </div>
                        <?php endif; ?>
                    <?php elseif (!isDeadlinePassed($tugas['deadline'])): ?>
                        <!-- Can Submit -->
                        <div class="text-center py-5">
                            <div class="mb-4">
                                <i class="bi bi-pencil-square text-primary" style="font-size: 5rem;"></i>
                            </div>
                            <h4 class="mb-3">Kerjakan Tugas Sekarang</h4>
                            <p class="text-muted mb-4">
                                <?php
                                $time_left = strtotime($tugas['deadline']) - time();
                                $days_left = floor($time_left / (60 * 60 * 24));
                                $hours_left = floor(($time_left % (60 * 60 * 24)) / (60 * 60));

                                if ($days_left > 0) {
                                    echo "Anda memiliki $days_left hari $hours_left jam lagi untuk mengerjakan tugas ini.";
                                } elseif ($hours_left > 0) {
                                    echo "Hanya $hours_left jam lagi sebelum deadline!";
                                } else {
                                    echo "Kerjakan sekarang sebelum terlambat!";
                                }
                                ?>
                            </p>
                            <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                                <a href="kumpulkan_tugas.php?id=<?php echo $tugas_id; ?>"
                                    class="btn btn-primary btn-lg animate-pulse">
                                    <i class="bi bi-pencil-square me-2"></i>Mulai Mengerjakan
                                </a>
                                <button class="btn btn-outline-secondary btn-lg" onclick="showInstructions()">
                                    <i class="bi bi-info-circle me-2"></i>Panduan
                                </button>
                            </div>
                        </div>

                        <!-- Instructions Modal -->
                        <div class="modal fade" id="instructionsModal" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Panduan Pengerjaan Tugas</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <h6 class="mb-3">Langkah-langkah:</h6>
                                        <ol>
                                            <li class="mb-2">Baca deskripsi tugas dengan teliti</li>
                                            <li class="mb-2">Kerjakan tugas sesuai instruksi</li>
                                            <li class="mb-2">Simpan hasil dalam format yang diminta</li>
                                            <li class="mb-2">Klik "Mulai Mengerjakan" untuk mengumpulkan</li>
                                            <li>Upload file dan tambahkan keterangan jika perlu</li>
                                        </ol>

                                        <h6 class="mb-3 mt-4">Format File yang Diperbolehkan:</h6>
                                        <ul>
                                            <li>PDF (Portable Document Format)</li>
                                            <li>DOC/DOCX (Microsoft Word)</li>
                                            <li>JPG/JPEG (Gambar)</li>
                                            <li>PNG (Gambar)</li>
                                        </ul>

                                        <div class="alert alert-info mt-3">
                                            <i class="bi bi-info-circle me-2"></i>
                                            <strong>Catatan:</strong> Maksimal ukuran file 10MB
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                        <a href="kumpulkan_tugas.php?id=<?php echo $tugas_id; ?>" class="btn btn-primary">
                                            Mulai Mengerjakan
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Expired -->
                        <div class="text-center py-5">
                            <div class="mb-4">
                                <i class="bi bi-x-circle text-danger" style="font-size: 5rem;"></i>
                            </div>
                            <h4 class="mb-3">Deadline Telah Berakhir</h4>
                            <p class="text-muted mb-4">
                                Maaf, Anda tidak dapat mengumpulkan tugas ini lagi karena telah melewati batas waktu.
                            </p>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <strong>Deadline:</strong> <?php echo formatTanggal($tugas['deadline']); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <!-- Task Info -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0">
                    <i class="bi bi-info-circle me-2"></i>Informasi Tugas
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Status Deadline</h6>
                    <?php if (isDeadlinePassed($tugas['deadline'])): ?>
                        <span class="badge bg-danger">Deadline Telah Berakhir</span>
                    <?php else: ?>
                        <span class="badge bg-success">Masih Aktif</span>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <h6 class="text-muted mb-1">Waktu Tersisa</h6>
                    <?php
                    if (!isDeadlinePassed($tugas['deadline'])) {
                        $time_left = strtotime($tugas['deadline']) - time();
                        $days_left = floor($time_left / (60 * 60 * 24));
                        $hours_left = floor(($time_left % (60 * 60 * 24)) / (60 * 60));

                        if ($days_left > 0) {
                            echo "<span class='fw-semibold'>$days_left hari $hours_left jam</span>";
                        } else {
                            echo "<span class='fw-semibold text-danger'>$hours_left jam</span>";
                        }
                    } else {
                        echo "<span class='text-muted'>Waktu habis</span>";
                    }
                    ?>
                </div>

                <div class="mb-3">
                    <h6 class="text-muted mb-1">ID Tugas</h6>
                    <code>#<?php echo str_pad($tugas['id'], 5, '0', STR_PAD_LEFT); ?></code>
                </div>

                <div class="mb-3">
                    <h6 class="text-muted mb-1">Target Siswa</h6>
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
                    <button onclick="window.print()" class="btn btn-outline-primary">
                        <i class="bi bi-printer me-2"></i>Cetak Halaman
                    </button>
                    <button onclick="shareTask()" class="btn btn-outline-secondary">
                        <i class="bi bi-share me-2"></i>Bagikan
                    </button>
                </div>
            </div>
        </div>

        <!-- Guide -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0">
                    <i class="bi bi-lightbulb me-2"></i>Panduan Pengerjaan
                </h5>
            </div>
            <div class="card-body">
                <h6 class="mb-3">Langkah-langkah:</h6>
                <ol class="small">
                    <li class="mb-2">Baca deskripsi tugas dengan teliti</li>
                    <li class="mb-2">Kerjakan tugas sesuai instruksi</li>
                    <li class="mb-2">Simpan hasil dalam format yang diminta</li>
                    <li class="mb-2">Kumpulkan sebelum deadline</li>
                    <li>Tunggu hasil penilaian dari guru</li>
                </ol>

                <hr>

                <h6 class="mb-3">Format File yang Diperbolehkan:</h6>
                <ul class="small mb-0">
                    <li>PDF (Portable Document Format)</li>
                    <li>DOC/DOCX (Microsoft Word)</li>
                    <li>JPG/JPEG (Gambar)</li>
                    <li>PNG (Gambar)</li>
                </ul>

                <div class="mt-3 p-2 bg-light rounded">
                    <small class="text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        Maksimal ukuran file: 10MB
                    </small>
                </div>
            </div>
        </div>

        <!-- Similar Tasks -->
        <?php if (!empty($similar_tasks)): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 py-3">
                    <h5 class="mb-0">
                        <i class="bi bi-list-task me-2"></i>Tugas Lainnya
                    </h5>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <?php foreach ($similar_tasks as $task): ?>
                            <a href="detail_tugas.php?id=<?php echo $task['id']; ?>"
                                class="list-group-item list-group-item-action border-0 px-0">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($task['judul_tugas']); ?></h6>
                                        <small class="text-muted">
                                            <i class="bi bi-calendar3 me-1"></i>
                                            <?php echo formatTanggal($task['deadline']); ?>
                                        </small>
                                    </div>
                                    <i class="bi bi-chevron-right text-muted"></i>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function showInstructions() {
        var modal = new bootstrap.Modal(document.getElementById('instructionsModal'));
        modal.show();
    }

    function shareTask() {
        if (navigator.share) {
            navigator.share({
                title: '<?php echo htmlspecialchars($tugas['judul_tugas']); ?>',
                text: 'Saya sedang mengerjakan tugas ini',
                url: window.location.href
            });
        } else {
            // Fallback for browsers that don't support Web Share API
            navigator.clipboard.writeText(window.location.href).then(() => {
                alert('Link telah disalin ke clipboard!');
            });
        }
    }

    // Add countdown timer
    function updateCountdown() {
        const deadline = new Date('<?php echo $tugas['deadline']; ?>').getTime();
        const now = new Date().getTime();
        const distance = deadline - now;

        if (distance > 0) {
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));

            // Update countdown elements if they exist
            const countdownElements = document.querySelectorAll('.countdown');
            countdownElements.forEach(el => {
                el.innerHTML = `${days}d ${hours}h ${minutes}m`;
            });
        }
    }

    // Update countdown every minute
    setInterval(updateCountdown, 60000);
    updateCountdown();
</script>

<style>
    @keyframes pulse {
        0% {
            box-shadow: 0 0 0 0 rgba(13, 110, 253, 0.7);
        }

        70% {
            box-shadow: 0 0 0 10px rgba(13, 110, 253, 0);
        }

        100% {
            box-shadow: 0 0 0 0 rgba(13, 110, 253, 0);
        }
    }

    .animate-pulse {
        animation: pulse 2s infinite;
    }

    .card {
        transition: transform 0.2s ease;
    }

    .card:hover {
        transform: translateY(-2px);
    }

    .list-group-item:hover {
        background-color: rgba(13, 110, 253, 0.05);
    }
</style>

<?php include 'includes/footer.php'; ?> 