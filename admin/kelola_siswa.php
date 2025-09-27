<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

// Handle form actions
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? '';

// Delete student
if ($action == 'delete' && $id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'siswa'");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Siswa berhasil dihapus!";
    } catch(PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus siswa: " . $e->getMessage();
    }
    redirect('kelola_siswa.php');
}

// Edit student
if ($action == 'edit' && $id && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $nama_lengkap = $_POST['nama_lengkap'];
    $jurusan = $_POST['jurusan'];
    $kelas = $_POST['kelas'];
    $email = $_POST['email'];
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET username = ?, nama_lengkap = ?, jurusan = ?, kelas = ?, email = ? WHERE id = ? AND role = 'siswa'");
        $stmt->execute([$username, $nama_lengkap, $jurusan, $kelas, $email, $id]);
        $_SESSION['success'] = "Data siswa berhasil diperbarui!";
    } catch(PDOException $e) {
        $_SESSION['error'] = "Gagal memperbarui data siswa: " . $e->getMessage();
    }
    redirect('kelola_siswa.php');
}

// Add new student
if ($action == 'add' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $nama_lengkap = $_POST['nama_lengkap'];
    $jurusan = $_POST['jurusan'];
    $kelas = $_POST['kelas'];
    $email = $_POST['email'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, jurusan, kelas, email, role) VALUES (?, ?, ?, ?, ?, ?, 'siswa')");
        $stmt->execute([$username, $password, $nama_lengkap, $jurusan, $kelas, $email]);
        $_SESSION['success'] = "Siswa berhasil ditambahkan!";
    } catch(PDOException $e) {
        $_SESSION['error'] = "Gagal menambahkan siswa: " . $e->getMessage();
    }
    redirect('kelola_siswa.php');
}

// Get all students with search and filter
$search = $_GET['search'] ?? '';
$jurusan_filter = $_GET['jurusan'] ?? '';
$kelas_filter = $_GET['kelas'] ?? '';

$query = "SELECT * FROM users WHERE role = 'siswa'";
$params = [];

if ($search) {
    $query .= " AND (username LIKE ? OR nama_lengkap LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($jurusan_filter) {
    $query .= " AND jurusan = ?";
    $params[] = $jurusan_filter;
}

if ($kelas_filter) {
    $query .= " AND kelas LIKE ?";
    $params[] = "%$kelas_filter%";
}

$query .= " ORDER BY jurusan, kelas, nama_lengkap";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'siswa'");
$total_students = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT jurusan, COUNT(*) as total FROM users WHERE role = 'siswa' GROUP BY jurusan");
$students_by_major = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique classes
$stmt = $pdo->query("SELECT DISTINCT kelas FROM users WHERE role = 'siswa' ORDER BY kelas");
$classes = $stmt->fetchAll(PDO::FETCH_COLUMN);

include '../includes/header.php';
?>

