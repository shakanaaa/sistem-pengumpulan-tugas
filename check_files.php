<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

include 'includes/header.php';
?>

<div class="container">
    <h2 class="mb-4">File Check</h2>
    
    <div class="card mb-4">
        <div class="card-header">
            <h5>Upload Directory Information</h5>
        </div>
        <div class="card-body">
            <?php
            $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
            echo "<p><strong>Path:</strong> " . $uploadDir . "</p>";
            echo "<p><strong>Exists:</strong> " . (file_exists($uploadDir) ? 'Yes' : 'No') . "</p>";
            echo "<p><strong>Writable:</strong> " . (is_writable($uploadDir) ? 'Yes' : 'No') . "</p>";
            echo "<p><strong>Permission:</strong> " . substr(sprintf('%o', fileperms($uploadDir)), -4) . "</p>";
            ?>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-header">
            <h5>Files in Database</h5>
        </div>
        <div class="card-body">
            <?php
            require_once 'config/database.php';
            
            $stmt = $pdo->query("SELECT id, file_tugas FROM pengumpulan_tugas WHERE file_tugas IS NOT NULL AND file_tugas != ''");
            $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<table class='table'>";
            echo "<tr><th>ID</th><th>Filename in Database</th><th>File Exists</th><th>Action</th></tr>";
            
            foreach ($files as $file) {
                $filePath = $uploadDir . DIRECTORY_SEPARATOR . $file['file_tugas'];
                $exists = file_exists($filePath);
                
                echo "<tr>";
                echo "<td>" . $file['id'] . "</td>";
                echo "<td>" . htmlspecialchars($file['file_tugas']) . "</td>";
                echo "<td>" . ($exists ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-danger">No</span>') . "</td>";
                echo "<td>";
                if ($exists) {
                    echo "<a href='download.php?file=" . urlencode($file['file_tugas']) . "' class='btn btn-sm btn-primary'>Download</a>";
                } else {
                    echo "<span class='badge bg-warning'>Missing</span>";
                }
                echo "</td>";
                echo "</tr>";
            }
            
            echo "</table>";
            ?>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5>Files in Upload Directory</h5>
        </div>
        <div class="card-body">
            <?php
            if (file_exists($uploadDir)) {
                $files = scandir($uploadDir);
                echo "<table class='table'>";
                echo "<tr><th>Filename</th><th>Size</th><th>Action</th></tr>";
                
                foreach ($files as $file) {
                    if ($file != '.' && $file != '..') {
                        $filePath = $uploadDir . DIRECTORY_SEPARATOR . $file;
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($file) . "</td>";
                        echo "<td>" . formatFileSize(filesize($filePath)) . "</td>";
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