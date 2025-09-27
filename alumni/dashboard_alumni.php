<?php

// file: alumni/dashboard.php
// Dashboard khusus alumni (letakkan di folder alumni/)

require_once '../config/database.php';
require_once '../includes/functions.php';

// Pastikan hanya alumni yang bisa mengakses
if (!isset($_SESSION['alumni_id']) || ($_SESSION['role'] ?? '') !== 'alumni') {
    header("Location: ../login_alumni.php");
    exit();
}

$alumni_id = (int) $_SESSION['alumni_id'];

// Ambil data alumni dari DB (untuk memastikan data lengkap)
$stmt = $pdo->prepare("SELECT * FROM alumni WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $alumni_id]);
$alumni = $stmt->fetch(PDO::FETCH_ASSOC);

// fallback ke session bila DB kosong (tetap aman)
$nama_lengkap = $alumni['nama_lengkap'] ?? ($_SESSION['nama_lengkap'] ?? 'Alumni');
$jurusan = $alumni['jurusan'] ?? ($_SESSION['jurusan'] ?? '-');
$kelas = $alumni['kelas'] ?? ($_SESSION['kelas'] ?? '-');
$tahun_lulus = $alumni['tahun_lulus'] ?? ($_SESSION['tahun_lulus'] ?? '-');

// ambil sertifikat terakhir (jika ada)
$stmt = $pdo->prepare("SELECT * FROM certificates WHERE alumni_id = :id ORDER BY issued_at DESC LIMIT 1");
$stmt->execute([':id' => $alumni_id]);
$cert = $stmt->fetch(PDO::FETCH_ASSOC);

// statistik sederhana: jumlah sertifikat (biasanya 0/1)
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM certificates WHERE alumni_id = :id");
$stmt->execute([':id' => $alumni_id]);
$cert_count = (int) $stmt->fetchColumn();

include '../includes/header.php';
?>
<?php
// jika ada file navbar di folder alumni, sertakan; kalau tidak, tampilkan navbar fallback
if (is_file(__DIR__ . '/navbar_alumni.php')) {
    include __DIR__ . '/navbar_alumni.php';
} else {
    // fallback navbar (simple)
    ?>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
      <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">
          <i class="bi bi-mortarboard-fill"></i> Alumni SMK Mambaul Ikhsan
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navAlumni">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navAlumni">
          <ul class="navbar-nav ms-auto">
            <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-house"></i> Home</a></li>
            <li class="nav-item"><a class="nav-link" href="../claim_certificate.php"><i class="bi bi-award"></i> Claim Sertifikat</a></li>
            <li class="nav-item"><a class="nav-link" href="../my_certificate.php"><i class="bi bi-file-earmark-pdf"></i> Sertifikat Saya</a></li>
            <li class="nav-item"><a class="nav-link text-danger" href="../logout_alumni.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
          </ul>
        </div>
      </div>
    </nav>
    <?php
}
?>

<div class="container py-5">
    <!-- Welcome -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-lg border-0 bg-gradient-primary text-white">
                <div class="card-body d-flex flex-column flex-md-row align-items-center justify-content-between">
                    <div>
                        <h2 class="fw-bold mb-1">Selamat Datang, <?= htmlspecialchars($nama_lengkap); ?> 🎓</h2>
                        <p class="mb-0">Jurusan: <strong><?= htmlspecialchars($jurusan); ?></strong> &nbsp;|&nbsp; Kelas: <strong><?= htmlspecialchars($kelas); ?></strong></p>
                        <p class="mb-0">Tahun Lulus: <strong><?= htmlspecialchars($tahun_lulus); ?></strong></p>
                    </div>
                    <div class="mt-3 mt-md-0 text-md-end">
                        <a href="../my_certificate.php" class="btn btn-light btn-sm me-2">
                            <i class="bi bi-file-earmark-pdf"></i> Sertifikat Saya (<?= $cert_count; ?>)
                        </a>
                        <a href="../claim_certificate.php" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-award"></i> Claim Sertifikat
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main cards -->
    <div class="row g-4">
        <!-- Profile -->
        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-body text-center">
                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center mx-auto mb-3"
                         style="width:90px;height:90px;font-size:2.2rem;">
                        <i class="bi bi-person-fill"></i>
                    </div>
                    <h5 class="fw-bold"><?= htmlspecialchars($nama_lengkap); ?></h5>
                    <p class="text-muted mb-1"><?= htmlspecialchars($jurusan); ?></p>
                    <p class="text-muted">Kelas terakhir: <?= htmlspecialchars($kelas); ?></p>
                    <hr>
                    <div class="d-grid gap-2">
                        <a href="../my_certificate.php" class="btn btn-primary btn-sm">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Lihat Sertifikat Saya
                        </a>
                        <a href="../claim_certificate.php" class="btn btn-success btn-sm">
                            <i class="bi bi-award me-1"></i> Claim Sertifikat
                        </a>
                        <a href="../logout_alumni.php" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Certificate & Activity -->
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-award me-2 text-success"></i> Status Sertifikat</h5>

                    <?php if ($cert): ?>
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <p class="mb-1"><strong>No. Sertifikat:</strong> <?= htmlspecialchars($cert['cert_no']); ?></p>
                                <p class="mb-1"><strong>Diterbitkan:</strong> <?= formatTanggal($cert['issued_at']); ?></p>
                                <p class="mb-0 text-muted">File: <?= htmlspecialchars($cert['file_path']); ?></p>
                            </div>
                            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                                <a href="../download_certificate.php?id=<?= $cert['id']; ?>" target="_blank" class="btn btn-primary">
                                    <i class="bi bi-download me-1"></i> Unduh Sertifikat
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-exclamation-triangle me-2"></i> Anda belum memiliki sertifikat. Silakan claim sertifikat.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Optional: activity card / info -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="bi bi-info-circle me-2"></i> Informasi</h5>
                    <p class="mb-1">Jika sertifikat belum muncul setelah claim, pastikan folder <code>uploads/certificates/</code> memiliki permission yang benar dan file berhasil dibuat.</p>
                    <p class="mb-0">Butuh bantuan? Hubungi administrator sekolah.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.bg-gradient-primary {
    background: linear-gradient(135deg, #28a745 0%, #218838 100%);
}
</style>

<?php include '../includes/footer.php'; ?>