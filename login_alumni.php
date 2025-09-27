<?php

require_once 'config/database.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Ambil semua data alumni dengan username yang sama
    $stmt = $pdo->prepare("SELECT * FROM alumni WHERE username = ?");
    $stmt->execute([$username]);
    $alumniList = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $alumni = null;
    foreach ($alumniList as $row) {
        if (password_verify($password, $row['password'])) {
            $alumni = $row;
            break; // ketemu yang passwordnya cocok
        }
    }

    if ($alumni) {
        // Simpan session khusus alumni
        $_SESSION['alumni_id'] = $alumni['id'];
        $_SESSION['username']  = $alumni['username'];
        $_SESSION['role']      = 'alumni';

        header("Location: alumni/dashboard_alumni.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
include 'includes/header.php';
?>


<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow">
            <div class="card-body p-5">
                <h3 class="text-center mb-4">
                    <i class="bi bi-mortarboard text-success"></i> Login Alumni
                </h3>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Masuk Alumni
                        </button>
                    </div>
                </form>

                <div class="text-center mt-4">
                    <p class="mb-0">Kembali ke <a href="login.php">Login Siswa</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>