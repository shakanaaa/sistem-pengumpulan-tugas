<?php
require_once 'config/database.php';
require_once 'includes/functions.php';


if (!isset($_SESSION['alumni_id'])) {
    redirect('login_alumni.php');
}

$alumni_id = $_SESSION['alumni_id'];
$stmt = $pdo->prepare("SELECT * FROM certificates WHERE alumni_id = ?");
$stmt->execute([$alumni_id]);
$cert = $stmt->fetch(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container mt-5">
    <h2 class="mb-4">Sertifikat Saya</h2>

    <?php if ($cert): ?>
        <div class="card shadow-lg p-4">
            <h5><i class="bi bi-award text-success me-2"></i>No Sertifikat: <?= htmlspecialchars($cert['cert_no']); ?></h5>
            <p><strong>Diterbitkan:</strong> <?= formatTanggal($cert['issued_at']); ?></p>

            <?php if (file_exists(__DIR__ . '/' . $cert['file_path'])): ?>
                <a href="<?= htmlspecialchars($cert['file_path']); ?>" target="_blank" class="btn btn-primary btn-lg">
                    <i class="bi bi-file-earmark-pdf me-2"></i> Lihat Sertifikat
                </a>
            <?php else: ?>
                <div class="alert alert-danger mt-3">
                    File sertifikat tidak ditemukan di server! (<?= htmlspecialchars($cert['file_path']); ?>)
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-warning">
            Anda belum claim sertifikat.
        </div>
        <a href="claim_certificate.php" class="btn btn-success">
            Claim Sekarang
        </a>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
