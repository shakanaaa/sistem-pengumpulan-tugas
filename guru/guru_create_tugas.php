<?php
require_once '../includes/functions.php';
require_once '../config/database.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'guru') {
    redirect('../login.php');
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = $_POST['judul_tugas'];
    $deskripsi = $_POST['deskripsi'];
    $jurusan_target = $_POST['jurusan_target'];
    $deadline = $_POST['deadline'];
    $kelas = $_POST['kelas'];
    $stmt = $pdo->prepare("INSERT INTO tugas (judul_tugas, deskripsi, kelas, jurusan_target, deadline, created_at)
                       VALUES (?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$judul, $deskripsi, $kelas, $jurusan_target, $deadline]);

    $message = "✅ Tugas berhasil dibuat!";
}

include '../includes/header.php';
?>

<style>
    /* Modern Form Styles */
    :root {
        --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
        --success-gradient: linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%);
        --card-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        --hover-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        --transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    body {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        min-height: 100vh;
        font-family: 'Poppins', -apple-system, BlinkMacSystemFont, sans-serif;
        color: #2d3748;
        padding: 2rem 0;
    }

    .form-container {
        max-width: 800px;
        margin: 0 auto;
        padding: 0 1rem;
    }

    .card {
        border-radius: 1.5rem;
        border: none;
        box-shadow: var(--card-shadow);
        overflow: hidden;
        transition: var(--transition);
        background: white;
    }

    .card:hover {
        box-shadow: var(--hover-shadow);
    }

    .card-header {
        background: var(--primary-gradient);
        color: white;
        padding: 1.5rem;
        border: none;
        position: relative;
        overflow: hidden;
    }

    .card-header::before {
        content: "";
        position: absolute;
        top: -50%;
        right: -10%;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.2) 0%, transparent 70%);
        border-radius: 50%;
    }

    .card-header h4 {
        font-weight: 700;
        margin: 0;
        position: relative;
        z-index: 1;
    }

    .card-body {
        padding: 2.5rem;
    }

    /* Form Elements */
    .form-label {
        font-weight: 600;
        color: #4a5568;
        margin-bottom: 0.5rem;
        font-size: 0.95rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-control,
    .form-select {
        border-radius: 0.75rem;
        border: 1px solid #e2e8f0;
        padding: 0.75rem 1rem;
        font-size: 1rem;
        transition: var(--transition);
        background-color: #f8fafc;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        background-color: white;
        transform: translateY(-2px);
    }

    .form-control:hover,
    .form-select:hover {
        border-color: #cbd5e0;
        background-color: white;
    }

    textarea.form-control {
        resize: vertical;
        min-height: 120px;
    }

    /* Buttons */
    .btn {
        border-radius: 0.75rem;
        padding: 0.75rem 1.5rem;
        font-weight: 600;
        border: none;
        transition: var(--transition);
        cursor: pointer;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .btn-primary {
        background: var(--primary-gradient);
        color: white;
    }

    .btn-secondary {
        background: #e2e8f0;
        color: #4a5568;
    }

    .btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
    }

    .btn:active {
        transform: translateY(1px);
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .btn-primary::before {
        content: "";
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.2);
        transition: left 0.5s ease;
    }

    .btn-primary:hover::before {
        left: 100%;
    }

    /* Alert */
    .alert {
        border-radius: 1rem;
        border: none;
        padding: 1rem 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        animation: slideIn 0.5s ease-out;
    }

    .alert-success {
        background: linear-gradient(135deg, #f0fff4 0%, #c6f6d5 100%);
        color: #276749;
        border-left: 4px solid #48bb78;
    }

    /* Form Animation */
    .form-group {
        margin-bottom: 1.5rem;
        opacity: 0;
        transform: translateY(20px);
        animation: fadeInUp 0.5s ease-out forwards;
    }

    .form-group:nth-child(1) {
        animation-delay: 0.1s;
    }

    .form-group:nth-child(2) {
        animation-delay: 0.2s;
    }

    .form-group:nth-child(3) {
        animation-delay: 0.3s;
    }

    .form-group:nth-child(4) {
        animation-delay: 0.4s;
    }

    .button-group {
        margin-top: 2rem;
        opacity: 0;
        transform: translateY(20px);
        animation: fadeInUp 0.5s ease-out forwards;
        animation-delay: 0.5s;
    }

    /* Animations */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(-20px);
        }

        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    /* Responsive */
    @media (max-width: 768px) {
        .card-body {
            padding: 1.5rem;
        }

        .btn {
            width: 100%;
            margin-bottom: 0.75rem;
        }
    }
</style>

<div class="form-container">
    <div class="card">
        <div class="card-header">
            <h4><i class="bi bi-plus-circle me-2"></i>Buat Tugas Baru</h4>
        </div>
        <div class="card-body">
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle-fill me-2"></i><?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Judul Tugas</label>
                    <input type="text" name="judul_tugas" class="form-control" required
                        placeholder="Masukkan judul tugas">
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" rows="4"
                        placeholder="Masukkan deskripsi tugas"></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Kelas</label>
                    <select name="kelas" class="form-select">
                        <option value="X">X</option>
                        <option value="XI">XI</option>
                        <option value="XII">XII</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Jurusan Target</label>
                    <select name="jurusan_target" class="form-select">
                        <option value="RPL">Rekayasa Perangkat Lunak (RPL)</option>
                        <option value="TKJ">Teknik Komputer dan Jaringan (TKJ)</option>
                        <option value="MM">Multimedia (MM)</option>
                        <option value="SEMUA">Semua Jurusan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Deadline</label>
                    <input type="datetime-local" name="deadline" class="form-control" required>
                </div>

                <div class="button-group d-flex gap-3">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-save me-2"></i>Simpan Tugas
                    </button>
                    <a href="dashboard_guru.php" class="btn btn-secondary flex-fill">
                        <i class="bi bi-arrow-left me-2"></i>Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Animasi saat form di-submit
        const form = document.querySelector('form');
        form.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Menyimpan...';

            // Reset button setelah 3 detik (untuk simulasi)
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }, 3000);
        });

        // Efek fokus pada input
        const inputs = document.querySelectorAll('.form-control, .form-select');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });

            input.addEventListener('blur', function() {
                this.parentElement.classList.remove('focused');
            });
        });
    });
</script>

<?php include '../includes/footer.php'; ?>