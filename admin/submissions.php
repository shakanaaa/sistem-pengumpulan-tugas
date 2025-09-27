<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

// Get all submissions with filtering
$jurusan_filter = $_GET['jurusan'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$query = "SELECT pt.*, t.judul_tugas, t.deadline, u.nama_lengkap, u.jurusan, u.kelas 
          FROM pengumpulan_tugas pt 
          JOIN tugas t ON pt.id_tugas = t.id 
          JOIN users u ON pt.id_user = u.id 
          WHERE 1=1";

$params = [];

if ($jurusan_filter) {
    $query .= " AND u.jurusan = ?";
    $params[] = $jurusan_filter;
}

if ($status_filter) {
    $query .= " AND pt.status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $query .= " AND (t.judul_tugas LIKE ? OR u.nama_lengkap LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY pt.waktu_pengumpulan DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total FROM pengumpulan_tugas WHERE status = 'DIKUMPULKAN'");
$pending_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM pengumpulan_tugas WHERE status = 'DINILAI'");
$graded_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-file-earmark-check me-2"></i>Daftar Pengumpulan Tugas
    </h2>
    <div>
        <span class="badge bg-warning me-2"><?php echo $pending_count; ?> Menunggu Nilai</span>
        <span class="badge bg-success"><?php echo $graded_count; ?> Sudah Dinilai</span>
    </div>
</div>

<!-- Filter Section -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Jurusan</label>
                <select name="jurusan" class="form-select">
                    <option value="">Semua Jurusan</option>
                    <option value="RPL" <?php echo $jurusan_filter == 'RPL' ? 'selected' : ''; ?>>RPL</option>
                    <option value="KULINER" <?php echo $jurusan_filter == 'KULINER' ? 'selected' : ''; ?>>KULINER</option>
                    <option value="BUSANA" <?php echo $jurusan_filter == 'BUSANA' ? 'selected' : ''; ?>>BUSANA</option>
                    <option value="ATPH" <?php echo $jurusan_filter == 'ATPH' ? 'selected' : ''; ?>>ATPH</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="DIKUMPULKAN" <?php echo $status_filter == 'DIKUMPULKAN' ? 'selected' : ''; ?>>Menunggu Nilai</option>
                    <option value="DINILAI" <?php echo $status_filter == 'DINILAI' ? 'selected' : ''; ?>>Sudah Dinilai</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Cari</label>
                <input type="text" name="search" class="form-control" placeholder="Nama siswa atau judul tugas..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Submissions Table -->
<div class="card">
    <div class="card-body">
        <?php if (empty($submissions)): ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                <h4 class="text-muted mt-3">Tidak ada data pengumpulan</h4>
                <p class="text-muted">Coba ubah filter atau cari dengan kata kunci lain</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Siswa</th>
                            <th>Tugas</th>
                            <th>Jurusan</th>
                            <th>Waktu Pengumpulan</th>
                            <th>File</th>
                            <th>Status</th>
                            <th>Nilai</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($submissions as $sub): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($sub['nama_lengkap']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($sub['kelas']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($sub['judul_tugas']); ?></strong>
                                        <br>
                                        <small class="text-muted">Deadline: <?php echo formatTanggal($sub['deadline']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo getJurusanColor($sub['jurusan']); ?>">
                                        <?php echo $sub['jurusan']; ?>
                                    </span>
                                </td>
                                <td><?php echo formatTanggal($sub['waktu_pengumpulan']); ?></td>
                                <td>
                                    <?php if ($sub['file_tugas']): ?>
                                        <a href="../download_simple.php?file=<?php echo urlencode($sub['file_tugas']); ?>"
                                            class="btn btn-sm btn-outline-primary" target="_blank">
                                            <i class="bi bi-download"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo getStatusBadge($sub['status']); ?></td>
                                <td>
                                    <?php if ($sub['nilai']): ?>
                                        <span class="badge bg-success fs-6"><?php echo $sub['nilai']; ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($sub['status'] == 'DIKUMPULKAN'): ?>
                                            <a href="nilai_tugas.php?id=<?php echo $sub['id']; ?>"
                                                class="btn btn-success" title="Berikan Nilai">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                        <?php elseif ($sub['status'] == 'DINILAI'): ?>
                                            <a href="edit_nilai.php?id=<?php echo $sub['id']; ?>"
                                                class="btn btn-warning" title="Edit Nilai">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="detail_pengumpulan.php?id=<?php echo $sub['id']; ?>"
                                            class="btn btn-info" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>