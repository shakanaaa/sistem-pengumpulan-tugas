<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Pastikan siswa login
if (!isLoggedIn() || $_SESSION['role'] != 'siswa') {
    redirect('login.php');
}

$id_siswa = $_SESSION['user_id'];

// Ambil data siswa
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $id_siswa]);
$siswa = $stmt->fetch(PDO::FETCH_ASSOC);

$jurusan = $siswa['jurusan'];
$kelas   = $siswa['kelas'];

// Ambil daftar tugas dengan status pengumpulan
$sql = "SELECT t.*, 
               pt.status AS status_pengumpulan,
               pt.nilai
        FROM tugas t
        LEFT JOIN pengumpulan_tugas pt ON t.id = pt.id_tugas AND pt.id_user = :id_siswa
        WHERE (t.jurusan_target = :jurusan OR t.jurusan_target = 'SEMUA')
          AND (t.kelas = :kelas OR t.kelas = 'SEMUA')
          AND t.deadline >= NOW()
        ORDER BY t.deadline ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    'id_siswa' => $id_siswa,
    'jurusan' => $jurusan,
    'kelas' => $kelas
]);
$tugas = $stmt->fetchAll(PDO::FETCH_ASSOC);
include 'includes/header.php';
?>

    
    <style>
        /* Custom styles for this page */
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            --success-gradient: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --hover-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
            --transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Poppins', sans-serif;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }
        
        /* Header Section */
        .page-header {
            background: var(--primary-gradient);
            color: white;
            padding: 2rem;
            border-radius: 1.5rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.6s ease-out;
        }
        
        .page-header::before {
            content: "";
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        .page-header h3 {
            font-weight: 700;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }
        
        .page-header .badges {
            position: relative;
            z-index: 1;
        }
        
        .badge {
            padding: 0.5rem 1rem;
            border-radius: 0.75rem;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        /* Empty State */
        .empty-state {
            background: white;
            border-radius: 1.5rem;
            padding: 3rem;
            text-align: center;
            box-shadow: var(--card-shadow);
            animation: fadeInUp 0.8s ease-out;
        }
        
        .empty-state i {
            font-size: 4rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 1rem;
        }
        
        .empty-state h4 {
            color: #4a5568;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .empty-state p {
            color: #718096;
            margin-bottom: 0;
        }
        
        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 1.5rem;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            animation: fadeInUp 0.8s ease-out;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table thead th {
            border: none;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            color: #4a5568;
            padding: 1rem;
            background-color: #f8fafc;
        }
        
        .table tbody tr {
            transition: var(--transition);
            border-bottom: 1px solid #f1f5f9;
        }
        
        .table tbody tr:hover {
            background-color: rgba(102, 126, 234, 0.05);
            transform: scale(1.01);
        }
        
        .table td {
            padding: 1rem;
            vertical-align: middle;
            border: none;
        }
        
        .table td:first-child {
            font-weight: 600;
            color: #2d3748;
        }
        
        /* Status Badges */
        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 0.5rem;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }
        
        .status-badge i {
            font-size: 0.9rem;
        }
        
        .badge-warning {
            background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
            color: #975a16;
        }
        
        .badge-info {
            background: linear-gradient(135deg, #a1c4fd 0%, #c2e9fb 100%);
            color: #2c5282;
        }
        
        .badge-success {
            background: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
            color: #276749;
        }
        
        /* Deadline Styles */
        .deadline {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
        }
        
        .deadline-soon {
            color: #ef4444;
            font-weight: 600;
            animation: pulse 2s infinite;
        }
        
        .deadline-soon i {
            color: #ef4444;
        }
        
        /* Action Buttons */
        .btn-action {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-weight: 500;
            font-size: 0.85rem;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }
        
        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-info {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            border: none;
            color: white;
        }
        
        .btn-info:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 172, 254, 0.4);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            border: none;
            color: white;
        }
        
        /* Back Button */
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: white;
            color: #4a5568;
            border-radius: 0.75rem;
            text-decoration: none;
            font-weight: 500;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
        }
        
        .back-button:hover {
            transform: translateY(-3px);
            box-shadow: var(--hover-shadow);
            color: #2d3748;
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.6; }
            100% { opacity: 1; }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .page-header {
                padding: 1.5rem;
            }
            
            .page-header h3 {
                font-size: 1.5rem;
            }
            
            .table-container {
                padding: 1rem;
            }
            
            .table {
                font-size: 0.9rem;
            }
            
            .btn-action {
                padding: 0.4rem 0.8rem;
                font-size: 0.8rem;
            }
        }
    </style>
