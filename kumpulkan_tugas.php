<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

require_once 'config/database.php';

$tugas_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Debug: Tampilkan informasi dasar
error_log("=== DEBUG: Mulai proses pengumpulan tugas ===");
error_log("Task ID: $tugas_id");
error_log("User ID: $user_id");

// Get task details
$stmt = $pdo->prepare("SELECT * FROM tugas WHERE id = ?");
$stmt->execute([$tugas_id]);
$tugas = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tugas) {
    $_SESSION['error'] = "Tugas tidak ditemukan!";
    error_log("ERROR: Tugas tidak ditemukan");
    redirect('tugas.php');
}

// Get existing submission
$stmt = $pdo->prepare("SELECT * FROM pengumpulan_tugas WHERE id_tugas = ? AND id_user = ?");
$stmt->execute([$tugas_id, $user_id]);
$submission = $stmt->fetch(PDO::FETCH_ASSOC);

error_log("Existing submission: " . ($submission ? "Yes" : "No"));

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    error_log("=== DEBUG: Form submitted ===");
    error_log("POST data: " . print_r($_POST, true));
    error_log("FILES data: " . print_r($_FILES, true));
    
    $keterangan = $_POST['keterangan'] ?? '';
    $file_name = $submission['file_tugas'] ?? null;
    
    // Handle file upload
    if (isset($_FILES['file_tugas']) && $_FILES['file_tugas']['error'] == 0) {
        error_log("=== DEBUG: Processing file upload ===");
        
        $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        $file_info = pathinfo($_FILES['file_tugas']['name']);
        $file_ext = strtolower($file_info['extension']);
        
        error_log("File extension: $file_ext");
        
        if (in_array($file_ext, $allowed)) {
            if ($_FILES['file_tugas']['size'] <= 10485760) {
                // Create uploads directory
                $upload_dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                    error_log("Created upload directory: $upload_dir");
                }
                
                // Check directory permissions
                if (!is_writable($upload_dir)) {
                    $_SESSION['error'] = "Folder uploads tidak dapat ditulis!";
                    error_log("ERROR: Upload directory not writable");
                    redirect('kumpulkan_tugas.php?id=' . $tugas_id);
                }
                
                // Generate filename
                $file_name = 'tugas_' . $user_id . '_' . time() . '.' . $file_ext;
                $upload_path = $upload_dir . DIRECTORY_SEPARATOR . $file_name;
                
                error_log("Upload path: $upload_path");
                
                // Move uploaded file
                if (move_uploaded_file($_FILES['file_tugas']['tmp_name'], $upload_path)) {
                    error_log("SUCCESS: File uploaded successfully");
                    
                    // Verify file exists
                    if (file_exists($upload_path)) {
                        error_log("SUCCESS: File verification passed");
                    } else {
                        error_log("ERROR: File verification failed");
                    }
                } else {
                    $_SESSION['error'] = "Gagal mengupload file!";
                    error_log("ERROR: move_uploaded_file failed");
                    error_log("PHP Error: " . $_FILES['file_tugas']['error']);
                }
            } else {
                $_SESSION['error'] = "Ukuran file terlalu besar!";
                error_log("ERROR: File too large");
            }
        } else {
            $_SESSION['error'] = "Format file tidak diizinkan!";
            error_log("ERROR: Invalid file format");
        }
    } elseif (!$submission) {
        $_SESSION['error'] = "File wajib diupload!";
        error_log("ERROR: No file uploaded for new submission");
        redirect('kumpulkan_tugas.php?id=' . $tugas_id);
    }
    
    // Save to database
    if (!isset($_SESSION['error'])) {
        error_log("=== DEBUG: Saving to database ===");
        
        try {
            if ($submission) {
                // Update existing
                $sql = "UPDATE pengumpulan_tugas SET 
                       file_tugas = ?, keterangan = ?, status = 'DIKUMPULKAN', 
                       waktu_pengumpulan = NOW() 
                       WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $result = $stmt->execute([$file_name, $keterangan, $submission['id']]);
                error_log("Update result: " . ($result ? "Success" : "Failed"));
            } else {
                // Insert new
                $sql = "INSERT INTO pengumpulan_tugas 
                       (id_tugas, id_user, file_tugas, keterangan, status, waktu_pengumpulan) 
                       VALUES (?, ?, ?, ?, 'DIKUMPULKAN', NOW())";
                $stmt = $pdo->prepare($sql);
                $result = $stmt->execute([$tugas_id, $user_id, $file_name, $keterangan]);
                error_log("Insert result: " . ($result ? "Success" : "Failed"));
            }
            
            if ($result) {
                $_SESSION['success'] = "Tugas berhasil dikumpulkan!";
                error_log("SUCCESS: Redirecting to detail page");
                redirect('detail_tugas.php?id=' . $tugas_id);
            } else {
                $_SESSION['error'] = "Gagal menyimpan ke database!";
                error_log("ERROR: Database operation failed");
            }
        } catch (Exception $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
            error_log("ERROR: Database exception: " . $e->getMessage());
        }
    }
    
    if (isset($_SESSION['error'])) {
        error_log("ERROR: Redirecting back to form");
        redirect('kumpulkan_tugas.php?id=' . $tugas_id);
    }
}

include 'includes/header.php';
?>

<div class="container">
    <div class="card">
        <div class="card-header">
            <h4><?php echo $submission ? 'Perbarui' : 'Kumpulkan'; ?> Tugas</h4>
        </div>
        <div class="card-body">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?php echo $_SESSION['error']; ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <div class="mb-3">
                <h5><?php echo htmlspecialchars($tugas['judul_tugas']); ?></h5>
                <p><?php echo nl2br(htmlspecialchars($tugas['deskripsi'])); ?></p>
                <p><strong>Deadline:</strong> <?php echo formatTanggal($tugas['deadline']); ?></p>
            </div>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label">File Tugas <?php echo $submission ? '(Opsional)' : ''; ?></label>
                    <input type="file" class="form-control" name="file_tugas" 
                           accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" <?php echo !$submission ? 'required' : ''; ?>>
                    <div class="form-text">Format: PDF, DOC, DOCX, JPG, PNG (Maks: 10MB)</div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Keterangan</label>
                    <textarea class="form-control" name="keterangan" rows="3"><?php 
                        echo htmlspecialchars($submission['keterangan'] ?? ''); 
                    ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <?php echo $submission ? 'Perbarui' : 'Kumpulkan'; ?> Tugas
                </button>
                <a href="tugas.php" class="btn btn-secondary">Kembali</a>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>