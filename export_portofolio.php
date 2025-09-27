<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

require_once 'config/database.php';

$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $pdo->prepare("SELECT nama_lengkap, jurusan, kelas FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get graded tasks
$stmt = $pdo->prepare("SELECT pt.*, t.judul_tugas, t.deskripsi, t.deadline 
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.status = 'DINILAI' 
                       ORDER BY pt.waktu_pengumpulan DESC");
$stmt->execute([$user_id]);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$stmt = $pdo->prepare("SELECT AVG(nilai) as avg_nilai, MAX(nilai) as max_nilai, MIN(nilai) as min_nilai, COUNT(*) as total 
                       FROM pengumpulan_tugas pt 
                       JOIN tugas t ON pt.id_tugas = t.id 
                       WHERE pt.id_user = ? AND pt.status = 'DINILAI'");
$stmt->execute([$user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Generate HTML content
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Portofolio - ' . htmlspecialchars($user['nama_lengkap']) . '</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; background: #f8f9fa; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px 0; border-radius: 0 0 20px 20px; }
        .stat-card { box-shadow: 0 2px 8px rgba(102,126,234,0.08); border-radius: 12px; padding: 20px; margin-bottom: 20px; background: #fff; border: none; }
        .task-card { box-shadow: 0 2px 8px rgba(102,126,234,0.08); border-radius: 12px; padding: 20px; margin-bottom: 20px; background: #fff; border: none; }
        .stat-title { font-size: 1.1rem; color: #6c757d; margin-bottom: 0; }
        .stat-value { font-size: 2rem; font-weight: bold; }
        @media print {
            .no-print { display: none; }
            .task-card { page-break-inside: avoid; }
            body { background: #fff; }
        }
    </style>
</head>
<body>
    <div class="header mb-4">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-4 fw-bold">Portofolio Siswa</h1>
                    <h2>' . htmlspecialchars($user['nama_lengkap']) . '</h2>
                    <p class="lead">
                        <span class="badge bg-light text-dark me-2">' . htmlspecialchars($user['jurusan']) . '</span>
                        <span class="badge bg-light text-dark">' . htmlspecialchars($user['kelas']) . '</span>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <div class="text-center">
                        <div class="stat-value mb-0">' . ($stats['avg_nilai'] ? round($stats['avg_nilai'], 1) : 0) . '</div>
                        <small class="stat-title">Nilai Rata-rata</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="stat-value text-primary">' . $stats['total'] . '</div>
                    <p class="stat-title">Total Tugas</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="stat-value text-success">' . ($stats['avg_nilai'] ? round($stats['avg_nilai'], 1) : 0) . '</div>
                    <p class="stat-title">Rata-rata</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="stat-value text-info">' . ($stats['max_nilai'] ?: '-') . '</div>
                    <p class="stat-title">Tertinggi</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="stat-value text-warning">' . ($stats['min_nilai'] ?: '-') . '</div>
                    <p class="stat-title">Terendah</p>
                </div>
            </div>
        </div>
        
        <h3 class="mb-4">Daftar Tugas Dinilai</h3>
';

foreach ($tasks as $task) {
    $html .= '
        <div class="task-card">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h4 class="text-primary">' . htmlspecialchars($task['judul_tugas']) . '</h4>
                    <p class="text-muted mb-2"><strong>Deadline:</strong> ' . formatTanggal($task['deadline']) . '</p>
                    <p class="text-muted mb-2"><strong>Dikumpulkan:</strong> ' . formatTanggal($task['waktu_pengumpulan']) . '</p>
                    <p><strong>Deskripsi:</strong><br>' . nl2br(htmlspecialchars($task['deskripsi'])) . '</p>';
    
    if ($task['keterangan']) {
        $html .= '<p><strong>Feedback:</strong><br>' . nl2br(htmlspecialchars($task['keterangan'])) . '</p>';
    }
    
    $html .= '
                </div>
                <div class="col-md-4 text-end">
                    <div class="stat-value text-success mb-2">' . $task['nilai'] . '</div>
                    <span class="badge bg-' . getGradeBadgeColor($task['nilai']) . ' fs-6">
                        ' . getGradeLabel($task['nilai']) . '
                    </span>
                </div>
            </div>
        </div>
    ';
}

$html .= '
        <div class="text-center mt-5 mb-5 no-print">
            <p class="text-muted">Dicetak pada: ' . date('d F Y H:i:s') . '</p>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
';

// Output HTML
echo $html;
?>