<div class="container">
    <!-- Header Section -->
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h3><i class="bi bi-journal-text me-2"></i>Daftar Tugas</h3>
                <p class="mb-0 opacity-75"><?= htmlspecialchars($siswa['nama_lengkap']) ?></p>
            </div>
            <div class="badges mt-3 mt-md-0">
                <span class="badge bg-<?php echo getJurusanColor($jurusan); ?> me-2">
                    <i class="bi bi-building"></i> <?= htmlspecialchars($jurusan) ?>
                </span>
                <span class="badge bg-info">
                    <i class="bi bi-people"></i> <?= htmlspecialchars($kelas) ?>
                </span>
            </div>
        </div>
    </div>
    
    <?php if (empty($tugas)): ?>
        <!-- Empty State -->
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <h4>Tidak ada tugas untuk Anda</h4>
            <p>Semua tugas telah selesai atau belum ada tugas yang ditugaskan</p>
        </div>
    <?php else: ?>
        <!-- Table Container -->
        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th><i class="bi bi-book me-1"></i> Judul Tugas</th>
                            <th><i class="bi bi-card-text me-1"></i> Deskripsi</th>
                            <th><i class="bi bi-clock me-1"></i> Deadline</th>
                            <th><i class="bi bi-info-circle me-1"></i> Status</th>
                            <th><i class="bi bi-award me-1"></i> Nilai</th>
                            <th><i class="bi bi-gear me-1"></i> Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tugas as $t): 
                            $status = $t['status_pengumpulan'] ?? 'BELUM_DIKUMPULKAN';
                            $deadline = strtotime($t['deadline']);
                            $isPassed = $deadline < time();
                            $isSoon = ($deadline - time()) < 86400; // Kurang dari 24 jam
                        ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($t['judul_tugas']) ?></strong>
                                </td>
                                <td>
                                    <span class="text-muted">
                                        <?= htmlspecialchars(substr($t['deskripsi'], 0, 100)) ?>
                                        <?= strlen($t['deskripsi']) > 100 ? '...' : '' ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="deadline <?= $isSoon ? 'deadline-soon' : '' ?>">
                                        <i class="bi bi-clock"></i> 
                                        <?= formatTanggal($t['deadline']) ?>
                                        <?php if ($isSoon): ?>
                                            <i class="bi bi-exclamation-triangle"></i>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($status === 'BELUM_DIKUMPULKAN'): ?>
                                        <span class="status-badge badge-warning">
                                            <i class="bi bi-hourglass-split"></i> Belum Dikumpulkan
                                        </span>
                                    <?php elseif ($status === 'DIKUMPULKAN'): ?>
                                        <span class="status-badge badge-info">
                                            <i class="bi bi-check-circle"></i> Dikumpulkan
                                        </span>
                                    <?php elseif ($status === 'DINILAI'): ?>
                                        <span class="status-badge badge-success">
                                            <i class="bi bi-award"></i> Dinilai
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($t['nilai'] !== null): ?>
                                        <span class="badge bg-success"><?= htmlspecialchars($t['nilai']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($status === 'BELUM_DIKUMPULKAN' && !$isPassed): ?>
                                        <a href="kumpulkan_tugas.php?id=<?= $t['id'] ?>" 
                                           class="btn btn-action btn-primary">
                                            <i class="bi bi-upload"></i> Kumpulkan
                                        </a>
                                    <?php elseif ($status === 'DIKUMPULKAN' || $status === 'DINILAI'): ?>
                                        <a href="detail_tugas.php?id=<?= $t['id'] ?>" 
                                           class="btn btn-action btn-info">
                                            <i class="bi bi-eye"></i> Lihat
                                        </a>
                                    <?php elseif ($isPassed): ?>
                                        <button class="btn btn-action btn-danger" disabled>
                                            <i class="bi bi-x-circle"></i> Terlambat
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Back Button -->
    <div class="mt-4 text-center">
        <a href="dashboard.php" class="back-button">
            <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add hover effect to table rows
    const tableRows = document.querySelectorAll('tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.01)';
        });
        
        row.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
    
    // Add click animation to buttons
    const buttons = document.querySelectorAll('.btn-action, .back-button');
    buttons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!this.disabled) {
                // Create ripple effect
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                ripple.classList.add('ripple');
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            }
        });
    });
});
</script>

<style>
/* Ripple effect */
.btn-action, .back-button {
    position: relative;
    overflow: hidden;
}

.ripple {
    position: absolute;
    border-radius: 50%;
    background-color: rgba(255, 255, 255, 0.6);
    transform: scale(0);
    animation: ripple-animation 0.6s ease-out;
}

@keyframes ripple-animation {
    to {
        transform: scale(4);
        opacity: 0;
    }
}
</style>
<?php include 'includes/footer.php'; ?> 
</body>
</html>