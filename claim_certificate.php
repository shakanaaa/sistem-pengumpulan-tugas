<?php
require_once 'config/database.php';
require_once 'includes/functions.php';


if (!isset($_SESSION['alumni_id'])) {
    redirect('login_alumni.php');
}

$alumni_id = $_SESSION['alumni_id'];

// Cek apakah sudah pernah claim
$stmt = $pdo->prepare("SELECT * FROM certificates WHERE alumni_id = ?");
$stmt->execute([$alumni_id]);
$cert = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cert) {
    // buat sertifikat baru
    $result = create_certificate_for_alumni($pdo, $alumni_id, $alumni_id);

    // ambil ulang dari DB
    $stmt = $pdo->prepare("SELECT * FROM certificates WHERE id = ?");
    $stmt->execute([$result['cert_id']]);
    $cert = $stmt->fetch(PDO::FETCH_ASSOC);
}

include 'includes/header.php';
?>

<div class="container mt-5 text-center">
    <h2 class="mb-4">Claim Sertifikat</h2>
    <div class="alert alert-success">
        <i class="bi bi-check-circle-fill me-2"></i>
        Sertifikat berhasil diterbitkan!
    </div>
    <a href="my_certificate.php" class="btn btn-success btn-lg">
        <i class="bi bi-award me-2"></i> Lihat Sertifikat
    </a>
</div>

<?php include 'includes/footer.php'; ?>
