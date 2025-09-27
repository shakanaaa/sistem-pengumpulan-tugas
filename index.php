<?php
require_once 'includes/functions.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

include 'includes/header.php';
?>

<div class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="display-4 fw-bold mb-4">Selamat Datang di Sistem Tugas Online</h1>
                <p class="lead mb-4">Platform digital untuk mengelola tugas sekolah dengan mudah dan efisien. 
                Dapatkan pengalaman belajar yang lebih baik dengan sistem yang modern dan user-friendly.</p>
                <div class="d-flex gap-3">
                    <a href="login.php" class="btn btn-light btn-lg">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
                    </a>
                    <a href="register.php" class="btn btn-outline-light btn-lg">
                        <i class="bi bi-person-plus me-2"></i>Daftar
                    </a>
                </div>
            </div>
            <div class="col-md-6 text-center">
                <img src="https://picsum.photos/seed/education/500/400" alt="Education" class="img-fluid rounded-3 shadow">
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">
    <h2 class="text-center mb-5">Jurusan Tersedia</h2>
    <div class="row">
        <div class="col-md-3 col-sm-6">
            <div class="card jurusan-card bg-primary text-white">
                <i class="bi bi-code-slash"></i>
                <h5>RPL</h5>
                <p>Rekayasa Perangkat Lunak</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card jurusan-card bg-warning text-dark">
                <i class="bi bi-egg-fried"></i>
                <h5>Kuliner</h5>
                <p>Tata Boga</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card jurusan-card bg-danger text-white">
                <i class="bi bi-scissors"></i>
                <h5>Busana</h5>
                <p>Tata Busana</p>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card jurusan-card bg-success text-white">
                <i class="bi bi-flower1"></i>
                <h5>ATPH</h5>
                <p>Agribisnis Tanaman Pangan Holtikultura</p>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">
    <div class="row">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="bi bi-cloud-upload text-primary" style="font-size: 3rem;"></i>
                    <h5 class="card-title mt-3">Upload Tugas Mudah</h5>
                    <p class="card-text">Kumpulkan tugas Anda dengan mudah melalui platform online kapan saja dan di mana saja.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="bi bi-clock-history text-warning" style="font-size: 3rem;"></i>
                    <h5 class="card-title mt-3">Pantau Deadline</h5>
                    <p class="card-text">Dapatkan notifikasi dan pengingat untuk deadline tugas agar tidak terlambat.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="bi bi-graph-up text-success" style="font-size: 3rem;"></i>
                    <h5 class="card-title mt-3">Lacak Progress</h5>
                    <p class="card-text">Monitor progress pembelajaran Anda dan lihat nilai tugas yang telah dinilai.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>