<div class="content-wrapper p-4">
    <section class="content">
      <div class="container-fluid">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0"><i class="fas fa-users me-2"></i>Kelola Siswa</h1>
            <div>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                    <i class="fas fa-plus me-2"></i>Tambah Siswa
                </button>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="card-title">Total Siswa</h5>
                                <h2 class="mb-0"><?php echo $total_students; ?></h2>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-users fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Distribusi per Jurusan</h5>
                        <div class="row">
                            <?php foreach ($students_by_major as $major): ?>
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <div class="h4 text-<?php echo getJurusanColor($major['jurusan']); ?>">
                                            <?php echo $major['total']; ?>
                                        </div>
                                        <small class="text-muted"><?php echo $major['jurusan']; ?></small>
                                        <div class="progress mt-2" style="height: 5px;">
                                            <div class="progress-bar bg-<?php echo getJurusanColor($major['jurusan']); ?>" 
                                                 style="width: <?php echo ($major['total'] / $total_students) * 100; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Cari</label>
                        <input type="text" class="form-control" name="search" 
                               placeholder="Username, nama, atau email..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Jurusan</label>
                        <select class="form-select" name="jurusan">
                            <option value="">Semua Jurusan</option>
                            <option value="RPL" <?php echo $jurusan_filter == 'RPL' ? 'selected' : ''; ?>>RPL</option>
                            <option value="KULINER" <?php echo $jurusan_filter == 'KULINER' ? 'selected' : ''; ?>>KULINER</option>
                            <option value="BUSANA" <?php echo $jurusan_filter == 'BUSANA' ? 'selected' : ''; ?>>BUSANA</option>
                            <option value="ATPH" <?php echo $jurusan_filter == 'ATPH' ? 'selected' : ''; ?>>ATPH</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Kelas</label>
                        <select class="form-select" name="kelas">
                            <option value="">Semua Kelas</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class; ?>" <?php echo $kelas_filter == $class ? 'selected' : ''; ?>>
                                    <?php echo $class; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search me-2"></i>Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Students Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th width="5%">No</th>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Jurusan</th>
                                <th>Kelas</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($students)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">Tidak ada data siswa</td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; ?>
                                <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo htmlspecialchars($student['username']); ?></td>
                                        <td><?php echo htmlspecialchars($student['nama_lengkap']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo getJurusanColor($student['jurusan']); ?>">
                                                <?php echo $student['jurusan']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($student['kelas']); ?></td>
                                        <td><?php echo htmlspecialchars($student['email'] ?? '-'); ?></td>
                                        <td>
                                            <?php
                                            // Check if student has submitted any tasks
                                            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pengumpulan_tugas pt 
                                                                  JOIN users u ON pt.id_user = u.id 
                                                                  WHERE u.id = ?");
                                            $stmt->execute([$student['id']]);
                                            $submission_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                                            
                                            if ($submission_count > 0) {
                                                echo '<span class="badge bg-success">Aktif</span>';
                                            } else {
                                                echo '<span class="badge bg-secondary">Baru</span>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">
                                                    <i class="fas fa-cog"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li>
                                                        <a class="dropdown-item" href="#" data-bs-toggle="modal" 
                                                           data-bs-target="#editModal<?php echo $student['id']; ?>">
                                                            <i class="fas fa-edit me-2"></i>Edit
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="#" data-bs-toggle="modal" 
                                                           data-bs-target="#resetPasswordModal<?php echo $student['id']; ?>">
                                                            <i class="fas fa-key me-2"></i>Reset Password
                                                        </a>
                                                    </li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" 
                                                           data-bs-target="#deleteModal<?php echo $student['id']; ?>">
                                                            <i class="fas fa-trash me-2"></i>Hapus
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
      </div>
    </section>
</div>

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Tambah Siswa Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="kelola_siswa.php?action=add">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" name="nama_lengkap" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jurusan</label>
                        <select class="form-select" name="jurusan" required>
                            <option value="">Pilih Jurusan</option>
                            <option value="RPL">RPL</option>
                            <option value="KULINER">KULINER</option>
                            <option value="BUSANA">BUSANA</option>
                            <option value="ATPH">ATPH</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kelas</label>
                        <input type="text" class="form-control" name="kelas" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modals for each student -->
<?php foreach ($students as $student): ?>
<!-- Edit Modal -->
<div class="modal fade" id="editModal<?php echo $student['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Data Siswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="kelola_siswa.php?action=edit&id=<?php echo $student['id']; ?>">
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" 
                               value="<?php echo htmlspecialchars($student['username']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" name="nama_lengkap" 
                               value="<?php echo htmlspecialchars($student['nama_lengkap']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jurusan</label>
                        <select class="form-select" name="jurusan" required>
                            <option value="RPL" <?php echo $student['jurusan'] == 'RPL' ? 'selected' : ''; ?>>RPL</option>
                            <option value="KULINER" <?php echo $student['jurusan'] == 'KULINER' ? 'selected' : ''; ?>>KULINER</option>
                            <option value="BUSANA" <?php echo $student['jurusan'] == 'BUSANA' ? 'selected' : ''; ?>>BUSANA</option>
                            <option value="ATPH" <?php echo $student['jurusan'] == 'ATPH' ? 'selected' : ''; ?>>ATPH</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kelas</label>
                        <input type="text" class="form-control" name="kelas" 
                               value="<?php echo htmlspecialchars($student['kelas']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" 
                               value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal<?php echo $student['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-key me-2"></i>Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin mereset password untuk siswa <strong><?php echo htmlspecialchars($student['nama_lengkap']); ?></strong>?</p>
                <p class="text-muted">Password baru akan direset menjadi "password123"</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <form method="POST" action="reset_password.php" style="display: inline;">
                    <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
                    <button type="submit" class="btn btn-warning">Reset Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal<?php echo $student['id']; ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Hapus Siswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus siswa <strong><?php echo htmlspecialchars($student['nama_lengkap']); ?></strong>?</p>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Tindakan ini tidak dapat dibatalkan dan semua data terkait siswa akan dihapus!
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <a href="kelola_siswa.php?action=delete&id=<?php echo $student['id']; ?>" class="btn btn-danger">Hapus</a>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- AdminLTE + Bootstrap JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

</body>
</html>

<?php $pdo = null; ?>