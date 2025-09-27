<?php
require_once '../includes/functions.php';
require_once '../config/database.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'guru') {
    redirect('../login.php');
}

$id = $_GET['id'] ?? null;
if (!$id) {
    redirect('guru_nilai_tugas.php');
}

// Ambil data pengumpulan tugas
$stmt = $pdo->prepare("SELECT pt.*, u.nama_lengkap, u.jurusan, u.kelas, t.judul_tugas, t.deskripsi, t.deadline 
                       FROM pengumpulan_tugas pt
                       JOIN users u ON pt.id_user = u.id
                       JOIN tugas t ON pt.id_tugas = t.id
                       WHERE pt.id = ?");
$stmt->execute([$id]);
$submission = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$submission) {
    redirect('guru_nilai_tugas.php');
}

// Simpan nilai
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nilai = $_POST['nilai'];
    $keterangan = $_POST['keterangan'];

    $update = $pdo->prepare("UPDATE pengumpulan_tugas 
                             SET nilai = ?, status = 'DINILAI', keterangan = ?
                             WHERE id = ?");
    $update->execute([$nilai, $keterangan, $id]);

    $message = "✅ Nilai berhasil disimpan!";
    // Refresh data
    $stmt->execute([$id]);
    $submission = $stmt->fetch(PDO::FETCH_ASSOC);
}

include '../includes/header.php';
?>

<div class="card shadow">
    <div class="card-header bg-primary text-white">
        Beri Nilai - <?= htmlspecialchars($submission['nama_lengkap']); ?>
    </div>
    <div class="card-body">
        <?php if ($message): ?>
            <div class="alert alert-success"><?= $message; ?></div>
        <?php endif; ?>

        <h5 class="fw-bold"><?= htmlspecialchars($submission['judul_tugas']); ?></h5>
        <p><?= nl2br(htmlspecialchars($submission['deskripsi'])); ?></p>
        <p><span class="badge bg-danger">Deadline: <?= formatTanggal($submission['deadline']); ?></span></p>

        <hr>

        <p><strong>Nama Siswa:</strong> <?= htmlspecialchars($submission['nama_lengkap']); ?> <br>
           <strong>Jurusan:</strong> <?= htmlspecialchars($submission['jurusan']); ?> <br>
           <strong>Kelas:</strong> <?= htmlspecialchars($submission['kelas']); ?></p>

        <?php if ($submission['file_tugas']): ?>
            <div class="mb-3">
                <a href="../uploads/tugas/<?= htmlspecialchars($submission['file_tugas']); ?>" target="_blank" class="btn btn-success">
                    <i class="bi bi-download me-1"></i> Download File Tugas
                </a>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Nilai</label>
                <input type="number" name="nilai" class="form-control" min="0" max="100"
                       value="<?= htmlspecialchars($submission['nilai'] ?? ''); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Feedback / Keterangan</label>
                <textarea name="keterangan" class="form-control" rows="4"><?= htmlspecialchars($submission['keterangan'] ?? ''); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">💾 Simpan Nilai</button>
            <a href="guru_nilai_tugas.php" class="btn btn-secondary">⬅ Kembali</a>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
