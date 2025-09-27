<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_FILES['test_file'])) {
        $upload_dir = __DIR__ . '/uploads/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_name = 'test_' . time() . '_' . $_FILES['test_file']['name'];
        $upload_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['test_file']['tmp_name'], $upload_path)) {
            $_SESSION['success'] = "File berhasil diupload: " . $file_name;
        } else {
            $_SESSION['error'] = "Gagal upload file. Error: " . $_FILES['test_file']['error'];
        }
    }
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5>Test Upload & Download File</h5>
            </div>
            <div class="card-body">
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Pilih File untuk Test Upload</label>
                        <input type="file" class="form-control" name="test_file" required>
                        <div class="form-text">Max size: 10MB</div>
                    </div>
                    <button type="submit" class="btn btn-primary">Upload Test</button>
                </form>
                
                <hr>
                
                <h6>Upload Folder Information:</h6>
                <ul>
                    <li>Full Path: <?php echo realpath(__DIR__ . '/uploads'); ?></li>
                    <li>Exists: <?php echo file_exists(__DIR__ . '/uploads') ? 'Yes' : 'No'; ?></li>
                    <li>Writable: <?php echo is_writable(__DIR__ . '/uploads') ? 'Yes' : 'No'; ?></li>
                    <li>Permission: <?php echo substr(sprintf('%o', fileperms(__DIR__ . '/uploads')), -4); ?></li>
                </ul>
                
                <?php if (file_exists(__DIR__ . '/uploads')): ?>
                <h6>Files in uploads folder:</h6>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Filename</th>
                                <th>Size</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $files = scandir(__DIR__ . '/uploads');
                            foreach ($files as $file) {
                                if ($file != '.' && $file != '..') {
                                    $filePath = __DIR__ . '/uploads/' . $file;
                                    echo '<tr>';
                                    echo '<td>' . htmlspecialchars($file) . '</td>';
                                    echo '<td>' . formatFileSize(filesize($filePath)) . '</td>';
                                    echo '<td><a href="download.php?file=' . urlencode($file) . '" class="btn btn-sm btn-primary">Download</a></td>';
                                    echo '</tr>';
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php 
function formatFileSize($size) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($size >= 1024 && $i < 3) {
        $size /= 1024;
        $i++;
    }
    return round($size, 2) . ' ' . $units[$i];
}

include 'includes/footer.php'; 
?>
