<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

include 'includes/header.php';
?>

<div class="container">
    <h2 class="mb-4">Debug Information</h2>
    
    <div class="card mb-4">
        <div class="card-header">
            <h5>Server Information</h5>
        </div>
        <div class="card-body">
            <table class="table">
                <tr>
                    <td>Document Root</td>
                    <td><?php echo $_SERVER['DOCUMENT_ROOT']; ?></td>
                </tr>
                <tr>
                    <td>Current Directory</td>
                    <td><?php echo __DIR__; ?></td>
                </tr>
                <tr>
                    <td>Upload Directory</td>
                    <td><?php echo __DIR__ . DIRECTORY_SEPARATOR . 'uploads'; ?></td>
                </tr>
                <tr>
                    <td>Upload Directory Exists</td>
                    <td><?php echo file_exists(__DIR__ . DIRECTORY_SEPARATOR . 'uploads') ? 'Yes' : 'No'; ?></td>
                </tr>
                <tr>
                    <td>Upload Directory Writable</td>
                    <td><?php echo is_writable(__DIR__ . DIRECTORY_SEPARATOR . 'uploads') ? 'Yes' : 'No'; ?></td>
                </tr>
                <tr>
                    <td>PHP Upload Max Filesize</td>
                    <td><?php echo ini_get('upload_max_filesize'); ?></td>
                </tr>
                <tr>
                    <td>PHP Post Max Size</td>
                    <td><?php echo ini_get('post_max_size'); ?></td>
                </tr>
            </table>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-header">
            <h5>Files in Upload Directory</h5>
        </div>
        <div class="card-body">
            <?php
            $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
            if (file_exists($uploadDir)) {
                $files = scandir($uploadDir);
                echo "<table class='table'>";
                echo "<tr><th>Filename</th><th>Size</th><th>Exists</th><th>Action</th></tr>";
                foreach ($files as $file) {
                    if ($file != '.' && $file != '..') {
                        $filePath = $uploadDir . DIRECTORY_SEPARATOR . $file;
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($file) . "</td>";
                        echo "<td>" . formatFileSize(filesize($filePath)) . "</td>";
                        echo "<td>" . (file_exists($filePath) ? 'Yes' : 'No') . "</td>";
                        echo "<td><a href='download.php?file=" . urlencode($file) . "' class='btn btn-sm btn-primary'>Download</a></td>";
                        echo "</tr>";
                    }
                }
                echo "</table>";
            } else {
                echo "<p>Upload directory does not exist</p>";
            }
            ?>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5>Test Upload</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="test_upload_handler.php" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label">Select File</label>
                    <input type="file" class="form-control" name="test_file" required>
                </div>
                <button type="submit" class="btn btn-primary">Upload Test</button>
            </form>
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