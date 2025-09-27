<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $nama_lengkap = $_POST['nama_lengkap'];
    $jurusan = $_POST['jurusan'];
    $kelas = $_POST['kelas'];
    $email = $_POST['email'];
    $status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, jurusan, kelas, email, role, status) 
                              VALUES (?, ?, ?, ?, ?, ?, 'siswa', ?)");
        $stmt->execute([$username, $password, $nama_lengkap, $jurusan, $kelas, $email, $status]);
        
        $_SESSION['success'] = "Siswa berhasil ditambahkan!";
        redirect('kelola_siswa.php');
    } catch(PDOException $e) {
        $error = "Gagal menambah siswa: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-white">
                <h4 class="mb-0">
                    <i class="bi bi-person-plus me-2"></i>Tambah Siswa Baru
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
                                <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" required>
                                <div class="invalid-feedback">Nama lengkap harus diisi!</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="username" name="username" required>
                                <div class="invalid-feedback">Username harus diisi!</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <div class="invalid-feedback">Password harus diisi!</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="kelas" class="form-label">Kelas <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="kelas" name="kelas" placeholder="Contoh: XII RPL 1" required>
                                <div class="invalid-feedback">Kelas harus diisi!</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="jurusan" class="form-label">Jurusan <span class="text-danger">*</span></label>
                                <select class="form-select" id="jurusan" name="jurusan" required>
                                    <option value="">Pilih Jurusan</option>
                                    <option value="RPL">Rekayasa Perangkat Lunak (RPL)</option>
                                    <option value="KULINER">Kuliner</option>
                                    <option value="BUSANA">Busana</option>
                                    <option value="ATPH">ATPH</option>
                                </select>
                                <div class="invalid-feedback">Jurusan harus dipilih!</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email">
                                <div class="invalid-feedback">Format email tidak valid!</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="aktif" selected>Aktif</option>
                            <option value="tidak aktif">Tidak Aktif</option>
                        </select>
                        <div class="invalid-feedback">Status harus dipilih!</div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>Simpan Siswa
                        </button>
                        <button type="reset" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-clockwise me-2"></i>Reset
                        </button>
                        <a href="kelola_siswa.php" class="btn btn-outline-danger">
                            <i class="bi bi-x-circle me-2"></i>Batal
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
                    <i class="bi bi-info-circle me-2"></i>Panduan
                </h5>
            </div>
            <div class="card-body">
                <h6 class="mb-3">Cara Menambah Siswa:</h6>
                <ol class="small">
                    <li class="mb-2">Isi nama lengkap siswa</li>
                    <li class="mb-2">Buat username yang unik</li>
                    <li class="mb-2">Set password awal</li>
                    <li class="mb-2">Pilih jurusan dan kelas</li>
                    <li class="mb-2">Isi email (opsional)</li>
                    <li class="mb-2">Pilih status siswa</li>
                    <li>Klik "Simpan Siswa"</li>
                </ol>
                
                <hr>
                
                <h6 class="mb-3">Tips:</h6>
                <ul class="small text-muted">
                    <li>Username biasanya menggunakan NIS atau format tertentu</li>
                    <li>Password bisa diubah oleh siswa nanti</li>
                    <li>Email digunakan untuk notifikasi</li>
                    <li>Status "Tidak Aktif" berarti siswa tidak bisa login</li>
                </ul>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-shield-check me-2"></i>Keamanan
                </h5>
            </div>
            <div class="card-body">
                <ul class="small mb-0">
                    <li>Password akan di-hash secara otomatis</li>
                    <li>Username harus unik untuk setiap siswa</li>
                    <li>Data siswa tersimpan dengan aman</li>
                    <li>Hanya admin yang bisa mengelola data siswa</li>
                </ul>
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