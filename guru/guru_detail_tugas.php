<?php
require_once '../includes/functions.php';
require_once '../config/database.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'guru') {
    redirect('../guru_login.php');
}

$tugas_id = $_GET['id'] ?? 0;

// Ambil data tugas
$stmt = $pdo->prepare("SELECT * FROM tugas WHERE id = ?");
$stmt->execute([$tugas_id]);
$tugas = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tugas) {
    die("Tugas tidak ditemukan!");
}

// Ambil data pengumpulan siswa
$stmt = $pdo->prepare("SELECT pt.*, u.nama_lengkap, u.jurusan 
                       FROM pengumpulan_tugas pt
                       JOIN users u ON pt.id_user = u.id
                       WHERE pt.id_tugas = ?");
$stmt->execute([$tugas_id]);
$pengumpulan = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="container mt-4">
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0"><?php echo htmlspecialchars($tugas['judul_tugas']); ?></h4>
                <div>
                    <a href="guru_edit_tugas.php?id=<?php echo $tugas['id']; ?>"
                        class="btn btn-sm btn-warning me-2">
                        <i class="bi bi-pencil"></i> Edit
                    </a>
                    <a href="guru_hapus_tugas.php?id=<?php echo $tugas['id']; ?>"
                        class="btn btn-sm btn-danger"
                        onclick="return confirm('Apakah Anda yakin ingin menghapus tugas ini? Semua data pengumpulan akan ikut terhapus.')">
                        <i class="bi bi-trash"></i> Hapus
                    </a>
                </div>
            </div>

            <p><?php echo nl2br(htmlspecialchars($tugas['deskripsi'])); ?></p>
            <p><strong>Deadline:</strong> <?php echo formatTanggal($tugas['deadline']); ?></p>
        </div>
    </div>


    <div class="card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Daftar Pengumpulan</h5>
        </div>
        <div class="card-body">
            <?php if ($pengumpulan): ?>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>Nama Siswa</th>
                                <th>Jurusan</th>
                                <th>Status</th>
                                <th>Nilai</th>
                                <th>Waktu Kumpul</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pengumpulan as $p): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($p['nama_lengkap']); ?></td>
                                    <td><?php echo htmlspecialchars($p['jurusan']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $p['status'] === 'DIKUMPULKAN' ? 'warning' : 'success'; ?>">
                                            <?php echo htmlspecialchars($p['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $p['nilai'] ? $p['nilai'] : '-'; ?></td>
                                    <td><?php echo formatTanggal($p['waktu_pengumpulan']); ?></td>
                                    <td>
                                        <a href="guru_nilai_tugas.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="bi bi-pencil"></i> Nilai
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-warning text-center">
                    <i class="bi bi-exclamation-circle"></i> Belum ada siswa yang mengumpulkan tugas ini.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>