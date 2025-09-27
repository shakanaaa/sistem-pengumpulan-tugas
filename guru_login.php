<?php
require_once 'includes/functions.php';

if (isLoggedIn() && $_SESSION['role'] === 'guru') {
    redirect('guru/dashboard_guru.php');
}

require_once 'config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'guru' LIMIT 1");
    $stmt->execute([$username]);
    $guru = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($guru && password_verify($password, $guru['password'])) {
        // Set session
        $_SESSION['user_id']       = $guru['id'];
        $_SESSION['username']      = $guru['username'];
        $_SESSION['nama_lengkap']  = $guru['nama_lengkap'];
        $_SESSION['role']          = $guru['role'];
        $_SESSION['jurusan']       = $guru['jurusan'] ?? null;

        redirect('guru/dashboard_guru.php');
    } else {
        $error = "Username atau password salah!";
    }
}

include 'includes/header.php';
?>

<div class="container min-vh-100 d-flex align-items-center justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-lg border-0">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <i class="bi bi-person-badge-fill text-primary" style="font-size: 3rem;"></i>
                    <h3 class="mt-2">Login Guru</h3>
                    <p class="text-muted">Masukkan username dan password Anda</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" 
                               class="form-control" 
                               id="username" 
                               name="username" 
                               required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" 
                               class="form-control" 
                               id="password" 
                               name="password" 
                               required>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Login
                        </button>
                    </div>
                </form>
            </div>

            <div class="card-footer text-center text-muted">
                &copy; <?php echo date('Y'); ?> SMK Mambaul Ikhsan
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
