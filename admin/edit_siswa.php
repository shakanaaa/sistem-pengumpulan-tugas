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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $nama_lengkap = $_POST['nama_lengkap'];
    $jurusan = $_POST['jurusan'];
    $kelas = $_POST['kelas'];
    $email = $_POST['email'];
    $status = $_POST['status'];
    
    // Update password only if provided
    $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : $siswa['password'];
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET 
                              username = ?, 
                              password = ?, 
                              nama_lengkap = ?, 
                              jurusan = ?, 
                              kelas = ?, 
                              email = ?, 
                              status = ? 
                              WHERE id = ?");
        $stmt->execute([$username, $password, $nama_lengkap, $jurusan, $kelas, $email, $status, $siswa_id]);
        
        $_SESSION['success'] = "Data siswa berhasil diperbarui!";
        redirect('kelola_siswa.php');
    } catch(PDOException $e) {
        $error = "Gagal memperbarui data: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-white">
                <h4 class="mb-0">
                    <i class="bi bi-pencil me-2"></i>Edit Data Siswa
                </h4>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nama_lengkap" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" 
                                       value="<?php echo htmlspecialchars($siswa['nama_lengkap']); ?>" required>
                                <div class="invalid-feedback">Nama lengkap harus diisi!</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($siswa['username']); ?>" required>
                                <div class="invalid-feedback">Username harus diisi!</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="kelas" class="form-label">Kelas <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="kelas" name="kelas" 
                                       value="<?php echo htmlspecialchars($siswa['kelas']); ?>" required>
                                <div class="invalid-feedback">Kelas harus diisi!</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="jurusan" class="form-label">Jurusan <span class="text-danger">*</span></label>
                                <select class="form-select" id="jurusan" name="jurusan" required>
                                    <option value="">Pilih Jurusan</option>
                                    <option value="RPL" <?php echo $siswa['jurusan'] == 'RPL' ? 'selected' : ''; ?>>RPL</option>
                                    <option value="KULINER" <?php echo $siswa['jurusan'] == 'KULINER' ? 'selected' : ''; ?>>KULINER</option>
                                    <option value="BUSANA" <?php echo $siswa['jurusan'] == 'BUSANA' ? 'selected' : ''; ?>>BUSANA</option>
                                    <option value="ATPH" <?php echo $siswa['jurusan'] == 'ATPH' ? 'selected' : ''; ?>>ATPH</option>
                                </select>
                                <div class="invalid-feedback">Jurusan harus dipilih!</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($siswa['email']); ?>">
                                <div class="invalid-feedback">Format email tidak valid!</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="aktif" <?php echo $siswa['status'] == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                                    <option value="tidak aktif" <?php echo $siswa['status'] == 'tidak aktif' ? 'selected' : ''; ?>>Tidak Aktif</option>
                                </select>
                                <div class="invalid-feedback">Status harus dipilih!</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password <small class="text-muted">(Kosongkan jika tidak ingin mengubah)</small></label>
                        <input type="password" class="form-control" id="password" name="password">
                        <div class="invalid-feedback">Password harus diisi!</div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <strong>Peringatan:</strong> Mengubah status menjadi "Tidak Aktif" akan mencegah siswa untuk login.
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>Update Data
                        </button>
                        <a href="kelola_siswa.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-2"></i>Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-person-badge me-2"></i>Informasi Siswa
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-muted mb-1">ID Siswa</h6>
                    <code>#<?php echo str_pad($siswa['id'], 5, '0', STR_PAD_LEFT); ?></code>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Terdaftar Sejak</h6>
                    <span><?php echo formatTanggal($siswa['created_at']); ?></span>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Status Saat Ini</h6>
                    <?php if ($siswa['status'] == 'aktif'): ?>
                        <span class="badge bg-success">Aktif</span>
                    <?php else: ?>
                        <span class="badge bg-danger">Tidak Aktif</span>
                    <?php endif; ?>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Last Login</h6>
                    <span><?php echo $siswa['last_login'] ? formatTanggal($siswa['last_login']) : 'Belum pernah login'; ?></span>
                </div>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-graph-up me-2"></i>Statistik Akademik
                </h5>
            </div>
            <div class="card-body">
                <?php
                $stmt = $pdo->prepare("SELECT 
                    COUNT(*) as total_tugas,
                    SUM(CASE WHEN status = 'DINILAI' THEN 1 ELSE 0 END) as graded_tasks,
                    AVG(CASE WHEN nilai IS NOT NULL THEN nilai ELSE NULL END) as avg_nilai,
                    MAX(CASE WHEN nilai IS NOT NULL THEN nilai ELSE NULL END) as max_nilai,
                    MIN(CASE WHEN nilai IS NOT NULL THEN nilai ELSE NULL END) as min_nilai
                    FROM pengumpulan_tugas pt 
                    JOIN tugas t ON pt.id_tugas = t.id 
                    WHERE pt.id_user = ?");
                $stmt->execute([$siswa['id']]);
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                ?>
                
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Total Tugas</h6>
                    <span class="fw-semibold"><?php echo $stats['total_tugas']; ?></span>
                </div>
                
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Sudah Dinilai</h6>
                    <span class="fw-semibold"><?php echo $stats['graded_tasks']; ?></span>
                </div>
                
                <?php if ($stats['avg_nilai']): ?>
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Nilai Rata-rata</h6>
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
                <?php else: ?>
                <div class="text-center py-3">
                    <i class="bi bi-inbox text-muted" style="font-size: 2rem;"></i>
                    <p class="text-muted mt-2">Belum ada data akademik</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-lightning-charge me-2"></i>Aksi Cepat
                </h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="detail_siswa.php?id=<?php echo $siswa['id']; ?>" class="btn btn-outline-primary">
                        <i class="bi bi-eye me-2"></i>Lihat Detail
                    </a>
                    <a href="portofolio_siswa.php?id=<?php echo $siswa['id']; ?>" class="btn btn-outline-info">
                        <i class="bi bi-award me-2"></i>Lihat Portofolio
                    </a>
                    <a href="reset_password.php?id=<?php echo $siswa['id']; ?>" class="btn btn-outline-warning">
                        <i class="bi bi-key me-2"></i>Reset Password
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
(function () {
    'use strict'
    var forms = document.querySelectorAll('.needs-validation')
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault()
                event.stopPropagation()
            }
            form.classList.add('was-validated')
        }, false)
    })
})()
</script>

<?php include '../includes/footer.php'; ?>