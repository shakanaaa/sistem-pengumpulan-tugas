<?php
require_once '../includes/functions.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    redirect('../login.php');
}

require_once '../config/database.php';

// Get all tasks
$stmt = $pdo->query("SELECT t.*, 
                     (SELECT COUNT(*) FROM pengumpulan_tugas WHERE id_tugas = t.id) as total_pengumpulan,
                     (SELECT COUNT(*) FROM pengumpulan_tugas WHERE id_tugas = t.id AND status = 'DINILAI') as total_dinilai
                     FROM tugas t 
                     ORDER BY t.created_at DESC");
$tugas_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-list-task me-2"></i>Kelola Tugas
    </h2>
    <a href="buat_tugas.php" class="btn btn-primary">
        <i class="bi bi-plus-circle me-2"></i>Tugas Baru
    </a>
</div>

<div class="card">
    <div class="card-body">
        <?php if (empty($tugas_list)): ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox text-muted" style="font-size: 4rem;"></i>
                <h4 class="text-muted mt-3">Belum Ada Tugas</h4>
                <p class="text-muted">Buat tugas pertama Anda sekarang</p>
                <a href="buat_tugas.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle me-2"></i>Buat Tugas
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Judul Tugas</th>
                            <th>Target Jurusan</th>
                            <th>Deadline</th>
                            <th>Dibuat Oleh</th>
                            <th>Pengumpulan</th>
                            <th>Dinilai</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tugas_list as $tugas): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($tugas['judul_tugas']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars(substr($tugas['deskripsi'], 0, 100)) . '...'; ?></small>
                                </td>
                                <td>
                                    <?php if ($tugas['jurusan_target'] == 'SEMUA'): ?>
                                        <span class="badge bg-dark">Semua Jurusan</span>
                                    <?php else: ?>
                                        <span class="badge bg-<?php echo getJurusanColor($tugas['jurusan_target']); ?>">
                                            <?php echo $tugas['jurusan_target']; ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span data-deadline="<?php echo $tugas['deadline']; ?>">
                                        <?php echo formatTanggal($tugas['deadline']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($tugas['created_by']); ?></td>
                                <td>
                                    <span class="badge bg-info"><?php echo $tugas['total_pengumpulan']; ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-success"><?php echo $tugas['total_dinilai']; ?></span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="edit_tugas.php?id=<?php echo $tugas['id']; ?>" class="btn btn-outline-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="detail_tugas.php?id=<?php echo $tugas['id']; ?>" class="btn btn-outline-info">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?php echo $tugas['id']; ?>)" class="btn btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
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

<script>
function confirmDelete(id) {
    if (confirm('Apakah Anda yakin ingin menghapus tugas ini? Semua data pengumpulan akan terhapus juga.')) {
        window.location.href = 'hapus_tugas.php?id=' + id;
    }
}
</script>

<?php include '../includes/footer.php'; ?>