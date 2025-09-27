<?php
require_once '../includes/functions.php';
require_once '../config/database.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'guru') {
    redirect('../login.php');
}

$stmt = $pdo->query("SELECT c.*, a.nama_lengkap, a.jurusan, a.kelas
                     FROM certificates c
                     JOIN alumni a ON c.alumni_id = a.id
                     ORDER BY c.issued_at DESC");
$certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="card shadow">
    <div class="card-header bg-info text-white">Kelola Sertifikat Siswa</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nama Alumni</th>
                        <th>Jurusan</th>
                        <th>Kelas</th>
                        <th>No. Sertifikat</th>
                        <th>File</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($certificates as $c): ?>
                        <tr>
                            <td><?= htmlspecialchars($c['nama_lengkap']); ?></td>
                            <td><?= htmlspecialchars($c['jurusan']); ?></td>
                            <td><?= htmlspecialchars($c['kelas']); ?></td>
                            <td><?= htmlspecialchars($c['cert_no']); ?></td>
                            <td>
                                <a href="../<?= $c['file_path']; ?>" target="_blank" class="btn btn-sm btn-success">
                                    Lihat Sertifikat
                                </a>
                            </td>
                            <td><?= formatTanggal($c['issued_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
